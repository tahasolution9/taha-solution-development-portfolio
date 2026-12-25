"""AgroSense MQTT bridge (concept build — fictional brand, demo code).

Subscribes to sensor-node readings, validates them, stores them in the
database and raises alerts (dry soil, low battery, silent node).
Run:  pip install paho-mqtt  &&  python mqtt_bridge.py
"""
import json
import sqlite3
import time

try:
    import paho.mqtt.client as mqtt
except ImportError:  # keep the file importable for review without the dep
    mqtt = None

BROKER = "broker.agrosense.example"
TOPIC = "agrosense/zones/+/readings"
DB_PATH = "agrosense.db"
DRY_THRESHOLD_PCT = 26.0
LOW_BATTERY_PCT = 25


def validate(payload: dict) -> dict | None:
    """Reject malformed / out-of-range readings before they reach storage."""
    try:
        reading = {
            "node": str(payload["node"]),
            "zone": str(payload["zone"]),
            "soil_moisture_pct": float(payload["soil_moisture_pct"]),
            "temperature_c": float(payload.get("temperature_c", 0)),
            "humidity_pct": float(payload.get("humidity_pct", 0)),
            "battery_pct": int(payload.get("battery_pct", 100)),
            "rssi_dbm": int(payload.get("rssi_dbm", -70)),
        }
    except (KeyError, TypeError, ValueError):
        return None
    if not (0 <= reading["soil_moisture_pct"] <= 100):
        return None
    if not (-10 <= reading["temperature_c"] <= 60):
        return None
    return reading


def store(conn: sqlite3.Connection, r: dict) -> None:
    conn.execute(
        "INSERT INTO readings (node_id, zone_id, soil_moisture_pct,"
        " temperature_c, humidity_pct, battery_pct, rssi_dbm, recorded_at)"
        " VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        (r["node"], r["zone"], r["soil_moisture_pct"], r["temperature_c"],
         r["humidity_pct"], r["battery_pct"], r["rssi_dbm"], int(time.time())),
    )
    conn.commit()


def check_alerts(conn: sqlite3.Connection, r: dict) -> list[str]:
    """Alert rules mirrored in the dashboard demo."""
    alerts = []
    if r["soil_moisture_pct"] < DRY_THRESHOLD_PCT:
        alerts.append(f"Zone {r['zone']} dry: {r['soil_moisture_pct']:.0f}% moisture")
    if r["battery_pct"] < LOW_BATTERY_PCT:
        alerts.append(f"Node {r['node']} battery low: {r['battery_pct']}%")
    for text in alerts:
        conn.execute(
            "INSERT INTO alerts (zone_id, kind, message, created_at) VALUES (?, ?, ?, ?)",
            (r["zone"], "sensor", text, int(time.time())),
        )
    conn.commit()
    return alerts


def on_message(client, userdata, msg):  # paho-mqtt callback signature
    try:
        payload = json.loads(msg.payload.decode())
    except (ValueError, UnicodeDecodeError):
        print(f"Dropping non-JSON message on {msg.topic}")
        return
    reading = validate(payload)
    if reading is None:
        print(f"Dropping invalid reading: {payload}")
        return
    conn = userdata["conn"]
    store(conn, reading)
    for alert in check_alerts(conn, reading):
        print("ALERT:", alert)
    print(f"Stored {reading['node']} zone {reading['zone']}: "
          f"{reading['soil_moisture_pct']:.1f}% moisture")


def main() -> None:
    if mqtt is None:
        raise SystemExit("Install dependency first: pip install paho-mqtt")
    conn = sqlite3.connect(DB_PATH)
    client = mqtt.Client(userdata={"conn": conn})
    client.on_message = on_message
    client.connect(BROKER, 1883, keepalive=60)
    client.subscribe(TOPIC)
    print(f"AgroSense bridge listening on {TOPIC} ...")
    client.loop_forever()


if __name__ == "__main__":
    main()

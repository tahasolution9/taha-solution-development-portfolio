#!/usr/bin/env python3
"""
SenseGrid — MQTT telemetry subscriber (representative backend code).

Concept build by Taha Solutions. In a real deployment, sensor nodes and PLCs
publish JSON telemetry to an MQTT broker via plant gateways:

    sensegrid/plant1/<device_id>/telemetry
    {"temperature_c": 62.4, "humidity_pct": 44, "vibration_mm_s": 3.1,
     "power_kw": 48.2, "ts": "2026-12-24T09:41:00+05:00"}

This service subscribes to every device, validates each payload, checks alert
thresholds, and hands readings to storage + the live dashboard. The dashboard
demo in docs/demos/sensegrid-iot/ simulates this stream in the browser.

Usage:
    pip install paho-mqtt
    MQTT_HOST=broker.example.com MQTT_USER=sensegrid MQTT_PASS=... \
        python mqtt_subscriber.py
"""

import json
import os
import sys
from dataclasses import dataclass, field
from datetime import datetime, timezone

try:
    import paho.mqtt.client as mqtt
except ImportError:  # keep the file readable without the dependency installed
    mqtt = None

TOPIC = "sensegrid/plant1/+/telemetry"

# Default alert thresholds — mirrors the dashboard's Alerts & Rules screen.
THRESHOLDS = {
    "temperature_c": 90.0,
    "humidity_pct": 80.0,
    "vibration_mm_s": 5.5,
    "power_kw": 400.0,
}

REQUIRED_FIELDS = ("temperature_c", "humidity_pct", "vibration_mm_s", "power_kw")


@dataclass
class Reading:
    device_id: str
    temperature_c: float
    humidity_pct: float
    vibration_mm_s: float
    power_kw: float
    received_at: datetime = field(default_factory=lambda: datetime.now(timezone.utc))

    @property
    def health_hint(self) -> str:
        """Crude on-ingest health signal; the dashboard refines it with history."""
        if self.vibration_mm_s > 5.5 or self.temperature_c > 85:
            return "warning"
        return "online"


def parse_payload(device_id: str, payload: bytes) -> Reading | None:
    """Validate one telemetry message; return None (and log) if malformed."""
    try:
        data = json.loads(payload.decode("utf-8"))
        values = {name: float(data[name]) for name in REQUIRED_FIELDS}
    except (UnicodeDecodeError, json.JSONDecodeError, KeyError, TypeError, ValueError) as exc:
        print(f"[warn] dropping malformed payload from {device_id}: {exc}", file=sys.stderr)
        return None
    if not (-40 <= values["temperature_c"] <= 200 and 0 <= values["humidity_pct"] <= 100):
        print(f"[warn] out-of-range reading from {device_id}: {values}", file=sys.stderr)
        return None
    return Reading(device_id=device_id, **values)


def check_thresholds(reading: Reading) -> list[str]:
    """Return human-readable breaches, e.g. 'CNC-02 vibration_mm_s 6.4 > 5.5'."""
    breaches = []
    for metric, limit in THRESHOLDS.items():
        value = getattr(reading, metric)
        if value > limit:
            breaches.append(f"{reading.device_id} {metric} {value} > {limit}")
    return breaches


def store_and_broadcast(reading: Reading) -> None:
    """
    Persist + push one reading.

    Production version: INSERT into a time-series table (TimescaleDB/InfluxDB)
    and publish to the dashboard over WebSocket/Redis pub-sub. Kept as a clear
    seam here so the concept file stays dependency-light.
    """
    print(
        f"[{reading.received_at:%H:%M:%S}] {reading.device_id:<8} "
        f"{reading.temperature_c:5.1f}°C  {reading.humidity_pct:4.0f}%RH  "
        f"{reading.vibration_mm_s:4.1f}mm/s  {reading.power_kw:6.1f}kW  "
        f"({reading.health_hint})"
    )


def on_connect(client, _userdata, _flags, reason_code, _properties=None):
    if reason_code == 0:
        print(f"Connected — subscribing to {TOPIC}")
        client.subscribe(TOPIC, qos=1)
    else:
        print(f"Connect failed: {reason_code}", file=sys.stderr)


def on_message(_client, _userdata, message):
    # Topic shape: sensegrid/plant1/<device_id>/telemetry
    parts = message.topic.split("/")
    device_id = parts[2] if len(parts) == 4 else "unknown"
    reading = parse_payload(device_id, message.payload)
    if reading is None:
        return
    for breach in check_thresholds(reading):
        # Production: create an alert row + notify the maintenance channel.
        print(f"[ALERT] {breach}", file=sys.stderr)
    store_and_broadcast(reading)


def main() -> int:
    if mqtt is None:
        print("paho-mqtt is not installed. Run: pip install paho-mqtt", file=sys.stderr)
        return 1
    client = mqtt.Client(mqtt.CallbackAPIVersion.VERSION2, client_id="sensegrid-ingest")
    username = os.environ.get("MQTT_USER")
    if username:
        client.username_pw_set(username, os.environ.get("MQTT_PASS"))
    client.on_connect = on_connect
    client.on_message = on_message
    client.reconnect_delay_set(min_delay=1, max_delay=60)
    client.connect(os.environ.get("MQTT_HOST", "localhost"), int(os.environ.get("MQTT_PORT", "1883")))
    try:
        client.loop_forever()
    except KeyboardInterrupt:
        print("\nShutting down SenseGrid subscriber.")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())

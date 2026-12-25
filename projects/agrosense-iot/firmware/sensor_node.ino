/*
 * AgroSense sensor node firmware (concept build — fictional brand, demo code)
 * ESP32 + capacitive soil-moisture probe + DHT22.
 * Wakes, reads sensors, publishes JSON over MQTT, then deep-sleeps to save battery.
 */
#include <WiFi.h>
#include <PubSubClient.h>
#include <DHT.h>
#include <ArduinoJson.h>

// ---- Configuration (replace with real farm credentials before deployment) ----
const char* WIFI_SSID   = "FARM_WIFI";
const char* WIFI_PASS   = "CHANGE_ME";
const char* MQTT_HOST   = "broker.agrosense.example";
const int   MQTT_PORT   = 1883;
const char* ZONE_ID     = "B";            // which field zone this node lives in
const char* NODE_ID     = "SM-03";
const int   SOIL_PIN    = 34;             // ADC1 pin for capacitive probe
const int   DHT_PIN     = 4;
const int   BATTERY_PIN = 35;             // voltage divider from Li-ion cell
const int   SLEEP_SECONDS = 900;          // 15 minutes between readings
// Calibration: raw ADC in dry air vs submerged in water (per-probe values)
const int   SOIL_DRY_RAW = 3200;
const int   SOIL_WET_RAW = 1400;

DHT dht(DHT_PIN, DHT22);
WiFiClient wifi;
PubSubClient mqtt(wifi);

float readSoilMoisturePct() {
  long sum = 0;
  for (int i = 0; i < 16; i++) { sum += analogRead(SOIL_PIN); delay(5); }  // average noise out
  float raw = sum / 16.0;
  float pct = 100.0 * (SOIL_DRY_RAW - raw) / (SOIL_DRY_RAW - SOIL_WET_RAW);
  return constrain(pct, 0.0, 100.0);
}

int readBatteryPct() {
  float volts = analogRead(BATTERY_PIN) / 4095.0 * 3.3 * 2.0;  // 2:1 divider
  return constrain((int)((volts - 3.3) / (4.2 - 3.3) * 100), 0, 100);
}

bool connectNetwork() {
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  for (int i = 0; i < 40 && WiFi.status() != WL_CONNECTED; i++) delay(250);
  if (WiFi.status() != WL_CONNECTED) return false;
  mqtt.setServer(MQTT_HOST, MQTT_PORT);
  return mqtt.connect(NODE_ID);
}

void setup() {
  Serial.begin(115200);
  dht.begin();
  float moisture = readSoilMoisturePct();
  float tempC = dht.readTemperature();
  float humidity = dht.readHumidity();
  int battery = readBatteryPct();

  if (connectNetwork()) {
    StaticJsonDocument<256> doc;
    doc["node"] = NODE_ID;
    doc["zone"] = ZONE_ID;
    doc["soil_moisture_pct"] = moisture;
    if (!isnan(tempC)) doc["temperature_c"] = tempC;
    if (!isnan(humidity)) doc["humidity_pct"] = humidity;
    doc["battery_pct"] = battery;
    doc["rssi_dbm"] = WiFi.RSSI();
    char payload[256];
    serializeJson(doc, payload);
    String topic = String("agrosense/zones/") + ZONE_ID + "/readings";
    mqtt.publish(topic.c_str(), payload, true);   // retained: dashboard sees last value instantly
    mqtt.loop();
    delay(200);                                    // let the packet flush
    Serial.printf("Published to %s: %s\n", topic.c_str(), payload);
  } else {
    Serial.println("Network unavailable — reading dropped, will retry next wake.");
  }
  // Deep sleep is what makes a season on one battery charge realistic.
  esp_sleep_enable_timer_wakeup((uint64_t)SLEEP_SECONDS * 1000000ULL);
  esp_deep_sleep_start();
}

void loop() { /* never reached: setup() ends in deep sleep */ }

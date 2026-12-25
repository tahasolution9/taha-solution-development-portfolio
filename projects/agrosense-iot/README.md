# AgroSense — IoT Smart Irrigation & Farm Monitoring

> **Concept build — fictional brand, demo data.** Built by Taha Solutions as a
> portfolio piece for IoT solutions: soil sensing, weather-aware irrigation,
> pump control and crop-health reporting for farms.

**Live demo:** `docs/demos/agrosense-iot/index.html` (single self-contained
page, inline CSS/JS, no external assets, green + amber/soil colour scheme).

## Stack

- **Firmware:** ESP32 (Arduino C++) — capacitive soil-moisture probe, DHT22
  temperature/humidity, battery monitoring, MQTT publish, deep sleep
  (`firmware/sensor_node.ino`)
- **Backend:** Python MQTT bridge — subscribe, validate, store, alert rules
  (`backend/mqtt_bridge.py`); irrigation decision rules + yield maths
  (`backend/irrigation_rules.py`)
- **Database:** SQLite/PostgreSQL schema — zones, sensor nodes, readings,
  irrigation events, schedules, fertiliser tasks, alerts (`db/schema.sql`)
- **Dashboard:** responsive HTML/CSS/JS with simulated live sensor ticks,
  SVG charts and field map, localStorage persistence, CSV export

## Architecture

```
[ESP32 sensor node per zone] --MQTT--> [mqtt_bridge.py] --> [database]
   soil / temp / humidity /               validate +          |
   battery, deep sleep                    alert rules         v
                                              [irrigation_rules.py] --> pump relay
[Farmer dashboard] <---- readings, alerts, schedules, reports ----+
```

Nodes wake every 15 minutes, publish a JSON reading to
`agrosense/zones/{zone}/readings`, then deep-sleep — a season per charge.
The bridge validates ranges before storage and raises dry-soil / low-battery
alerts. The rules engine decides water / hold / stop using moisture, the
healthy 28–45% band, rain forecast and the farmer's auto threshold.

## Implemented features (32)

1. Farm overview stat cards (zones, average moisture, water today, pumps running, open alerts)
2. Live zone cards for 6 zones with crop, area, moisture, temperature, humidity and battery
3. Simulated live sensor ticks — readings update every 4 seconds (plus manual refresh button)
4. Zone detail modal with full metrics and a per-zone watering recommendation
5. SVG soil-moisture chart with healthy-band shading and hover values
6. Chart range switcher (24 hours / 7 days) and per-zone chart selector
7. Pump start/stop control per zone (from zone cards, modal and control panel)
8. Irrigation duration slider (5–120 minutes) with estimated litres applied
9. Watering schedule picker — zone, weekday toggles, start time and duration
10. Schedule list with delete, persisted across reloads
11. Auto-irrigation mode with moisture-threshold slider that starts watering dry zones automatically
12. Pump auto-stop when soil reaches 50% moisture (over-watering protection)
13. Water usage tracker — per-zone today/week bars plus farm totals and saving estimate
14. Weather forecast panel (5 days, highs/lows, rain chance)
15. Rain-aware irrigation recommendation that changes with the forecast
16. "Simulate rain tomorrow" scenario button that updates the advice
17. Alerts feed (dry soil, low battery, completed irrigation, auto-irrigation events)
18. Pump fault simulation button that raises a fault alert and stops the pump
19. Clear-resolved-alerts action
20. Sensor/device list with battery, signal strength (dBm) and status pills
21. Sensor search box plus status filter (Online / Low battery / Offline)
22. Add-sensor form (name, zone, type) that registers the device live
23. Crop health score (0–100) per zone with progress bar
24. Fertiliser schedule list with pending/done states
25. Add fertiliser task (description, date, kg) and mark tasks complete/reopen
26. Yield estimate calculator (crop base yield × area × factor, with revenue estimate)
27. Clickable CSS field-layout map of all plots with live moisture chips
28. Reports summary (total area, average health, weekly water, sensors online, driest/healthiest zone)
29. CSV export of sensor readings generated in the browser
30. CSV export of per-zone water usage
31. Settings: °C/°F unit toggle plus low-moisture, low-battery, pump-fault and daily-summary notification toggles
32. Toast notifications for every action, with settings + schedules persisted in localStorage and a demo reset

## Notes

- All brands, zones and readings are fictional demo data.
- Firmware credentials/broker are placeholders — replace before any real deployment.
- The dashboard simulates the sensor feed in JavaScript so the concept can be
  explored without hardware; the firmware/backend code shows the real pipeline.

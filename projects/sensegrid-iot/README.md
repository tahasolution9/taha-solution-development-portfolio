# SenseGrid — IoT Smart Factory Dashboard (Concept Build)

Fictional concept build by **Taha Solutions** for IoT & Embedded services. **24 working features.**

SenseGrid watches a whole factory floor in real time: sensor telemetry (temperature,
humidity, vibration), machine health, energy, alerts, automation and predictive
maintenance — the kind of dashboard we build on top of MQTT gateways and embedded
sensor nodes.

Live demo: `docs/demos/sensegrid-iot/` (single self-contained HTML file, no external assets)

## Features (24)

1. **Device fleet grid** — 12 devices with online / warning / offline status
2. **Live sensor readings** — temperature, humidity and vibration ticking every 2s (configurable)
3. **Telemetry charts** — multi-series canvas chart of live plant averages
4. **Factory floor map** — zoned layout with clickable device pins
5. **Threshold alerts** — create your own metric thresholds, checked against live readings
6. **Alert acknowledge / resolve** workflow with severity levels
7. **Energy consumption** — kWh today, cost estimate, peak demand, CO₂, stacked zone chart
8. **Machine health scores** — ranked health bars per machine
9. **Predictive maintenance list** — service-due prediction with scheduling
10. **Automation rules builder** — IF condition → THEN action
11. **Rule toggles & test runs** — enable/pause and simulate any rule
12. **Firmware OTA updates** — staged rollouts with live progress bars
13. **Gateway status** — uptime, CPU, protocol, restart action
14. **CSV data export** — device fleet and alerts download
15. **Reports generator** — daily / energy / maintenance / incident reports, downloadable
16. **Users & roles** — role switching (Plant Manager, Maintenance, Operator, Viewer) + invites
17. **Notifications centre** — bell panel, unread count, mark-all-read
18. **Add-device wizard** — 3-step provisioning (device → gateway/protocol → review)
19. **Settings** — plant name, °C/°F units, refresh interval, default alert threshold
20. **Search / filter / sort** — by text, status, zone, health, temperature, power
21. **Audit log** — every action recorded with time and actor
22. **Dark / light mode**
23. **Device detail panel** — full telemetry, signal, firmware, calibrate / reboot / work-order actions
24. **Live-stream pause & KPI overview** — online count, avg temperature, power draw, open alerts

## Representative backend code

`mqtt_subscriber.py` — the ingestion side of a real SenseGrid deployment: subscribes to
`sensegrid/plant1/+/telemetry` on an MQTT broker, validates each JSON payload, checks
thresholds, and shows where readings would be written to a time-series store and pushed
to the dashboard over WebSockets. Requires `paho-mqtt` (`pip install paho-mqtt`).

## Notes

- Fictional brand, demo data only — no real factory is connected.
- The demo simulates the MQTT stream in-browser so it runs anywhere as one HTML file.

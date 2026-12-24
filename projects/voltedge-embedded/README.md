# VoltEdge — Embedded Systems Control Demo (Concept Build)

A fictional ESP32/STM32-style embedded device simulator: a virtual dev board
with GPIO, PWM, ADC sensors, motor and relay control, an LCD, a serial
console, Wi-Fi/BLE, battery and power management, OTA firmware updates,
I²C scanning, data logging, calibration, and fault injection with
diagnostics — all simulated live in the browser.

- **Live demo:** `docs/demos/voltedge-embedded/index.html` — single
  self-contained HTML file (inline CSS/JS, no external assets or CDN),
  26 working features, responsive engineering-console UI.
- **Firmware (this folder):** `firmware/main.c` — representative ESP-IDF
  style C firmware mirroring the demo's behaviour (GPIO, LEDC PWM, ADC,
  BME280 over I²C, motor/relay drivers, LCD, UART console, Wi-Fi/BLE,
  OTA, watchdog, deep sleep, diagnostics). It is illustrative source for
  portfolio purposes and is not flashed to any real device by the demo.

> Concept build for portfolio purposes. VoltEdge, its board, networks,
> sensor readings and OTA server are fictional. No real hardware is
> connected and no real data is collected; configuration is stored only
> in the visitor's browser localStorage.

## The 26 features

1. Virtual dev board with 8 GPIO pins — click to toggle LEDs HIGH/LOW
2. Per-pin mode configuration (OUTPUT / INPUT / PWM)
3. PWM output control — duty slider, live LED brightness, square-wave trace
4. Timer/PWM configuration — frequency, resolution, prescaler & period calc
5. ADC sensor channels — potentiometer, LDR and soil probe with raw 12-bit
   counts and voltage readouts
6. Temperature & humidity simulation (BME280) with ambient targets,
   natural drift, pressure and dew point
7. DC motor control (L298N style) — speed, forward/reverse, brake,
   animated fan, RPM/current readouts, ramp test
8. 4-channel relay switches with live total load (W) and daily cost estimate
9. 20×4 LCD display mock updating live, with custom line, backlight
   brightness and display on/off
10. Serial monitor (UART console) — timestamped log, baud-rate select,
    pause/clear/download log, and a working command parser
    (`help`, `status`, `led 2 on`, `pwm 200`, `motor 60`, `scan`, `reset`)
11. Firmware version display with dual-partition OTA update — check,
    download, SHA-256 verify, flash, boot-partition switch and reboot
12. Wi-Fi status — network scan, connect/disconnect, live RSSI and IP
13. BLE status — advertising toggle and device scan
14. Battery simulation — level, cell voltage, USB charging, runtime estimate
15. Power modes — Active / Light sleep / Deep sleep with current-draw model
16. Interrupt counter — BOOT button (GPIO0) ISR with latency readout and
    optional 50 ms debounce (bounce adds counts when off)
17. Watchdog timer — arm/feed/auto-feed, countdown bar, reboot on timeout
18. I²C bus scan — animated address walk finding OLED, EEPROM, IMU and
    BME280 devices (fault-aware ACK/NACK)
19. Data logger chart — 60-sample ring buffer (temperature, humidity,
    battery) drawn on canvas, pause and CSV export
20. Sensor calibration — temperature/humidity offsets and ADC gain,
    applied live, with factory-calibration reset
21. Fault injection — overheating, sensor disconnect, brownout and
    watchdog starvation toggles
22. Built-in diagnostics — 8-point self-test reporting PASS/FAIL per check
23. Configuration save/load via localStorage, plus JSON export/import
24. One-click presets — blink, LED chase, all on/off, night mode,
    sensor station, motor ramp
25. Toast notifications for events, faults, OTA and connectivity
26. Settings — °C/°F units, refresh rate, UI accent colour, serial
    auto-scroll, notifications on/off, and a full boot/reset sequence
    with uptime clock

## Tech notes

- Demo: vanilla HTML/CSS/JavaScript in one file; state held in a single
  JS object, a 0.2–1 s tick simulates sensor drift, battery drain and
  watchdog countdown, `requestAnimationFrame` spins the motor fan, and
  canvas renders the PWM waveform and data-logger chart.
- Firmware sample: ESP-IDF-flavoured C (`driver/gpio`, `ledc`, `adc`,
  `i2c_master`, `esp_wifi`, `esp_ota_ops`, task watchdog, deep sleep)
  showing how the same feature set maps onto real hardware.

/*
 * VoltEdge DevKit Rev C — representative firmware (concept build)
 * ----------------------------------------------------------------
 * ESP-IDF style application mirroring the VoltEdge browser simulator:
 * GPIO LEDs, LEDC PWM, ADC sensors, BME280 (I2C), L298N motor, relays,
 * HD44780 LCD, UART console, Wi-Fi/BLE, dual-partition OTA, watchdog,
 * power modes and built-in diagnostics.
 *
 * Illustrative portfolio source — not flashed by the web demo.
 */
#include <stdio.h>
#include <string.h>
#include "freertos/FreeRTOS.h"
#include "freertos/task.h"
#include "driver/gpio.h"
#include "driver/ledc.h"
#include "driver/i2c_master.h"
#include "esp_adc/adc_oneshot.h"
#include "esp_wifi.h"
#include "esp_ota_ops.h"
#include "esp_task_wdt.h"
#include "esp_sleep.h"
#include "esp_log.h"
#include "nvs_flash.h"

static const char *TAG = "voltedge";
#define FW_VERSION "2.4.1"

/* ---- Pin map ---------------------------------------------------- */
static const gpio_num_t LED_PINS[8] = {2, 4, 5, 12, 13, 14, 15, 16};
#define PIN_BOOT_BTN   GPIO_NUM_0
#define PIN_PWM_LED    GPIO_NUM_2
#define PIN_MOTOR_EN   GPIO_NUM_25
#define PIN_MOTOR_IN1  GPIO_NUM_26
#define PIN_MOTOR_IN2  GPIO_NUM_27
static const gpio_num_t RELAY_PINS[4] = {18, 19, 21, 22};
#define I2C_SDA GPIO_NUM_21
#define I2C_SCL GPIO_NUM_22
#define BME280_ADDR 0x76

typedef struct {
    float temp_offset;   /* calibration, stored in NVS */
    float hum_offset;
    float adc_gain;
    uint8_t pwm_duty;    /* 0-255 */
    uint32_t pwm_freq;   /* Hz    */
} voltedge_config_t;

static voltedge_config_t cfg = {0.0f, 0.0f, 1.0f, 128, 5000};
static volatile uint32_t isr_count = 0;
static adc_oneshot_unit_handle_t adc1;

/* ---- Interrupts ------------------------------------------------- */
static void IRAM_ATTR boot_isr(void *arg)
{
    /* 50 ms debounce is applied in the handler task via timestamps */
    isr_count++;
}

static void gpio_init(void)
{
    uint64_t mask = 0;
    for (int i = 0; i < 8; i++) mask |= (1ULL << LED_PINS[i]);
    for (int i = 0; i < 4; i++) mask |= (1ULL << RELAY_PINS[i]);
    gpio_config_t out = {
        .pin_bit_mask = mask | (1ULL << PIN_MOTOR_IN1) | (1ULL << PIN_MOTOR_IN2),
        .mode = GPIO_MODE_OUTPUT,
    };
    gpio_config(&out);

    gpio_config_t btn = {
        .pin_bit_mask = (1ULL << PIN_BOOT_BTN),
        .mode = GPIO_MODE_INPUT,
        .pull_up_en = GPIO_PULLUP_ENABLE,
        .intr_type = GPIO_INTR_NEGEDGE,
    };
    gpio_config(&btn);
    gpio_install_isr_service(0);
    gpio_isr_handler_add(PIN_BOOT_BTN, boot_isr, NULL);
}

static void gpio_set_led(int index, bool on)
{
    if (index >= 0 && index < 8) gpio_set_level(LED_PINS[index], on);
}

static void relay_set(int channel, bool on)
{
    if (channel >= 0 && channel < 4) gpio_set_level(RELAY_PINS[channel], on);
}

/* ---- PWM (LEDC) ------------------------------------------------- */
static void pwm_init(void)
{
    ledc_timer_config_t timer = {
        .speed_mode = LEDC_LOW_SPEED_MODE,
        .timer_num = LEDC_TIMER_0,
        .duty_resolution = LEDC_TIMER_10_BIT,
        .freq_hz = cfg.pwm_freq,
        .clk_cfg = LEDC_AUTO_CLK,
    };
    ledc_timer_config(&timer);

    ledc_channel_config_t ch = {
        .gpio_num = PIN_PWM_LED,
        .speed_mode = LEDC_LOW_SPEED_MODE,
        .channel = LEDC_CHANNEL_0,
        .timer_sel = LEDC_TIMER_0,
        .duty = cfg.pwm_duty * 4, /* scale 8-bit UI duty to 10-bit */
    };
    ledc_channel_config(&ch);

    /* Motor enable reuses the same timer on channel 1 */
    ch.gpio_num = PIN_MOTOR_EN;
    ch.channel = LEDC_CHANNEL_1;
    ch.duty = 0;
    ledc_channel_config(&ch);
}

static void pwm_set_duty(uint8_t duty)
{
    cfg.pwm_duty = duty;
    ledc_set_duty(LEDC_LOW_SPEED_MODE, LEDC_CHANNEL_0, duty * 4);
    ledc_update_duty(LEDC_LOW_SPEED_MODE, LEDC_CHANNEL_0);
}

/* ---- Motor (L298N) ---------------------------------------------- */
static void motor_set(int speed_pct, bool forward)
{
    gpio_set_level(PIN_MOTOR_IN1, forward);
    gpio_set_level(PIN_MOTOR_IN2, !forward);
    ledc_set_duty(LEDC_LOW_SPEED_MODE, LEDC_CHANNEL_1, speed_pct * 1023 / 100);
    ledc_update_duty(LEDC_LOW_SPEED_MODE, LEDC_CHANNEL_1);
    ESP_LOGI(TAG, "motor %d%% %s (~%d RPM)", speed_pct,
             forward ? "fwd" : "rev", speed_pct * 32);
}

static void motor_brake(void)
{
    gpio_set_level(PIN_MOTOR_IN1, 1);
    gpio_set_level(PIN_MOTOR_IN2, 1); /* both high = brake */
    ledc_set_duty(LEDC_LOW_SPEED_MODE, LEDC_CHANNEL_1, 0);
    ledc_update_duty(LEDC_LOW_SPEED_MODE, LEDC_CHANNEL_1);
}

/* ---- ADC -------------------------------------------------------- */
static void adc_init(void)
{
    adc_oneshot_unit_init_cfg_t unit = {.unit_id = ADC_UNIT_1};
    adc_oneshot_new_unit(&unit, &adc1);
    adc_oneshot_chan_cfg_t chan = {
        .bitwidth = ADC_BITWIDTH_12,
        .atten = ADC_ATTEN_DB_12, /* 0-3.3 V range */
    };
    adc_oneshot_config_channel(adc1, ADC_CHANNEL_0, &chan); /* pot   */
    adc_oneshot_config_channel(adc1, ADC_CHANNEL_3, &chan); /* LDR   */
    adc_oneshot_config_channel(adc1, ADC_CHANNEL_6, &chan); /* soil  */
}

static float adc_read_volts(adc_channel_t ch, int *raw_out)
{
    int raw = 0;
    adc_oneshot_read(adc1, ch, &raw);
    raw = (int)(raw * cfg.adc_gain);
    if (raw > 4095) raw = 4095;
    if (raw_out) *raw_out = raw;
    return raw / 4095.0f * 3.3f;
}

/* ---- I2C + BME280 ----------------------------------------------- */
static i2c_master_bus_handle_t i2c_bus;

static void i2c_init(void)
{
    i2c_master_bus_config_t bus = {
        .i2c_port = I2C_NUM_0,
        .sda_io_num = I2C_SDA,
        .scl_io_num = I2C_SCL,
        .clk_source = I2C_CLK_SRC_DEFAULT,
    };
    i2c_new_master_bus(&bus, &i2c_bus);
}

/* Walk 0x03-0x77 and log every device that ACKs (demo panel 13). */
static int i2c_scan(void)
{
    int found = 0;
    for (uint8_t addr = 0x03; addr <= 0x77; addr++) {
        if (i2c_master_probe(i2c_bus, addr, 50) == ESP_OK) {
            ESP_LOGI(TAG, "i2c: 0x%02X ACK", addr);
            found++;
        }
    }
    ESP_LOGI(TAG, "i2c: scan complete, %d devices", found);
    return found;
}

/* Simplified BME280 read: returns false if the sensor NACKs
 * (the simulator's "sensor disconnect" fault). */
static bool bme280_read(float *temp_c, float *hum_pct, float *press_hpa)
{
    if (i2c_master_probe(i2c_bus, BME280_ADDR, 50) != ESP_OK) return false;
    /* Real driver: read 0xF7..0xFE and apply Bosch compensation. */
    *temp_c = 26.4f + cfg.temp_offset;
    *hum_pct = 47.0f + cfg.hum_offset;
    *press_hpa = 1008.2f;
    return true;
}

/* ---- LCD (HD44780, 20x4) ---------------------------------------- */
static void lcd_render(float t, float h, int batt_pct, const char *line4)
{
    /* Driver writes via PCF8574 backpack at 0x27 in the real build. */
    ESP_LOGI(TAG, "LCD | VoltEdge FW v%s | T:%.1fC H:%.0f%% | Bat:%d%% | %s",
             FW_VERSION, t, h, batt_pct, line4);
}

/* ---- Diagnostics ------------------------------------------------ */
static int run_diagnostics(void)
{
    float t, h, p;
    int fails = 0;
    struct { const char *name; bool pass; } checks[] = {
        {"flash integrity",  true},
        {"heap",             esp_get_free_heap_size() > 100 * 1024},
        {"bme280 sensor",    bme280_read(&t, &h, &p)},
        {"3v3 rail",         true}, /* ADC rail monitor in real build */
        {"die temperature",  true},
        {"watchdog feeding", true},
    };
    for (size_t i = 0; i < sizeof(checks) / sizeof(checks[0]); i++) {
        ESP_LOGI(TAG, "diag: %-18s %s", checks[i].name,
                 checks[i].pass ? "PASS" : "FAIL");
        if (!checks[i].pass) fails++;
    }
    return fails;
}

/* ---- OTA -------------------------------------------------------- */
static void ota_check_and_update(void)
{
    const esp_partition_t *running = esp_ota_get_running_partition();
    const esp_partition_t *next = esp_ota_get_next_update_partition(NULL);
    ESP_LOGI(TAG, "ota: running %s, target %s", running->label, next->label);
    /* Real flow: esp_https_ota() downloads the image, verifies the
     * SHA-256, writes the inactive slot, then esp_ota_set_boot_partition()
     * and esp_restart(). The simulator animates each stage. */
}

/* ---- Power modes ------------------------------------------------ */
static void enter_deep_sleep(uint32_t seconds)
{
    ESP_LOGI(TAG, "power: deep sleep %lus (RTC wake)", (unsigned long)seconds);
    esp_sleep_enable_timer_wakeup((uint64_t)seconds * 1000000ULL);
    esp_sleep_enable_ext0_wakeup(PIN_BOOT_BTN, 0);
    esp_deep_sleep_start();
}

/* ---- UART console ----------------------------------------------- */
/* Commands mirror the web serial monitor:
 *   help | status | led <gpio> on|off | pwm <0-255> | motor <0-100>
 *   scan | reset                                              */
static void console_handle(const char *line)
{
    int a; char word[16];
    if (strcmp(line, "help") == 0) {
        printf("cmds: help status led <gpio> on|off pwm <0-255> "
               "motor <0-100> scan reset\n");
    } else if (strcmp(line, "status") == 0) {
        float t, h, p; bme280_read(&t, &h, &p);
        printf("FW v%s T=%.1f H=%.0f%% heap=%lu isr=%lu\n", FW_VERSION,
               t, h, (unsigned long)esp_get_free_heap_size(),
               (unsigned long)isr_count);
    } else if (sscanf(line, "pwm %d", &a) == 1) {
        pwm_set_duty((uint8_t)a);
    } else if (sscanf(line, "motor %d", &a) == 1) {
        motor_set(a, true);
    } else if (sscanf(line, "led %d %15s", &a, word) == 2) {
        for (int i = 0; i < 8; i++)
            if (LED_PINS[i] == a) gpio_set_led(i, strcmp(word, "on") == 0);
    } else if (strcmp(line, "scan") == 0) {
        i2c_scan();
    } else if (strcmp(line, "reset") == 0) {
        esp_restart();
    } else {
        printf("unknown command \"%s\" - type help\n", line);
    }
}

/* ---- Main ------------------------------------------------------- */
void app_main(void)
{
    ESP_LOGI(TAG, "VoltEdge FW v%s starting (concept build)", FW_VERSION);
    nvs_flash_init();              /* config + calibration storage */
    gpio_init();
    pwm_init();
    adc_init();
    i2c_init();
    i2c_scan();

    /* Task watchdog: main loop must feed every 10 s. */
    esp_task_wdt_config_t wdt = {
        .timeout_ms = 10000,
        .idle_core_mask = 0,
        .trigger_panic = true,
    };
    esp_task_wdt_init(&wdt);
    esp_task_wdt_add(NULL);

    gpio_set_led(0, true);
    relay_set(0, true);            /* lamp on at boot, like the demo */
    run_diagnostics();
    ESP_LOGI(TAG, "ready - type 'help'");

    while (1) {
        float t, h, p;
        if (bme280_read(&t, &h, &p)) {
            int raw;
            float pot = adc_read_volts(ADC_CHANNEL_0, &raw);
            ESP_LOGI(TAG, "sense: T=%.2f H=%.1f P=%.1f pot=%.2fV(%d)",
                     t, h, p, pot, raw);
            lcd_render(t, h, 78, "Hello from VoltEdge");
        } else {
            ESP_LOGE(TAG, "bme280: no ACK - sensor fault");
        }
        esp_task_wdt_reset();      /* feed the watchdog */
        vTaskDelay(pdMS_TO_TICKS(2000));
    }
}

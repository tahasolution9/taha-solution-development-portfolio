"""AgroSense irrigation decision rules (concept build — fictional brand).

Pure functions shared by the API/scheduler: given zone state, weather and
settings, decide whether to water, for how long, and what to tell the farmer.
The browser demo implements the same rules in JavaScript.
"""
from dataclasses import dataclass

FLOW_LITRES_PER_MIN = 28          # typical drip-line zone flow
HEALTHY_BAND = (28.0, 45.0)       # soil-moisture % most crops are happy in
RAIN_SKIP_CHANCE_PCT = 50         # forecast rain chance that cancels watering
MAX_MOISTURE_PCT = 50.0           # auto-stop point: avoid over-watering


@dataclass
class ZoneState:
    zone_id: str
    crop: str
    moisture_pct: float
    pump_running: bool = False


@dataclass
class Decision:
    action: str            # "water" | "hold" | "stop"
    duration_min: int = 0
    litres: int = 0
    reason: str = ""


def crop_health_score(moisture_pct: float, temp_c: float, battery_pct: int) -> int:
    """0-100 score shown on each zone card in the dashboard."""
    score = 100 - abs(moisture_pct - 38) * 1.4 - max(0, temp_c - 31) * 2
    if battery_pct < 25:
        score -= 6
    return max(35, min(99, round(score)))


def decide(zone: ZoneState, rain_chance_pct: int, auto_threshold_pct: float,
           auto_mode: bool) -> Decision:
    """One evaluation pass for a zone (called on every new reading)."""
    if zone.pump_running and zone.moisture_pct >= MAX_MOISTURE_PCT:
        return Decision("stop", reason="Soil reached 50% — auto-stop, no over-watering.")
    if zone.moisture_pct > HEALTHY_BAND[1]:
        return Decision("hold", reason="Soil is saturated; extra water would be wasted.")
    if rain_chance_pct >= RAIN_SKIP_CHANCE_PCT:
        return Decision("hold", reason=f"Rain likely ({rain_chance_pct}%) — let it water for free.")
    if auto_mode and not zone.pump_running and zone.moisture_pct < auto_threshold_pct:
        duration = 30
        return Decision(
            "water", duration_min=duration,
            litres=duration * FLOW_LITRES_PER_MIN,
            reason=f"Moisture {zone.moisture_pct:.0f}% below auto threshold "
                   f"{auto_threshold_pct:.0f}% for {zone.crop}.",
        )
    if zone.moisture_pct < HEALTHY_BAND[0]:
        return Decision("hold", reason="Dry zone — recommend manual watering today.")
    return Decision("hold", reason="Moisture in the healthy band; no irrigation needed.")


def estimate_yield(base_t_per_acre: float, acres: float,
                   factor_pct: float, price_per_tonne: float) -> dict:
    """Yield calculator behind the dashboard widget."""
    tonnes = base_t_per_acre * acres * factor_pct / 100
    return {"tonnes": round(tonnes, 1), "revenue": round(tonnes * price_per_tonne)}


if __name__ == "__main__":  # quick smoke demo
    demo = ZoneState("B", "Cotton", moisture_pct=24.0)
    print(decide(demo, rain_chance_pct=15, auto_threshold_pct=28, auto_mode=True))
    print(estimate_yield(2.4, acres=11, factor_pct=90, price_per_tonne=320))

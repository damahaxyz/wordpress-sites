#!/usr/bin/env python3
"""Apply Plan A native USD pricing across catalog-launch.json and catalog-wave1.json.

Plan A rules:
  - Sale price:    nearest $X.99 (`round(p + 0.01) - 0.01`)
  - Regular price: nearest $5.00 (`round(r / 5) * 5`, formatted `.00`)
  - Safety guard:  if compare_at_price existed, ensure regular_price >= sale_price + 3.00
                   (bump regular by +$5 if needed). If no compare_at_price existed,
                   set regular_price = nearest $X.99 and sale_price = None.

Idempotent: preserves original converted USD prices in `orig_usd_price` /
`orig_usd_compare_at` before updating so re-runs always compute from original values.
"""

from __future__ import annotations

import json
import math
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path

DATA_DIR = Path("/Users/dodo/Project/mutisite-shop/data/soccer-clean")

PRICE_TIERS = [
    ("under-35", "Under $35", 0.0, 34.99),
    ("35-45", "$35 – $45", 35.0, 44.99),
    ("45-60", "$45 – $60", 45.0, 59.99),
    ("60-plus", "$60+", 60.0, None),
]


def nearest_99(val: float) -> float:
    # Half-up rounding to nearest integer dollar, minus $0.01
    whole = math.floor(val + 0.01 + 0.5)
    whole = max(1, whole)
    return round(whole - 0.01, 2)


def nearest_5_dollars(val: float) -> float:
    step = math.floor(val / 5.0 + 0.5) * 5
    step = max(5, step)
    return float(step)


def plan_a_prices(orig_price: float, orig_cmp: float | None) -> tuple[float, float | None]:
    """Return (new_sale_price, new_compare_at_price)."""
    new_sale = nearest_99(orig_price)
    if orig_cmp is None or orig_cmp <= orig_price:
        return (new_sale, None)
    new_reg = nearest_5_dollars(orig_cmp)
    while new_reg < new_sale + 3.0:
        new_reg += 5.0
    return (new_sale, round(new_reg, 2))


def get_price_tier(price_min: float) -> tuple[str, str]:
    for slug, label, lo, hi in PRICE_TIERS:
        if price_min >= lo and (hi is None or price_min <= hi):
            return (slug, label)
    return ("35-45", "$35 – $45")


def update_catalog_file(path: Path) -> dict:
    data = json.loads(path.read_text(encoding="utf-8"))
    old_sales = []
    new_sales = []
    old_regs = []
    new_regs = []
    sale_dist = Counter()
    reg_dist = Counter()
    origin_map: dict[str, dict[str, str]] = {}

    for p in data["products"]:
        v_prices = []
        v_cmps = []
        for v in p["variants"]:
            orig_p = float(v.get("orig_usd_price", v["price"]))
            orig_c = v.get("orig_usd_compare_at", v.get("compare_at_price"))
            orig_c = float(orig_c) if orig_c is not None else None

            # Persist original values once for idempotency
            v["orig_usd_price"] = round(orig_p, 2)
            v["orig_usd_compare_at"] = round(orig_c, 2) if orig_c is not None else None

            new_p, new_c = plan_a_prices(orig_p, orig_c)
            v["price"] = new_p
            v["compare_at_price"] = new_c

            v_prices.append(new_p)
            if new_c is not None:
                v_cmps.append(new_c)

            oid = str(v.get("source_variant_id") or "")
            if oid:
                if new_c is not None and new_c > new_p:
                    origin_map[oid] = {
                        "regular_price": f"{new_c:.2f}",
                        "sale_price": f"{new_p:.2f}",
                    }
                else:
                    origin_map[oid] = {
                        "regular_price": f"{new_p:.2f}",
                        "sale_price": "",
                    }

        # Track product-level stats using first variant
        v0 = p["variants"][0]
        old_sales.append(v0["orig_usd_price"])
        new_sales.append(v0["price"])
        sale_dist[f"{v0['price']:.2f}"] += 1
        if v0["orig_usd_compare_at"] is not None:
            old_regs.append(v0["orig_usd_compare_at"])
        if v0["compare_at_price"] is not None:
            new_regs.append(v0["compare_at_price"])
            reg_dist[f"{v0['compare_at_price']:.2f}"] += 1

        # Recompute parent price summary & price_tier
        pmin = min(v_prices)
        pmax = max(v_prices)
        cmin = min(v_cmps) if v_cmps else None
        cmax = max(v_cmps) if v_cmps else None
        p["price"]["min"] = pmin
        p["price"]["max"] = pmax
        p["price"]["compare_at_min"] = cmin
        p["price"]["compare_at_max"] = cmax
        p["price"]["discount_pct"] = round((1 - pmin / cmin) * 100) if (cmin and cmin > pmin) else 0
        pt_slug, pt_label = get_price_tier(pmin)
        p["filters"]["price_tier"] = {"slug": pt_slug, "label": pt_label}

    data["meta"]["pricing_plan"] = {
        "name": "plan-a-usd-99-5",
        "applied_at": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "rule": "Sale price rounded to nearest $X.99; compare-at regular price rounded to nearest $5.00.",
    }
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")

    return {
        "file": path.name,
        "products": len(data["products"]),
        "variants": len(origin_map),
        "avg_old_sale": round(sum(old_sales) / len(old_sales), 2),
        "avg_new_sale": round(sum(new_sales) / len(new_sales), 2),
        "avg_old_regular": round(sum(old_regs) / len(old_regs), 2) if old_regs else None,
        "avg_new_regular": round(sum(new_regs) / len(new_regs), 2) if new_regs else None,
        "top_10_new_sales": sale_dist.most_common(10),
        "top_10_new_regulars": reg_dist.most_common(10),
        "origin_map": origin_map,
    }


def main() -> None:
    launch_res = update_catalog_file(DATA_DIR / "catalog-launch.json")
    wave1_res = update_catalog_file(DATA_DIR / "catalog-wave1.json")

    plan_path = DATA_DIR / "wave1-price-plan-a.json"
    plan_path.write_text(json.dumps(wave1_res["origin_map"], ensure_ascii=False, indent=2), encoding="utf-8")

    # Also update facets-launch.json price_tiers cleanly
    facets_path = DATA_DIR / "facets-launch.json"
    if facets_path.exists():
        launch_data = json.loads((DATA_DIR / "catalog-launch.json").read_text(encoding="utf-8"))
        facets = json.loads(facets_path.read_text(encoding="utf-8"))
        pt_c = Counter((p["filters"]["price_tier"]["slug"], p["filters"]["price_tier"]["label"]) for p in launch_data["products"])
        facets["facets"]["price_tiers"] = [
            {"slug": slug, "label": label, "count": pt_c[(slug, label)]}
            for slug, label, _, _ in PRICE_TIERS
        ]
        facets["meta"]["pricing_plan"] = launch_data["meta"]["pricing_plan"]
        facets_path.write_text(json.dumps(facets, ensure_ascii=False, indent=2), encoding="utf-8")

    summary = {
        "launch": {k: v for k, v in launch_res.items() if k != "origin_map"},
        "wave1": {k: v for k, v in wave1_res.items() if k != "origin_map"},
        "plan_file": str(plan_path),
    }
    print(json.dumps(summary, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()

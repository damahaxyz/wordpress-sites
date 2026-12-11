#!/usr/bin/env python3
"""Enrich every variant in catalog-launch.json and catalog-wave1.json with a clean
concise `size_spec` label for Style B two-line size cards, and export a compact
`originId -> size_spec` map for updating existing Store C variations.
"""

from __future__ import annotations

import json
import re
from collections import Counter
from pathlib import Path

DATA_DIR = Path("/Users/dodo/Project/mutisite-shop/data/soccer-clean")

MEN_CHEST = {
    "XXS": '32–34" Chest',
    "XS":  '34–36" Chest',
    "S":   '36–38" Chest',
    "M":   '38–40" Chest',
    "L":   '42–44" Chest',
    "XL":  '44–46" Chest',
    "2XL": '46–48" Chest',
    "3XL": '48–50" Chest',
    "4XL": '52–54" Chest',
    "5XL": '56–58" Chest',
}
WOMEN_BUST = {
    "XXS": '28–30" Bust',
    "XS":  '30–32.5" Bust',
    "S":   '32.5–35.5" Bust',
    "M":   '35.5–38" Bust',
    "L":   '38–41" Bust',
    "XL":  '41–44.5" Bust',
    "2XL": '44.5–48.5" Bust',
    "3XL": '49–53" Bust',
    "4XL": '53–57" Bust',
}
MEN_WAIST = {
    "XS":  '28–30" Waist',
    "S":   '30–32" Waist',
    "M":   '32–34" Waist',
    "L":   '34–36" Waist',
    "XL":  '36–38" Waist',
    "2XL": '38–40" Waist',
    "3XL": '40–42" Waist',
}
KIDS_HEIGHT = {
    "1-2Y":  "86–92 cm",
    "2-3Y":  "92–98 cm",
    "3-4Y":  "98–104 cm",
    "4-5Y":  "104–110 cm",
    "5-6Y":  "110–116 cm",
    "6-7Y":  "116–122 cm",
    "7-8Y":  "122–128 cm",
    "8-9Y":  "128–134 cm",
    "8-10Y": "128–140 cm",
    "9-10Y": "134–140 cm",
    "9-11Y": "134–146 cm",
    "10-11Y": "140–146 cm",
    "10-12Y": "140–152 cm",
    "11-12Y": "146–152 cm",
    "12-13Y": "152–158 cm",
    "12-14Y": "152–164 cm",
    "13-14Y": "158–164 cm",
    "13-15Y": "158–170 cm",
    "14-16Y": "164–174 cm",
    "15-16Y": "168–176 cm",
    "Youth XS": "Age 5–6",
    "Youth S":  "Age 7–8",
    "Youth M":  "Age 9–10",
    "Youth L":  "Age 11–12",
    "Youth XL": "Age 13–14",
}
BABY_HEIGHT = {
    "0-3M":   "56–62 cm",
    "2-4M":   "60–66 cm",
    "3-6M":   "62–68 cm",
    "4-6M":   "64–70 cm",
    "6-9M":   "68–74 cm",
    "6-12M":  "68–80 cm",
    "9-12M":  "74–80 cm",
    "12-18M": "80–86 cm",
    "18-24M": "86–92 cm",
    "24-36M": "92–98 cm",
}
SOCK_SPEC = {
    "UK 12-2 (Kids)": "Junior",
    "UK 2.5-4 (Kids)": "Youth",
    "UK 4.5-6": "EU 37–39",
    "UK 6-8": "EU 40–42",
    "UK 8.5-10": "EU 43–45",
    "UK 10.5-13": "EU 46–48",
    "One Size": "Standard Fit",
}


def extract_from_raw(raw: str, aud: str) -> str | None:
    low = raw.strip().lower()
    m = re.search(r"bust\s*(\d+(?:\.\d+)?)\s*[-/]\s*(\d+(?:\.\d+)?)", low)
    if m:
        return f'{m.group(1)}–{m.group(2)}" Bust'
    m = re.search(r'(\d+(?:\.\d+)?)\s*[-/]\s*(\d+(?:\.\d+)?)\s*"?\s*waist', low)
    if m:
        return f'{m.group(1)}–{m.group(2)}" Waist'
    m = re.search(r'(\d+(?:\.\d+)?)\s*"?\s*waist', low)
    if m:
        return f'{m.group(1)}" Waist'
    m = re.search(r'(?:chest\s*)?(\d+(?:\.\d+)?)\s*[-/]\s*(\d+(?:\.\d+)?)\s*(?:"|in)\s*(?:chest)?', low)
    if m and ("chest" in low or '"' in low or "in" in low):
        if aud == "women":
            return f'{m.group(1)}–{m.group(2)}" Bust'
        if aud == "kids":
            mcm = re.search(r"(\d{2,3}(?:\s*[-/]\s*\d{2,3})?)\s*cm", low)
            if mcm:
                return f"{mcm.group(1).replace('/', '–').replace('-', '–')} cm"
            return f'{m.group(1)}–{m.group(2)}" Chest'
        return f'{m.group(1)}–{m.group(2)}" Chest'
    m = re.search(r'chest\s*(\d+(?:\.\d+)?)\s*[-/]\s*(\d+(?:\.\d+)?)', low)
    if m:
        return f'{m.group(1)}–{m.group(2)}" Chest'
    m = re.search(r'(\d+)\s*"\s*chest', low)
    if m:
        return f'{m.group(1)}" {"Bust" if aud == "women" else "Chest"}'
    m = re.search(r"(\d{2,3})\s*[-/]\s*(\d{2,3})\s*cm", low)
    if m:
        return f"{m.group(1)}–{m.group(2)} cm"
    m = re.search(r"\b(\d{2,3})\s*cm\b", low)
    if m:
        return f"{m.group(1)} cm"
    m = re.search(r"uk\s*size\s*(\d+\s*[-/]\s*\d+|\d+)", low)
    if m:
        return f"UK {m.group(1).replace('/', '–')}"
    m = re.search(r"^(?:xs|s|m|l|xl|xxl)\((\d+-\d+)\)$", low)
    if m:
        return f"US {m.group(1).replace('-', '–')}"
    m = re.search(r"size\s*(\d{1,2})\b", low)
    if m and aud == "women":
        return f"UK {m.group(1)}"
    return None


def compute_size_spec(raw: str, canon: str, aud: str, ptype: str) -> str:
    spec = extract_from_raw(raw, aud)
    if spec:
        return spec
    if canon in SOCK_SPEC:
        return SOCK_SPEC[canon]
    if canon in BABY_HEIGHT:
        return BABY_HEIGHT[canon]
    if canon in KIDS_HEIGHT:
        return KIDS_HEIGHT[canon]
    if ptype == "shorts-pants" and canon in MEN_WAIST:
        return MEN_WAIST[canon]
    if aud == "women" and canon in WOMEN_BUST:
        return WOMEN_BUST[canon]
    if canon in MEN_CHEST:
        return MEN_CHEST[canon]
    return "Standard Fit"


def enrich_catalog(path: Path) -> tuple[int, dict[str, str]]:
    data = json.loads(path.read_text(encoding="utf-8"))
    origin_to_spec: dict[str, str] = {}
    total = 0
    for p in data["products"]:
        aud = p["filters"]["audience"]["slug"]
        ptype = p["filters"]["product_type"]["slug"]
        for v in p["variants"]:
            spec = compute_size_spec(v.get("raw_size") or "", v["size"], aud, ptype)
            v["size_spec"] = spec
            if v.get("source_variant_id"):
                origin_to_spec[str(v["source_variant_id"])] = spec
            total += 1
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")
    return total, origin_to_spec


def main() -> None:
    launch_n, _ = enrich_catalog(DATA_DIR / "catalog-launch.json")
    w1_n, w1_map = enrich_catalog(DATA_DIR / "catalog-wave1.json")
    map_path = DATA_DIR / "wave1-size-specs.json"
    map_path.write_text(json.dumps(w1_map, ensure_ascii=False, indent=2), encoding="utf-8")
    print(json.dumps({
        "launch_variants_enriched": launch_n,
        "wave1_variants_enriched": w1_n,
        "wave1_map_entries": len(w1_map),
        "sample_specs": list(w1_map.items())[:6],
    }, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()

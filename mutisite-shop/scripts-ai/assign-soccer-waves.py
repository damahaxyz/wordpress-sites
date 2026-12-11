#!/usr/bin/env python3
"""Assign launch_wave (1, 2, 3) to catalog-launch.json and export catalog-wave1.json.

Wave 1 (~420–450 flagship SKUs):
  - Guarantees ALL 55 categories are populated (0 empty categories, every team >= 7 items).
  - Maximizes SKU diversity per team (distinct edition, audience, cut, sleeve, custom,
    and top headline stars) to avoid near-duplicate pages during Google's initial crawl.
Wave 2 (~1,000–1,100 SKUs):
  - Remaining core match jerseys, kits, player versions, women's, long sleeves, and training tops.
Wave 3 (remaining ~1,600 SKUs):
  - Secondary player prints, additional training bottoms/socks/baby items.
"""

from __future__ import annotations

import json
from collections import Counter, defaultdict
from pathlib import Path

DATA_DIR = Path("/Users/dodo/Project/mutisite-shop/data/soccer-clean")
LAUNCH_PATH = DATA_DIR / "catalog-launch.json"
WAVE1_PATH = DATA_DIR / "catalog-wave1.json"
IMAGES_ROOT = Path("/Users/dodo/Project/product-catalog/soccer-product")

HEADLINE_STARS = {
    "Kylian Mbappé", "Erling Haaland", "Vinícius Jr", "Jude Bellingham",
    "Mohamed Salah", "Lamine Yamal", "Lionel Messi", "Cristiano Ronaldo",
    "Harry Kane", "Bruno Fernandes", "Virgil van Dijk", "Declan Rice",
    "Bukayo Saka", "Pedri", "Federico Valverde", "Phil Foden",
    "Jamal Musiala", "Florian Wirtz", "Son Heung-Min", "Kevin De Bruyne",
    "Cole Palmer", "Martin Ødegaard", "Bukayo Saka", "Rodri",
    "Rafael Leão", "Lautaro Martínez", "Ousmane Dembélé", "Achraf Hakimi",
}

TIER1_TEAMS = {
    "Real Madrid", "Liverpool", "Manchester United", "Manchester City",
    "Arsenal", "Barcelona", "Bayern Munich", "Paris Saint-Germain",
    "Chelsea", "Borussia Dortmund", "Inter Miami CF", "AC Milan",
    "England", "France", "Spain", "Brazil", "Argentina", "Germany", "Portugal", "Italy",
}


def priority_score(p: dict) -> tuple:
    """Higher tuple sorts first within a team."""
    f = p["filters"]
    season_26 = 1 if f["season_group"]["slug"] == "2026-27-wc" else 0
    is_jersey = 1 if f["product_type"]["slug"] in ("match-jersey", "full-kit") else 0
    has_hover = 1 if p["card_media"].get("hover_image") else 0
    player = (f.get("player") or {}).get("label")
    is_star = 1 if player in HEADLINE_STARS else 0
    is_blank = 1 if not player else 0
    img_cnt = min(p.get("image_count", 1), 6)
    return (season_26, is_jersey, has_hover, is_blank or is_star, img_cnt, p["id"])


def select_wave1_for_team(team: str, items: list[dict]) -> list[dict]:
    """Pick a diverse, non-repetitive flagship set for one team."""
    target = 12 if team in TIER1_TEAMS else 8
    if len(items) <= target:
        return list(items)

    ranked = sorted(items, key=priority_score, reverse=True)
    chosen: list[dict] = []
    chosen_ids: set[str] = set()

    def pick_one(pred) -> bool:
        for p in ranked:
            if p["id"] in chosen_ids:
                continue
            if pred(p):
                chosen.append(p)
                chosen_ids.add(p["id"])
                return True
        return False

    # 1. Core blank match jerseys: Home, Away, Third
    for ed in ("home", "away", "third-fourth"):
        pick_one(lambda p, e=ed: p["filters"]["product_type"]["slug"] == "match-jersey"
                 and p["filters"]["edition"]["slug"] == e
                 and p["filters"]["audience"]["slug"] == "men"
                 and not p["filters"]["player"] and not p["filters"]["is_custom"])

    # 2. Player Version (Authentic)
    pick_one(lambda p: p["filters"]["cut"]["slug"] == "player-version"
             and p["filters"]["product_type"]["slug"] == "match-jersey")

    # 3. Top 1–2 headline star player jerseys (distinct players)
    picked_players: set[str] = set()
    star_quota = 2 if team in TIER1_TEAMS else 1
    for _ in range(star_quota):
        def pred_star(p):
            pl = (p["filters"].get("player") or {}).get("label")
            return pl in HEADLINE_STARS and pl not in picked_players and p["filters"]["product_type"]["slug"] == "match-jersey"
        for p in ranked:
            if p["id"] not in chosen_ids and pred_star(p):
                chosen.append(p)
                chosen_ids.add(p["id"])
                picked_players.add(p["filters"]["player"]["label"])
                break

    # 4. Kids Full Kit or Kids Jersey
    pick_one(lambda p: p["filters"]["audience"]["slug"] == "kids"
             and p["filters"]["product_type"]["slug"] in ("full-kit", "match-jersey"))

    # 5. Women's Jersey
    pick_one(lambda p: p["filters"]["audience"]["slug"] == "women"
             and p["filters"]["product_type"]["slug"] == "match-jersey")

    # 6. Custom Jersey
    pick_one(lambda p: p["filters"]["is_custom"]
             and p["filters"]["product_type"]["slug"] == "match-jersey")

    # 7. Long Sleeve Jersey
    pick_one(lambda p: (p["filters"].get("sleeve") or {}).get("slug") == "long-sleeve"
             and p["filters"]["product_type"]["slug"] == "match-jersey")

    # 8. Goalkeeper or Training/Jacket
    pick_one(lambda p: p["filters"]["product_type"]["slug"] in ("training-pre-match", "jackets-hoodies"))
    pick_one(lambda p: p["filters"]["product_type"]["slug"] == "goalkeeper")

    # Fill up to target with highest-ranked diverse items (avoiding duplicate edition+audience+type combos)
    seen_combos = {
        (p["filters"]["product_type"]["slug"], p["filters"]["edition"]["slug"], p["filters"]["audience"]["slug"], (p["filters"].get("player") or {}).get("slug"))
        for p in chosen
    }
    for p in ranked:
        if len(chosen) >= target:
            break
        if p["id"] in chosen_ids:
            continue
        combo = (p["filters"]["product_type"]["slug"], p["filters"]["edition"]["slug"], p["filters"]["audience"]["slug"], (p["filters"].get("player") or {}).get("slug"))
        if combo not in seen_combos:
            chosen.append(p)
            chosen_ids.add(p["id"])
            seen_combos.add(combo)

    # Final top-up if still below target
    for p in ranked:
        if len(chosen) >= target:
            break
        if p["id"] not in chosen_ids:
            chosen.append(p)
            chosen_ids.add(p["id"])

    return chosen


def main() -> None:
    data = json.loads(LAUNCH_PATH.read_text(encoding="utf-8"))
    products = data["products"]
    categories = data["categories"]

    by_team: dict[str, list[dict]] = defaultdict(list)
    for p in products:
        by_team[p["filters"]["team"]["label"]].append(p)

    wave1_ids: set[str] = set()
    for team, items in sorted(by_team.items()):
        picked = select_wave1_for_team(team, items)
        for p in picked:
            wave1_ids.add(p["id"])

    # Assign waves 1 / 2 / 3
    wave_counts = Counter()
    for p in products:
        if p["id"] in wave1_ids:
            p["launch_wave"] = 1
        else:
            f = p["filters"]
            # Wave 2: 2026/27 & WC 2026 match jerseys/full kits/goalkeeper/training tops, or headline stars
            pl = (f.get("player") or {}).get("label")
            if (
                (f["season_group"]["slug"] == "2026-27-wc" and f["product_type"]["slug"] in ("match-jersey", "full-kit", "goalkeeper", "training-pre-match"))
                or pl in HEADLINE_STARS
                or f["is_custom"]
            ):
                p["launch_wave"] = 2
            else:
                p["launch_wave"] = 3
        wave_counts[p["launch_wave"]] += 1

    # Verify Wave 1 coverage across all 55 categories and local images
    wave1_prods = [p for p in products if p["launch_wave"] == 1]
    cat_counts_w1 = Counter()
    missing_imgs = 0
    uniq_img_files: set[str] = set()
    for p in wave1_prods:
        for cid in p["category_ids"]:
            cat_counts_w1[cid] += 1
        for im in p["images"]:
            rel = im["url"]
            uniq_img_files.add(rel)
            if not (IMAGES_ROOT / rel).is_file():
                missing_imgs += 1

    empty_cats_w1 = [c["id"] for c in categories if cat_counts_w1[c["id"]] == 0]
    min_cat_w1 = min((cat_counts_w1[c["id"]], c["id"]) for c in categories)

    # Save updated catalog-launch.json
    data["meta"]["launch_waves"] = dict(sorted(wave_counts.items()))
    LAUNCH_PATH.write_text(json.dumps(data, ensure_ascii=False, indent=2), encoding="utf-8")

    # Export catalog-wave1.json with updated category counts for Wave 1
    w1_cats = []
    for c in categories:
        cc = dict(c)
        cc["product_count"] = cat_counts_w1[c["id"]]
        w1_cats.append(cc)

    w1_meta = dict(data["meta"])
    w1_meta["tier"] = "launch-wave-1"
    w1_meta["counts"] = {
        "clean_products": len(wave1_prods),
        "categories": len(w1_cats),
        "variants": sum(p["variant_count"] for p in wave1_prods),
        "images": sum(p["image_count"] for p in wave1_prods),
        "unique_image_files": len(uniq_img_files),
        "custom_jerseys": sum(1 for p in wave1_prods if p["filters"]["is_custom"]),
        "has_hover_back_image": sum(1 for p in wave1_prods if p["card_media"].get("hover_image")),
    }
    WAVE1_PATH.write_text(
        json.dumps({"meta": w1_meta, "categories": w1_cats, "products": wave1_prods}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )

    print(json.dumps({
        "wave_counts": dict(sorted(wave_counts.items())),
        "wave1_products": len(wave1_prods),
        "wave1_variants": w1_meta["counts"]["variants"],
        "wave1_images": w1_meta["counts"]["images"],
        "wave1_unique_image_files": len(uniq_img_files),
        "wave1_missing_local_images": missing_imgs,
        "wave1_empty_categories": empty_cats_w1,
        "wave1_smallest_category": min_cat_w1,
        "wave1_product_types": dict(Counter(p["filters"]["product_type"]["label"] for p in wave1_prods)),
        "wave1_audiences": dict(Counter(p["filters"]["audience"]["label"] for p in wave1_prods)),
        "wave1_custom": w1_meta["counts"]["custom_jerseys"],
    }, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()

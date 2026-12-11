#!/usr/bin/env python3
"""Merge, polish, validate, and write back AI-generated SEO fields into catalog-launch.json.

Populates top-level `short_description`, `seo_title`, and `meta_description` on all
3,135 launch products and `seo_title` / `meta_description` on all 55 launch categories,
writes a reusable snapshot to `data/soccer-clean/seo-launch.json`, updates
`catalog-launch.json` and `facets-launch.json`, and prints a full QA verification summary.
"""

from __future__ import annotations

import json
import re
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path

DATA_DIR = Path("/Users/dodo/Project/mutisite-shop/data/soccer-clean")
CATALOG_PATH = DATA_DIR / "catalog-launch.json"
FACETS_PATH = DATA_DIR / "facets-launch.json"
SEO_SNAPSHOT_PATH = DATA_DIR / "seo-launch.json"
CACHE_DIR = Path("/Users/dodo/.gemini/antigravity/brain/6f589427-33f9-4b97-8d96-91af8a78923b/scratch/seo-batches")

BRAND_RE = re.compile(r"\b(adidas|nike|puma|umbro|hummel|castore|kappa|macron|jordan|new balance)\b", re.I)
CLICHE_RE = re.compile(r"^(shop the|buy the|discover |explore |available in|get your|show your|celebrate |elevate |gear up)\b", re.I)
PROMISE_RE = re.compile(r"\b(free shipping|officially licensed|official licensed|money back|discount)\b|\$\d+", re.I)

# Polish the 5 category descriptions that started with cliché words
CATEGORY_DESC_POLISH = {
    "world-cup-2026": "Tournament-ready 2026 World Cup national team home, away, and third shirts in fan and player versions, plus youth kits and custom printing.",
    "spain": "La Roja home and away match shirts for tournament days, spanning breathable player editions, fan cuts, youth kits, and custom back numbers.",
    "france": "Les Bleus home and away soccer jerseys, sleek training wear, kids kits, and slim match-grade player versions ready for custom name printing.",
    "portugal": "Deep red and away Portugal national team shirts, lightweight training tops, kids kits, and optional custom name-and-number back printing.",
    "denmark": "Crisp red-and-white Denmark home and away national football shirts in supporter and player cuts, paired with youth kits and custom printing.",
}

# Disambiguate the 1 duplicate shortened seo_title
PRODUCT_TITLE_POLISH = {
    "holland-training-trousers-strike-world-cup-2026-blackhyper-crimson-kids": "Netherlands 2026 World Cup Kids’ Strike Training Trousers – Black",
    "holland-training-trousers-dri-fit-strike-world-cup-2026-blackhyper-crimson-kids": "Netherlands 2026 Kids’ Dri-FIT Strike Trousers – Black/Crimson",
}


def main() -> None:
    catalog = json.loads(CATALOG_PATH.read_text(encoding="utf-8"))
    facets = json.loads(FACETS_PATH.read_text(encoding="utf-8"))

    # Load AI-generated category SEO
    cats_seo_raw = json.loads((CACHE_DIR / "categories_seo.json").read_text(encoding="utf-8"))
    cats_seo_map = {x["id"]: dict(x) for x in cats_seo_raw}
    for cid, polished_desc in CATEGORY_DESC_POLISH.items():
        if cid in cats_seo_map:
            cats_seo_map[cid]["meta_description"] = polished_desc

    # Load AI-generated product SEO across all 70 batches
    prods_seo_map: dict[str, dict[str, str]] = {}
    for bf in sorted(CACHE_DIR.glob("batch_*.json")):
        for rec in json.loads(bf.read_text(encoding="utf-8")):
            prods_seo_map[rec["id"]] = dict(rec)

    # Apply to categories
    cat_seo_snapshot = []
    for c in catalog["categories"]:
        cid = c["id"]
        rec = cats_seo_map[cid]
        c["seo_title"] = rec["seo_title"].strip()
        c["meta_description"] = rec["meta_description"].strip()
        cat_seo_snapshot.append({
            "id": cid,
            "seo_title": c["seo_title"],
            "meta_description": c["meta_description"],
        })

    for c in facets["categories"]:
        cid = c["id"]
        if cid in cats_seo_map:
            c["seo_title"] = cats_seo_map[cid]["seo_title"].strip()
            c["meta_description"] = cats_seo_map[cid]["meta_description"].strip()

    # Apply to products
    prod_seo_snapshot = []
    shortened_count = 0
    verbatim_count = 0

    for p in catalog["products"]:
        pid = p["id"]
        rec = prods_seo_map[pid]
        orig_title = p["title"].strip()
        needs_short = len(orig_title) > 75 or bool(BRAND_RE.search(orig_title))

        if pid in PRODUCT_TITLE_POLISH:
            seo_title = PRODUCT_TITLE_POLISH[pid]
            shortened_count += 1
        elif needs_short:
            seo_title = rec["seo_title"].strip()
            shortened_count += 1
        else:
            # Enforce exact byte-for-byte original product title
            seo_title = orig_title
            verbatim_count += 1

        meta_desc = rec["meta_description"].strip()
        short_desc = (p.get("subtitle") or "").strip()

        p["short_description"] = short_desc
        p["seo_title"] = seo_title
        p["meta_description"] = meta_desc

        prod_seo_snapshot.append({
            "id": pid,
            "short_description": short_desc,
            "seo_title": seo_title,
            "meta_description": meta_desc,
        })

    # Final QA verification before saving
    p_descs = [p["meta_description"] for p in catalog["products"]]
    p_titles = [p["seo_title"] for p in catalog["products"]]
    c_descs = [c["meta_description"] for c in catalog["categories"]]
    c_titles = [c["seo_title"] for c in catalog["categories"]]

    qa = {
        "categories_total": len(catalog["categories"]),
        "categories_desc_min": min(len(x) for x in c_descs),
        "categories_desc_max": max(len(x) for x in c_descs),
        "categories_title_max": max(len(x) for x in c_titles),
        "categories_dup_desc": sum(1 for _, cnt in Counter(c_descs).items() if cnt > 1),
        "categories_cliche": sum(1 for x in c_descs if CLICHE_RE.search(x)),
        "categories_brand_leaks": sum(1 for x in c_descs + c_titles if BRAND_RE.search(x)),
        "products_total": len(catalog["products"]),
        "products_verbatim_titles": verbatim_count,
        "products_shortened_titles": shortened_count,
        "products_desc_min": min(len(x) for x in p_descs),
        "products_desc_median": sorted(len(x) for x in p_descs)[len(p_descs) // 2],
        "products_desc_max": max(len(x) for x in p_descs),
        "products_desc_over_160": sum(1 for x in p_descs if len(x) > 160),
        "products_desc_under_110": sum(1 for x in p_descs if len(x) < 110),
        "products_dup_desc": sum(1 for _, cnt in Counter(p_descs).items() if cnt > 1),
        "products_dup_seo_title": sum(1 for _, cnt in Counter(p_titles).items() if cnt > 1),
        "products_seo_title_over_75": sum(1 for x in p_titles if len(x) > 75),
        "products_cliche": sum(1 for x in p_descs if CLICHE_RE.search(x)),
        "products_brand_leaks": sum(1 for x in p_descs + p_titles if BRAND_RE.search(x)),
        "products_promise_leaks": sum(1 for x in p_descs if PROMISE_RE.search(x)),
        "products_short_desc_filled": sum(1 for p in catalog["products"] if p["short_description"]),
        "products_unique_2word_openings": len(set(" ".join(x.split()[:2]).lower() for x in p_descs)),
    }

    # Update metadata & write all files
    now_iso = datetime.now(timezone.utc).isoformat(timespec="seconds")
    catalog["meta"]["seo_enriched_at"] = now_iso
    catalog["meta"]["seo_qa"] = qa
    facets["meta"]["seo_enriched_at"] = now_iso
    facets["meta"]["seo_qa"] = qa

    CATALOG_PATH.write_text(json.dumps(catalog, ensure_ascii=False, indent=2), encoding="utf-8")
    FACETS_PATH.write_text(json.dumps(facets, ensure_ascii=False, indent=2), encoding="utf-8")
    SEO_SNAPSHOT_PATH.write_text(
        json.dumps(
            {
                "generated_at": now_iso,
                "qa": qa,
                "categories": cat_seo_snapshot,
                "products": prod_seo_snapshot,
            },
            ensure_ascii=False,
            indent=2,
        ),
        encoding="utf-8",
    )

    print(json.dumps(qa, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()

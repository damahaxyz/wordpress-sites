#!/usr/bin/env python3
"""Clean and enrich the NBA jersey catalog for a Plan A independent storefront.

Reads the unified NBA catalog from `product-catalog/nba-product/catalog.json`,
applies storefront hygiene and Plan A differentiation enrichments (NBA Division
category tree, normalized Player/Color/Cut/Edition/Audience/Season/Price facets,
hover back-image mapping, style-group color swatches, customizer config, and
sizing/cut profiles), and writes structured outputs + a QA report.
"""

from __future__ import annotations

import argparse
from collections import Counter, defaultdict
import colorsys
from datetime import datetime, timezone
import html
import json
import math
from pathlib import Path
import re
import unicodedata
from typing import Any

from PIL import Image


DEFAULT_SOURCE = Path("/Users/apple/Documents/my/product-catalog/nba-product/catalog.json")
DEFAULT_OUTPUT_DIR = Path("/Users/apple/Documents/my/mutisite-shop/data/nba-clean")

SIZE_ORDER = ["XS", "S", "M", "L", "XL", "2XL", "3XL", "4XL", "5XL"]
SIZE_RANK = {size: idx for idx, size in enumerate(SIZE_ORDER)}
DEFAULT_ADULT_SIZES = ["S", "M", "L", "XL", "2XL"]

NBA_DIVISIONS: dict[str, list[str]] = {
    "Atlantic": [
        "Boston Celtics",
        "Brooklyn Nets",
        "New York Knicks",
        "Philadelphia 76ers",
        "Toronto Raptors",
    ],
    "Central": [
        "Chicago Bulls",
        "Cleveland Cavaliers",
        "Detroit Pistons",
        "Indiana Pacers",
        "Milwaukee Bucks",
    ],
    "Southeast": [
        "Atlanta Hawks",
        "Charlotte Hornets",
        "Miami Heat",
        "Orlando Magic",
        "Washington Wizards",
    ],
    "Northwest": [
        "Denver Nuggets",
        "Minnesota Timberwolves",
        "Oklahoma City Thunder",
        "Portland Trail Blazers",
        "Utah Jazz",
    ],
    "Pacific": [
        "Golden State Warriors",
        "Los Angeles Clippers",
        "Los Angeles Lakers",
        "Phoenix Suns",
        "Sacramento Kings",
    ],
    "Southwest": [
        "Dallas Mavericks",
        "Houston Rockets",
        "Memphis Grizzlies",
        "New Orleans Pelicans",
        "San Antonio Spurs",
    ],
}

TEAM_TO_DIVISION: dict[str, str] = {
    team: division
    for division, teams in NBA_DIVISIONS.items()
    for team in teams
}

AUDIENCE_LABELS: dict[str, str] = {
    "men": "Men",
    "women": "Women",
    "unisex": "Unisex",
    "youth": "Youth",
    "kids": "Kids",
}

EDITION_LABELS: dict[str, str] = {
    "icon-edition": "Icon Edition",
    "city-edition": "City Edition",
    "statement-edition": "Statement Edition",
    "association-edition": "Association Edition",
    "hardwood-classics": "Hardwood Classics",
    "classic-edition": "Classic Edition",
    "retro": "Retro",
    "jordan-edition": "Jordan Edition",
    "earned-edition": "Earned Edition",
    "fashion": "Fashion",
    "mashup": "Mashup",
}

CUT_LABELS: dict[str, str] = {
    "swingman": "Swingman",
    "fast-break": "Fast Break",
    "replica": "Replica",
    "standard": "Standard",
}

CUT_PROFILES: dict[str, dict[str, str]] = {
    "swingman": {
        "label": "Swingman",
        "fit": "Athletic tailored fit — true to size for a game-day look; size up for a relaxed or layered fit.",
        "craft": "Heat-applied twill name & numbers with double-knit breathable mesh.",
    },
    "fast-break": {
        "label": "Fast Break",
        "fit": "FanFit streamlined cut — lightweight drape designed for everyday wear.",
        "craft": "Lightweight breathable polyester with crisp sublimated/heat-sealed graphics.",
    },
    "replica": {
        "label": "Replica",
        "fit": "Classic relaxed fit — slightly roomier through the chest and shoulders.",
        "craft": "Durable fan-grade polyester with screen-printed team & player graphics.",
    },
    "standard": {
        "label": "Standard",
        "fit": "Standard basketball jersey fit — compare chest measurement with the size guide.",
        "craft": "Breathable basketball mesh construction.",
    },
}

COLOR_META: dict[str, tuple[str, str, str, bool]] = {
    # slug: (label, family, hex, is_dark)
    "white": ("White", "white", "#F8FAFC", False),
    "black": ("Black", "black", "#111827", True),
    "blue": ("Blue", "blue", "#1D4ED8", True),
    "navy": ("Navy", "blue", "#1E3A5F", True),
    "royal-blue": ("Royal Blue", "blue", "#2563EB", True),
    "red": ("Red", "red", "#DC2626", True),
    "wine": ("Wine", "red", "#7F1D1D", True),
    "purple": ("Purple", "purple", "#6D28D9", True),
    "yellow": ("Yellow / Gold", "yellow", "#EAB308", False),
    "green": ("Green", "green", "#15803D", True),
    "kelly-green": ("Kelly Green", "green", "#007A33", True),
    "gray": ("Gray", "gray", "#6B7280", True),
    "teal": ("Teal", "teal", "#0D9488", True),
    "orange": ("Orange", "orange", "#EA580C", False),
    "cream": ("Cream", "white", "#F5F0E1", False),
    "brown": ("Brown", "brown", "#78350F", True),
    "pink": ("Pink", "pink", "#EC4899", False),
}

COLOR_FAMILY_LABELS: dict[str, str] = {
    "white": "White & Cream",
    "black": "Black",
    "blue": "Blue & Navy",
    "red": "Red & Wine",
    "purple": "Purple",
    "green": "Green",
    "yellow": "Yellow & Gold",
    "gray": "Gray",
    "teal": "Teal",
    "orange": "Orange",
    "brown": "Brown",
    "pink": "Pink",
}

TITLE_COLOR_PATTERNS: list[tuple[re.Pattern[str], str]] = [
    (re.compile(r"\bkelly\s+green\b", re.I), "kelly-green"),
    (re.compile(r"\broyal\s+blue\b", re.I), "royal-blue"),
    (re.compile(r"\bnavy\b", re.I), "navy"),
    (re.compile(r"\bwine\b|\bmaroon\b|\bburgundy\b", re.I), "wine"),
    (re.compile(r"\bcream\b|\boff[- ]white\b", re.I), "cream"),
    (re.compile(r"\bteal\b|\bturquoise\b", re.I), "teal"),
    (re.compile(r"\bpurple\b", re.I), "purple"),
    (re.compile(r"\byellow\b|\bgold\b", re.I), "yellow"),
    (re.compile(r"\borange\b", re.I), "orange"),
    (re.compile(r"\bpink\b", re.I), "pink"),
    (re.compile(r"\bbrown\b", re.I), "brown"),
    (re.compile(r"\bgray\b|\bgrey\b|\bsilver\b", re.I), "gray"),
    (re.compile(r"\bgreen\b", re.I), "green"),
    (re.compile(r"\bblue\b", re.I), "blue"),
    (re.compile(r"\bred\b", re.I), "red"),
    (re.compile(r"\bblack\b", re.I), "black"),
    (re.compile(r"\bwhite\b", re.I), "white"),
]

PLAYER_ALIASES: dict[str, str] = {
    "sengun": "Alperen Sengun",
    "alperen sengun": "Alperen Sengun",
    "luka doncic": "Luka Doncic",
    "nikola jokic": "Nikola Jokic",
    "kristaps porzingis": "Kristaps Porzingis",
    "dennis schroder": "Dennis Schroder",
    "jonas valanciunas": "Jonas Valanciunas",
    "bogdan bogdanovic": "Bogdan Bogdanovic",
    "bojan bogdanovic": "Bojan Bogdanovic",
    "nikola vucevic": "Nikola Vucevic",
    "dario saric": "Dario Saric",
    "goran dragic": "Goran Dragic",
    "peja stojakovic": "Peja Stojakovic",
    "drazen petrovic": "Drazen Petrovic",
    "manu ginobili": "Manu Ginobili",
    "vlatko cancar": "Vlatko Cancar",
    "jusuf nurkic": "Jusuf Nurkic",
    "vasilije micic": "Vasilije Micic",
}

BANNED_TAGS = {"favjersey", "pro kit vault", "prokitvault", "fan replica"}


def slugify(text: str) -> str:
    norm = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode("ascii")
    slug = re.sub(r"[^a-z0-9]+", "-", norm.lower()).strip("-")
    return slug


def ascii_fold(text: str) -> str:
    return unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode("ascii").strip()


def normalize_audience(raw_audience: str | None, title: str) -> str:
    val = (raw_audience or "").strip().lower()
    if val in AUDIENCE_LABELS:
        # Correct early favjersey rows labeled Unisex when title explicitly says Men's/Women's/Youth
        if val == "unisex":
            if re.search(r"\bmen['’]?s\b", title, re.I):
                return "men"
            if re.search(r"\bwomen['’]?s\b", title, re.I):
                return "women"
            if re.search(r"\byouth\b", title, re.I):
                return "youth"
            if re.search(r"\bkids?['’]?s?\b|\binfant\b|\btoddler\b|\bpreschool\b", title, re.I):
                return "kids"
        return val
    if re.search(r"\bwomen['’]?s\b", title, re.I):
        return "women"
    if re.search(r"\byouth\b", title, re.I):
        return "youth"
    if re.search(r"\bkids?['’]?s?\b|\binfant\b|\btoddler\b|\bpreschool\b", title, re.I):
        return "kids"
    if re.search(r"\bmen['’]?s\b", title, re.I):
        return "men"
    return "unisex"


def normalize_edition(raw_edition: str | None, title: str) -> str | None:
    if raw_edition:
        slug = slugify(raw_edition)
        if slug in EDITION_LABELS:
            return slug
    # Try inferring from title if missing
    title_l = title.lower()
    for slug, label in EDITION_LABELS.items():
        if label.lower() in title_l:
            return slug
    return None


def normalize_cut(raw_cut: str | None, title: str) -> str:
    if raw_cut:
        slug = slugify(raw_cut)
        if slug in ("swingman", "fast-break", "replica"):
            return slug
    title_l = title.lower()
    if "swingman" in title_l:
        return "swingman"
    if "fast break" in title_l or "fast-break" in title_l:
        return "fast-break"
    if "replica" in title_l:
        return "replica"
    return "standard"


def classify_hsv(r: int, g: int, b: int) -> str:
    h, s, v = colorsys.rgb_to_hsv(r / 255.0, g / 255.0, b / 255.0)
    h_deg = h * 360.0
    if v < 0.22:
        return "black"
    if s < 0.14:
        if v >= 0.80:
            return "white"
        if v <= 0.34:
            return "black"
        return "gray"
    if s < 0.28 and v >= 0.78 and 25 <= h_deg <= 65:
        return "cream"
    if h_deg < 12 or h_deg >= 342:
        return "wine" if v < 0.50 else "red"
    if 12 <= h_deg < 38:
        return "brown" if (v < 0.55 and s < 0.75) else "orange"
    if 38 <= h_deg < 68:
        return "cream" if (s < 0.35 and v > 0.75) else "yellow"
    if 68 <= h_deg < 162:
        return "kelly-green" if (h_deg >= 140 and s >= 0.30) else "green"
    if 162 <= h_deg < 195:
        return "teal"
    if 195 <= h_deg < 252:
        if v < 0.42:
            return "navy"
        if h_deg >= 215 and s >= 0.55 and v >= 0.48:
            return "royal-blue"
        return "blue"
    if 252 <= h_deg < 305:
        return "purple"
    if 305 <= h_deg < 342:
        return "wine" if v < 0.52 else "pink"
    return "gray"


def detect_image_color(image_path: Path) -> str:
    with Image.open(image_path) as im:
        im_rgb = im.convert("RGB").resize((120, 120))
        px = im_rgb.load()
        bg_samples = []
        for cx, cy in [(2, 2), (117, 2), (2, 117), (117, 117)]:
            for dx in range(-2, 3):
                for dy in range(-2, 3):
                    bg_samples.append(px[cx + dx, cy + dy])
        bg_quant = Counter((r // 16 * 16, g // 16 * 16, b // 16 * 16) for r, g, b in bg_samples)
        bg_r, bg_g, bg_b = bg_quant.most_common(1)[0][0]

        fg_pixels = []
        all_torso = []
        for y in range(28, 94):
            for x in range(30, 90):
                r, g, b = px[x, y]
                all_torso.append((r, g, b))
                if abs(r - bg_r) + abs(g - bg_g) + abs(b - bg_b) > 45:
                    fg_pixels.append((r, g, b))
        samples = fg_pixels if len(fg_pixels) >= len(all_torso) * 0.18 else all_torso
        votes = Counter(classify_hsv(r, g, b) for r, g, b in samples)
        return votes.most_common(1)[0][0]


def normalize_color(
    raw_color: str | None, title: str, primary_image_path: Path | None = None
) -> tuple[str | None, str | None, str | None, bool, str]:
    if raw_color:
        slug = slugify(raw_color)
        if slug in COLOR_META:
            label, family, hex_code, is_dark = COLOR_META[slug]
            return slug, family, hex_code, is_dark, "attribute"
    for pattern, slug in TITLE_COLOR_PATTERNS:
        if pattern.search(title):
            label, family, hex_code, is_dark = COLOR_META[slug]
            return slug, family, hex_code, is_dark, "title"
    if primary_image_path and primary_image_path.is_file():
        slug = detect_image_color(primary_image_path)
        label, family, hex_code, is_dark = COLOR_META[slug]
        return slug, family, hex_code, is_dark, "image"
    return None, None, None, True, "none"


def normalize_player(raw_player: str | None, is_custom: bool) -> str | None:
    if is_custom:
        return None
    if not raw_player:
        return None
    cleaned = re.sub(r"\s+", " ", raw_player).strip()
    if not cleaned or cleaned.lower() == "custom":
        return None
    folded = ascii_fold(cleaned).lower()
    if folded in PLAYER_ALIASES:
        return PLAYER_ALIASES[folded]
    return cleaned


def normalize_season(raw_season: str | None) -> str:
    if not raw_season:
        return "Current"
    s = raw_season.strip()
    if s.lower() == "current":
        return "Current"
    if s == "2026":
        return "2026-27"
    return s


def compute_compare_at(price: float) -> float:
    # Target ~1.45x markup rounded to .99, always strictly above price
    target = math.ceil(price * 1.45) - 0.01
    if target <= price + 5:
        target = math.ceil(price + 15) - 0.01
    return round(target, 2)


def get_price_tier(price: float) -> tuple[str, str]:
    if price < 35:
        return "under-35", "Under $35"
    if price < 55:
        return "35-55", "$35 – $55"
    if price < 75:
        return "55-75", "$55 – $75"
    return "75-plus", "$75+"


def clean_description_html(desc_html: str | None) -> str:
    if not desc_html:
        return ""
    # Replace upstream pkv- class prefix with neutral jersey- prefix
    return re.sub(r"\bpkv-", "jersey-", desc_html)


def build_short_description(
    existing: str | None,
    team: str,
    player: str | None,
    edition_label: str | None,
    cut_label: str,
    sizes: list[str],
    is_custom: bool,
) -> str:
    if existing and existing.strip():
        return existing.strip()
    size_span = f"{sizes[0]}–{sizes[-1]}" if len(sizes) >= 2 else (sizes[0] if sizes else "S–2XL")
    if is_custom:
        line1 = f"1. Personalize your {team} jersey with your own custom name and number."
    elif player:
        line1 = f"1. Rep {player} and the {team} in {edition_label or 'classic team'} style."
    else:
        line1 = f"1. Rep the {team} in {edition_label or 'classic team'} basketball style."
    line2 = "2. Breathable athletic mesh fabric keeps you comfortable on game day or everyday wear."
    line3 = f"3. {cut_label} basketball cut with crisp team and player detailing."
    line4 = f"4. Available in sizes {size_span} for a reliable fit."
    return "\n".join([line1, line2, line3, line4])


def build_categories_tree() -> list[dict[str, Any]]:
    categories: list[dict[str, Any]] = []
    div_pos = 0
    for division, teams in NBA_DIVISIONS.items():
        div_slug = slugify(division)
        categories.append(
            {
                "id": div_slug,
                "slug": div_slug,
                "name": division,
                "parent_id": None,
                "path": division,
                "level": 0,
                "position": div_pos,
                "type": "division",
                "product_count": 0,
                "image": None,
                "description": None,
            }
        )
        for team_pos, team in enumerate(teams):
            team_slug = slugify(team)
            categories.append(
                {
                    "id": team_slug,
                    "slug": team_slug,
                    "name": team,
                    "parent_id": div_slug,
                    "path": f"{division} > {team}",
                    "level": 1,
                    "position": team_pos,
                    "type": "team",
                    "product_count": 0,
                    "image": None,
                    "description": None,
                }
            )
        div_pos += 1

    categories.append(
        {
            "id": "nba-hub-related",
            "slug": "nba-hub-related",
            "name": "NBA Hub & Related",
            "parent_id": None,
            "path": "NBA Hub & Related",
            "level": 0,
            "position": div_pos,
            "type": "hub",
            "product_count": 0,
            "image": None,
            "description": None,
        }
    )
    categories.append(
        {
            "id": "custom-jerseys",
            "slug": "custom-jerseys",
            "name": "Custom Jerseys",
            "parent_id": "nba-hub-related",
            "path": "NBA Hub & Related > Custom Jerseys",
            "level": 1,
            "position": 0,
            "type": "collection",
            "product_count": 0,
            "image": None,
            "description": "Personalize your NBA jersey with your own name and number.",
        }
    )
    return categories


def season_sort_key(season: str) -> tuple[int, int, str]:
    if season == "Current":
        return (0, 0, "")
    m = re.match(r"^(\d{4})", season)
    if m:
        return (1, -int(m.group(1)), season)
    return (2, 0, season)


def run_cleaning(source_path: Path, output_dir: Path) -> dict[str, Any]:
    raw = json.loads(source_path.read_text(encoding="utf-8"))
    raw_products: list[dict[str, Any]] = raw["products"]

    stats = Counter()
    stats["raw_total"] = len(raw_products)

    cleaned_products: list[dict[str, Any]] = []
    seen_skus: set[str] = set()
    seen_variant_skus: set[str] = set()
    cat_counts: Counter[str] = Counter()

    for p in raw_products:
        if p.get("status") != "active" or p.get("image_count", 0) == 0:
            stats["dropped_draft_or_no_image"] += 1
            continue
        if p.get("product_type") != "Jersey":
            stats[f"dropped_non_jersey_{p.get('product_type')}"] += 1
            continue

        attrs = p["attributes"]
        team = attrs["team"]
        if team not in TEAM_TO_DIVISION:
            raise ValueError(f"Unknown NBA team: {team}")
        division = TEAM_TO_DIVISION[team]
        team_slug = slugify(team)
        div_slug = slugify(division)

        is_custom = bool(attrs.get("is_custom"))
        audience_slug = normalize_audience(attrs.get("audience"), p["title"])
        audience_label = AUDIENCE_LABELS[audience_slug]

        edition_slug = normalize_edition(attrs.get("edition"), p["title"])
        edition_label = EDITION_LABELS[edition_slug] if edition_slug else None

        raw_cut = attrs.get("cut")
        cut_slug = normalize_cut(raw_cut, p["title"])
        if not raw_cut and cut_slug != "standard":
            stats["inferred_cut_from_title"] += 1
        cut_label = CUT_LABELS[cut_slug]

        raw_color = attrs.get("color")
        images = sorted(p["images"], key=lambda im: im["position"])
        primary_image_path = source_path.parent / images[0]["url"]
        color_slug, color_family, color_hex, color_is_dark, color_source = normalize_color(
            raw_color, p["title"], primary_image_path
        )
        if color_source == "title":
            stats["inferred_color_from_title"] += 1
        elif color_source == "image":
            stats["inferred_color_from_image"] += 1
        color_label = COLOR_META[color_slug][0] if color_slug else None
        color_family_label = COLOR_FAMILY_LABELS[color_family] if color_family else None

        player_label = normalize_player(attrs.get("player"), is_custom)
        player_slug = slugify(player_label) if player_label else None

        season = normalize_season(attrs.get("season"))
        material = attrs.get("material")

        # Price & variants normalization
        price_obj = p["price"]
        base_price = float(price_obj["min"])
        base_compare = (
            float(price_obj["compare_at_min"])
            if price_obj.get("compare_at_min") is not None
            else None
        )
        if base_compare is None or base_compare <= base_price:
            base_compare = compute_compare_at(base_price)
            stats["filled_missing_compare_at"] += 1

        raw_variants = p.get("variants") or []
        variants: list[dict[str, Any]] = []
        if not raw_variants:
            stats["backfilled_zero_variant_products"] += 1
            sizes_for_backfill = DEFAULT_ADULT_SIZES
            for sz in sizes_for_backfill:
                v_sku = f"{p['sku']}-{sz}"
                variants.append(
                    {
                        "id": v_sku,
                        "sku": v_sku,
                        "size": sz,
                        "price": round(base_price, 2),
                        "compare_at_price": round(base_compare, 2),
                        "currency": "USD",
                        "available": True,
                        "manage_stock": False,
                        "stock_status": "instock",
                    }
                )
        else:
            for v in raw_variants:
                sz = (v.get("options") or [""])[0]
                v_price = round(float(v["price"]), 2)
                v_cmp_raw = v.get("compare_at_price")
                v_cmp = (
                    round(float(v_cmp_raw), 2)
                    if v_cmp_raw is not None and float(v_cmp_raw) > v_price
                    else compute_compare_at(v_price)
                )
                variants.append(
                    {
                        "id": v["id"],
                        "sku": v["sku"],
                        "size": sz,
                        "price": v_price,
                        "compare_at_price": v_cmp,
                        "currency": "USD",
                        "available": bool(v.get("available", True)),
                        "manage_stock": False,
                        "stock_status": "instock" if v.get("available", True) else "outofstock",
                    }
                )

        # Sort variants by canonical size order
        variants.sort(key=lambda x: (SIZE_RANK.get(x["size"], 999), x["size"]))
        sizes = [v["size"] for v in variants]

        # Track SKU uniqueness
        assert p["sku"] not in seen_skus, f"Duplicate SKU: {p['sku']}"
        seen_skus.add(p["sku"])
        for v in variants:
            assert v["sku"] not in seen_variant_skus, f"Duplicate variant SKU: {v['sku']}"
            seen_variant_skus.add(v["sku"])

        price_min = min(v["price"] for v in variants)
        price_max = max(v["price"] for v in variants)
        cmp_min = min(v["compare_at_price"] for v in variants)
        cmp_max = max(v["compare_at_price"] for v in variants)
        discount_pct = int(round((1 - price_min / cmp_min) * 100)) if cmp_min > price_min else 0
        price_tier_slug, price_tier_label = get_price_tier(price_min)

        # Categories (Division -> Team, plus Custom Jerseys hub for custom items)
        category_ids = [div_slug, team_slug]
        primary_category_id = team_slug
        if is_custom:
            category_ids.extend(["nba-hub-related", "custom-jerseys"])
            primary_category_id = "custom-jerseys"
        for cid in category_ids:
            cat_counts[cid] += 1

        # Card media (Front + Hover Back image)
        primary_image = images[0]["url"]
        hover_image = images[1]["url"] if len(images) >= 2 else None
        if hover_image:
            stats["has_hover_back_image"] += 1

        # Clean tags (drop upstream brand tokens, deduplicate case-insensitively)
        clean_tags: list[str] = []
        seen_tag_l: set[str] = set()
        for t in p.get("tags") or []:
            tl = t.strip().lower()
            if not tl or tl in BANNED_TAGS or tl in seen_tag_l:
                if tl in BANNED_TAGS:
                    stats["stripped_banned_tags"] += 1
                continue
            seen_tag_l.add(tl)
            clean_tags.append(t.strip())

        # Short description & HTML hygiene
        had_short = bool(p.get("short_description") and p["short_description"].strip())
        short_desc = build_short_description(
            p.get("short_description"),
            team,
            player_label,
            edition_label,
            cut_label,
            sizes,
            is_custom,
        )
        if not had_short:
            stats["backfilled_short_description"] += 1

        # Style group key for Plan A Swatches (same team + player/custom + audience + cut)
        subject_key = "custom" if is_custom else (player_slug or "team")
        style_group_key = f"{team_slug}__{subject_key}__{audience_slug}__{cut_slug}"

        # Personalization config (Plan A visual customizer)
        personalization = {
            "enabled": is_custom,
            "preview_ink_color": "#FFFFFF" if color_is_dark else "#111827",
            "fields": (
                [
                    {
                        "key": "custom_name",
                        "label": "Name on Back",
                        "placeholder": "e.g. JORDAN",
                        "max_length": 12,
                        "uppercase": True,
                        "required": True,
                        "pattern": "^[A-Z0-9 .'-]{1,12}$",
                    },
                    {
                        "key": "custom_number",
                        "label": "Jersey Number",
                        "placeholder": "e.g. 23",
                        "max_length": 2,
                        "required": True,
                        "pattern": "^[0-9]{1,2}$",
                    },
                ]
                if is_custom
                else []
            ),
        }

        cleaned_products.append(
            {
                "id": p["id"],
                "slug": p["slug"],
                "sku": p["sku"],
                "title": p["title"].strip(),
                "product_type": "Jersey",
                "status": "publish",
                "short_description": short_desc,
                "description_html": clean_description_html(p.get("description_html")),
                "description_text": (p.get("description_text") or "").strip(),
                "category_ids": category_ids,
                "primary_category_id": primary_category_id,
                "division": {"slug": div_slug, "label": division},
                "team": {"slug": team_slug, "label": team},
                "filters": {
                    "player": {"slug": player_slug, "label": player_label} if player_slug else None,
                    "audience": {"slug": audience_slug, "label": audience_label},
                    "edition": {"slug": edition_slug, "label": edition_label} if edition_slug else None,
                    "cut": {"slug": cut_slug, "label": cut_label},
                    "color": (
                        {
                            "slug": color_slug,
                            "label": color_label,
                            "hex": color_hex,
                            "source": color_source,
                        }
                        if color_slug
                        else None
                    ),
                    "color_family": (
                        {"slug": color_family, "label": color_family_label}
                        if color_family
                        else None
                    ),
                    "season": season,
                    "sizes": sizes,
                    "price_tier": {"slug": price_tier_slug, "label": price_tier_label},
                    "is_custom": is_custom,
                    "material": material,
                },
                "price": {
                    "currency": "USD",
                    "min": price_min,
                    "max": price_max,
                    "compare_at_min": cmp_min,
                    "compare_at_max": cmp_max,
                    "discount_pct": discount_pct,
                },
                "inventory": {
                    "available": True,
                    "manage_stock": False,
                    "stock_status": "instock",
                },
                "options": [{"name": "Size", "values": sizes}],
                "variant_count": len(variants),
                "variants": variants,
                "card_media": {
                    "primary_image": primary_image,
                    "hover_image": hover_image,
                },
                "image_count": len(images),
                "images": [
                    {
                        "position": idx + 1,
                        "url": im["url"],
                        "alt": im.get("alt") or p["title"].strip(),
                        "width": im.get("width"),
                        "height": im.get("height"),
                        "bytes": im.get("bytes"),
                        "md5": im.get("md5"),
                    }
                    for idx, im in enumerate(images)
                ],
                "style_group": {
                    "key": style_group_key,
                    "siblings": [],  # populated in second pass
                },
                "personalization": personalization,
                "sizing_guide": {
                    "audience_guide_id": audience_slug,
                    "cut_profile": CUT_PROFILES[cut_slug],
                },
                "tags": clean_tags,
                "source": {
                    "site": p.get("source_site"),
                    "id": p.get("source_id"),
                    "url": p.get("source_url"),
                    "title": p.get("source_title"),
                    "scraped_at": p.get("scraped_at"),
                },
            }
        )

    # Second pass: populate style_group.siblings for Plan A swatch switching
    by_group: dict[str, list[dict[str, Any]]] = defaultdict(list)
    for prod in cleaned_products:
        by_group[prod["style_group"]["key"]].append(prod)

    multi_groups = 0
    items_with_swatches = 0
    for group_key, members in by_group.items():
        if len(members) <= 1:
            continue
        multi_groups += 1
        items_with_swatches += len(members)
        swatch_entries = [
            {
                "id": m["id"],
                "sku": m["sku"],
                "color": m["filters"]["color"],
                "edition": m["filters"]["edition"],
                "season": m["filters"]["season"],
                "price": m["price"]["min"],
                "primary_image": m["card_media"]["primary_image"],
            }
            for m in members
        ]
        for m in members:
            m["style_group"]["siblings"] = [s for s in swatch_entries if s["id"] != m["id"]]

    # Build category tree with accurate counts
    categories = build_categories_tree()
    for c in categories:
        c["product_count"] = cat_counts.get(c["id"], 0)

    # Compute facet summaries
    player_counter = Counter(
        (p["filters"]["player"]["slug"], p["filters"]["player"]["label"])
        for p in cleaned_products
        if p["filters"]["player"]
    )
    audience_counter = Counter(
        (p["filters"]["audience"]["slug"], p["filters"]["audience"]["label"])
        for p in cleaned_products
    )
    edition_counter = Counter(
        (p["filters"]["edition"]["slug"], p["filters"]["edition"]["label"])
        for p in cleaned_products
        if p["filters"]["edition"]
    )
    cut_counter = Counter(
        (p["filters"]["cut"]["slug"], p["filters"]["cut"]["label"])
        for p in cleaned_products
    )
    color_family_counter = Counter(
        (p["filters"]["color_family"]["slug"], p["filters"]["color_family"]["label"])
        for p in cleaned_products
        if p["filters"]["color_family"]
    )
    color_counter = Counter(
        (
            p["filters"]["color"]["slug"],
            p["filters"]["color"]["label"],
            p["filters"]["color"]["hex"],
        )
        for p in cleaned_products
        if p["filters"]["color"]
    )
    season_counter = Counter(p["filters"]["season"] for p in cleaned_products)
    price_tier_counter = Counter(
        (p["filters"]["price_tier"]["slug"], p["filters"]["price_tier"]["label"])
        for p in cleaned_products
    )
    size_counter = Counter(sz for p in cleaned_products for sz in p["filters"]["sizes"])

    facets = {
        "players_top_50": [
            {"slug": slug, "label": label, "count": cnt}
            for (slug, label), cnt in player_counter.most_common(50)
        ],
        "players_total_unique": len(player_counter),
        "audiences": [
            {"slug": slug, "label": label, "count": cnt}
            for (slug, label), cnt in audience_counter.most_common()
        ],
        "editions": [
            {"slug": slug, "label": label, "count": cnt}
            for (slug, label), cnt in edition_counter.most_common()
        ],
        "cuts": [
            {"slug": slug, "label": label, "count": cnt}
            for (slug, label), cnt in cut_counter.most_common()
        ],
        "color_families": [
            {"slug": slug, "label": label, "count": cnt}
            for (slug, label), cnt in color_family_counter.most_common()
        ],
        "colors": [
            {"slug": slug, "label": label, "hex": hx, "count": cnt}
            for (slug, label, hx), cnt in color_counter.most_common()
        ],
        "seasons": [
            {"season": s, "count": season_counter[s]}
            for s in sorted(season_counter.keys(), key=season_sort_key)
        ],
        "sizes": [
            {"size": sz, "count": size_counter[sz]}
            for sz in SIZE_ORDER
            if size_counter[sz] > 0
        ],
        "price_tiers": [
            {"slug": slug, "label": label, "count": price_tier_counter[(slug, label)]}
            for slug, label in [
                ("under-35", "Under $35"),
                ("35-55", "$35 – $55"),
                ("55-75", "$55 – $75"),
                ("75-plus", "$75+"),
            ]
        ],
    }

    now_iso = datetime.now(timezone.utc).isoformat(timespec="seconds")
    meta = {
        "schema": "nba-plan-a-v1",
        "generated_at": now_iso,
        "source_catalog": str(source_path),
        "currency": "USD",
        "counts": {
            "raw_products": stats["raw_total"],
            "clean_products": len(cleaned_products),
            "categories": len(categories),
            "variants": sum(p["variant_count"] for p in cleaned_products),
            "images": sum(p["image_count"] for p in cleaned_products),
            "custom_jerseys": sum(1 for p in cleaned_products if p["filters"]["is_custom"]),
            "has_hover_back_image": stats["has_hover_back_image"],
            "style_groups_multi": multi_groups,
            "products_with_swatches": items_with_swatches,
        },
        "cleaning_stats": dict(sorted(stats.items())),
    }

    output_dir.mkdir(parents=True, exist_ok=True)
    catalog_out = output_dir / "catalog.json"
    facets_out = output_dir / "facets-summary.json"
    report_out = output_dir / "cleaning-report.md"

    catalog_out.write_text(
        json.dumps(
            {"meta": meta, "categories": categories, "products": cleaned_products},
            ensure_ascii=False,
            indent=2,
        ),
        encoding="utf-8",
    )
    facets_out.write_text(
        json.dumps({"meta": meta, "categories": categories, "facets": facets}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )

    # Write Markdown QA report
    null_color = sum(1 for p in cleaned_products if p["filters"]["color"] is None)
    null_edition = sum(1 for p in cleaned_products if p["filters"]["edition"] is None)
    null_player_non_custom = sum(
        1
        for p in cleaned_products
        if not p["filters"]["is_custom"] and p["filters"]["player"] is None
    )
    report_lines = [
        "# NBA 球衣数据清洗报告（方案 A）",
        "",
        f"- 生成时间：`{now_iso}`",
        f"- 原始输入：`{source_path}`（{stats['raw_total']} 件）",
        f"- 清洗输出：`{catalog_out}`（**{len(cleaned_products)}** 件纯 NBA 球衣）",
        "",
        "## 1. 过滤与修复统计",
        "",
        "| 项目 | 数量 | 说明 |",
        "| --- | ---: | --- |",
        f"| 原始商品总数 | {stats['raw_total']} | 含 Shorts、T-Shirt 与无图草稿 |",
        f"| 剔除无图草稿 | {stats['dropped_draft_or_no_image']} | `status != active` 或 `image_count == 0` |",
        f"| 剔除非球衣（Shorts） | {stats['dropped_non_jersey_Shorts']} | 对标纯 NBA 球衣站 |",
        f"| 剔除非球衣（T-Shirt） | {stats['dropped_non_jersey_T-Shirt']} | 对标纯 NBA 球衣站 |",
        f"| **保留有效球衣** | **{len(cleaned_products)}** | 100% 有图、有变体、有售价与划线价 |",
        f"| 补齐 0 变体商品 | {stats['backfilled_zero_variant_products']} | 补齐 `S–2XL` 标准尺码变体与唯一 SKU |",
        f"| 补齐缺失短描述 | {stats['backfilled_short_description']} | 按统一 4 点结构生成 |",
        f"| 补齐缺失划线价 | {stats['filled_missing_compare_at']} | 按 ~1.45× 规则补齐 `.99` 划线价 |",
        f"| 从标题补全颜色 | {stats['inferred_color_from_title']} | 规则匹配标题颜色词 |",
        f"| 从主图抽样补全颜色 | {stats['inferred_color_from_image']} | HSV 躯干前景主色识别（剩余无色：{null_color} 件） |",
        f"| 从标题补全版型 | {stats['inferred_cut_from_title']} | 未标注版型归入 `Standard` |",
        f"| 清理源站违规标签 | {stats['stripped_banned_tags']} | 移除 `FavJersey` 等源站词 |",
        "",
        "## 2. 方案 A 差异化能力就绪度",
        "",
        "| 差异化模块 | 覆盖量 | 占比 |",
        "| --- | ---: | ---: |",
        f"| Hover 背面翻转图（≥2 张图） | {stats['has_hover_back_image']} / {len(cleaned_products)} | {stats['has_hover_back_image']/len(cleaned_products)*100:.1f}% |",
        f"| 同款配色/版本聚合（Swatches） | {items_with_swatches} 件（{multi_groups} 组） | {items_with_swatches/len(cleaned_products)*100:.1f}% |",
        f"| 可视化定制球衣（Name + Number） | {meta['counts']['custom_jerseys']} 件 | {meta['counts']['custom_jerseys']/len(cleaned_products)*100:.1f}% |",
        f"| 球星筛选覆盖（非定制且有球员名） | {len(cleaned_products) - meta['counts']['custom_jerseys'] - null_player_non_custom} 件（{len(player_counter)} 位球星） | {(len(cleaned_products) - meta['counts']['custom_jerseys'] - null_player_non_custom)/len(cleaned_products)*100:.1f}% |",
        f"| 颜色筛选覆盖（含 Hex 色值） | {len(cleaned_products) - null_color} 件 | {(len(cleaned_products) - null_color)/len(cleaned_products)*100:.1f}% |",
        f"| 版型筛选覆盖（含版型对比说明） | {len(cleaned_products)} 件 | 100.0% |",
        f"| 版本（Edition）筛选覆盖 | {len(cleaned_products) - null_edition} 件 | {(len(cleaned_products) - null_edition)/len(cleaned_products)*100:.1f}% |",
        "",
        "## 3. 核心筛选维度分布",
        "",
        "### 版型（Cut）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in facets["cuts"]],
        "",
        "### 人群（Audience）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in facets["audiences"]],
        "",
        "### 价格带（Price Tier）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in facets["price_tiers"]],
        "",
        "### 色系（Color Family）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in facets["color_families"]],
        "",
        "### Top 15 热门球星（Player）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in facets["players_top_50"][:15]],
        "",
    ]
    report_out.write_text("\n".join(report_lines), encoding="utf-8")

    return meta


def main() -> None:
    parser = argparse.ArgumentParser(description="Clean NBA catalog for Plan A storefront.")
    parser.add_argument("--source", type=Path, default=DEFAULT_SOURCE)
    parser.add_argument("--output-dir", type=Path, default=DEFAULT_OUTPUT_DIR)
    args = parser.parse_args()
    meta = run_cleaning(args.source, args.output_dir)
    print(json.dumps(meta, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()

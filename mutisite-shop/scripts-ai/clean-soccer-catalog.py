#!/usr/bin/env python3
"""Clean, normalize, and segment the soccer product catalog for WooCommerce.

Reads `/Users/dodo/Project/product-catalog/soccer-product/catalog.processed.json`,
applies three strict exclusion rules (non-soccer sports, non-apparel/novelty items,
and second-hand condition-graded vintage orphans), normalizes all teams, leagues,
categories, product types, audiences, editions, cuts, sleeves, seasons, colors,
sizes, duplicate titles, and oversized player-dropdown variant matrices, then writes:

  1. `catalog-full.json`      — Complete cleaned soccer catalog (backup/all valid SKUs)
  2. `catalog-launch.json`    — Core launch catalog (2,500–3,500 SKUs: 2026 World Cup +
                                25/26 & 26/27 popular clubs)
  3. `facets-full.json`       — Facet & category summaries for full catalog
  4. `facets-launch.json`     — Facet & category summaries for launch catalog
  5. `excluded-products.json` — Full audit log of every excluded product with reason
  6. `cleaning-report.md`     — Chinese QA & merchandising summary report
"""

from __future__ import annotations

import argparse
from collections import Counter, defaultdict
from datetime import datetime, timezone
import hashlib
import json
from pathlib import Path
import re
import unicodedata
from typing import Any


DEFAULT_SOURCE = Path("/Users/dodo/Project/product-catalog/soccer-product/catalog.processed.json")
DEFAULT_OUTPUT_DIR = Path("/Users/dodo/Project/mutisite-shop/data/soccer-clean")

# ---------------------------------------------------------------------------
# Team alias normalization & league / national team classification
# ---------------------------------------------------------------------------

TEAM_ALIASES: dict[str, str] = {
    "PSG": "Paris Saint-Germain",
    "Paris": "Paris Saint-Germain",
    "Bayern München": "Bayern Munich",
    "Tottenham": "Tottenham Hotspur",
    "Inter": "Inter Milan",
    "Milan": "AC Milan",
    "Inter Miami": "Inter Miami CF",
    "Miami": "Inter Miami CF",
    "Olympique de Marseille": "Marseille",
    "Holland": "Netherlands",
    "Man City": "Manchester City",
    "Man Utd": "Manchester United",
    "Dortmund": "Borussia Dortmund",
    "Atlético Madrid": "Atletico Madrid",
    "Atlético de Madrid": "Atletico Madrid",
    "FC Barcelona": "Barcelona",
    "Club América": "Club America",
    "France National Team": "France",
    "Wales National Team": "Wales",
    "United States": "USA",
    "West Germany": "Germany",
    "F.C. Copenhagen": "FC Copenhagen",
    "F.C. Twente": "FC Twente",
    "Hearts FC": "Hearts",
    "Wrexham": "Wrexham AFC",
    "Valencia CF": "Valencia",
    "Málaga CF": "Malaga",
    "Málaga": "Malaga",
    "Girona FC": "Girona",
    "Celta de Vigo": "Celta Vigo",
    "Monaco": "AS Monaco",
    "St. Pauli": "FC St. Pauli",
    "1. FC Kaiserslautern": "Kaiserslautern",
    "Red Bull Salzburg": "RB Salzburg",
    "Pumas": "Pumas UNAM",
    "Fenerbahce": "Fenerbahce",
    "Fenerbahçe": "Fenerbahce",
    "Stade Rennais": "Stade Rennais",
    "Rangers FC": "Rangers",
    "C.F. Pachuca": "Pachuca",
    "Club León": "Club Leon",
    "Club Atlas": "Atlas",
    "São Paulo FC": "Sao Paulo FC",
    "Saint-Étienne": "Saint-Etienne",
    "FK Bodø/Glimt": "FK Bodo/Glimt",
    "Brøndby IF": "Brondby IF",
    "Stabæk": "Stabaek",
    "Strømsgodset": "Stromsgodset",
    "Grêmio": "Gremio",
    "TSV 1860 München": "TSV 1860 Munich",
    "Borussia Mönchengladbach": "Borussia Monchengladbach",
}

NATIONAL_TEAMS: set[str] = {
    "England", "Spain", "France", "Brazil", "Germany", "Argentina", "Portugal",
    "Italy", "Mexico", "Belgium", "Japan", "Denmark", "Scotland", "Netherlands",
    "Croatia", "Algeria", "Morocco", "Senegal", "Nigeria", "Egypt", "Colombia",
    "Jamaica", "Ivory Coast", "Norway", "USA", "Tunisia", "Sweden", "Hungary",
    "Switzerland", "Saudi Arabia", "South Korea", "Canada", "Turkey", "DR Congo",
    "Uruguay", "Ghana", "Chile", "Peru", "Venezuela", "Romania", "Cameroon",
    "South Africa", "Poland", "Greece", "Qatar", "Costa Rica", "Ireland", "Haiti",
    "Australia", "Austria", "Wales", "Palestine", "Albania", "Mali", "Ukraine",
    "Greenland", "Bosnia and Herzegovina", "Northern Ireland", "Burkina Faso",
    "Catalonia",
}

# Featured World Cup 2026 / National Team child categories (dedicated subcategories)
FEATURED_NATIONAL_TEAMS: list[str] = [
    "England", "Spain", "France", "Brazil", "Germany", "Argentina", "Portugal",
    "Italy", "Mexico", "Belgium", "Japan", "Denmark", "Scotland", "Netherlands",
    "Croatia", "Algeria", "Morocco", "Senegal", "Nigeria", "Egypt", "Colombia",
    "USA", "Canada", "Uruguay", "South Korea", "Switzerland",
]

# Club -> League mapping
CLUB_LEAGUE_MAP: dict[str, str] = {
    # Premier League & English Clubs
    "Manchester United": "premier-league",
    "Manchester City": "premier-league",
    "Liverpool": "premier-league",
    "Arsenal": "premier-league",
    "Tottenham Hotspur": "premier-league",
    "Chelsea": "premier-league",
    "Newcastle United": "premier-league",
    "Aston Villa": "premier-league",
    "West Ham United": "premier-league",
    "Everton": "premier-league",
    "Sunderland": "premier-league",
    "Brentford": "premier-league",
    "Birmingham City": "premier-league",
    "Wrexham AFC": "premier-league",
    "Sheffield United": "premier-league",
    "Crystal Palace": "premier-league",
    "Stoke City": "premier-league",
    "Queens Park Rangers": "premier-league",
    "Norwich City": "premier-league",
    "Bolton Wanderers": "premier-league",
    "Burnley": "premier-league",
    "Bournemouth": "premier-league",
    "Leeds United": "premier-league",
    # La Liga & Spanish Clubs
    "Real Madrid": "la-liga",
    "Barcelona": "la-liga",
    "Atletico Madrid": "la-liga",
    "Athletic Bilbao": "la-liga",
    "Girona": "la-liga",
    "Real Betis": "la-liga",
    "Celta Vigo": "la-liga",
    "Valencia": "la-liga",
    "Real Sociedad": "la-liga",
    "Eibar": "la-liga",
    "Villarreal": "la-liga",
    "Malaga": "la-liga",
    "Levante UD": "la-liga",
    "Getafe": "la-liga",
    # Serie A & Italian Clubs
    "AC Milan": "serie-a",
    "Inter Milan": "serie-a",
    "Juventus": "serie-a",
    "Lazio": "serie-a",
    "Atalanta": "serie-a",
    "Napoli": "serie-a",
    "Palermo": "serie-a",
    "Genoa": "serie-a",
    "Bologna": "serie-a",
    "Fiorentina": "serie-a",
    "AS Roma": "serie-a",
    "Udinese": "serie-a",
    "Parma Calcio": "serie-a",
    "Torino": "serie-a",
    "Sampdoria": "serie-a",
    # Bundesliga & German Clubs
    "Borussia Dortmund": "bundesliga",
    "Bayern Munich": "bundesliga",
    "Bayer Leverkusen": "bundesliga",
    "RB Leipzig": "bundesliga",
    "Eintracht Frankfurt": "bundesliga",
    "FC St. Pauli": "bundesliga",
    "FC Augsburg": "bundesliga",
    "Union Berlin": "bundesliga",
    "Borussia Monchengladbach": "bundesliga",
    "Werder Bremen": "bundesliga",
    "VfL Bochum": "bundesliga",
    "Kaiserslautern": "bundesliga",
    "Hannover 96": "bundesliga",
    "FC Cologne": "bundesliga",
    "Holstein Kiel": "bundesliga",
    "1. FC Magdeburg": "bundesliga",
    "Hertha Berlin": "bundesliga",
    "TSV 1860 Munich": "bundesliga",
    "Arminia Bielefeld": "bundesliga",
    # Ligue 1 & French Clubs
    "Paris Saint-Germain": "ligue-1",
    "Marseille": "ligue-1",
    "Lyon": "ligue-1",
    "Stade Rennais": "ligue-1",
    "RC Lens": "ligue-1",
    "AS Monaco": "ligue-1",
    "Lille": "ligue-1",
    "Saint-Etienne": "ligue-1",
    "FC Nantes": "ligue-1",
    "Red Star F.C.": "ligue-1",
    "FC Metz": "ligue-1",
    # MLS & Americas
    "Inter Miami CF": "mls-and-americas",
    "LAFC": "mls-and-americas",
    "LA Galaxy": "mls-and-americas",
    "Club America": "mls-and-americas",
    "Tigres UANL": "mls-and-americas",
    "CF Monterrey": "mls-and-americas",
    "Chivas": "mls-and-americas",
    "Pumas UNAM": "mls-and-americas",
    "Santos Laguna": "mls-and-americas",
    "Pachuca": "mls-and-americas",
    "Club Leon": "mls-and-americas",
    "Atlas": "mls-and-americas",
    "River Plate": "mls-and-americas",
    "Boca Juniors": "mls-and-americas",
    "Sao Paulo FC": "mls-and-americas",
    "Palmeiras": "mls-and-americas",
    "Corinthians": "mls-and-americas",
    "Flamengo": "mls-and-americas",
    "Gremio": "mls-and-americas",
    # Other European & Rest of World Clubs
    "Celtic": "other-clubs",
    "Hearts": "other-clubs",
    "Rangers": "other-clubs",
    "SK Brann": "other-clubs",
    "FK Bodo/Glimt": "other-clubs",
    "Stabaek": "other-clubs",
    "Stromsgodset": "other-clubs",
    "FC Oslo": "other-clubs",
    "Galatasaray": "other-clubs",
    "Fenerbahce": "other-clubs",
    "Ajax": "other-clubs",
    "Feyenoord": "other-clubs",
    "FC Utrecht": "other-clubs",
    "PSV Eindhoven": "other-clubs",
    "SC Heerenveen": "other-clubs",
    "FC Twente": "other-clubs",
    "Benfica": "other-clubs",
    "FC Porto": "other-clubs",
    "FC Copenhagen": "other-clubs",
    "Odense Boldklub": "other-clubs",
    "Brondby IF": "other-clubs",
    "Al Hilal": "other-clubs",
    "Al Nassr": "other-clubs",
    "RB Salzburg": "other-clubs",
    "Club Brugge": "other-clubs",
}

# Featured Club child categories under each league (high-volume clubs >= 20 products or iconic clubs)
FEATURED_CLUBS_BY_LEAGUE: dict[str, list[str]] = {
    "premier-league": [
        "Manchester United",
        "Manchester City",
        "Liverpool",
        "Arsenal",
        "Tottenham Hotspur",
        "Chelsea",
        "Newcastle United",
    ],
    "la-liga": [
        "Real Madrid",
        "Barcelona",
        "Atletico Madrid",
    ],
    "serie-a": [
        "AC Milan",
        "Inter Milan",
        "Juventus",
    ],
    "bundesliga": [
        "Borussia Dortmund",
        "Bayern Munich",
    ],
    "ligue-1": [
        "Paris Saint-Germain",
        "Marseille",
    ],
    "mls-and-americas": [
        "Inter Miami CF",
        "LAFC",
        "LA Galaxy",
        "Club America",
    ],
    "other-clubs": [
        "Celtic",
        "Hearts",
        "Ajax",
        "Galatasaray",
        "Benfica",
        "Al Hilal",
    ],
}

FEATURED_CLUB_SET: set[str] = {
    team for teams in FEATURED_CLUBS_BY_LEAGUE.values() for team in teams
}

# ---------------------------------------------------------------------------
# Launch core subset criteria (target: 2,500–3,500 core SKUs)
# ---------------------------------------------------------------------------

LAUNCH_NATIONAL_TEAMS: set[str] = {
    "England", "Spain", "France", "Brazil", "Germany", "Argentina", "Portugal",
    "Italy", "Belgium", "Mexico", "Netherlands", "Denmark", "Japan", "Croatia",
    "Colombia", "Senegal", "Morocco", "Nigeria", "USA", "Canada", "Uruguay",
    "South Korea", "Switzerland", "Scotland",
}

LAUNCH_POPULAR_CLUBS: set[str] = {
    # Premier League (7)
    "Manchester United", "Liverpool", "Manchester City", "Arsenal",
    "Chelsea", "Tottenham Hotspur", "Newcastle United",
    # La Liga (3)
    "Real Madrid", "Barcelona", "Atletico Madrid",
    # Serie A (3)
    "AC Milan", "Juventus", "Inter Milan",
    # Bundesliga (2)
    "Bayern Munich", "Borussia Dortmund",
    # Ligue 1 (2)
    "Paris Saint-Germain", "Marseille",
    # MLS (3)
    "Inter Miami CF", "LAFC", "LA Galaxy",
}

RETIRED_LEGEND_PLAYERS: set[str] = {
    "David Beckham",
    "Zinedine Zidane",
    "Ronaldinho",
}

CURRENT_SEASONS: set[str] = {"2026/27", "2026", "2025/26", "2025"}

# ---------------------------------------------------------------------------
# Player alias & slug recovery maps
# ---------------------------------------------------------------------------

PLAYER_ALIASES: dict[str, str] = {
    "vini jr.": "Vinícius Jr",
    "vini jr": "Vinícius Jr",
    "vinicius jr": "Vinícius Jr",
    "vinicius junior": "Vinícius Jr",
    "vinícius junior": "Vinícius Jr",
    "mbappe": "Kylian Mbappé",
    "kylian mbappe": "Kylian Mbappé",
    "yamal": "Lamine Yamal",
    "lamine yamal": "Lamine Yamal",
    "salah": "Mohamed Salah",
    "m. salah": "Mohamed Salah",
    "m salah": "Mohamed Salah",
    "mo salah": "Mohamed Salah",
    "beckham": "David Beckham",
    "zidane": "Zinedine Zidane",
    "haaland": "Erling Haaland",
    "bellingham": "Jude Bellingham",
    "messi": "Lionel Messi",
    "ronaldo": "Cristiano Ronaldo",
    "kane": "Harry Kane",
    "son": "Son Heung-Min",
    "son heung-min": "Son Heung-Min",
    "son heung min": "Son Heung-Min",
    "de bruyne": "Kevin De Bruyne",
    "williams jr": "Nico Williams",
    "nico williams": "Nico Williams",
    "williams": "Nico Williams",
    "tchouamni": "Aurélien Tchouaméni",
    "tchouameni": "Aurélien Tchouaméni",
    "t hernandez": "Theo Hernández",
    "l hernandez": "Lucas Hernández",
}

SLUG_PLAYER_PATTERNS: list[tuple[re.Pattern[str], str]] = [
    (re.compile(r"(?:^|-)lamine-yamal(?:$|-)", re.I), "Lamine Yamal"),
    (re.compile(r"(?:^|-)yamal(?:$|-)", re.I), "Lamine Yamal"),
    (re.compile(r"(?:^|-)williams-jr(?:$|-)", re.I), "Nico Williams"),
    (re.compile(r"(?:^|-)williams(?:$|-)", re.I), "Nico Williams"),
    (re.compile(r"(?:^|-)rodri(?:$|-)", re.I), "Rodri"),
    (re.compile(r"(?:^|-)pedri(?:$|-)", re.I), "Pedri"),
    (re.compile(r"(?:^|-)morata(?:$|-)", re.I), "Álvaro Morata"),
    (re.compile(r"(?:^|-)cubarsi(?:$|-)", re.I), "Pau Cubarsí"),
    (re.compile(r"(?:^|-)gavi(?:$|-)", re.I), "Gavi"),
    (re.compile(r"(?:^|-)olmo(?:$|-)", re.I), "Dani Olmo"),
    (re.compile(r"(?:^|-)ferran(?:$|-)", re.I), "Ferran Torres"),
    (re.compile(r"(?:^|-)upamecano(?:$|-)", re.I), "Dayot Upamecano"),
    (re.compile(r"(?:^|-)t-hernandez(?:$|-)", re.I), "Theo Hernández"),
    (re.compile(r"(?:^|-)l-hernandez(?:$|-)", re.I), "Lucas Hernández"),
    (re.compile(r"(?:^|-)mbappe(?:$|-)", re.I), "Kylian Mbappé"),
    (re.compile(r"(?:^|-)tchouamni(?:$|-)|(?:^|-)tchouameni(?:$|-)", re.I), "Aurélien Tchouaméni"),
    (re.compile(r"(?:^|-)barcola(?:$|-)", re.I), "Bradley Barcola"),
    (re.compile(r"(?:^|-)de-bruyne(?:$|-)", re.I), "Kevin De Bruyne"),
    (re.compile(r"(?:^|-)ito(?:$|-)", re.I), "Junya Ito"),
    (re.compile(r"(?:^|-)endo(?:$|-)", re.I), "Wataru Endo"),
    (re.compile(r"(?:^|-)mitoma(?:$|-)", re.I), "Kaoru Mitoma"),
    (re.compile(r"(?:^|-)kubo(?:$|-)", re.I), "Takefusa Kubo"),
    (re.compile(r"(?:^|-)dembele(?:$|-)", re.I), "Ousmane Dembélé"),
    (re.compile(r"(?:^|-)griezmann(?:$|-)", re.I), "Antoine Griezmann"),
    (re.compile(r"(?:^|-)saliba(?:$|-)", re.I), "William Saliba"),
    (re.compile(r"(?:^|-)camavinga(?:$|-)", re.I), "Eduardo Camavinga"),
]

# ---------------------------------------------------------------------------
# Color normalization (splitting 'neutral' into white/black/gray/cream)
# ---------------------------------------------------------------------------

COLOR_FAMILY_META: dict[str, tuple[str, str, bool]] = {
    # slug: (label, hex, is_dark)
    "white": ("White", "#F8FAFC", False),
    "black": ("Black", "#111827", True),
    "blue": ("Blue", "#1D4ED8", True),
    "navy": ("Navy", "#1E3A5F", True),
    "red": ("Red", "#DC2626", True),
    "green": ("Green", "#15803D", True),
    "yellow": ("Yellow & Gold", "#EAB308", False),
    "gray": ("Gray & Silver", "#6B7280", True),
    "cream": ("Cream & Beige", "#F5F0E1", False),
    "pink": ("Pink", "#EC4899", False),
    "purple": ("Purple", "#6D28D9", True),
    "orange": ("Orange", "#EA580C", False),
    "teal": ("Teal & Turquoise", "#0D9488", True),
    "brown": ("Brown", "#78350F", True),
    "multicolor": ("Multicolor", "#6366F1", True),
}

COLOR_PATTERNS: list[tuple[re.Pattern[str], str]] = [
    (re.compile(r"\b(navy|midnight|obsidian|dark blue|deep blue|blackened blue|night navy|shadow navy|marine)\b", re.I), "navy"),
    (re.compile(r"\b(multicolou?r|multi[- ]colou?r|rainbow|tie[- ]dye)\b", re.I), "multicolor"),
    (re.compile(r"\b(teal|turquoise|aqua|cyan|menta|mint)\b", re.I), "teal"),
    (re.compile(r"\b(cream|beige|off[- ]white|ivory|sand|ecru|sail|chalk|stone|oatmeal|bone|tan)\b", re.I), "cream"),
    (re.compile(r"\b(white)\b", re.I), "white"),
    (re.compile(r"\b(black|charcoal|carbon|onyx|core black)\b", re.I), "black"),
    (re.compile(r"\b(gr[ae]y|silver|ash|slate|platinum|graphite|wolf gr[ae]y|smoke)\b", re.I), "gray"),
    (re.compile(r"\b(red|crimson|scarlet|maroon|burgundy|claret|wine|garnet|cardinal|cherry)\b", re.I), "red"),
    (re.compile(r"\b(blue|sky|royal|azure|cobalt|indigo|sapphire|denim|cerulean|blu)\b", re.I), "blue"),
    (re.compile(r"\b(green|lime|emerald|olive|forest|sage|jade|khaki|kelly|pine)\b", re.I), "green"),
    (re.compile(r"\b(yellow|gold|amber|volt|lemon|mustard|maize)\b", re.I), "yellow"),
    (re.compile(r"\b(pink|coral|rose|magenta|fuchsia|salmon|blush|berry)\b", re.I), "pink"),
    (re.compile(r"\b(purple|violet|lilac|lavender|plum|mauve)\b", re.I), "purple"),
    (re.compile(r"\b(orange|peach|tangerine|copper|terracotta|rust)\b", re.I), "orange"),
    (re.compile(r"\b(brown|bronze|chocolate|espresso|coffee|mocha)\b", re.I), "brown"),
]

# ---------------------------------------------------------------------------
# Standardized labels & profiles
# ---------------------------------------------------------------------------

PRODUCT_TYPE_LABELS: dict[str, str] = {
    "match-jersey": "Match Jersey",
    "training-pre-match": "Training & Pre-Match",
    "full-kit": "Full Kit (Top + Shorts)",
    "shorts-pants": "Shorts & Pants",
    "jackets-hoodies": "Jackets & Hoodies",
    "goalkeeper": "Goalkeeper",
    "baby-infant": "Baby & Infant",
    "t-shirts-polos": "T-Shirts & Polos",
    "socks": "Socks",
}

AUDIENCE_LABELS: dict[str, str] = {
    "men": "Men / Unisex",
    "women": "Women",
    "kids": "Kids & Youth",
    "baby": "Baby & Infant",
}

EDITION_LABELS: dict[str, str] = {
    "home": "Home",
    "away": "Away",
    "third-fourth": "Third / Fourth",
    "goalkeeper": "Goalkeeper",
    "training-pre-match": "Training / Pre-Match",
    "special-edition": "Special Edition",
}

CUT_LABELS: dict[str, str] = {
    "fan-version": "Fan Version (Stadium)",
    "player-version": "Player Version (Authentic)",
    "standard": "Standard Apparel",
}

CUT_PROFILES: dict[str, dict[str, str]] = {
    "fan-version": {
        "label": "Fan Version (Stadium)",
        "fit": "Regular stadium fit designed for everyday comfort — true to size.",
        "craft": "Breathable performance polyester with stitched/woven crest and durable heat-applied details.",
    },
    "player-version": {
        "label": "Player Version (Authentic)",
        "fit": "Athletic slim-fit match cut — we recommend sizing up 1 size for a relaxed fit.",
        "craft": "Lightweight moisture-wicking match fabric with heat-transferred crest and laser-cut ventilation zones.",
    },
    "standard": {
        "label": "Standard Apparel",
        "fit": "Standard athletic fit — check the size chart before ordering.",
        "craft": "Official-style training and lifestyle apparel construction.",
    },
}

SLEEVE_LABELS: dict[str, str] = {
    "short-sleeve": "Short Sleeve",
    "long-sleeve": "Long Sleeve",
    "sleeveless": "Sleeveless",
}

SEASON_GROUP_LABELS: dict[str, str] = {
    "2026-27-wc": "2026/27 & World Cup 2026",
    "2025-26": "2025/26",
    "2024-25": "2024/25",
    "2022-24": "2022–2024",
    "retro": "Retro (Pre-2022)",
    "classic-undated": "All-Season / Undated",
}

PRICE_TIERS: list[tuple[str, str, float, float | None]] = [
    ("under-35", "Under $35", 0.0, 34.99),
    ("35-45", "$35 – $45", 35.0, 44.99),
    ("45-60", "$45 – $60", 45.0, 59.99),
    ("60-plus", "$60+", 60.0, None),
]

BANNED_TAG_SUBSTRINGS = (
    "pro kit vault",
    "prokitvault",
    "favjersey",
    "shop ",
    "personalised ",
    "personalized ",
)

# Canonical size ordering for display & filter pills
SIZE_ORDER: list[str] = [
    # Adult
    "XXS", "XS", "S", "M", "L", "XL", "2XL", "3XL", "4XL", "5XL",
    # Youth letter
    "Youth XS", "Youth S", "Youth M", "Youth L", "Youth XL",
    # Kids age
    "1-2Y", "2-3Y", "3-4Y", "4-5Y", "5-6Y", "6-7Y", "7-8Y",
    "8-9Y", "8-10Y", "9-10Y", "9-11Y", "10-11Y", "10-12Y", "11-12Y",
    "12-13Y", "12-14Y", "13-14Y", "13-15Y", "14-16Y", "15-16Y",
    # Baby months
    "0-3M", "2-4M", "3-6M", "4-6M", "6-9M", "6-12M", "9-12M",
    "12-18M", "18-24M", "24-36M",
    # Socks / One size
    "UK 12-2 (Kids)", "UK 2.5-4 (Kids)", "UK 4.5-6", "UK 6-8", "UK 8.5-10", "UK 10.5-13",
    "One Size",
]
SIZE_RANK: dict[str, int] = {s: i for i, s in enumerate(SIZE_ORDER)}


# ---------------------------------------------------------------------------
# Helper functions
# ---------------------------------------------------------------------------

def slugify(text: str) -> str:
    norm = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode("ascii")
    return re.sub(r"[^a-z0-9]+", "-", norm.lower()).strip("-")


def check_exclusion(p: dict[str, Any]) -> tuple[str, str] | None:
    """Return (reason_category, reason_detail) if product falls into exclusion rules 1, 2, or 3."""
    title = p.get("title") or ""
    source_title = p.get("source_title") or ""
    pid = p.get("id") or ""
    attrs = p.get("attributes") or {}
    team = attrs.get("team") or ""
    league = attrs.get("league") or ""
    pt = p.get("product_type") or ""
    combined = f"{title} {team} {league}"

    # Rule 1: Non-soccer sport (Rugby, Basketball, Baseball/MLB, Hockey, NFL, NHL)
    m_sport = re.search(
        r"\b(rugby|basketball|baseball|seattle mariners|mlb|nfl|nhl|hockey)\b",
        combined,
        re.I,
    )
    if m_sport:
        return ("non_soccer_sport", f"Matched non-soccer sport keyword '{m_sport.group(0)}'")

    # Rule 3: Vintage / second-hand condition-graded orphan listings
    # Guard explicitly against 'Mint Green' color!
    title_no_mint_green = re.sub(r"\bmint\s+green\b", "", title, flags=re.I)
    if re.search(
        r"(,\s*(excellent|mint|very good|good|fair)\b|\((excellent|mint|very good|good|fair)\)|"
        r"\b(excellent|very good|good|fair)\s+condition\b|\bbnwt\b)",
        title_no_mint_green,
        re.I,
    ):
        return ("vintage_condition_orphan", "Second-hand / condition-graded single-piece vintage listing")

    # Rule 3b: Photo-mismatch / pending confirmation placeholder listings
    if "pending confirmation" in title.lower() or "while the photo shows" in (p.get("description_text") or "").lower():
        return ("photo_mismatch_placeholder", "Listing title/photo mismatch pending confirmation")

    # Rule 2: Non-apparel, weird lifestyle oddities, and novelty items
    # Guard against legitimate "Flag Concept Football Shirt"
    title_no_flag_concept = re.sub(r"\bflag\s+concept\b", "", title, flags=re.I)
    m_non_apparel = re.search(
        r"\b(sneakers?|shoes?|samba|gazelle|spezial|slides?|slippers?|crocs|jibbitz|"
        r"collectible figure|soccerstarz|minix|funko|plush|bobblehead|"
        r"water bottle|squeeze bottle|drinks bottle|mug|flask|tumbler|"
        r"beach towel|towel|bedding|duvet|pillow|blanket|"
        r"sunglasses|flag\b|banner|poster|sticker|magnet|keychain|lanyard|coaster|calendar|umbrella|"
        r"christmas jumper|"
        r"backpack|crossbody|duffel|gym sack|shoe bag|boot bag|drawstring bag|tote bag|shoulder bag|kit bag|wash bag|"
        r"soccer ball|mini ball|pitch football|academy football|laser spectrum football|culture ball|match ball|"
        r"mini football|fan pack|fan package|royal blue cap)\b",
        title_no_flag_concept,
        re.I,
    )
    if m_non_apparel:
        return ("non_apparel_or_novelty", f"Matched non-apparel/novelty keyword '{m_non_apparel.group(0)}'")

    if pt == "Bag":
        return ("non_apparel_or_novelty", "product_type == Bag")

    if pt == "Ball" and not re.search(
        r"\b(bodysuit|babygrow|shorts|jersey|shirt|kit|socks|pants|trousers|jacket|hoodie|tee|t-shirt|polo)\b",
        title,
        re.I,
    ):
        return ("non_apparel_or_novelty", "product_type == Ball (actual soccer ball)")

    return None


def normalize_team(p: dict[str, Any]) -> str:
    attrs = p.get("attributes") or {}
    raw = (attrs.get("team") or "").strip()
    if not raw:
        cids = p.get("category_ids") or []
        if "argentina" in cids or "argentina" in (p.get("title") or "").lower():
            raw = "Argentina"
    return TEAM_ALIASES.get(raw, raw)


def normalize_player(p: dict[str, Any]) -> str | None:
    attrs = p.get("attributes") or {}
    raw = (attrs.get("player") or "").strip()
    if raw:
        key = raw.lower().strip()
        return PLAYER_ALIASES.get(key, raw)

    # Recover player from slug if missing
    pid = p.get("id") or ""
    for pat, canonical in SLUG_PLAYER_PATTERNS:
        if pat.search(pid):
            return canonical
    return None


def normalize_size(raw_size: str) -> str:
    """Normalize 260+ raw size strings into clean canonical size tokens."""
    s = raw_size.strip()
    low = s.lower()

    # Exact one size
    if "one size" in low:
        return "One Size"

    # Sock UK foot sizes
    if "uk foot" in low:
        if "12-2" in low:
            return "UK 12-2 (Kids)"
        if "2.5-4" in low:
            return "UK 2.5-4 (Kids)"
        if "4.5-6" in low:
            return "UK 4.5-6"
        if "6-8" in low:
            return "UK 6-8"
        if "8.5-10" in low:
            return "UK 8.5-10"
        if "10.5-13" in low:
            return "UK 10.5-13"

    # Asia -> UK/US conversion (prefer UK/US target)
    m_asia = re.search(r"\(uk/us\s*-\s*([a-z0-9/]+)\)", low)
    if m_asia:
        us = m_asia.group(1).upper()
        if us == "S/M":
            return "M"
        if us == "L/XL":
            return "XL"
        if us == "XL/XXL":
            return "2XL"
        if us == "XXL":
            return "2XL"
        return us

    # Baby months: 0-3M, 3-6M, 6-9M, 6-12M, 9-12M, 12-18M, 18-24M, 24-36M, 2-4M, 4-6M
    m_mon = re.search(r"(\d+)\s*[-/]\s*(\d+)\s*(?:m\b|mths?\b|months?\b)", low)
    if m_mon:
        a, b = int(m_mon.group(1)), int(m_mon.group(2))
        return f"{a}-{b}M"
    if low == "12-18":
        return "12-18M"

    # Toddler T sizes: 2T (Age 1-2), 3T (Age 2-3), 4T (Age 3-4)
    m_toddler = re.search(r"\(age\s*(\d+)\s*[-/]\s*(\d+)\)", low)
    if m_toddler:
        a, b = int(m_toddler.group(1)), int(m_toddler.group(2))
        return f"{a}-{b}Y"

    # Kids age range: e.g. '7 - 8 Yrs', '9/10 Years - ...', '3-4 years | 104 cm', '16 - 3/5 years: 95-105 cm', 'XSB 3/4yrs'
    m_yr_range = re.search(r"(\d+)\s*[-/]\s*(\d+)\s*(?:yrs?|years?)", low)
    if m_yr_range:
        a, b = int(m_yr_range.group(1)), int(m_yr_range.group(2))
        # Normalize '3/5 years' -> '3-4Y' to stay consistent with 1-year scale
        if (a, b) == (3, 5):
            return "3-4Y"
        return f"{a}-{b}Y"

    # Single kid year: '5 years', '6 years', '3 YRS (Fits chest 23")'
    m_yr_single = re.search(r"\b(\d+)\s*(?:yrs?|years?)\b", low)
    if m_yr_single:
        a = int(m_yr_single.group(1))
        if a == 3:
            return "3-4Y"
        if a == 5:
            return "5-6Y"
        if a == 6:
            return "6-7Y"
        return f"{a}-{a+1}Y"

    # Boys/Youth letter sizes (no age range present)
    if re.search(r"\bxsb\b|\bxs\s+boys\b", low):
        return "Youth XS"
    if re.search(r"\bsb\b|\bsmall\s+boys\b", low):
        return "Youth S"
    if re.search(r"\bmb\b|\bmedium\s+boys\b", low):
        return "Youth M"
    if re.search(r"\blb\b|\blarge\s+boys\b", low):
        return "Youth L"
    if re.search(r"\bxlb\b|\bxl\s+boys\b", low):
        return "Youth XL"

    # Raw chest inches only: '44" Chest (112 cm)', '46" Chest (117 cm)'
    if low.startswith('44"'):
        return "XL"
    if low.startswith('46"'):
        return "2XL"

    # Adult standard letter sizes (check longest tokens first!)
    if re.search(r"\b5xl\b", low):
        return "5XL"
    if re.search(r"\b4xl\b", low):
        return "4XL"
    if re.search(r"\b(?:3xl|x3xl|xxxl)\b", low):
        return "3XL"
    if re.search(r"\b(?:2xl|xxl)\b", low):
        return "2XL"
    if re.search(r"\bxxs\b", low):
        return "XXS"
    if re.search(r"\bxs\b|\bextra\s+small\b", low):
        return "XS"
    if re.search(r"\bxl\b", low):
        return "XL"
    if re.search(r"\bsmall\b|\bsize\s*s\b|^s\b|^s\(|womens\s+s\b", low):
        return "S"
    if re.search(r"\bmedium\b|\bsize\s*m\b|^m\b|^m\(|womens\s+m\b", low):
        return "M"
    if re.search(r"\blarge\b|\bsize\s*l\b|^l\b|^l\(|womens\s+l\b", low):
        return "L"

    return s


def classify_product_type(p: dict[str, Any]) -> str:
    title = (p.get("title") or "").lower()
    raw_pt = (p.get("product_type") or "").lower()

    if any(k in title for k in ("bodysuit", "babygrow", "baby ", "infant", "romper", "sleepsuit")):
        return "baby-infant"
    if "socks" in title or "sock " in title or raw_pt == "socks":
        return "socks"
    if any(k in title for k in ("hoodie", "sweatshirt", "fleece", "crewneck", "pullover", "cardigan")):
        return "jackets-hoodies"
    if any(k in title for k in ("tracksuit", "jacket", "windbreaker", "coat", "vest", "gilet", "track top", "anthem", "shell se")):
        return "jackets-hoodies"
    if any(k in title for k in ("pants", "trousers", "joggers", "leggings", "tights")):
        return "shorts-pants"
    if "shorts" in title and not any(k in title for k in ("kit", "set", "jersey and shorts", "shirt and shorts", "tank top and shorts")):
        return "shorts-pants"
    if any(k in title for k in ("mini kit", "full kit", "kit", "jersey and shorts", "shirt and shorts", "tank top and shorts", "training set")):
        return "full-kit"
    if "goalkeeper" in title or " gk " in title:
        return "goalkeeper"
    if "polo" in title or raw_pt == "polo":
        return "t-shirts-polos"
    if any(k in title for k in ("training", "pre-match", "pre match", "warm-up", "warmup", "drill")):
        return "training-pre-match"
    if any(k in title for k in ("t-shirt", " tee", "tee ", "graphic tee")):
        return "t-shirts-polos"
    return "match-jersey"


def normalize_audience(p: dict[str, Any], norm_sizes: list[str], product_type: str) -> str:
    attrs = p.get("attributes") or {}
    raw = (attrs.get("audience") or "").strip().lower()
    title = (p.get("title") or "").lower()
    pid = (p.get("id") or "").lower()

    if product_type == "baby-infant" or raw == "baby":
        return "baby"
    if any(k in title for k in ("baby", "infant", "toddler", "bodysuit", "babygrow")) or "infants" in pid:
        return "baby"
    if all(s.endswith("M") for s in norm_sizes if s != "One Size") and any(s.endswith("M") for s in norm_sizes):
        return "baby"

    if raw in ("kids", "youth") or any(k in title for k in ("kids", "kid's", "kid’s", "youth", "junior", "boys", "girls", "children", "mini kit", "little boys")) or "little-boys" in pid:
        return "kids"
    if any(s.endswith("Y") or s.startswith("Youth ") for s in norm_sizes):
        return "kids"

    if raw == "women" or any(k in title for k in ("women", "woman", "ladies", "female")) or "womens" in pid or "ladies" in pid:
        return "women"
    # Check raw size strings for women's sizing cues ('bust', 'womens', 'Size 8', 'XS(0-2)')
    for o in p.get("options") or []:
        if o.get("name") == "Size":
            for v in o.get("values") or []:
                vl = v.lower()
                if "bust" in vl or "womens" in vl or "uk size" in vl or re.match(r"^(xs|s|m|l|xl|xxl)\(\d+-\d+\)$", vl):
                    return "women"

    return "men"


def normalize_edition(p: dict[str, Any], product_type: str) -> str:
    attrs = p.get("attributes") or {}
    raw = (attrs.get("edition") or "").strip().lower()
    title = (p.get("title") or "").lower()

    if product_type == "goalkeeper" or "goalkeeper" in raw or "goalkeeper" in title:
        return "goalkeeper"
    if product_type == "training-pre-match" or any(k in raw for k in ("training", "pre-match", "pre match", "warm-up", "drill")):
        return "training-pre-match"
    if raw == "home" or re.search(r"\bhome\b", title):
        return "home"
    if raw == "away" or re.search(r"\baway\b", title):
        return "away"
    if raw in ("third", "fourth") or re.search(r"\b(third|fourth|3rd|4th)\b", title):
        return "third-fourth"
    if any(k in title for k in ("training", "pre-match", "pre match", "anthem", "drill", "warm-up", "travel")):
        return "training-pre-match"
    return "special-edition"


def normalize_cut(p: dict[str, Any], product_type: str) -> str:
    attrs = p.get("attributes") or {}
    raw = (attrs.get("cut") or "").strip().lower()
    title = (p.get("title") or "").lower()
    source_title = (p.get("source_title") or "").lower()
    pid = (p.get("id") or "").lower()
    price_min = float((p.get("price") or {}).get("min") or 0)

    if product_type in ("shorts-pants", "jackets-hoodies", "t-shirts-polos", "socks", "baby-infant"):
        return "standard"

    if raw == "player-version":
        return "player-version"
    # Check replica explicitly first so 'replica-player-jersey' maps to fan-version
    if "replica" in pid or "replica" in title or "fan version" in source_title or "fan version" in title:
        return "fan-version"
    if any(k in f"{title} {source_title} {pid}" for k in ("player version", "player issue", "authentic", "vapor", "match jersey", "heat.rdy", "ultraweave")):
        return "player-version"
    if "-player-jersey" in pid and price_min >= 65:
        return "player-version"
    if raw == "fan-version":
        return "fan-version"
    if product_type in ("match-jersey", "goalkeeper", "full-kit"):
        return "fan-version"
    return "standard"


def normalize_sleeve(p: dict[str, Any], product_type: str) -> str | None:
    if product_type in ("shorts-pants", "socks", "jackets-hoodies"):
        return None
    title = (p.get("title") or "").lower()
    pid = (p.get("id") or "").lower()
    source_title = (p.get("source_title") or "").lower()
    combined = f"{title} {pid} {source_title}"

    if any(k in combined for k in ("sleeveless", "tank top", "singlet")):
        return "sleeveless"
    if any(k in combined for k in ("long sleeve", "long-sleeve", "long sleeves", "long-sleeves", "-ls-")):
        return "long-sleeve"
    return "short-sleeve"


def normalize_season(p: dict[str, Any]) -> tuple[str, str]:
    """Return (canonical_season_str, season_group_slug)."""
    attrs = p.get("attributes") or {}
    raw = (attrs.get("season") or "").strip()
    title = (p.get("title") or "").lower()

    if not raw:
        if "2026" in title and ("2027" in title or "26/27" in title or "26-27" in title):
            raw = "2026/27"
        elif "world cup 2026" in title or "2026 world cup" in title or "2026" in title:
            raw = "2026"
        elif "2025" in title and ("2026" in title or "25/26" in title or "25-26" in title):
            raw = "2025/26"
        elif "2024" in title and ("2025" in title or "24/25" in title or "24-25" in title):
            raw = "2024/25"
        elif "2025" in title:
            raw = "2025"
        elif "2024" in title:
            raw = "2024"
        else:
            m_year = re.search(r"\b(19\d{2}|20[01]\d)\b", title)
            if m_year:
                raw = m_year.group(1)

    if raw in ("2026/27", "2026"):
        return (raw, "2026-27-wc")
    if raw in ("2025/26", "2025"):
        return (raw, "2025-26")
    if raw in ("2024/25", "2024"):
        return (raw, "2024-25")
    if raw.startswith(("2023", "2022")):
        return (raw, "2022-24")
    if raw:
        m4 = re.match(r"^(\d{4})", raw)
        if m4 and int(m4.group(1)) <= 2021:
            return (raw, "retro")
    return (raw or "All-Season", "classic-undated")


def normalize_color_family(p: dict[str, Any]) -> tuple[str, str]:
    """Return (color_family_slug, raw_color_label). Splits 'neutral' cleanly."""
    attrs = p.get("attributes") or {}
    raw_color = (attrs.get("color") or "").strip()
    raw_family = (attrs.get("color_family") or "").strip().lower()
    title = (p.get("title") or "").strip()

    # Check raw_color first (most specific)
    for pat, fam in COLOR_PATTERNS:
        if raw_color and pat.search(raw_color):
            return (fam, raw_color)

    # Check raw_family if not neutral
    if raw_family and raw_family != "neutral":
        if raw_family in ("multicolour", "multicolor"):
            return ("multicolor", raw_color or "Multicolor")
        if raw_family == "turquoise":
            return ("teal", raw_color or "Turquoise")
        if raw_family in ("beige", "cream"):
            return ("cream", raw_color or raw_family.title())
        if raw_family == "gold":
            return ("yellow", raw_color or "Gold")
        if raw_family in COLOR_FAMILY_META:
            return (raw_family, raw_color or COLOR_FAMILY_META[raw_family][0])

    # Fallback: check title
    for pat, fam in COLOR_PATTERNS:
        if pat.search(title):
            return (fam, raw_color or COLOR_FAMILY_META[fam][0])

    return ("multicolor", raw_color or "Team Colors")


def get_price_tier(price_min: float) -> tuple[str, str]:
    for slug, label, lo, hi in PRICE_TIERS:
        if price_min >= lo and (hi is None or price_min <= hi):
            return (slug, label)
    return ("35-45", "$35 – $45")


def assign_categories(
    team: str,
    product_type: str,
    audience: str,
    season_group: str,
    is_custom: bool,
) -> tuple[str, list[str]]:
    """Return (primary_category_id, all_category_ids)."""
    cats: list[str] = []
    team_slug = slugify(team)

    if team in NATIONAL_TEAMS:
        if team in FEATURED_NATIONAL_TEAMS:
            primary = team_slug
            cats.extend(["world-cup-2026", primary])
        else:
            primary = "other-national-teams"
            cats.extend(["world-cup-2026", "other-national-teams"])
    else:
        league_slug = CLUB_LEAGUE_MAP.get(team, "other-clubs")
        if team in FEATURED_CLUB_SET:
            primary = team_slug
            cats.extend(["clubs", league_slug, primary])
        else:
            primary = league_slug
            cats.extend(["clubs", league_slug])

    # Multi-assign high-intent thematic categories
    if audience in ("kids", "baby"):
        cats.append("kids-youth")
    if product_type in ("training-pre-match", "jackets-hoodies", "shorts-pants"):
        cats.append("training-tracksuits")
    if season_group == "retro":
        cats.append("retro-classics")
    if is_custom:
        cats.append("custom-jerseys")

    # Deduplicate preserving order
    seen: set[str] = set()
    uniq = []
    for c in cats:
        if c not in seen:
            seen.add(c)
            uniq.append(c)
    return (primary, uniq)


def build_category_tree() -> list[dict[str, Any]]:
    tree: list[dict[str, Any]] = []
    pos = 0

    def add(cid: str, name: str, parent: str | None, level: int, ctype: str, desc: str) -> None:
        nonlocal pos
        tree.append({
            "id": cid,
            "slug": cid,
            "name": name,
            "parent_id": parent,
            "level": level,
            "position": pos,
            "type": ctype,
            "description": desc,
            "product_count": 0,
        })
        pos += 1

    # 1. World Cup 2026 & National Teams
    add("world-cup-2026", "2026 World Cup", None, 0, "group",
        "Shop 2026 World Cup and international national team jerseys, kids kits, and training wear.")
    for t in FEATURED_NATIONAL_TEAMS:
        add(slugify(t), t, "world-cup-2026", 1, "team",
            f"Shop {t} national team home, away, and training soccer jerseys in men's, women's, and kids' sizes.")
    add("other-national-teams", "Other National Teams", "world-cup-2026", 1, "collection",
        "Shop international soccer jerseys from national squads around the world.")

    # 2. Clubs
    add("clubs", "Clubs", None, 0, "group",
        "Shop European Big Five, MLS, and world football club jerseys and training gear.")

    league_meta = [
        ("premier-league", "Premier League"),
        ("la-liga", "La Liga"),
        ("serie-a", "Serie A"),
        ("bundesliga", "Bundesliga"),
        ("ligue-1", "Ligue 1"),
        ("mls-and-americas", "MLS & Americas"),
        ("other-clubs", "Other World Clubs"),
    ]
    for lslug, lname in league_meta:
        add(lslug, lname, "clubs", 1, "league",
            f"Shop {lname} soccer club jerseys, kits, and training apparel.")
        for t in FEATURED_CLUBS_BY_LEAGUE.get(lslug, []):
            add(slugify(t), t, lslug, 2, "team",
                f"Shop {t} home, away, third, kids, and training soccer kits.")

    # 3. Thematic entry categories
    add("kids-youth", "Kids & Youth Kits", None, 0, "thematic",
        "Youth soccer jerseys, mini kits, and full top-and-shorts sets for young fans.")
    add("training-tracksuits", "Training & Tracksuits", None, 0, "thematic",
        "Pre-match tops, drill shirts, tracksuits, anthem jackets, hoodies, shorts, and pants.")
    add("retro-classics", "Retro & Classics", None, 0, "thematic",
        "Classic and throwback football shirts from iconic historical seasons.")
    add("custom-jerseys", "Custom Jerseys", None, 0, "thematic",
        "Personalize your soccer jersey with custom name and number printing.")

    return tree


def stable_product_sku(pid: str) -> str:
    """Generate a deterministic, globally unique WooCommerce parent SKU from product id."""
    digest = hashlib.sha1(pid.encode("utf-8")).hexdigest()[:8].upper()
    prefix = re.sub(r"[^A-Z0-9]", "", slugify(pid).upper())[:8] or "KIT"
    return f"SOC-{prefix}-{digest}"


def build_clean_variants(p: dict[str, Any], parent_sku: str) -> tuple[list[dict[str, Any]], list[str], list[str], bool]:
    """Normalize variants to clean Size-only axis, deduplicating collisions.

    Returns (variants, canonical_sizes, player_presets, collapsed_player_matrix).
    """
    raw_variants = p.get("variants") or []
    raw_options = p.get("options") or []
    opt_names = [o.get("name") for o in raw_options]

    size_idx = opt_names.index("Size") if "Size" in opt_names else None
    player_idx = opt_names.index("Choose a PLAYER's Name & Number") if "Choose a PLAYER's Name & Number" in opt_names else None
    printing_idx = opt_names.index("Printing") if "Printing" in opt_names else None

    player_presets: list[str] = []
    collapsed_player_matrix = False
    if player_idx is not None:
        player_presets = [v for v in (raw_options[player_idx].get("values") or []) if v]
        collapsed_player_matrix = True

    price_obj = p.get("price") or {}
    default_price = round(float(price_obj.get("min") or 39.0), 2)
    default_cmp = price_obj.get("compare_at_min")
    if default_cmp is not None:
        default_cmp = round(float(default_cmp), 2)

    by_size: dict[str, dict[str, Any]] = {}
    for idx, v in enumerate(raw_variants):
        v_opts = v.get("options") or []
        # If player-dropdown matrix, prefer the "None" row or first seen per size
        if player_idx is not None and player_idx < len(v_opts):
            if v_opts[player_idx] != "None" and size_idx is not None and size_idx < len(v_opts):
                cand_sz = normalize_size(v_opts[size_idx])
                if cand_sz in by_size:
                    continue
        # If printing option, prefer "No printing" base price row
        if printing_idx is not None and printing_idx < len(v_opts):
            if "no printing" not in str(v_opts[printing_idx]).lower() and size_idx is not None and size_idx < len(v_opts):
                cand_sz = normalize_size(v_opts[size_idx])
                if cand_sz in by_size:
                    continue

        if size_idx is not None and size_idx < len(v_opts):
            raw_sz = str(v_opts[size_idx])
            canon_sz = normalize_size(raw_sz)
        else:
            raw_sz = "One Size"
            canon_sz = "One Size"

        if canon_sz in by_size:
            continue

        v_price = round(float(v.get("price") or default_price), 2)
        v_cmp = v.get("compare_at_price")
        v_cmp = round(float(v_cmp), 2) if v_cmp is not None else default_cmp
        if v_cmp is not None and v_cmp <= v_price:
            v_cmp = None

        size_code = slugify(canon_sz).upper()
        v_sku = f"{parent_sku}-{size_code}"
        by_size[canon_sz] = {
            "sku": v_sku,
            "source_sku": v.get("sku"),
            "size": canon_sz,
            "raw_size": raw_sz,
            "price": v_price,
            "compare_at_price": v_cmp,
            "available": True,
            "source_variant_id": v.get("id"),
        }

    if not by_size:
        by_size["One Size"] = {
            "sku": f"{parent_sku}-ONE-SIZE",
            "source_sku": None,
            "size": "One Size",
            "raw_size": "One Size",
            "price": default_price,
            "compare_at_price": default_cmp if (default_cmp and default_cmp > default_price) else None,
            "available": True,
            "source_variant_id": None,
        }

    ordered_sizes = sorted(by_size.keys(), key=lambda x: (SIZE_RANK.get(x, 999), x))
    ordered_variants = [by_size[sz] for sz in ordered_sizes]
    return (ordered_variants, ordered_sizes, player_presets, collapsed_player_matrix)


def disambiguate_duplicate_titles(products: list[dict[str, Any]]) -> int:
    """Ensure every product has a distinct, descriptive title."""
    by_title: dict[str, list[dict[str, Any]]] = defaultdict(list)
    for prod in products:
        by_title[prod["title"]].append(prod)

    fixed = 0
    for title, group in by_title.items():
        if len(group) <= 1:
            continue
        for prod in group:
            extras: list[str] = []
            player = prod["filters"]["player"]
            if player and player["label"].lower() not in title.lower():
                extras.append(player["label"])
            cut = prod["filters"]["cut"]
            if cut["slug"] == "player-version" and "authentic" not in title.lower() and "player version" not in title.lower():
                extras.append("Player Version")
            elif cut["slug"] == "fan-version" and "fan version" not in title.lower() and "replica" not in title.lower():
                # Only add if another sibling in this group is player-version
                if any(g["filters"]["cut"]["slug"] == "player-version" for g in group):
                    extras.append("Fan Version")
            sleeve = prod["filters"]["sleeve"]
            if sleeve and sleeve["slug"] == "long-sleeve" and "long" not in title.lower():
                extras.append("Long Sleeve")
            aud = prod["filters"]["audience"]
            if aud["slug"] == "baby" and "infant" not in title.lower() and "baby" not in title.lower():
                extras.append("Infants")
            elif aud["slug"] == "kids" and "kids" not in title.lower() and "youth" not in title.lower():
                extras.append("Kids")

            if extras:
                prod["title"] = f"{title} – {', '.join(extras)}"
                fixed += 1

        # Second pass if any still collide (e.g. two pricing tiers or supplier variants)
        sub_groups: dict[str, list[dict[str, Any]]] = defaultdict(list)
        for prod in group:
            sub_groups[prod["title"]].append(prod)
        for sub_title, sub_list in sub_groups.items():
            if len(sub_list) <= 1:
                continue
            for idx, prod in enumerate(sub_list, 1):
                pid_low = prod["id"].lower()
                if "ladies" in pid_low and len(sub_list) == 2:
                    prod["title"] = f"{sub_title} (Slim Fit)"
                elif "puma" in pid_low and "puma" not in sub_title.lower():
                    prod["title"] = f"{sub_title} (Pro Edition)"
                else:
                    prod["title"] = f"{sub_title} ({prod['sku'].split('-')[-1][:4]})"
                fixed += 1

        # Final safety guard: ensure strict uniqueness inside group
        final_seen: Counter[str] = Counter()
        for prod in group:
            final_seen[prod["title"]] += 1
            if final_seen[prod["title"]] > 1:
                prod["title"] = f"{prod['title']} [{prod['sku'].split('-')[-1][:4]}]"
                fixed += 1

    return fixed


def compute_style_groups_and_facets(products: list[dict[str, Any]]) -> tuple[list[dict[str, Any]], dict[str, Any], dict[str, int]]:
    """Recompute categories, style_group siblings, and facet summaries for a product slice."""
    # Reset & populate style_group siblings strictly within this slice
    by_group: dict[str, list[dict[str, Any]]] = defaultdict(list)
    for prod in products:
        prod["style_group"]["siblings"] = []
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
                "color_family": m["filters"]["color_family"],
                "edition": m["filters"]["edition"],
                "season": m["filters"]["season"],
                "price": m["price"]["min"],
                "primary_image": m["card_media"]["primary_image"],
            }
            for m in members
        ]
        for m in members:
            m["style_group"]["siblings"] = [s for s in swatch_entries if s["id"] != m["id"]]

    # Category counts
    cat_counts: Counter[str] = Counter()
    for p in products:
        for cid in p["category_ids"]:
            cat_counts[cid] += 1

    categories = build_category_tree()
    for c in categories:
        c["product_count"] = cat_counts.get(c["id"], 0)
    # Keep non-empty categories only (plus root groups that have children)
    active_categories = [c for c in categories if c["product_count"] > 0]

    # Facets
    pt_c = Counter((p["filters"]["product_type"]["slug"], p["filters"]["product_type"]["label"]) for p in products)
    team_c = Counter((p["filters"]["team"]["slug"], p["filters"]["team"]["label"]) for p in products)
    aud_c = Counter((p["filters"]["audience"]["slug"], p["filters"]["audience"]["label"]) for p in products)
    ed_c = Counter((p["filters"]["edition"]["slug"], p["filters"]["edition"]["label"]) for p in products)
    cut_c = Counter((p["filters"]["cut"]["slug"], p["filters"]["cut"]["label"]) for p in products)
    slv_c = Counter((p["filters"]["sleeve"]["slug"], p["filters"]["sleeve"]["label"]) for p in products if p["filters"]["sleeve"])
    pl_c = Counter((p["filters"]["player"]["slug"], p["filters"]["player"]["label"]) for p in products if p["filters"]["player"])
    sg_c = Counter((p["filters"]["season_group"]["slug"], p["filters"]["season_group"]["label"]) for p in products)
    cf_c = Counter((p["filters"]["color_family"]["slug"], p["filters"]["color_family"]["label"], p["filters"]["color_family"]["hex"]) for p in products)
    sz_c = Counter(sz for p in products for sz in p["filters"]["sizes"])
    pr_c = Counter((p["filters"]["price_tier"]["slug"], p["filters"]["price_tier"]["label"]) for p in products)

    facets = {
        "product_types": [{"slug": s, "label": l, "count": c} for (s, l), c in pt_c.most_common()],
        "teams_top_50": [{"slug": s, "label": l, "count": c} for (s, l), c in team_c.most_common(50)],
        "teams_total_unique": len(team_c),
        "audiences": [{"slug": s, "label": l, "count": c} for (s, l), c in aud_c.most_common()],
        "editions": [{"slug": s, "label": l, "count": c} for (s, l), c in ed_c.most_common()],
        "cuts": [{"slug": s, "label": l, "count": c} for (s, l), c in cut_c.most_common()],
        "sleeves": [{"slug": s, "label": l, "count": c} for (s, l), c in slv_c.most_common()],
        "players_top_50": [{"slug": s, "label": l, "count": c} for (s, l), c in pl_c.most_common(50)],
        "players_total_unique": len(pl_c),
        "season_groups": [{"slug": s, "label": l, "count": c} for (s, l), c in sg_c.most_common()],
        "color_families": [{"slug": s, "label": l, "hex": h, "count": c} for (s, l, h), c in cf_c.most_common()],
        "sizes": [{"size": sz, "count": sz_c[sz]} for sz in SIZE_ORDER if sz_c[sz] > 0],
        "price_tiers": [
            {"slug": slug, "label": label, "count": pr_c[(slug, label)]}
            for slug, label, _, _ in PRICE_TIERS
        ],
    }

    extra_stats = {
        "style_groups_multi": multi_groups,
        "products_with_swatches": items_with_swatches,
    }
    return (active_categories, facets, extra_stats)


def is_launch_core_sku(prod: dict[str, Any]) -> bool:
    """Select 2026 World Cup + 25/26 & 26/27 popular teams core SKUs (target 2,500–3,500)."""
    team_label = prod["filters"]["team"]["label"]
    season_group = prod["filters"]["season_group"]["slug"]
    player = prod["filters"]["player"]

    # Must be current seasons: 2026/27 & World Cup 2026 OR 2025/26
    if season_group not in ("2026-27-wc", "2025-26"):
        return False

    # Must belong to core 2026 World Cup national teams OR core popular clubs
    if team_label not in LAUNCH_NATIONAL_TEAMS and team_label not in LAUNCH_POPULAR_CLUBS:
        return False

    # Exclude modern 2025–2026 jerseys printed with retired legends (kept in full backup catalog)
    if player and player["label"] in RETIRED_LEGEND_PLAYERS:
        return False

    return True


def run_cleaning(source_path: Path, output_dir: Path) -> dict[str, Any]:
    raw_data = json.loads(source_path.read_text(encoding="utf-8"))
    raw_products: list[dict[str, Any]] = raw_data["products"]

    stats: Counter[str] = Counter()
    stats["raw_total"] = len(raw_products)

    excluded: list[dict[str, Any]] = []
    cleaned_full: list[dict[str, Any]] = []

    for p in raw_products:
        # Step 1: Exclusions (Rules 1, 2, 3)
        excl = check_exclusion(p)
        if excl is not None:
            reason_cat, reason_detail = excl
            stats[f"excluded_{reason_cat}"] += 1
            excluded.append({
                "id": p.get("id"),
                "title": p.get("title"),
                "product_type": p.get("product_type"),
                "team": (p.get("attributes") or {}).get("team"),
                "reason_category": reason_cat,
                "reason_detail": reason_detail,
                "source_url": p.get("source_url"),
            })
            continue

        images = p.get("images") or []
        if not images or p.get("status") != "active":
            stats["excluded_inactive_or_no_image"] += 1
            excluded.append({
                "id": p.get("id"),
                "title": p.get("title"),
                "product_type": p.get("product_type"),
                "team": (p.get("attributes") or {}).get("team"),
                "reason_category": "inactive_or_no_image",
                "reason_detail": "Inactive status or 0 images",
                "source_url": p.get("source_url"),
            })
            continue

        # Step 2: Generate globally unique parent SKU & normalize variants/sizes
        sku = stable_product_sku(p["id"])
        variants, norm_sizes, player_presets, collapsed_matrix = build_clean_variants(p, sku)
        if collapsed_matrix:
            stats["collapsed_player_dropdown_matrices"] += 1
            stats["variants_saved_from_matrix_collapse"] += max(0, len(p.get("variants") or []) - len(variants))

        # Step 3: Normalize core facets
        team = normalize_team(p)
        player = normalize_player(p)
        product_type = classify_product_type(p)
        audience = normalize_audience(p, norm_sizes, product_type)
        edition = normalize_edition(p, product_type)
        cut = normalize_cut(p, product_type)
        sleeve = normalize_sleeve(p, product_type)
        season_str, season_group = normalize_season(p)
        color_family_slug, raw_color_label = normalize_color_family(p)
        cf_label, cf_hex, cf_is_dark = COLOR_FAMILY_META[color_family_slug]

        # Only mark as Custom Jersey when title/slug explicitly indicates a custom/personalized edition.
        # Upstream attributes.is_custom is frequently true on regular blank-back shirts that merely
        # offered an optional supplier add-on, which would wrongly force required personalization.
        is_custom = bool(
            re.search(r"\b(custom|your[- ]name|personali[sz](?:ed|e))\b", (p.get("title") or "") + " " + (p.get("id") or ""), re.I)
        ) or any(o.get("name") == "Printing" for o in (p.get("options") or []))

        # Step 4: Pricing
        v_prices = [v["price"] for v in variants]
        v_cmps = [v["compare_at_price"] for v in variants if v["compare_at_price"] is not None]
        price_min = min(v_prices)
        price_max = max(v_prices)
        cmp_min = min(v_cmps) if v_cmps else None
        cmp_max = max(v_cmps) if v_cmps else None
        discount_pct = round((1 - price_min / cmp_min) * 100) if (cmp_min and cmp_min > price_min) else 0
        price_tier_slug, price_tier_label = get_price_tier(price_min)

        # Step 5: Categories
        primary_cat, cat_ids = assign_categories(team, product_type, audience, season_group, is_custom)

        # Step 6: Clean tags (remove source-site branding)
        raw_tags = p.get("tags") or []
        clean_tags: list[str] = []
        for t in raw_tags:
            tl = str(t).strip().lower()
            if not tl or any(b in tl for b in BANNED_TAG_SUBSTRINGS):
                stats["stripped_banned_tags"] += 1
                continue
            clean_tags.append(str(t).strip())

        # Step 7: Card media
        primary_image = images[0]["url"]
        hover_image = images[1]["url"] if len(images) >= 2 else None
        if hover_image:
            stats["has_hover_back_image"] += 1

        # Step 8: Style group key (groups Home/Away/Third/colorways of same team + type + audience + season + player)
        sg_player = slugify(player) if player else ("custom" if is_custom else "blank")
        style_group_key = f"{slugify(team)}|{product_type}|{audience}|{season_group}|{sg_player}"

        # Step 9: Personalization metadata
        personalization = {
            "enabled": is_custom or bool(player_presets),
            "mode": "player_select_or_custom" if player_presets else ("custom_text" if is_custom else "none"),
            "max_name_length": 12 if is_custom else None,
            "max_number_digits": 2 if is_custom else None,
            "player_presets": player_presets,
        }

        title = (p.get("title") or "").strip()

        cleaned_full.append({
            "id": p["id"],
            "slug": p.get("slug") or p["id"],
            "sku": sku,
            "title": title,
            "subtitle": p.get("subtitle"),
            "description_html": p.get("description_html"),
            "description_text": p.get("description_text"),
            "status": "publish",
            "primary_category_id": primary_cat,
            "category_ids": cat_ids,
            "filters": {
                "product_type": {"slug": product_type, "label": PRODUCT_TYPE_LABELS[product_type]},
                "team": {"slug": slugify(team), "label": team},
                "league": {
                    "slug": "world-cup-2026" if team in NATIONAL_TEAMS else CLUB_LEAGUE_MAP.get(team, "other-clubs"),
                    "label": "National Teams" if team in NATIONAL_TEAMS else CLUB_LEAGUE_MAP.get(team, "other-clubs").replace("-", " ").title(),
                },
                "audience": {"slug": audience, "label": AUDIENCE_LABELS[audience]},
                "edition": {"slug": edition, "label": EDITION_LABELS[edition]},
                "cut": {"slug": cut, "label": CUT_LABELS[cut]},
                "sleeve": {"slug": sleeve, "label": SLEEVE_LABELS[sleeve]} if sleeve else None,
                "player": {"slug": slugify(player), "label": player} if player else None,
                "season": season_str,
                "season_group": {"slug": season_group, "label": SEASON_GROUP_LABELS[season_group]},
                "color_family": {
                    "slug": color_family_slug,
                    "label": cf_label,
                    "hex": cf_hex,
                    "is_dark": cf_is_dark,
                    "raw_color": raw_color_label,
                },
                "sizes": norm_sizes,
                "price_tier": {"slug": price_tier_slug, "label": price_tier_label},
                "is_custom": is_custom,
                "material": (p.get("attributes") or {}).get("material"),
            },
            "price": {
                "currency": "USD",
                "min": price_min,
                "max": price_max,
                "compare_at_min": cmp_min,
                "compare_at_max": cmp_max,
                "discount_pct": discount_pct,
                "source_currency": (p.get("price") or {}).get("source_currency"),
                "source_min": (p.get("price") or {}).get("source_min"),
            },
            "inventory": {
                "available": True,
                "manage_stock": False,
                "stock_status": "instock",
            },
            "options": [{"name": "Size", "values": norm_sizes}],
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
                    "alt": im.get("alt") or title,
                    "width": im.get("width"),
                    "height": im.get("height"),
                    "bytes": im.get("bytes"),
                    "md5": im.get("md5"),
                }
                for idx, im in enumerate(images)
            ],
            "style_group": {
                "key": style_group_key,
                "siblings": [],
            },
            "personalization": personalization,
            "sizing_guide": {
                "audience_guide_id": audience,
                "cut_profile": CUT_PROFILES[cut],
            },
            "tags": clean_tags,
            "source": {
                "site": p.get("source_site"),
                "id": p.get("source_id"),
                "sku": p.get("sku"),
                "url": p.get("source_url"),
                "title": p.get("source_title"),
                "scraped_at": p.get("scraped_at"),
            },
        })

    # Disambiguate any duplicate titles across full catalog
    stats["disambiguated_duplicate_titles"] = disambiguate_duplicate_titles(cleaned_full)

    # Create deep-ish copies for launch subset (independent style_group siblings)
    launch_products = [json.loads(json.dumps(p)) for p in cleaned_full if is_launch_core_sku(p)]

    full_categories, full_facets, full_sg_stats = compute_style_groups_and_facets(cleaned_full)
    launch_categories, launch_facets, launch_sg_stats = compute_style_groups_and_facets(launch_products)

    now_iso = datetime.now(timezone.utc).isoformat(timespec="seconds")

    full_meta = {
        "schema": "soccer-clean-v1",
        "tier": "full-backup",
        "generated_at": now_iso,
        "source_catalog": str(source_path),
        "currency": "USD",
        "counts": {
            "raw_products": stats["raw_total"],
            "excluded_products": len(excluded),
            "clean_products": len(cleaned_full),
            "categories": len(full_categories),
            "variants": sum(p["variant_count"] for p in cleaned_full),
            "images": sum(p["image_count"] for p in cleaned_full),
            "custom_jerseys": sum(1 for p in cleaned_full if p["filters"]["is_custom"]),
            "has_hover_back_image": sum(1 for p in cleaned_full if p["card_media"]["hover_image"]),
            **full_sg_stats,
        },
        "cleaning_stats": dict(sorted(stats.items())),
    }

    launch_meta = {
        "schema": "soccer-clean-v1",
        "tier": "launch-core",
        "generated_at": now_iso,
        "source_catalog": str(source_path),
        "currency": "USD",
        "selection_criteria": {
            "seasons": ["2026/27 & World Cup 2026", "2025/26"],
            "national_teams": sorted(LAUNCH_NATIONAL_TEAMS),
            "popular_clubs": sorted(LAUNCH_POPULAR_CLUBS),
            "exclude_retired_legend_modern_prints": sorted(RETIRED_LEGEND_PLAYERS),
        },
        "counts": {
            "clean_products": len(launch_products),
            "categories": len(launch_categories),
            "variants": sum(p["variant_count"] for p in launch_products),
            "images": sum(p["image_count"] for p in launch_products),
            "custom_jerseys": sum(1 for p in launch_products if p["filters"]["is_custom"]),
            "has_hover_back_image": sum(1 for p in launch_products if p["card_media"]["hover_image"]),
            **launch_sg_stats,
        },
    }

    # Write outputs
    output_dir.mkdir(parents=True, exist_ok=True)
    (output_dir / "catalog-full.json").write_text(
        json.dumps({"meta": full_meta, "categories": full_categories, "products": cleaned_full}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )
    (output_dir / "catalog-launch.json").write_text(
        json.dumps({"meta": launch_meta, "categories": launch_categories, "products": launch_products}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )
    (output_dir / "facets-full.json").write_text(
        json.dumps({"meta": full_meta, "categories": full_categories, "facets": full_facets}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )
    (output_dir / "facets-launch.json").write_text(
        json.dumps({"meta": launch_meta, "categories": launch_categories, "facets": launch_facets}, ensure_ascii=False, indent=2),
        encoding="utf-8",
    )
    (output_dir / "excluded-products.json").write_text(
        json.dumps(
            {
                "generated_at": now_iso,
                "total_excluded": len(excluded),
                "by_reason": {
                    "non_soccer_sport": stats["excluded_non_soccer_sport"],
                    "non_apparel_or_novelty": stats["excluded_non_apparel_or_novelty"],
                    "vintage_condition_orphan": stats["excluded_vintage_condition_orphan"],
                    "inactive_or_no_image": stats["excluded_inactive_or_no_image"],
                },
                "items": excluded,
            },
            ensure_ascii=False,
            indent=2,
        ),
        encoding="utf-8",
    )

    # Write Chinese QA report
    report_lines = [
        "# 足球独立站商品数据清洗与选品报告",
        "",
        f"- 生成时间：`{now_iso}`",
        f"- 原始输入：`{source_path}`（**{stats['raw_total']}** 件）",
        f"- 输出目录：`{output_dir}`",
        "",
        "## 1. 产出文件清单",
        "",
        "| 文件 | 商品数 | 变体数 | 用途 |",
        "| --- | ---: | ---: | --- |",
        f"| `catalog-full.json` | **{len(cleaned_full)}** | {full_meta['counts']['variants']} | 全量清洗备用库（所有有效足球商品，已完整标准化） |",
        f"| `catalog-launch.json` | **{len(launch_products)}** | {launch_meta['counts']['variants']} | 首批上架核心 SKU 库（2026 世界杯 + 25/26 & 26/27 热门球队） |",
        f"| `excluded-products.json` | **{len(excluded)}** | — | 剔除商品审计清单（含每条剔除原因与原链接） |",
        "| `facets-full.json` / `facets-launch.json` | — | — | 分类树与全部筛选维度统计快照 |",
        "",
        "## 2. 剔除与数据清洗统计",
        "",
        "| 项目 | 数量 | 说明 |",
        "| --- | ---: | --- |",
        f"| 原始商品总数 | {stats['raw_total']} | 源站抓取全量 |",
        f"| 剔除规则 1：非足球运动 | -{stats['excluded_non_soccer_sport']} | Rugby（72 件）、MLB 棒球、联名篮球/棒球服 |",
        f"| 剔除规则 2：非服装/异类周边 | -{stats['excluded_non_apparel_or_novelty']} | 鞋、玩偶、水壶、床品、毛巾、背包、足球、圣诞毛衣等 |",
        f"| 剔除规则 3：二手评级复古孤品 | -{stats['excluded_vintage_condition_orphan']} | 含 `Excellent / Mint / Very Good / Fair` 评级词的孤品（已保护 `Mint Green` 色） |",
        f"| **全量清洗保留（备用）** | **{len(cleaned_full)}** | 100% 有效足球服装/装备、100% 映射球队/联赛/标准尺码/色系 |",
        f"| 折叠超大球员下拉变体矩阵 | {stats['collapsed_player_dropdown_matrices']} 件 | 减少 {stats['variants_saved_from_matrix_collapse']} 条冗余变体，球员列表保留至 `personalization.player_presets` |",
        f"| 修复重名标题 | {stats['disambiguated_duplicate_titles']} 件 | 从 `slug` / 版型 / 袖长 / 人群自动回填区分信息 |",
        f"| 清理源站违规标签 | {stats['stripped_banned_tags']} 次 | 清除 `Pro Kit Vault`、`Shop ...`、`Personalised ...` 等源站词 |",
        f"| 尺码种类收敛 | 260 → **{len(full_facets['sizes'])}** | 统一为标准成人码 / 儿童岁数码 / 婴童月龄码 / 袜码 |",
        "",
        "## 3. 首批上架核心库（`catalog-launch.json`）选品口径",
        "",
        f"- **总商品数**：**{len(launch_products)}** 件（目标区间 2,500–3,500，变体数 {launch_meta['counts']['variants']}）",
        "- **赛季范围**：仅保留 `2026/27 & World Cup 2026` 与 `2025/26` 当前/即将到来赛季",
        f"- **国家队范围（{len(LAUNCH_NATIONAL_TEAMS)} 支主力队）**：{', '.join(sorted(LAUNCH_NATIONAL_TEAMS))}",
        f"- **热门俱乐部范围（{len(LAUNCH_POPULAR_CLUBS)} 支五大联赛 + MLS 豪门）**：{', '.join(sorted(LAUNCH_POPULAR_CLUBS))}",
        "- **去噪策略**：现代赛季（25/26–26/27）球衣上印退休传奇（Beckham / Zidane / Ronaldinho）的 SKU 保留在全量备用库，不占用首批核心上架位。",
        "",
        "### 首批核心库 — 品类分布（`pa_product_type`）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in launch_facets["product_types"]],
        "",
        "### 首批核心库 — 赛季分布（`pa_season_group`）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in launch_facets["season_groups"]],
        "",
        "### 首批核心库 — 人群分布（`pa_audience`）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in launch_facets["audiences"]],
        "",
        "### 首批核心库 — 版型分布（`pa_cut`）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in launch_facets["cuts"]],
        "",
        "### 首批核心库 — 款式版本分布（`pa_edition`）",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in launch_facets["editions"]],
        "",
        "### 首批核心库 — 色系分布（`pa_color_family`）",
        *[f"- **{x['label']}** (`{x['slug']}` / `{x['hex']}`): {x['count']} 件" for x in launch_facets["color_families"]],
        "",
        "### 首批核心库 — 价格带分布",
        *[f"- **{x['label']}** (`{x['slug']}`): {x['count']} 件" for x in launch_facets["price_tiers"]],
        "",
        "### 首批核心库 — Top 25 球队",
        *[f"- **{x['label']}**: {x['count']} 件" for x in launch_facets["teams_top_50"][:25]],
        "",
        "### 首批核心库 — Top 15 球星",
        *[f"- **{x['label']}**: {x['count']} 件" for x in launch_facets["players_top_50"][:15]],
        "",
    ]
    (output_dir / "cleaning-report.md").write_text("\n".join(report_lines), encoding="utf-8")

    return {"full": full_meta, "launch": launch_meta}


def main() -> None:
    parser = argparse.ArgumentParser(description="Clean and segment soccer catalog for WooCommerce.")
    parser.add_argument("--source", type=Path, default=DEFAULT_SOURCE)
    parser.add_argument("--output-dir", type=Path, default=DEFAULT_OUTPUT_DIR)
    args = parser.parse_args()
    summary = run_cleaning(args.source, args.output_dir)
    print(json.dumps(summary, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()

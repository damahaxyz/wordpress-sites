<?php
// Import the soccer product category tree (55 categories) into production store C (www.jerseysmiths.com) only.
if (get_current_blog_id() !== 3 || untrailingslashit(home_url()) !== 'https://www.jerseysmiths.com') {
    WP_CLI::error('Run this import with --url=https://www.jerseysmiths.com on store C (blog_id=3).');
}
if (!taxonomy_exists('product_cat') || !is_taxonomy_hierarchical('product_cat')) {
    WP_CLI::error('WooCommerce product categories are not available.');
}

// Ordered category tree matching data/soccer-clean/facets-launch.json (55 categories).
$categories = [
    // 1. 2026 World Cup (24 national teams)
    ['slug' => 'world-cup-2026', 'name' => '2026 World Cup', 'parent' => null, 'order' => 0,
     'description' => 'Shop 2026 World Cup and international national team jerseys, kids kits, and training wear.'],
    ['slug' => 'england', 'name' => 'England', 'parent' => 'world-cup-2026', 'order' => 1,
     'description' => "Shop England national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'france', 'name' => 'France', 'parent' => 'world-cup-2026', 'order' => 2,
     'description' => "Shop France national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'spain', 'name' => 'Spain', 'parent' => 'world-cup-2026', 'order' => 3,
     'description' => "Shop Spain national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'brazil', 'name' => 'Brazil', 'parent' => 'world-cup-2026', 'order' => 4,
     'description' => "Shop Brazil national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'portugal', 'name' => 'Portugal', 'parent' => 'world-cup-2026', 'order' => 5,
     'description' => "Shop Portugal national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'germany', 'name' => 'Germany', 'parent' => 'world-cup-2026', 'order' => 6,
     'description' => "Shop Germany national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'argentina', 'name' => 'Argentina', 'parent' => 'world-cup-2026', 'order' => 7,
     'description' => "Shop Argentina national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'italy', 'name' => 'Italy', 'parent' => 'world-cup-2026', 'order' => 8,
     'description' => "Shop Italy national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'belgium', 'name' => 'Belgium', 'parent' => 'world-cup-2026', 'order' => 9,
     'description' => "Shop Belgium national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'mexico', 'name' => 'Mexico', 'parent' => 'world-cup-2026', 'order' => 10,
     'description' => "Shop Mexico national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'netherlands', 'name' => 'Netherlands', 'parent' => 'world-cup-2026', 'order' => 11,
     'description' => "Shop Netherlands national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'denmark', 'name' => 'Denmark', 'parent' => 'world-cup-2026', 'order' => 12,
     'description' => "Shop Denmark national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'senegal', 'name' => 'Senegal', 'parent' => 'world-cup-2026', 'order' => 13,
     'description' => "Shop Senegal national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'japan', 'name' => 'Japan', 'parent' => 'world-cup-2026', 'order' => 14,
     'description' => "Shop Japan national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'croatia', 'name' => 'Croatia', 'parent' => 'world-cup-2026', 'order' => 15,
     'description' => "Shop Croatia national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'colombia', 'name' => 'Colombia', 'parent' => 'world-cup-2026', 'order' => 16,
     'description' => "Shop Colombia national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'morocco', 'name' => 'Morocco', 'parent' => 'world-cup-2026', 'order' => 17,
     'description' => "Shop Morocco national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'usa', 'name' => 'USA', 'parent' => 'world-cup-2026', 'order' => 18,
     'description' => "Shop USA national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'nigeria', 'name' => 'Nigeria', 'parent' => 'world-cup-2026', 'order' => 19,
     'description' => "Shop Nigeria national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'scotland', 'name' => 'Scotland', 'parent' => 'world-cup-2026', 'order' => 20,
     'description' => "Shop Scotland national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'canada', 'name' => 'Canada', 'parent' => 'world-cup-2026', 'order' => 21,
     'description' => "Shop Canada national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'switzerland', 'name' => 'Switzerland', 'parent' => 'world-cup-2026', 'order' => 22,
     'description' => "Shop Switzerland national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'south-korea', 'name' => 'South Korea', 'parent' => 'world-cup-2026', 'order' => 23,
     'description' => "Shop South Korea national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],
    ['slug' => 'uruguay', 'name' => 'Uruguay', 'parent' => 'world-cup-2026', 'order' => 24,
     'description' => "Shop Uruguay national team home, away, and training soccer jerseys in men's, women's, and kids' sizes."],

    // 2. Clubs (6 leagues -> 20 popular clubs)
    ['slug' => 'clubs', 'name' => 'Clubs', 'parent' => null, 'order' => 1,
     'description' => 'Shop European Big Five, MLS, and world football club jerseys and training gear.'],

    // Premier League
    ['slug' => 'premier-league', 'name' => 'Premier League', 'parent' => 'clubs', 'order' => 0,
     'description' => 'Shop Premier League soccer club jerseys, kits, and training apparel.'],
    ['slug' => 'liverpool', 'name' => 'Liverpool', 'parent' => 'premier-league', 'order' => 0,
     'description' => 'Shop Liverpool home, away, third, kids, and training soccer kits.'],
    ['slug' => 'manchester-united', 'name' => 'Manchester United', 'parent' => 'premier-league', 'order' => 1,
     'description' => 'Shop Manchester United home, away, third, kids, and training soccer kits.'],
    ['slug' => 'manchester-city', 'name' => 'Manchester City', 'parent' => 'premier-league', 'order' => 2,
     'description' => 'Shop Manchester City home, away, third, kids, and training soccer kits.'],
    ['slug' => 'arsenal', 'name' => 'Arsenal', 'parent' => 'premier-league', 'order' => 3,
     'description' => 'Shop Arsenal home, away, third, kids, and training soccer kits.'],
    ['slug' => 'chelsea', 'name' => 'Chelsea', 'parent' => 'premier-league', 'order' => 4,
     'description' => 'Shop Chelsea home, away, third, kids, and training soccer kits.'],
    ['slug' => 'tottenham-hotspur', 'name' => 'Tottenham Hotspur', 'parent' => 'premier-league', 'order' => 5,
     'description' => 'Shop Tottenham Hotspur home, away, third, kids, and training soccer kits.'],
    ['slug' => 'newcastle-united', 'name' => 'Newcastle United', 'parent' => 'premier-league', 'order' => 6,
     'description' => 'Shop Newcastle United home, away, third, kids, and training soccer kits.'],

    // La Liga
    ['slug' => 'la-liga', 'name' => 'La Liga', 'parent' => 'clubs', 'order' => 1,
     'description' => 'Shop La Liga soccer club jerseys, kits, and training apparel.'],
    ['slug' => 'real-madrid', 'name' => 'Real Madrid', 'parent' => 'la-liga', 'order' => 0,
     'description' => 'Shop Real Madrid home, away, third, kids, and training soccer kits.'],
    ['slug' => 'barcelona', 'name' => 'Barcelona', 'parent' => 'la-liga', 'order' => 1,
     'description' => 'Shop Barcelona home, away, third, kids, and training soccer kits.'],
    ['slug' => 'atletico-madrid', 'name' => 'Atletico Madrid', 'parent' => 'la-liga', 'order' => 2,
     'description' => 'Shop Atletico Madrid home, away, third, kids, and training soccer kits.'],

    // Bundesliga
    ['slug' => 'bundesliga', 'name' => 'Bundesliga', 'parent' => 'clubs', 'order' => 2,
     'description' => 'Shop Bundesliga soccer club jerseys, kits, and training apparel.'],
    ['slug' => 'bayern-munich', 'name' => 'Bayern Munich', 'parent' => 'bundesliga', 'order' => 0,
     'description' => 'Shop Bayern Munich home, away, third, kids, and training soccer kits.'],
    ['slug' => 'borussia-dortmund', 'name' => 'Borussia Dortmund', 'parent' => 'bundesliga', 'order' => 1,
     'description' => 'Shop Borussia Dortmund home, away, third, kids, and training soccer kits.'],

    // Serie A
    ['slug' => 'serie-a', 'name' => 'Serie A', 'parent' => 'clubs', 'order' => 3,
     'description' => 'Shop Serie A soccer club jerseys, kits, and training apparel.'],
    ['slug' => 'ac-milan', 'name' => 'AC Milan', 'parent' => 'serie-a', 'order' => 0,
     'description' => 'Shop AC Milan home, away, third, kids, and training soccer kits.'],
    ['slug' => 'juventus', 'name' => 'Juventus', 'parent' => 'serie-a', 'order' => 1,
     'description' => 'Shop Juventus home, away, third, kids, and training soccer kits.'],
    ['slug' => 'inter-milan', 'name' => 'Inter Milan', 'parent' => 'serie-a', 'order' => 2,
     'description' => 'Shop Inter Milan home, away, third, kids, and training soccer kits.'],

    // Ligue 1
    ['slug' => 'ligue-1', 'name' => 'Ligue 1', 'parent' => 'clubs', 'order' => 4,
     'description' => 'Shop Ligue 1 soccer club jerseys, kits, and training apparel.'],
    ['slug' => 'paris-saint-germain', 'name' => 'Paris Saint-Germain', 'parent' => 'ligue-1', 'order' => 0,
     'description' => 'Shop Paris Saint-Germain home, away, third, kids, and training soccer kits.'],
    ['slug' => 'marseille', 'name' => 'Marseille', 'parent' => 'ligue-1', 'order' => 1,
     'description' => 'Shop Marseille home, away, third, kids, and training soccer kits.'],

    // MLS & Americas
    ['slug' => 'mls-and-americas', 'name' => 'MLS & Americas', 'parent' => 'clubs', 'order' => 5,
     'description' => 'Shop MLS & Americas soccer club jerseys, kits, and training apparel.'],
    ['slug' => 'inter-miami-cf', 'name' => 'Inter Miami CF', 'parent' => 'mls-and-americas', 'order' => 0,
     'description' => 'Shop Inter Miami CF home, away, third, kids, and training soccer kits.'],
    ['slug' => 'lafc', 'name' => 'LAFC', 'parent' => 'mls-and-americas', 'order' => 1,
     'description' => 'Shop LAFC home, away, third, kids, and training soccer kits.'],
    ['slug' => 'la-galaxy', 'name' => 'LA Galaxy', 'parent' => 'mls-and-americas', 'order' => 2,
     'description' => 'Shop LA Galaxy home, away, third, kids, and training soccer kits.'],

    // 3. Thematic categories
    ['slug' => 'kids-youth', 'name' => 'Kids & Youth Kits', 'parent' => null, 'order' => 2,
     'description' => 'Youth soccer jerseys, mini kits, and full top-and-shorts sets for young fans.'],
    ['slug' => 'training-tracksuits', 'name' => 'Training & Tracksuits', 'parent' => null, 'order' => 3,
     'description' => 'Pre-match tops, drill shirts, tracksuits, anthem jackets, hoodies, shorts, and pants.'],
    ['slug' => 'custom-jerseys', 'name' => 'Custom Jerseys', 'parent' => null, 'order' => 4,
     'description' => 'Personalize your soccer jersey with custom name and number printing.'],
];

function soccer_category_snapshot(int $site_id): array {
    switch_to_blog($site_id);
    try {
        $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'term_id']);
        if (is_wp_error($terms)) {
            WP_CLI::error($terms->get_error_message());
        }
        return array_map(
            static fn($t) => [$t->term_id, $t->name, $t->slug, $t->parent, $t->count],
            $terms
        );
    } finally {
        restore_current_blog();
    }
}

$other_sites_before = [
    1 => soccer_category_snapshot(1),
    2 => soccer_category_snapshot(2),
];

$slug_to_id = [];
$created = 0;
$kept = 0;

foreach ($categories as $item) {
    $slug = $item['slug'];
    $name = $item['name'];
    $parent_slug = $item['parent'];
    $parent_id = $parent_slug ? ($slug_to_id[$parent_slug] ?? 0) : 0;
    if ($parent_slug && $parent_id <= 0) {
        WP_CLI::error('Parent category missing for ' . $slug . ': ' . $parent_slug);
    }

    $existing = get_term_by('slug', $slug, 'product_cat');
    if ($existing && !is_wp_error($existing)) {
        if (wp_specialchars_decode($existing->name, ENT_QUOTES) !== $name || (int) $existing->parent !== $parent_id) {
            WP_CLI::error(sprintf(
                'Existing category conflict for slug=%s (got name=%s parent=%d, expected name=%s parent=%d)',
                $slug,
                $existing->name,
                $existing->parent,
                $name,
                $parent_id
            ));
        }
        $term_id = (int) $existing->term_id;
        update_term_meta($term_id, 'order', (int) $item['order']);
        $kept++;
    } else {
        $res = wp_insert_term($name, 'product_cat', [
            'slug'        => $slug,
            'parent'      => $parent_id,
            'description' => $item['description'],
        ]);
        if (is_wp_error($res)) {
            WP_CLI::error('Failed creating ' . $slug . ': ' . $res->get_error_message());
        }
        $term_id = (int) $res['term_id'];
        update_term_meta($term_id, 'order', (int) $item['order']);
        $created++;
    }
    $slug_to_id[$slug] = $term_id;
}

// Verify all 55 categories exist with exact hierarchy
foreach ($categories as $item) {
    $term = get_term_by('slug', $item['slug'], 'product_cat');
    $expected_parent = $item['parent'] ? $slug_to_id[$item['parent']] : 0;
    if (!$term || is_wp_error($term)
        || wp_specialchars_decode($term->name, ENT_QUOTES) !== $item['name']
        || (int) $term->parent !== $expected_parent) {
        WP_CLI::error('Verification failed for category: ' . $item['slug']);
    }
}

// Ensure Store A (1) and Store B (2) were completely untouched
foreach ($other_sites_before as $site_id => $before) {
    if (soccer_category_snapshot($site_id) !== $before) {
        WP_CLI::error('Another store changed during import; inspect site ' . $site_id);
    }
}

clean_taxonomy_cache('product_cat');
WP_CLI::success(sprintf(
    'Verified %d soccer product categories on store C (www.jerseysmiths.com); created=%d, existing=%d. Store A/B unchanged.',
    count($categories),
    $created,
    $kept
));

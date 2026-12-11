<?php
/** Run with WP-CLI eval and require this file on a local WooCommerce site. */
declare(strict_types=1);

use SitemapControl\Product_Category_SEO;
use SitemapControl\Settings;

if (wp_get_environment_type() !== 'local' || !class_exists(Product_Category_SEO::class)) {
    throw new RuntimeException('Run on a local site with SEO Control loaded.');
}

$check = static function (bool $ok, string $label): void {
    if (!$ok) {
        throw new RuntimeException($label);
    }
};
$prior = get_option(Settings::OPTION, null);
$original_query = $GLOBALS['wp_query'];
$original_get = $_GET;
$original_post = $_POST;
$terms = [];
$product = null;
$limit = static fn(): int => 2;

try {
    foreach (['Parent', 'Child', 'Empty'] as $label) {
        $args = $label === 'Child' ? ['parent' => $terms['Parent']->term_id] : [];
        $term = wp_insert_term('Category SEO QA ' . $label . ' ' . wp_generate_password(8, false), 'product_cat', $args);
        $check(!is_wp_error($term), 'Created fixture category');
        $terms[$label] = get_term($term['term_id'], 'product_cat');
    }
    $parent = $terms['Parent'];
    $child = $terms['Child'];
    $empty = $terms['Empty'];
    $product = new WC_Product_Simple();
    $product->set_name('Category SEO QA Product');
    $product->set_status('publish');
    $product->set_regular_price('10');
    $product->set_category_ids([$child->term_id]);
    $product->save();
    wc_recount_after_stock_change($product);
    $parent_url = get_term_link($parent);
    $child_url = get_term_link($child);
    $empty_url = get_term_link($empty);
    $selection = ['cv_filter' => ['edition' => ['icon-edition']]];
    $featured = \SitemapControl\Featured_URLs::normalize([add_query_arg($selection, $parent_url)], Settings::defaults())['urls'];
    $check(count($featured) === 1, 'Fixture category filter can be featured');
    update_option(Settings::OPTION, array_replace(Settings::defaults(), ['product_category_seo' => true, 'featured_urls' => $featured]));

    $admin = get_user_by('login', get_super_admins()[0]);
    wp_set_current_user($admin->ID);
    $_POST = [
        'seo_control_category_nonce' => wp_create_nonce('seo_control_category_nonce'),
        Product_Category_SEO::TITLE => wp_slash('QA Jerseys'),
        Product_Category_SEO::DESCRIPTION => wp_slash('Category & "collection".'),
    ];
    do_action('edited_product_cat', $parent->term_id);
    $check(get_term_meta($parent->term_id, Product_Category_SEO::DESCRIPTION, true) === 'Category & "collection".', 'Editor saves exact plain text');
    unset($_POST['seo_control_category_nonce']);
    $_POST[Product_Category_SEO::DESCRIPTION] = 'Invalid edit';
    do_action('edited_product_cat', $parent->term_id);
    $check(get_term_meta($parent->term_id, Product_Category_SEO::DESCRIPTION, true) !== 'Invalid edit', 'Editor requires a nonce');

    $select = static function (WP_Term $term, array $query = [], int $page = 1): void {
        $_GET = wp_slash($query);
        $GLOBALS['wp_query'] = new WP_Query(['product_cat' => $term->slug, 'post_type' => 'product', 'paged' => $page]);
    };
    $head = static function (): string {
        ob_start();
        Product_Category_SEO::head();
        return ob_get_clean();
    };
    $select($parent);
    $html = $head();
    $site_name = sanitize_text_field(apply_filters('seo_control_site_title_name', get_bloginfo('name', 'raw')));
    $check(wp_get_document_title() === esc_html('QA Jerseys | ' . $site_name), 'Custom category title gets the site suffix');
    $check(str_contains($html, '<meta name="description" content="Category &amp; &quot;collection&quot;."'), 'Description is escaped');
    $check(str_contains($html, '<link rel="canonical" href="' . esc_url($parent_url) . '"'), 'Parent is self-canonical');
    $check(Product_Category_SEO::robots([]) === [], 'Parent with populated descendants is indexable');

    $select($parent, [], 2);
    $check(str_ends_with(wp_get_document_title(), esc_html(' | ' . $site_name)), 'The automatic site suffix follows the page number');
    $check(str_contains($head(), 'page/2') || str_contains($head(), 'paged=2'), 'Pagination points to itself');
    $check(!str_contains($head(), '<meta name="description"'), 'Pagination avoids repeated first-page description');
    $select($parent, ['orderby' => 'price']);
    $check(Product_Category_SEO::robots([]) === ['noindex' => true] && str_contains($head(), esc_url($parent_url)), 'Sorting generates noindex and clean canonical');
    $select($child, $selection);
    $check(Product_Category_SEO::robots([]) === ['noindex' => true], 'Unlisted filters generate noindex');
    $select($parent, $selection + ['utm_source' => 'sample']);
    $check(Product_Category_SEO::robots([]) === [] && str_contains($head(), esc_url($featured[0])), 'Featured category filters retain a normalized canonical and indexability');
    $metadata = static function (array $copy, WP_Term $term, string $url, array $query) use ($parent, $featured, $selection): array {
        return $term->term_id === $parent->term_id && $url === $featured[0] && $query === $selection
            ? ['title' => 'QA Icon Edition Jerseys', 'description' => 'Compare Icon Edition designs and sizes.']
            : $copy;
    };
    add_filter('seo_control_featured_category_metadata', $metadata, 10, 4);
    try {
        $check(wp_get_document_title() === esc_html('QA Icon Edition Jerseys | ' . $site_name), 'Featured category uses dedicated title');
        $check(str_contains($head(), '<meta name="description" content="Compare Icon Edition designs and sizes."'), 'Featured category uses dedicated description');
        $check(str_contains($head(), '<meta property="og:title" content="' . esc_attr('QA Icon Edition Jerseys | ' . $site_name) . '"'), 'Featured title is shared with Open Graph');
        $select($parent);
        $check(wp_get_document_title() === esc_html('QA Jerseys | ' . $site_name), 'Base category keeps the saved title');
        $check(!str_contains($head(), 'Compare Icon Edition designs and sizes.'), 'Base category keeps the saved description');
    } finally {
        remove_filter('seo_control_featured_category_metadata', $metadata, 10);
    }
    $select($empty);
    $check(Product_Category_SEO::robots([]) === ['noindex' => true], 'Empty category generates noindex');

    $shop_url = wc_get_page_permalink('shop');
    if (is_string($shop_url) && $shop_url !== '') {
        $shop_selection = ['cv_filter' => ['edition' => ['city-edition']]];
        $shop_featured = \SitemapControl\Featured_URLs::normalize([add_query_arg($shop_selection, $shop_url)], Settings::defaults())['urls'];
        $check(count($shop_featured) === 1, 'Fixture shop filter can be featured');
        update_option(Settings::OPTION, array_replace(Settings::defaults(), ['product_category_seo' => true, 'featured_urls' => array_merge($featured, $shop_featured)]));

        $select_shop = static function (array $query = [], int $page = 1): void {
            $_GET = wp_slash($query);
            $q = new WP_Query(['post_type' => 'product', 'paged' => $page]);
            $q->is_post_type_archive = true;
            $q->is_archive = true;
            $GLOBALS['wp_query'] = $q;
        };
        $shop_title_filter = static fn(string $title, string $f): string => $f !== '' ? 'City Edition Jerseys' : 'NBA Jerseys Shop';
        $shop_desc_filter = static fn(string $desc, string $f): string => $f !== '' ? 'City Edition collection summary.' : 'Browse all basketball jerseys.';
        add_filter('seo_control_shop_seo_title', $shop_title_filter, 10, 2);
        add_filter('seo_control_shop_meta_description', $shop_desc_filter, 10, 2);
        try {
            $select_shop();
            $shop_html = $head();
            $check(wp_get_document_title() === esc_html('NBA Jerseys Shop | ' . $site_name), 'Shop archive uses custom title and site suffix');
            $check(str_contains($shop_html, '<link rel="canonical" href="' . esc_url($shop_url) . '"'), 'Shop archive is self-canonical');
            $check(str_contains($shop_html, '<meta name="description" content="Browse all basketball jerseys."'), 'Shop archive outputs meta description');
            $check(Product_Category_SEO::robots([]) === [], 'Shop archive is indexable');

            $select_shop([], 2);
            $shop_p2 = $head();
            $check(str_contains($shop_p2, 'page/2') || str_contains($shop_p2, 'paged=2'), 'Shop pagination points to itself');
            $check(!str_contains($shop_p2, '<meta name="description"'), 'Shop pagination omits repeated page-1 description');

            $select_shop(['orderby' => 'price']);
            $shop_sort = $head();
            $check(Product_Category_SEO::robots([]) === ['noindex' => true] && str_contains($shop_sort, '<link rel="canonical" href="' . esc_url($shop_url) . '"'), 'Shop sorting gets noindex and clean canonical');

            $select_shop(['cv_filter' => ['size' => ['xl']]]);
            $check(Product_Category_SEO::robots([]) === ['noindex' => true], 'Unlisted shop filters get noindex');

            $select_shop(['hg_size' => ['xl', 'm']]);
            $check(Product_Category_SEO::robots([]) === ['noindex' => true], 'Unlisted HoopGrid hg_* shop filters get noindex');

            $hg_norm_a = \SitemapControl\Featured_URLs::normalize([$shop_url . '?hg_size[]=xl&hg_size[]=m&hg_size[]=m'], Settings::defaults())['urls'];
            $hg_norm_b = \SitemapControl\Featured_URLs::normalize([$shop_url . '?hg_size[0]=m&hg_size[1]=xl'], Settings::defaults())['urls'];
            $check(count($hg_norm_a) === 1 && $hg_norm_a === $hg_norm_b, 'Featured URLs normalize generic multi-value filter arrays');

            $custom_pattern = static fn(string $p): string => '/^(?:orderby|brand_facet)$/';
            add_filter('seo_control_catalog_query_pattern', $custom_pattern);
            try {
                $select_shop(['brand_facet' => 'retro']);
                $check(Product_Category_SEO::robots([]) === ['noindex' => true], 'Custom theme catalog query pattern triggers noindex');
            } finally {
                remove_filter('seo_control_catalog_query_pattern', $custom_pattern);
            }

            $select_shop($shop_selection + ['utm_source' => 'sample']);
            $shop_feat_html = $head();
            $check(Product_Category_SEO::robots([]) === [] && str_contains($shop_feat_html, '<link rel="canonical" href="' . esc_url($shop_featured[0]) . '"'), 'Featured shop filter stays indexable with normalized canonical');
            $check(wp_get_document_title() === esc_html('City Edition Jerseys | ' . $site_name), 'Featured shop filter uses dedicated title');
            $check(str_contains($shop_feat_html, '<meta name="description" content="City Edition collection summary."'), 'Featured shop filter outputs dedicated description');
        } finally {
            remove_filter('seo_control_shop_seo_title', $shop_title_filter, 10);
            remove_filter('seo_control_shop_meta_description', $shop_desc_filter, 10);
        }
    }

    add_filter('wp_sitemaps_max_urls', $limit);
    $provider = new WP_Sitemaps_Taxonomies();
    $urls = [];
    for ($page = 1; $page <= $provider->get_max_num_pages('product_cat'); $page++) {
        $urls = array_merge($urls, array_column($provider->get_url_list($page, 'product_cat'), 'loc'));
    }
    $check(count($urls) === count(array_unique($urls)), 'Sitemap has no duplicates across pages');
    $check(in_array($parent_url, $urls, true) && in_array($child_url, $urls, true) && !in_array($empty_url, $urls, true), 'Sitemap includes populated parents and children, excludes empty terms');
    update_option(Settings::OPTION, Settings::defaults());
    $select($parent);
    $check($head() === '' && Product_Category_SEO::robots([]) === [], 'Per-site switch opts out of archive changes');
    fwrite(STDOUT, "Passed product category SEO integration checks.\n");
} finally {
    remove_filter('wp_sitemaps_max_urls', $limit);
    $GLOBALS['wp_query'] = $original_query;
    $_GET = $original_get;
    $_POST = $original_post;
    if ($product && $product->get_id()) {
        $product->delete(true);
    }
    foreach (array_reverse($terms) as $term) {
        wp_delete_term($term->term_id, 'product_cat');
    }
    $prior === null ? delete_option(Settings::OPTION) : update_option(Settings::OPTION, $prior);
}

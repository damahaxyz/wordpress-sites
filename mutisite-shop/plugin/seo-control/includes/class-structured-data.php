<?php
/** Network-wide JSON-LD structured data for Homepage, Static Pages, and WooCommerce Shop. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Structured_Data {
    public static function boot(): void {
        add_action('wp_head', [self::class, 'output'], 20);
    }

    public static function output(): void {
        if (is_preview()
            || !Plugin::meta_output_enabled(true)
            || current_theme_supports('seo-control-structured-data')
            || function_exists('courtvoro_structured_data')
            || !apply_filters('seo_control_structured_data_enabled', true)) {
            return;
        }

        $brand = Settings::site_name();
        $home = home_url('/');
        $graph = [];

        if (is_front_page()) {
            $org_id = $home . '#organization';
            $org = [
                '@type' => 'Organization',
                '@id' => $org_id,
                'name' => $brand,
                'url' => $home,
            ];
            $image = Settings::default_og_image(false);
            if ($image !== '') {
                $org['image'] = $image;
            }
            $graph[] = $org;

            $search_args = ['s' => '{search_term_string}'];
            if (class_exists('WooCommerce')) {
                $search_args['post_type'] = 'product';
            }
            $graph[] = [
                '@type' => 'WebSite',
                '@id' => $home . '#website',
                'url' => $home,
                'name' => $brand,
                'publisher' => ['@id' => $org_id],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => [
                        '@type' => 'EntryPoint',
                        'urlTemplate' => add_query_arg($search_args, $home),
                    ],
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        }

        if (is_singular('page') && !is_front_page() && !Site_SEO::is_transactional_page()) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post && $post->post_status === 'publish' && $post->post_password === '') {
                $page_url = (string) wp_get_canonical_url($post);
                $page_label = trim(wp_strip_all_tags(html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                if ($page_url !== '' && $page_label !== '') {
                    $graph[] = [
                        '@type' => 'BreadcrumbList',
                        '@id' => $page_url . '#breadcrumb',
                        'itemListElement' => [
                            [
                                '@type' => 'ListItem',
                                'position' => 1,
                                'name' => __('Home', 'sitemap-control'),
                                'item' => $home,
                            ],
                            [
                                '@type' => 'ListItem',
                                'position' => 2,
                                'name' => $page_label,
                                'item' => $page_url,
                            ],
                        ],
                    ];
                }
            }
        }

        if (function_exists('is_shop') && is_shop() && !is_search() && function_exists('wc_get_page_permalink')) {
            $shop_url = (string) wc_get_page_permalink('shop');
            if ($shop_url !== '') {
                $items = [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => __('Home', 'sitemap-control'),
                        'item' => $home,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => __('Shop', 'sitemap-control'),
                        'item' => $shop_url,
                    ],
                ];
                $extra = apply_filters('seo_control_shop_breadcrumb_item', null, $shop_url);
                if (is_array($extra) && !empty($extra['name']) && !empty($extra['item'])) {
                    $items[] = [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => sanitize_text_field((string) $extra['name']),
                        'item' => esc_url_raw((string) $extra['item']),
                    ];
                }
                $graph[] = [
                    '@type' => 'BreadcrumbList',
                    '@id' => $shop_url . '#breadcrumb',
                    'itemListElement' => $items,
                ];
            }
        }

        /** Themes can append site-specific schema nodes (e.g., FAQPage) to the shared graph. */
        $graph = (array) apply_filters('seo_control_structured_data_graph', $graph);
        if (!$graph) {
            return;
        }
        $payload = [
            '@context' => 'https://schema.org',
            '@graph' => array_values($graph),
        ];
        printf("<script type=\"application/ld+json\">%s</script>\n", wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}

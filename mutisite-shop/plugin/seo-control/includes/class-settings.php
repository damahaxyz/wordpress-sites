<?php
/** Site-local settings and content resolution. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Settings {
    public const OPTION = 'sitemap_control_settings';

    public static function defaults(): array {
        return [
            'enabled' => true,
            'auto_woocommerce' => true,
            'manual_ids' => [],
            'excluded_post_types' => [],
            'excluded_taxonomies' => [],
            'include_authors' => true,
            'manual_noindex' => false,
            'featured_urls' => [],
            'product_category_seo' => false,
            'home_seo_title' => '',
            'home_meta_description' => '',
            'default_og_image' => '',
        ];
    }

    public static function get(): array {
        $stored = get_option(self::OPTION, []);
        $settings = array_replace(self::defaults(), is_array($stored) ? $stored : []);
        foreach (['enabled', 'auto_woocommerce', 'include_authors', 'manual_noindex', 'product_category_seo'] as $key) {
            $settings[$key] = (bool) $settings[$key];
        }
        $settings['home_seo_title'] = sanitize_text_field((string) $settings['home_seo_title']);
        $settings['home_meta_description'] = sanitize_text_field((string) $settings['home_meta_description']);
        $settings['default_og_image'] = esc_url_raw((string) $settings['default_og_image']);
        $settings['manual_ids'] = self::ids($settings['manual_ids']);
        foreach (['excluded_post_types', 'excluded_taxonomies'] as $key) {
            $settings[$key] = is_array($settings[$key]) ? array_values(array_filter($settings[$key], 'is_string')) : [];
        }
        $settings['featured_urls'] = Featured_URLs::normalize($settings['featured_urls'], $settings)['urls'];
        return $settings;
    }

    public static function site_name(): string {
        return sanitize_text_field((string) apply_filters('seo_control_site_title_name', get_bloginfo('name', 'raw')));
    }

    public static function default_og_image(bool $include_shop_thumb = false): string {
        $settings = self::get();
        if ($settings['default_og_image'] !== '') {
            return $settings['default_og_image'];
        }
        $filtered = esc_url_raw((string) apply_filters('seo_control_default_og_image', ''));
        if ($filtered !== '') {
            return $filtered;
        }
        if ($include_shop_thumb && function_exists('wc_get_page_id')) {
            $shop_id = (int) wc_get_page_id('shop');
            if ($shop_id > 0) {
                $shop_thumb = (string) get_the_post_thumbnail_url($shop_id, 'full');
                if ($shop_thumb !== '') {
                    return esc_url_raw($shop_thumb);
                }
            }
        }
        $logo_id = (int) get_theme_mod('custom_logo', 0);
        if ($logo_id > 0) {
            $logo = (string) wp_get_attachment_image_url($logo_id, 'full');
            if ($logo !== '') {
                return esc_url_raw($logo);
            }
        }
        $icon = (string) get_site_icon_url(512);
        return $icon !== '' ? esc_url_raw($icon) : '';
    }

    public static function post_types(): array {
        $types = get_post_types(['public' => true], 'objects');
        unset($types['attachment']);
        return array_filter($types, 'is_post_type_viewable');
    }

    public static function taxonomies(): array {
        return array_filter(get_taxonomies(['public' => true], 'objects'), 'is_taxonomy_viewable');
    }

    public static function ids($value): array {
        $values = is_string($value) ? preg_split('/[\s,，]+/u', $value, -1, PREG_SPLIT_NO_EMPTY) : (is_array($value) ? $value : []);
        $ids = [];
        foreach ($values as $id) {
            if ((is_int($id) || is_string($id)) && ctype_digit((string) $id) && (int) $id > 0) {
                $ids[] = (int) $id;
            }
        }
        return array_values(array_unique($ids));
    }

    public static function sanitize($input): array {
        $input = is_array($input) ? $input : [];
        $out = self::defaults();
        foreach (['enabled', 'auto_woocommerce', 'include_authors', 'manual_noindex', 'product_category_seo'] as $key) {
            $out[$key] = !empty($input[$key]);
        }
        $out['home_seo_title'] = is_string($input['home_seo_title'] ?? null) ? sanitize_text_field($input['home_seo_title']) : '';
        $out['home_meta_description'] = is_string($input['home_meta_description'] ?? null) ? sanitize_text_field($input['home_meta_description']) : '';
        $raw_og = is_string($input['default_og_image'] ?? null) ? trim($input['default_og_image']) : '';
        $out['default_og_image'] = preg_match('~^https?://~i', $raw_og) ? esc_url_raw($raw_og, ['https', 'http']) : '';
        $types = self::post_types();
        foreach (self::ids($input['manual_ids'] ?? []) as $id) {
            if (isset($types[get_post_type($id)])) {
                $out['manual_ids'][] = $id;
            }
        }
        foreach (['excluded_post_types' => $types, 'excluded_taxonomies' => self::taxonomies()] as $key => $allowed) {
            $values = is_array($input[$key] ?? null) ? array_filter($input[$key], 'is_string') : [];
            $out[$key] = array_values(array_intersect(array_keys($allowed), $values));
        }
        $featured = Featured_URLs::normalize($input['featured_urls'] ?? [], $out);
        $out['featured_urls'] = $featured['urls'];
        if ($featured['invalid']) {
            add_settings_error(self::OPTION, 'sc_featured_invalid', sprintf(__('Skipped %d invalid, off-site, sensitive or excluded URLs. Use this site’s public canonical URLs.', 'sitemap-control'), $featured['invalid']), 'warning');
        }
        if ($featured['duplicates']) {
            add_settings_error(self::OPTION, 'sc_featured_duplicates', sprintf(__('Merged %d duplicate featured URLs.', 'sitemap-control'), $featured['duplicates']), 'info');
        }
        return $out;
    }

    public static function automatic_pages(): array {
        if (!function_exists('wc_get_page_id')) {
            return [];
        }
        $pages = [];
        foreach (['cart', 'checkout', 'myaccount'] as $name) {
            $assigned = get_option('woocommerce_' . $name . '_page_id', 0);
            if (!is_numeric($assigned) || (int) $assigned <= 0) {
                continue;
            }
            $id = (int) wc_get_page_id($name);
            if ($id > 0 && get_post_type($id) === 'page') {
                $pages[$name] = $id;
            }
        }
        return $pages;
    }

    public static function excluded_ids(): array {
        $settings = self::get();
        if (!$settings['enabled']) {
            return [];
        }
        return array_values(array_unique(array_merge(self::ids($settings['manual_ids']), $settings['auto_woocommerce'] ? array_values(self::automatic_pages()) : [])));
    }
}

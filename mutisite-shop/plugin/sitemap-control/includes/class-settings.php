<?php
/** Site-local settings and content resolution. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Settings {
    public const OPTION = 'sitemap_control_settings';

    public static function defaults(): array {
        return ['enabled' => true, 'auto_woocommerce' => true, 'manual_ids' => [], 'excluded_post_types' => [], 'excluded_taxonomies' => [], 'include_authors' => true, 'manual_noindex' => false, 'featured_urls' => []];
    }

    public static function get(): array {
        $stored = get_option(self::OPTION, []);
        $settings = array_replace(self::defaults(), is_array($stored) ? $stored : []);
        foreach (['enabled', 'auto_woocommerce', 'include_authors', 'manual_noindex'] as $key) {
            $settings[$key] = (bool) $settings[$key];
        }
        $settings['manual_ids'] = self::ids($settings['manual_ids']);
        foreach (['excluded_post_types', 'excluded_taxonomies'] as $key) {
            $settings[$key] = is_array($settings[$key]) ? array_values(array_filter($settings[$key], 'is_string')) : [];
        }
        $settings['featured_urls'] = Featured_URLs::normalize($settings['featured_urls'], $settings)['urls'];
        return $settings;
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
        foreach (['enabled', 'auto_woocommerce', 'include_authors', 'manual_noindex'] as $key) {
            $out[$key] = !empty($input[$key]);
        }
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

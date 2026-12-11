<?php
/** Native sitemap integration; resolves the current blog on every call. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Plugin {
    public static function meta_output_enabled(bool $enabled): bool {
        return $enabled && !defined('WPSEO_VERSION') && !defined('RANK_MATH_VERSION')
            && !defined('AIOSEO_VERSION') && !defined('SEOPRESS_VERSION');
    }

    public static function boot(): void {
        add_filter('wp_sitemaps_posts_query_args', [self::class, 'posts_query'], 20, 2);
        add_filter('wp_sitemaps_post_types', [self::class, 'post_types'], 20);
        add_filter('wp_sitemaps_taxonomies', [self::class, 'taxonomies'], 20);
        add_filter('wp_sitemaps_add_provider', [self::class, 'provider'], 20, 2);
        add_filter('wp_robots', [self::class, 'robots'], 20);
        add_action('wp_sitemaps_init', [self::class, 'register_featured']);
        add_action('update_option_' . Settings::OPTION, [self::class, 'changed'], 10, 2);
        add_action('add_option_' . Settings::OPTION, [self::class, 'added'], 10, 2);
        add_action('delete_option_' . Settings::OPTION, [self::class, 'deleted']);
    }

    public static function register_featured($server): void {
        require_once __DIR__ . '/class-featured-provider.php';
        $server->registry->add_provider('scfeatured', new Featured_Provider());
    }

    public static function posts_query(array $args, string $post_type): array {
        $ids = array_values(array_filter(Settings::excluded_ids(), static fn(int $id): bool => get_post_type($id) === $post_type));
        if ($ids) {
            $args['post__not_in'] = array_values(array_unique(array_merge((array) ($args['post__not_in'] ?? []), $ids)));
        }
        return $args;
    }

    public static function post_types(array $types): array {
        $settings = Settings::get();
        return $settings['enabled'] ? array_diff_key($types, array_flip($settings['excluded_post_types'])) : $types;
    }

    public static function taxonomies(array $taxonomies): array {
        $settings = Settings::get();
        return $settings['enabled'] ? array_diff_key($taxonomies, array_flip($settings['excluded_taxonomies'])) : $taxonomies;
    }

    public static function provider($provider, string $name) {
        $settings = Settings::get();
        return $settings['enabled'] && !$settings['include_authors'] && $name === 'users' ? false : $provider;
    }

    public static function robots(array $robots): array {
        $settings = Settings::get();
        if ($settings['enabled'] && $settings['manual_noindex'] && is_singular() && in_array(get_queried_object_id(), Settings::ids($settings['manual_ids']), true)) {
            $robots['noindex'] = true;
            // Existing nofollow/security directives belong to their original provider.
        }
        return $robots;
    }

    public static function changed($old, $new): void {
        if ($old !== $new) {
            self::invalidate();
        }
    }

    public static function added($option, $value): void { self::invalidate(); }
    public static function deleted(): void { self::invalidate(); }

    private static function invalidate(): void {
        /** Cache integrations can invalidate only the current site's responses here. */
        do_action('sitemap_control_settings_updated', get_current_blog_id());
        if (class_exists('MutisiteShop\\PageCache\\Page_Cache')) {
            \MutisiteShop\PageCache\Page_Cache::instance()->purge(false, 'SEO Control sitemap settings updated');
        }
    }
}

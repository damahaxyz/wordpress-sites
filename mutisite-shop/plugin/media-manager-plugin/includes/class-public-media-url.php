<?php
namespace MutisiteShop\MediaManager;

final class Public_Media_Url {
    public static function boot(): void {
        add_filter('wp_get_attachment_url', [self::class, 'convert']);
        add_filter('wp_calculate_image_srcset', [self::class, 'srcset']);
        add_filter('the_content', [self::class, 'content_images'], 99);
    }

    public static function convert(string $url): string {
        $base = wp_parse_url(wp_get_upload_dir()['baseurl']);
        $parts = wp_parse_url($url);
        $base_path = trailingslashit($base['path'] ?? '');
        $path = $parts['path'] ?? '';
        if (($parts['host'] ?? '') !== ($base['host'] ?? '')
            || ($parts['port'] ?? null) !== ($base['port'] ?? null)
            || !preg_match('~^(?:/[^/]+)?/wp-content/uploads/(?:sites/[0-9]+/)?$~D', $base_path)
            || !str_starts_with($path, $base_path)) {
            return $url;
        }
        $relative = rawurldecode(substr($path, strlen($base_path)));
        if (!preg_match('~^(?:[0-9]{4}/[0-9]{2}/|product-media/[0-9]+/)?[^./][^/]*\.(?:avif|gif|jpe?g|png|webp)$~iD', $relative)) {
            return $url;
        }
        return preg_replace('~^(https?://[^/?#]+(?:/[^/?#]+)?)/wp-content/uploads/~i', '$1/media/', $url, 1);
    }

    public static function srcset(array $sources): array {
        foreach ($sources as &$source) {
            $source['url'] = self::convert($source['url']);
        }
        return $sources;
    }

    public static function content_images(string $html): string {
        if (!str_contains($html, '/wp-content/uploads/')) {
            return $html;
        }
        $tags = new \WP_HTML_Tag_Processor($html);
        while ($tags->next_tag('IMG')) {
            foreach (['src', 'srcset'] as $attribute) {
                $value = $tags->get_attribute($attribute);
                if (is_string($value)) {
                    $new = $attribute === 'src' ? self::convert($value) : preg_replace_callback(
                        '~https?://[^\s,]+~i', static fn($match) => self::convert($match[0]), $value
                    );
                    if ($new !== $value) {
                        $tags->set_attribute($attribute, $new);
                    }
                }
            }
        }
        return $tags->get_updated_html();
    }
}

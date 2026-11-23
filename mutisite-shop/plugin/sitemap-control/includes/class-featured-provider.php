<?php
/** A native WordPress provider for manually selected same-site URLs. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Featured_Provider extends \WP_Sitemaps_Provider {
    public function __construct() {
        $this->name = 'scfeatured';
        $this->object_type = 'scfeatured';
    }

    public function get_url_list($page_num, $object_subtype = '') {
        $page = (int) $page_num;
        if ($page < 1 || $object_subtype !== '') { return []; }
        $urls = $this->urls();
        return array_map(static fn(string $url): array => ['loc' => $url], array_slice($urls, ($page - 1) * $this->page_size(), $this->page_size()));
    }

    public function get_max_num_pages($object_subtype = '') {
        return $object_subtype === '' ? (int) ceil(count($this->urls()) / $this->page_size()) : 0;
    }

    private function page_size(): int { return max(1, wp_sitemaps_get_max_urls($this->object_type)); }

    private function urls(): array {
        $settings = Settings::get();
        return $settings['enabled'] ? $settings['featured_urls'] : [];
    }
}

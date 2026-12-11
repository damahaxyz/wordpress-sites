<?php
/** Site-name suffixes for search titles. */
declare(strict_types=1);
namespace SitemapControl;

defined('ABSPATH') || exit;

final class Title {
    private const MAX_BRANDED_LENGTH = 70;

    public static function format(string $title, ?string $site = null): string {
        $site ??= sanitize_text_field(apply_filters('seo_control_site_title_name', get_bloginfo('name', 'raw')));
        if ($title === '' || $site === '') {
            return $title;
        }

        $visible_title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $visible_site = html_entity_decode($site, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('~' . preg_quote($visible_site, '~') . '~iu', $visible_title) === 1) {
            return $title;
        }

        $suffix = ' | ';
        return mb_strlen($visible_title . $suffix . $visible_site, 'UTF-8') <= self::MAX_BRANDED_LENGTH
            ? $title . $suffix . $site
            : $title;
    }

    public static function document_parts(array $parts, string $override): array {
        $title = $override !== '' ? $override : ($parts['title'] ?? '');
        if ($title === '') {
            return $parts;
        }
        if (!empty($parts['page'])) {
            $separator = apply_filters('document_title_separator', '–');
            $title .= ' ' . $separator . ' ' . $parts['page'];
        }
        $parts['title'] = self::format($title);
        unset($parts['site'], $parts['tagline'], $parts['page']);
        return $parts;
    }
}

<?php
declare(strict_types=1);

namespace MutisiteShop\Campaigns;

defined('ABSPATH') || exit;

/** Extended safe HTML5 allowlist for campaign landing page markup (no <script> / <iframe> / inline JS). */
function allowed_campaign_html(): array {
    $allowed = wp_kses_allowed_html('post');
    $global = [
        'id' => true,
        'class' => true,
        'style' => true,
        'title' => true,
        'role' => true,
        'tabindex' => true,
        'hidden' => true,
        'aria-label' => true,
        'aria-labelledby' => true,
        'aria-describedby' => true,
        'aria-hidden' => true,
        'aria-expanded' => true,
        'data-*' => true,
    ];
    foreach (['section', 'article', 'header', 'footer', 'nav', 'aside', 'main', 'div', 'span',
        'figure', 'figcaption', 'picture', 'details', 'summary', 'time', 'mark', 'small',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'blockquote', 'hr', 'br',
        'strong', 'em', 'b', 'i', 'u', 's', 'sup', 'sub', 'code', 'pre'] as $tag) {
        $allowed[$tag] = array_merge($allowed[$tag] ?? [], $global);
    }
    $allowed['a'] = array_merge($allowed['a'] ?? [], $global, [
        'href' => true,
        'target' => true,
        'rel' => true,
        'download' => true,
    ]);
    $allowed['img'] = array_merge($allowed['img'] ?? [], $global, [
        'src' => true,
        'srcset' => true,
        'sizes' => true,
        'alt' => true,
        'width' => true,
        'height' => true,
        'loading' => true,
        'decoding' => true,
        'fetchpriority' => true,
    ]);
    $allowed['source'] = array_merge($global, [
        'src' => true,
        'srcset' => true,
        'sizes' => true,
        'media' => true,
        'type' => true,
        'width' => true,
        'height' => true,
    ]);
    $allowed['time'] = array_merge($allowed['time'] ?? [], ['datetime' => true]);
    $allowed['details'] = array_merge($allowed['details'] ?? [], ['open' => true, 'name' => true]);
    $allowed['button'] = array_merge($allowed['button'] ?? [], $global, ['type' => true, 'disabled' => true]);

    return (array) apply_filters('mshop_campaign_allowed_html', $allowed);
}

function sanitize_campaign_html(string $html): string {
    return wp_kses($html, allowed_campaign_html());
}

/** Strips unsafe CSS constructs while keeping normal responsive layout rules. */
function sanitize_scoped_css(string $css): string {
    $css = str_replace(["\0", "\r"], '', $css);
    $css = wp_strip_all_tags($css);
    $css = preg_replace('/@import\b[^;]*;?/i', '', $css) ?? $css;
    $css = preg_replace('/@charset\b[^;]*;?/i', '', $css) ?? $css;
    $css = preg_replace('/(?:expression|javascript|vbscript|behavior|-moz-binding)\s*[:(]/i', '', $css) ?? $css;
    $css = preg_replace('/url\s*\(\s*["\']?\s*(?:javascript|vbscript|data\s*:\s*text\/html)/i', 'url(#blocked', $css) ?? $css;
    return trim($css);
}

/** Prefixes selectors under $scope so campaign CSS cannot leak into theme header/footer. */
function scope_css(string $css, string $scope = '.mshop-campaign-page'): string {
    $css = sanitize_scoped_css($css);
    if ($css === '') {
        return '';
    }
    $css = preg_replace('~/\*.*?\*/~s', '', $css) ?? $css;
    return scope_css_block($css, $scope);
}

function scope_css_block(string $css, string $scope): string {
    $out = '';
    $len = strlen($css);
    $i = 0;
    while ($i < $len) {
        while ($i < $len && ctype_space($css[$i])) {
            $i++;
        }
        if ($i >= $len) {
            break;
        }
        $brace = strpos($css, '{', $i);
        if ($brace === false) {
            break;
        }
        $prelude = trim(substr($css, $i, $brace - $i));
        $depth = 1;
        $j = $brace + 1;
        while ($j < $len && $depth > 0) {
            if ($css[$j] === '{') {
                $depth++;
            } elseif ($css[$j] === '}') {
                $depth--;
            }
            $j++;
        }
        $body = substr($css, $brace + 1, max(0, $j - $brace - 2));
        $i = $j;

        if ($prelude === '') {
            continue;
        }
        if (str_starts_with($prelude, '@')) {
            if (preg_match('/^@(?:media|supports|container)\b/i', $prelude)) {
                $out .= $prelude . '{' . scope_css_block($body, $scope) . '}';
            } elseif (preg_match('/^@keyframes\b/i', $prelude)) {
                $out .= $prelude . '{' . trim($body) . '}';
            }
            continue;
        }
        $selectors = array_filter(array_map('trim', explode(',', $prelude)), static fn(string $s): bool => $s !== '');
        $scoped = [];
        foreach ($selectors as $sel) {
            if (str_contains($sel, $scope)) {
                $scoped[] = $sel;
            } elseif (preg_match('/^(?:html|body|:root)\b/i', $sel)) {
                $scoped[] = preg_replace('/^(?:html|body|:root)\b/i', $scope, $sel);
            } else {
                $scoped[] = $scope . ' ' . $sel;
            }
        }
        if ($scoped) {
            $out .= implode(',', $scoped) . '{' . trim($body) . '}';
        }
    }
    return $out;
}

/** Returns the landing page view state: active | evergreen | preview | upcoming | ended | paused. */
function landing_state(\WP_Post $post, array $campaign, ?int $now = null): string {
    $now ??= time();
    if (is_landing_preview($post->ID)) {
        return 'preview';
    }
    if ($post->post_status !== 'publish' || $campaign['status'] !== 'enabled') {
        return 'paused';
    }
    $window = window_after($campaign, $now);
    if ($window && $window['start'] <= $now && $window['end'] > $now) {
        return 'active';
    }
    if ($campaign['page_behavior'] === 'evergreen') {
        return 'evergreen';
    }
    return $window && $window['start'] > $now ? 'upcoming' : 'ended';
}

function is_landing_preview(int $post_id): bool {
    if (isset($GLOBALS['mshop_campaign_preview_data'][get_current_blog_id()]['id'])
        && (int) $GLOBALS['mshop_campaign_preview_data'][get_current_blog_id()]['id'] === $post_id) {
        return true;
    }
    return is_user_logged_in() && current_user_can('edit_post', $post_id) && (is_preview() || isset($_GET[PREVIEW]));
}

function landing_fallback_url(): string {
    if (function_exists('wc_get_page_permalink') && wc_get_page_id('shop') > 0) {
        $shop = wc_get_page_permalink('shop');
        if (is_string($shop) && $shop !== '') {
            return $shop;
        }
    }
    return home_url('/');
}

/** Handles /campaign/ hub redirect and /campaign/{slug}/ inactive access policy. */
function handle_landing_routes(): void {
    if ((int) get_query_var('mshop_campaign_hub') === 1) {
        $active = current();
        $target = $active && !empty($active['has_landing_page']) && !empty($active['permalink'])
            ? (string) $active['permalink']
            : ($active && !empty($active['cta_url']) ? (string) $active['cta_url'] : landing_fallback_url());
        nocache_headers();
        wp_safe_redirect($target, 302);
        exit;
    }

    if (!is_singular(POST_TYPE)) {
        return;
    }
    $post = get_queried_object();
    if (!$post instanceof \WP_Post) {
        return;
    }
    $record = data($post);
    $state = landing_state($post, $record);
    if (in_array($state, ['active', 'evergreen', 'preview'], true)) {
        if ($state === 'preview') {
            nocache_headers();
            header('X-Robots-Tag: noindex, nofollow');
        }
        return;
    }
    if ($record['page_behavior'] === 'redirect_shop') {
        nocache_headers();
        wp_safe_redirect(landing_fallback_url(), 302);
        exit;
    }
}
add_action('template_redirect', __NAMESPACE__ . '\\handle_landing_routes', 5);

/** Theme single-mshop_campaign.php takes priority; plugin provides a clean theme-neutral fallback. */
add_filter('template_include', static function (string $template): string {
    if (!is_singular(POST_TYPE)) {
        return $template;
    }
    $theme_template = locate_template(['single-' . POST_TYPE . '.php']);
    if ($theme_template !== '') {
        return $theme_template;
    }
    $fallback = dirname(MSHOP_CAMPAIGN_FILE) . '/templates/single-mshop_campaign.php';
    $post = get_queried_object();
    $campaign = $post instanceof \WP_Post ? hydrate(data($post)) : null;
    $resolved = (string) apply_filters('mshop_campaign_landing_template', is_file($fallback) ? $fallback : $template, $campaign);
    return is_file($resolved) ? $resolved : $template;
}, 20);

/** Renders sanitized campaign HTML with shortcodes supported (no raw <script>). */
function render_landing_html(array $campaign): string {
    $raw = (string) ($campaign['html'] ?? '');
    if (trim($raw) === '') {
        return '';
    }
    $processed = do_shortcode($raw);
    return (string) apply_filters('mshop_campaign_landing_html', $processed, $campaign);
}

/** Outputs scoped <style> tag for the campaign landing page if configured. */
function render_landing_style(array $campaign, string $scope = '.mshop-campaign-page'): string {
    $scoped = scope_css((string) ($campaign['page_css'] ?? ''), $scope);
    return $scoped !== '' ? '<style id="mshop-campaign-scoped-css">' . $scoped . "</style>\n" : '';
}

/* --------------------------------------------------------------------------
 * SEO & Sitemap hygiene for campaign landing pages
 * -------------------------------------------------------------------------- */

function landing_seo_enabled(): bool {
    return !defined('WPSEO_VERSION') && !defined('RANK_MATH_VERSION')
        && !defined('AIOSEO_VERSION') && !defined('SEOPRESS_VERSION')
        && (bool) apply_filters('seo_control_product_head_enabled', true);
}

add_filter('wp_sitemaps_post_types', static function (array $post_types): array {
    if (!isset($post_types[POST_TYPE])) {
        return $post_types;
    }
    foreach (campaigns() as $post) {
        $c = data($post);
        if ($c['indexable'] && $c['status'] === 'enabled') {
            return $post_types;
        }
    }
    unset($post_types[POST_TYPE]);
    return $post_types;
}, 30);

add_filter('wp_sitemaps_posts_query_args', static function (array $args, string $post_type): array {
    if ($post_type !== POST_TYPE) {
        return $args;
    }
    $include = [];
    foreach (campaigns() as $post) {
        $c = data($post);
        if ($c['indexable'] && $c['status'] === 'enabled') {
            $include[] = $post->ID;
        }
    }
    $args['post__in'] = $include ?: [0];
    return $args;
}, 30, 2);

add_filter('wp_robots', static function (array $robots): array {
    if (!is_singular(POST_TYPE)) {
        return $robots;
    }
    $post = get_queried_object();
    if (!$post instanceof \WP_Post) {
        return $robots;
    }
    $record = data($post);
    $state = landing_state($post, $record);
    if (!$record['indexable'] || !in_array($state, ['active', 'evergreen'], true)) {
        $robots['noindex'] = true;
    }
    return $robots;
}, 25);

add_filter('document_title_parts', static function (array $parts): array {
    if (!is_singular(POST_TYPE) || !landing_seo_enabled()) {
        return $parts;
    }
    $post = get_queried_object();
    if (!$post instanceof \WP_Post) {
        return $parts;
    }
    $campaign = hydrate(data($post));
    if ($campaign['title'] !== '') {
        $parts['title'] = $campaign['title'];
    }
    return $parts;
}, 20);

add_action('wp_head', static function (): void {
    if (!is_singular(POST_TYPE) || !landing_seo_enabled()) {
        return;
    }
    $post = get_queried_object();
    if (!$post instanceof \WP_Post) {
        return;
    }
    $campaign = hydrate(data($post));
    $title = wp_get_document_title();
    $desc = trim((string) ($campaign['summary'] ?: $campaign['offer_note']));
    $url = (string) ($campaign['permalink'] ?: wp_get_canonical_url($post));
    $image = $campaign['image']['url'] ?? '';
    $site_name = sanitize_text_field((string) apply_filters('seo_control_site_title_name', get_bloginfo('name', 'raw')));

    if ($desc !== '') {
        printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($desc));
        printf("<meta property=\"og:description\" content=\"%s\" />\n", esc_attr($desc));
    }
    printf("<meta property=\"og:title\" content=\"%s\" />\n", esc_attr($title));
    printf("<meta property=\"og:type\" content=\"website\" />\n");
    if ($url !== '') {
        printf("<meta property=\"og:url\" content=\"%s\" />\n", esc_url($url));
    }
    if ($site_name !== '') {
        printf("<meta property=\"og:site_name\" content=\"%s\" />\n", esc_attr($site_name));
    }
    if ($image !== '') {
        printf("<meta property=\"og:image\" content=\"%s\" />\n", esc_url($image));
    }
    printf("<meta name=\"twitter:card\" content=\"%s\" />\n", $image !== '' ? 'summary_large_image' : 'summary');
    printf("<meta name=\"twitter:title\" content=\"%s\" />\n", esc_attr($title));
    if ($desc !== '') {
        printf("<meta name=\"twitter:description\" content=\"%s\" />\n", esc_attr($desc));
    }
    if ($image !== '') {
        printf("<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url($image));
    }
}, 20);

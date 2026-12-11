<?php
declare(strict_types=1);

namespace MutisiteShop\Campaigns;

defined('ABSPATH') || exit;

/** Registers the lightweight fallback stylesheet; only enqueued when plugin markup actually renders. */
add_action('wp_enqueue_scripts', static function (): void {
    wp_register_style('mshop-campaign', plugins_url('assets/campaign.css', MSHOP_CAMPAIGN_FILE), [], MSHOP_CAMPAIGN_VERSION);
});

function enqueue_fallback_style(): void {
    if (!wp_style_is('mshop-campaign', 'registered')) {
        wp_register_style('mshop-campaign', plugins_url('assets/campaign.css', MSHOP_CAMPAIGN_FILE), [], MSHOP_CAMPAIGN_VERSION);
    }
    wp_enqueue_style('mshop-campaign');
}

function hero_image(array $campaign): string {
    $desktop_id = (int) ($campaign['desktop_id'] ?? $campaign['image_id'] ?? 0);
    $mobile_id = (int) ($campaign['hero_mobile_id'] ?? $campaign['mobile_id'] ?? 0);
    $image = wp_get_attachment_image($desktop_id ?: $mobile_id, 'large', false, [
        'loading' => 'eager',
        'fetchpriority' => 'high',
        'decoding' => 'async',
    ]);
    $mobile = $mobile_id && $mobile_id !== $desktop_id ? wp_get_attachment_image_src($mobile_id, 'medium_large') : false;
    if (!$desktop_id || !$image || !$mobile) {
        return $image;
    }
    $srcset = wp_get_attachment_image_srcset($mobile_id, 'medium_large') ?: $mobile[0];
    return '<picture><source media="(max-width: 700px)" srcset="' . esc_attr($srcset)
        . '" width="' . esc_attr((string) $mobile[1]) . '" height="' . esc_attr((string) $mobile[2])
        . '" sizes="100vw">' . $image . '</picture>';
}

function button(array $campaign): string {
    $url = (string) ($campaign['cta_url'] ?? $campaign['button_url'] ?? '');
    $label = (string) ($campaign['cta_label'] ?? $campaign['button_label'] ?? '');
    if ($url === '' || $label === '') {
        return '';
    }
    return '<a class="mshop-campaign__button" href="' . esc_url($url)
        . '">' . esc_html($label) . '</a>';
}

function render_hero(?array $campaign): string {
    if (!$campaign || ($campaign['hero_title'] ?? '') === '') {
        return '';
    }
    enqueue_fallback_style();
    $image = hero_image($campaign);
    ob_start();
    ?>
    <section class="mshop-campaign mshop-campaign--hero<?php echo $image ? ' mshop-campaign--with-image' : ''; ?>" aria-labelledby="mshop-campaign-hero-title">
        <div class="mshop-campaign__copy">
            <?php if (!empty($campaign['badge'])) : ?>
                <p class="mshop-campaign__badge"><?php echo esc_html((string) $campaign['badge']); ?></p>
            <?php endif; ?>
            <h2 id="mshop-campaign-hero-title"><?php echo esc_html((string) $campaign['hero_title']); ?></h2>
            <?php if (!empty($campaign['hero_copy'])) : ?>
                <p><?php echo esc_html((string) $campaign['hero_copy']); ?></p>
            <?php endif; ?>
            <?php echo button($campaign); ?>
        </div>
        <?php if ($image) : ?>
            <div class="mshop-campaign__image"><?php echo $image; ?></div>
        <?php endif; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

function render_products(array $campaign): string {
    if (!shortcode_exists('products')) {
        return '';
    }
    if (!empty($campaign['product_ids'])) {
        $ids = implode(',', wp_parse_id_list($campaign['product_ids']));
        return do_shortcode('[products ids="' . $ids . '" orderby="post__in" columns="4" limit="8"]');
    }
    if (!empty($campaign['category_id'])) {
        $term = get_term((int) $campaign['category_id'], 'product_cat');
        if ($term instanceof \WP_Term) {
            return do_shortcode('[products category="' . sanitize_title($term->slug) . '" columns="4" limit="8"]');
        }
    }
    return '';
}

function render_module(?array $campaign): string {
    if (!$campaign || ($campaign['section_title'] ?? '') === '') {
        return '';
    }
    $copy = (string) ($campaign['section_copy'] ?? '');
    $products_html = render_products($campaign);
    if ($copy === '' && $products_html === '') {
        return '';
    }
    enqueue_fallback_style();
    ob_start();
    ?>
    <section class="mshop-campaign mshop-campaign--module" aria-labelledby="mshop-campaign-title">
        <h2 id="mshop-campaign-title"><?php echo esc_html((string) $campaign['section_title']); ?></h2>
        <?php if ($copy !== '') : ?>
            <div class="mshop-campaign__details"><?php echo wp_kses_post(wpautop($copy)); ?></div>
        <?php endif; ?>
        <?php echo button($campaign); ?>
        <?php echo $products_html; ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

function render_notice(?array $campaign): string {
    if (!$campaign || ($campaign['title'] ?? '') === '') {
        return '';
    }
    enqueue_fallback_style();
    ob_start();
    ?>
    <section class="mshop-campaign mshop-campaign--notice" aria-label="<?php esc_attr_e('Campaign notice', 'campaign-manager'); ?>">
        <?php if (!empty($campaign['badge'])) : ?>
            <span class="mshop-campaign__badge"><?php echo esc_html((string) $campaign['badge']); ?></span>
        <?php endif; ?>
        <strong><?php echo esc_html((string) $campaign['title']); ?></strong>
        <?php if (!empty($campaign['summary'])) : ?>
            <span><?php echo esc_html((string) $campaign['summary']); ?></span>
        <?php endif; ?>
        <?php echo button($campaign); ?>
    </section>
    <?php
    return (string) ob_get_clean();
}

function register_blocks(): void {
    wp_register_script('mshop-campaign-blocks', plugins_url('assets/blocks.js', MSHOP_CAMPAIGN_FILE),
        ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n'], MSHOP_CAMPAIGN_VERSION, true);
    foreach (PLACEMENTS as $part) {
        register_block_type('mutisite-shop/campaign-' . $part, [
            'api_version' => 3,
            'editor_script' => 'mshop-campaign-blocks',
            'render_callback' => static fn(): string => render_placement($part, active()),
        ]);
    }
}

function render_placement(string $part, ?array $campaign): string {
    return match ($part) {
        'hero' => render_hero($campaign),
        'module' => render_module($campaign),
        'notice' => render_notice($campaign),
        default => '',
    };
}

add_action('init', __NAMESPACE__ . '\\register_blocks');

add_action('storefront_content_top', static function (): void {
    $campaign = active();
    if (!$campaign || get_template() !== 'storefront') {
        return;
    }
    $page = is_page() ? get_queried_object() : null;
    foreach (['hero', 'module'] as $part) {
        if (!$page || !has_block('mutisite-shop/campaign-' . $part, $page)) {
            echo render_placement($part, $campaign);
        }
    }
}, 20);

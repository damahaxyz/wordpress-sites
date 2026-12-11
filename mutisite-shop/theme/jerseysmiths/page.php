<?php
/**
 * Page template — renders WooCommerce Cart/Checkout/My Account pages cleanly,
 * and upgrades policy / support / guide / community static pages with a Pitch Atelier hero band.
 *
 * @package JerseySmiths
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$is_commerce = function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page());

$editorial_meta = [
    'terms-of-service' => [
        'eyebrow' => __('Store Policy', 'jerseysmiths'),
        'sub'     => __('Clear terms covering ordering, custom printing, pricing, intellectual property, and buyer protection on JerseySmiths.', 'jerseysmiths'),
        'wide'    => true,
    ],
    'privacy-policy' => [
        'eyebrow' => __('Privacy & Data', 'jerseysmiths'),
        'sub'     => __('How JerseySmiths collects, protects, and uses your information when you browse, personalize, or order soccer kits.', 'jerseysmiths'),
        'wide'    => true,
    ],
    'returns-refunds' => [
        'eyebrow' => __('Returns & Guarantee', 'jerseysmiths'),
        'sub'     => __('30-day return window, 365-day quality guarantee, custom printing terms, and fast 3–7 business day refunds.', 'jerseysmiths'),
        'wide'    => true,
    ],
    'shipping-policy' => [
        'eyebrow' => __('Worldwide Delivery', 'jerseysmiths'),
        'sub'     => __('Tax-inclusive worldwide delivery, 1–3 business day standard processing, 2–5 business days for custom prints, and pre-dispatch order edits.', 'jerseysmiths'),
        'wide'    => true,
    ],
    'size-guide' => [
        'eyebrow' => __('Sizing & Fit', 'jerseysmiths'),
        'sub'     => __('Compare Fan Version vs. Player Version cuts and find exact measurements across Men’s, Women’s, Kids & Youth, and Toddler kits.', 'jerseysmiths'),
        'wide'    => true,
    ],
    'contact-us' => [
        'eyebrow' => __('Customer Support', 'jerseysmiths'),
        'sub'     => __('Mon–Fri customer care with responses within 24 hours — order edits, sizing advice, nearest return warehouse, or custom printing help.', 'jerseysmiths'),
        'wide'    => true,
    ],
    'follow-us' => [
        'eyebrow' => __('Community', 'jerseysmiths'),
        'sub'     => __('Stay connected for 2026 World Cup drops, club releases, sizing guides, and match-day supporter stories.', 'jerseysmiths'),
        'wide'    => true,
    ],
];
?>

<?php while (have_posts()) : ?>
    <?php
    the_post();
    $slug   = (string) get_post_field('post_name', get_the_ID());
    $ed     = (!$is_commerce && isset($editorial_meta[$slug])) ? $editorial_meta[$slug] : null;
    $is_ed  = $ed !== null;
    ?>

    <?php if ($is_ed) : ?>
        <section class="js-page-hero">
            <div class="js-container">
                <div class="js-page-hero__crumb">
                    <a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'jerseysmiths'); ?></a>
                    <span aria-hidden="true">/</span>
                    <span><?php the_title(); ?></span>
                </div>
                <span class="js-page-hero__eyebrow"><?php echo esc_html($ed['eyebrow']); ?></span>
                <h1 class="js-page-hero__title"><?php the_title(); ?></h1>
                <p class="js-page-hero__sub"><?php echo esc_html($ed['sub']); ?></p>
            </div>
        </section>
    <?php endif; ?>

    <div class="js-page<?php echo $is_commerce ? ' js-page--commerce' : ($is_ed ? ' js-page--editorial' : ''); ?>">
        <div class="js-container">
            <article id="post-<?php the_ID(); ?>" <?php post_class('js-page__article'); ?>>
                <?php if (!$is_ed) : ?>
                    <header class="js-page__head">
                        <h1 class="js-page__title"><?php the_title(); ?></h1>
                    </header>
                <?php endif; ?>
                <div class="js-page__content<?php echo ($is_commerce || $is_ed) ? '' : ' js-prose'; ?>">
                    <?php the_content(); ?>
                </div>
            </article>
        </div>
    </div>
<?php endwhile; ?>

<?php
get_footer();

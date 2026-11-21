<?php
declare(strict_types=1);
namespace GroupShop\Manager;
if (!defined('ABSPATH')) { exit; }

/** Brand policy; WooCommerce remains responsible for discount allocation and totals. */
final class Promotions {
    public const OPTION = 'gsm_promotions';
    private const PREFIX = 'gsm-auto-';

    public static function settings(?int $brand = null): array {
        $bank = Brands::raw_options($brand ?? Brands::id());
        return array_replace(['enabled'=>false, 'tiers'=>[], 'start'=>'', 'end'=>'', 'show_banner'=>true,
            'free_mode'=>'inherit', 'free_min'=>'', 'revision'=>'initial'], (array)($bank[self::OPTION] ?? []));
    }

    public static function active(?array $settings = null): bool {
        $s = $settings ?? self::settings();
        $now = time();
        return !empty($s['enabled']) && !empty($s['tiers'])
            && (!$s['start'] || $now >= (int)$s['start']) && (!$s['end'] || $now < (int)$s['end']);
    }

    /** Strict decimals prevent silent truncation, negative amounts, and ambiguous percentages. */
    public static function decimal(mixed $value, int $decimals): string {
        $pattern = '/^\d{1,9}'.($decimals > 0 ? '(?:\.\d{1,'.$decimals.'})?' : '').'$/D';
        if (!is_scalar($value) || !preg_match($pattern, trim((string)$value))) {
            throw new \RuntimeException('金额和优惠百分比须为有效的非负数字，使用小数点且不含货币符号。');
        }
        $value = wc_format_decimal(trim((string)$value), $decimals);
        if ((float)$value > 999999999) { throw new \RuntimeException('金额超出允许范围。'); }
        return $value;
    }

    private static function date(mixed $value): string {
        if (!is_string($value)) { throw new \RuntimeException('活动时间无效。'); }
        if ($value === '') { return ''; }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, wp_timezone());
        if (!$date || $date->format('Y-m-d\TH:i') !== $value) { throw new \RuntimeException('活动时间无效。'); }
        return (string)$date->getTimestamp();
    }

    public static function save(int $brand, array $data): void {
        Stores::authorize();
        Stores::assert_store($brand);
        global $wpdb;
        if ((int)$wpdb->get_var("SELECT GET_LOCK('gsm_brand_registry',10)") !== 1) { throw new \RuntimeException('品牌设置正在更新，请稍后重试。'); }
        try { self::save_locked($brand, $data); }
        finally { $wpdb->get_var("SELECT RELEASE_LOCK('gsm_brand_registry')"); }
    }

    private static function save_locked(int $brand, array $data): void {
        if (($data['gsm_promotions_complete'] ?? '') !== '1') { throw new \RuntimeException('优惠表单不完整，请重新载入后保存。'); }
        $old = self::settings($brand);
        if (!is_string($data['revision'] ?? null) || !hash_equals((string)$old['revision'], $data['revision'])) {
            throw new \RuntimeException('该店优惠设置已被其他页面修改，请重新载入后再编辑。');
        }
        $mode = $data['free_mode'] ?? '';
        if (!in_array($mode, ['inherit','custom','disabled'], true)) { throw new \RuntimeException('免运模式无效。'); }
        $rows = $data['tiers'] ?? [];
        if (!is_array($rows) || count($rows) > 10) { throw new \RuntimeException('每店最多设置10个优惠阶梯。'); }
        $tiers = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['minimum'],$row['percent']) || !is_scalar($row['minimum']) || !is_scalar($row['percent'])) {
                throw new \RuntimeException('优惠阶梯字段不完整。');
            }
            if (trim((string)$row['minimum']) === '' && trim((string)$row['percent']) === '') { continue; }
            $minimum = self::decimal($row['minimum'], wc_get_price_decimals());
            $percent = self::decimal($row['percent'], 2);
            if ((float)$minimum <= 0 || (float)$percent <= 0 || (float)$percent > 100) {
                throw new \RuntimeException('阶梯门槛须大于0，优惠百分比须大于0且不超过100。');
            }
            $tiers[] = ['minimum'=>$minimum, 'percent'=>$percent];
        }
        usort($tiers, static fn($a,$b)=>(float)$a['minimum'] <=>(float)$b['minimum']);
        $previous = null;
        foreach ($tiers as $tier) {
            if ($previous && ((float)$tier['minimum'] <= (float)$previous['minimum'] || (float)$tier['percent'] <= (float)$previous['percent'])) {
                throw new \RuntimeException('门槛不能重复，较高门槛的优惠百分比必须更大。');
            }
            $previous = $tier;
        }
        if (!empty($data['enabled']) && !$tiers) { throw new \RuntimeException('启用自动满折前请至少设置一个优惠阶梯。'); }
        $start = self::date($data['start'] ?? '');
        $end = self::date($data['end'] ?? '');
        if ($start && $end && (int)$end <= (int)$start) { throw new \RuntimeException('结束时间必须晚于开始时间。'); }
        $settings = ['enabled'=>!empty($data['enabled']), 'show_banner'=>!empty($data['show_banner']), 'tiers'=>$tiers,
            'start'=>$start, 'end'=>$end, 'free_mode'=>$mode,
            'free_min'=>$mode === 'custom' ? self::decimal($data['free_min'] ?? '', wc_get_price_decimals()) : '',
            'revision'=>wp_generate_uuid4()];
        Brands::set_option($brand, self::OPTION, $settings);
        Schema::audit('promotions_saved', $brand, 0, ['fields'=>array_keys($settings)]);
        Stores::purge();
    }

    public static function automatic(string $code): bool { return str_starts_with(strtolower($code), self::PREFIX); }

    public static function eligible(array $item): bool {
        $product = $item['data'] ?? null;
        return $product instanceof \WC_Product && empty($item['_trovesia_addon_parent_key']) && empty($item['_trovesia_addon_rule_id'])
            && BrandScope::product_here($product->get_id()) && (float)($item['quantity'] ?? 0) > 0;
    }

    public static function subtotal(\WC_Cart $cart): float {
        $total = 0.0;
        foreach ($cart->get_cart() as $item) {
            if (self::eligible($item)) { $total += (float)wc_get_price_excluding_tax($item['data'], ['qty'=>$item['quantity']]); }
        }
        return round($total, wc_get_price_decimals());
    }

    public static function tier(?\WC_Cart $cart = null): ?array {
        $cart ??= WC()->cart;
        if (!$cart || !wc_coupons_enabled() || !self::active()) { return null; }
        $amount = self::subtotal($cart);
        $selected = null;
        foreach (self::settings()['tiers'] as $tier) {
            if ($amount >= (float)$tier['minimum']) { $selected = $tier; }
        }
        return $selected;
    }

    public static function code(array $tier): string {
        return self::PREFIX.Brands::id().'-'.substr(hash('sha256', wp_json_encode([self::settings()['revision'],$tier])), 0, 16);
    }

    public static function coupon_data(mixed $data, mixed $code): mixed {
        if (!is_string($code) || !self::automatic($code)) { return $data; }
        $tier = self::tier();
        if (!$tier || !hash_equals(self::code($tier), strtolower($code))) { return false; }
        return ['code'=>$code, 'discount_type'=>'percent', 'amount'=>$tier['percent'], 'individual_use'=>true,
            'free_shipping'=>false, 'virtual'=>true, 'description'=>'Automatic brand tier discount'];
    }

    public static function sync(\WC_Cart $cart): void {
        if (is_admin() && !wp_doing_ajax()) { return; }
        $manual = array_values(array_filter($cart->get_applied_coupons(), static fn($code)=>!self::automatic($code)));
        $coupons = $manual;
        $tier = self::tier($cart);
        if (!$manual && $tier) { $coupons[] = self::code($tier); }
        // Setting the native coupon list avoids recursive calculate_totals and spurious notices.
        if ($coupons !== $cart->get_applied_coupons()) { $cart->set_applied_coupons($coupons); }
    }

    public static function boot(): void {
        PromotionsAdmin::boot();
        add_filter('woocommerce_get_shop_coupon_data', [self::class,'coupon_data'], 30, 2);
        add_action('woocommerce_before_calculate_totals', [self::class,'sync'], 40);
        add_action('woocommerce_cart_loaded_from_session', static function($cart): void {
            if (self::active() || self::settings()['free_mode'] !== 'inherit' || array_filter($cart->get_applied_coupons(), [self::class,'automatic'])) {
                // Refresh policy revisions and time boundaries before native coupon checks.
                self::sync($cart);
                $cart->calculate_totals();
            }
        }, 50);
        add_action('woocommerce_check_cart_items', static function(): void { if (WC()->cart) { self::sync(WC()->cart); } }, 0);
        add_filter('woocommerce_coupon_is_valid', static function($valid,$coupon) {
            if (!self::automatic($coupon->get_code())) { return $valid; }
            $tier = self::tier();
            return $valid && $tier && hash_equals(self::code($tier), $coupon->get_code());
        }, 100, 2);
        add_filter('woocommerce_coupon_is_valid_for_product', static fn($valid,$product,$coupon,$values)=>
            self::automatic($coupon->get_code()) ? $valid && self::eligible($values) : $valid, 100, 4);
        add_filter('woocommerce_apply_with_individual_use_coupon', static fn($allow,$incoming,$existing)=>
            self::automatic($existing->get_code()) && !self::automatic($incoming->get_code()) ? true : $allow, 100, 3);
        add_action('woocommerce_applied_coupon', static function($code): void {
            if (self::automatic($code) || !WC()->cart) { return; }
            self::sync(WC()->cart);
            if (self::tier()) { wc_add_notice('Automatic tier savings are paused while a coupon is applied. Remove the coupon to restore automatic savings.', 'notice'); }
        });
        add_filter('woocommerce_cart_totals_coupon_label', static fn($label,$coupon)=>self::automatic($coupon->get_code()) ? self::label($coupon->get_amount()) : $label, 30, 2);
        add_filter('woocommerce_cart_totals_coupon_html', static function($html,$coupon) {
            if (!self::automatic($coupon->get_code())) { return $html; }
            return '-'.wc_price(WC()->cart->get_coupon_discount_amount($coupon->get_code(), WC()->cart->display_cart_ex_tax));
        }, 30, 2);
        add_filter('woocommerce_shipping_free_shipping_is_available', [self::class,'free_shipping'], 100, 3);
        add_filter('woocommerce_cart_shipping_packages', static function($packages) {
            foreach ($packages as &$package) {
                $package['gsm_promotions'] = [Brands::id(), self::settings()['revision'], self::active(), WC()->cart ? WC()->cart->get_cart_contents_total() : 0];
            }
            return $packages;
        }, 100);
        add_filter('woocommerce_package_rates', static function($rates) {
            $free = array_filter($rates, static fn($rate)=>$rate->get_method_id() === 'free_shipping');
            if ($free) { return array_filter($rates, static fn($rate)=>in_array($rate->get_method_id(), ['free_shipping','local_pickup'], true)); }
            return $rates;
        }, 100);
        add_action('woocommerce_checkout_create_order', [self::class,'order_snapshot'], 30, 2);
        add_action('woocommerce_store_api_checkout_update_order_meta', [self::class,'order_snapshot'], 30);
        add_action('woocommerce_single_product_summary', [self::class,'banner'], 24);
        add_action('template_redirect', static function(): void {
            $settings = self::settings();
            // Time-based banners must not remain in anonymous HTML caches past a boundary.
            if (is_product() && $settings['enabled'] && ($settings['start'] || $settings['end'])) { nocache_headers(); }
        });
        add_action('woocommerce_before_cart_totals', [self::class,'summary']);
        add_action('woocommerce_widget_shopping_cart_before_buttons', [self::class,'mini_summary']);
        add_action('woocommerce_review_order_before_order_total', static function(): void {
            if (!self::messages()) { return; }
            echo '<tr class="gsm-promotion-checkout"><td colspan="2">'; self::summary(); echo '</td></tr>';
        });
        add_action('wp_enqueue_scripts', [self::class,'assets']);
        $register = static function(): void {
            if (!function_exists('woocommerce_store_api_register_endpoint_data')) { return; }
            woocommerce_store_api_register_endpoint_data([
                'endpoint'=>\Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
                'namespace'=>'gsm-promotions', 'data_callback'=>static fn()=>['messages'=>self::messages()],
                'schema_callback'=>static fn()=>['messages'=>['description'=>'Current brand promotion and shipping status.', 'type'=>'array', 'items'=>['type'=>'string'], 'readonly'=>true]],
                'schema_type'=>ARRAY_A,
            ]);
        };
        if (did_action('woocommerce_blocks_loaded')) { $register(); }
        else { add_action('woocommerce_blocks_loaded', $register); }
    }

    public static function free_shipping(bool $available, array $package, \WC_Shipping_Method $method): bool {
        $settings = self::settings();
        if ($settings['free_mode'] === 'disabled') { return false; }
        if ($settings['free_mode'] === 'inherit') { return $available; }
        return WC()->cart && round((float)WC()->cart->get_cart_contents_total(), wc_get_price_decimals()) >= (float)$settings['free_min'];
    }

    public static function order_snapshot(\WC_Order $order, mixed $data = null): void {
        // Store API drafts track cart changes. Placed orders retain their historical snapshot.
        if (($order->get_meta('_gsm_promotion_snapshot') && $order->get_id() && !$order->has_status('checkout-draft')) || !WC()->cart) { return; }
        if ($order->has_status('checkout-draft')) { $order->delete_meta_data('_gsm_promotion_snapshot'); }
        $cart = WC()->cart;
        $tier = self::tier($cart);
        if (!$tier || !in_array(self::code($tier), $cart->get_applied_coupons(), true)) { return; }
        $brand = (int)$order->get_meta('_gsm_store_id');
        if ($brand && $brand !== Brands::id()) { throw new \RuntimeException('优惠与订单所属店铺不一致。'); }
        $discount = (float)$cart->get_coupon_discount_amount(self::code($tier), true);
        if ($discount <= 0) { return; }
        $order->update_meta_data('_gsm_promotion_snapshot', ['brand'=>Brands::id(), 'revision'=>self::settings()['revision'],
            'minimum'=>$tier['minimum'], 'percent'=>$tier['percent'], 'qualifying_subtotal'=>self::subtotal($cart),
            'discount'=>wc_format_decimal($discount, wc_get_price_decimals()), 'currency'=>get_woocommerce_currency()]);
    }

    public static function label(mixed $percent): string {
        return sprintf('Store savings (%s%% OFF)', wc_format_decimal($percent, 2, true));
    }

    private static function money(float $amount): string { return html_entity_decode(wp_strip_all_tags(wc_price($amount)), ENT_QUOTES, 'UTF-8'); }

    public static function messages(): array {
        $cart = WC()->cart;
        if (!$cart || $cart->is_empty()) { return []; }
        $messages = [];
        $settings = self::settings();
        $tier = self::tier($cart);
        $manual = array_filter($cart->get_applied_coupons(), static fn($code)=>!self::automatic($code));
        if (self::active() && wc_coupons_enabled()) {
            if ($manual) { $messages[] = 'A coupon is applied. Automatic tier savings will resume when you remove it.'; }
            elseif ($tier && in_array(self::code($tier), $cart->get_applied_coupons(), true)) {
                $messages[] = sprintf('%s · You saved %s.', self::label($tier['percent']), self::money((float)$cart->get_coupon_discount_amount(self::code($tier), true)));
            }
            if (!$manual) {
                foreach ($settings['tiers'] as $next) {
                    $remaining = round((float)$next['minimum'] - self::subtotal($cart), wc_get_price_decimals());
                    if ($remaining > 0) { $messages[] = sprintf('Add %s in eligible products to unlock %s%% OFF.', self::money($remaining), wc_format_decimal($next['percent'], 2, true)); break; }
                }
            }
        }
        if ($settings['free_mode'] === 'custom' && $cart->needs_shipping()) {
            $remaining = round((float)$settings['free_min'] - (float)$cart->get_cart_contents_total(), wc_get_price_decimals());
            $messages[] = $remaining > 0 ? sprintf('Your discounted item total is %s below the free shipping threshold. Eligible destinations only.', self::money($remaining))
                : 'Free shipping threshold reached. Availability depends on your delivery address.';
        }
        return $messages;
    }

    public static function summary(): void {
        $messages = self::messages();
        if (!$messages) { return; }
        echo '<div class="gsm-promotion-status" aria-live="polite">';
        foreach ($messages as $message) { echo '<p>'.esc_html($message).'</p>'; }
        echo '</div>';
    }

    public static function mini_summary(): void {
        if (WC()->cart && WC()->cart->get_discount_total() > 0 && array_filter(WC()->cart->get_applied_coupons(), [self::class,'automatic'])) {
            echo '<p class="gsm-promotion-mini-total">'.esc_html__('After discounts', 'muti-storefront-plugin').': <strong>'.wc_price(WC()->cart->get_cart_contents_total() + WC()->cart->get_cart_contents_tax()).'</strong></p>';
        }
        self::summary();
    }

    public static function banner(): void {
        global $product;
        $settings = self::settings();
        if (!$product instanceof \WC_Product || !BrandScope::product_here($product->get_id()) || !self::active($settings) || !$settings['show_banner'] || !wc_coupons_enabled()) { return; }
        echo '<details class="gsm-promotion-banner"><summary><span class="gsm-promotion-icon" aria-hidden="true">◇</span><span><span class="gsm-promotion-tiers">';
        foreach ($settings['tiers'] as $tier) {
            echo '<span>Buy '.wp_kses_post(wc_price($tier['minimum'])).' '.esc_html(get_woocommerce_currency()).' get '.esc_html(wc_format_decimal($tier['percent'], 2, true)).'% OFF</span>';
        }
        echo '</span><small>Discount applied in cart</small></span><span class="gsm-promotion-arrow" aria-hidden="true">›</span></summary><div class="gsm-promotion-terms">';
        echo '<p>Automatic savings on eligible products in this store. The highest qualifying tier applies to the eligible subtotal before this offer, excluding tax and shipping. Add-on offer items are excluded. Sale items qualify at their current selling price. Cannot be combined with coupon codes.</p>';
        if ($settings['start'] || $settings['end']) {
            echo '<p>'.esc_html(($settings['start'] ? 'From '.wp_date('Y-m-d H:i', (int)$settings['start']) : '').($settings['end'] ? ' Until '.wp_date('Y-m-d H:i', (int)$settings['end']) : '').' ('.wp_timezone_string().')').'</p>';
        }
        echo '</div></details>';
    }

    public static function assets(): void {
        wp_enqueue_style('gsm-promotions', plugins_url('assets/promotions.css', GSM_FILE), [], GSM_VERSION.'.'.filemtime(GSM_DIR.'assets/promotions.css'));
        $page = get_queried_object();
        $content = $page instanceof \WP_Post ? $page->post_content : '';
        if (!is_cart() && !is_checkout() && !has_block('woocommerce/cart', $content) && !has_block('woocommerce/checkout', $content)) { return; }
        $deps = ['wp-data'];
        if (wp_script_is('wc-blocks-checkout', 'registered')) { $deps[] = 'wc-blocks-checkout'; }
        wp_enqueue_script('gsm-promotions', plugins_url('assets/promotions.js', GSM_FILE), $deps, GSM_VERSION.'.'.filemtime(GSM_DIR.'assets/promotions.js'), true);
    }
}

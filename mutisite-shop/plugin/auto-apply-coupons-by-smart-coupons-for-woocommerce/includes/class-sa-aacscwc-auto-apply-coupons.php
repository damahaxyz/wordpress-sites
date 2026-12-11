<?php
/** Settings integration derived from StoreApps Auto Apply Coupons 1.1.0 (GPLv2+). */
defined( 'ABSPATH' ) || exit;
class SA_AACSCWC_Auto_Apply_Coupons {
    private static $instance;
    public static $tab_slug = 'sa-aacscwc-auto-apply';
    public static function get_instance() { return self::$instance ?? ( self::$instance = new self() ); }
    private function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'sa_aacscwc_enqueue_scripts' ) );
        add_filter( 'plugin_action_links_' . SA_AACSCWC_PLUGIN_BASENAME, array( $this, 'sa_aacscwc_plugin_action_links' ) );
        add_filter( 'woocommerce_settings_tabs_array', array( $this, 'sa_aacscwc_auto_apply_settings_tab' ), 50 );
        add_action( 'woocommerce_settings_tabs_' . self::$tab_slug, array( $this, 'sa_aacscwc_auto_apply_settings_page' ) );
        add_action( 'woocommerce_update_options_' . self::$tab_slug, array( $this, 'sa_aacscwc_save_admin_settings' ) );
        add_action( 'wp_ajax_sa_aacscwc_json_search_coupons', array( $this, 'sa_aacscwc_json_search_coupons' ) );
        add_action( 'admin_notices', static function (): void {
            if ( sa_aacscwc_old_engine_active() ) { echo '<div class="notice notice-warning"><p>' . esc_html__( 'Auto Apply Coupons is paused while the previous promotions plugin is active. Deactivate it to complete migration.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) . '</p></div>'; }
        } );
    }
    public function sa_aacscwc_enqueue_scripts(): void {
        if ( ( $_GET['page'] ?? '' ) !== 'wc-settings' || ( $_GET['tab'] ?? '' ) !== self::$tab_slug ) { return; }
        wp_enqueue_script( 'sa-aacscwc-admin', plugins_url( 'assets/js/sa-aacscwc-admin.js', SA_AACSCWC_PLUGIN_FILE ), array( 'jquery', 'wc-enhanced-select' ), SA_AACSCWC_PLUGIN_VERSION, true );
    }
    public function sa_aacscwc_plugin_action_links( $links ): array {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . self::$tab_slug ) ) . '">' . esc_html__( 'Settings', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) . '</a>' ); return $links;
    }
    public function sa_aacscwc_auto_apply_settings_tab( $tabs ): array { $tabs[self::$tab_slug] = __( 'Auto Apply Coupons', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ); return $tabs; }
    public function sa_aacscwc_auto_apply_settings_page(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
        WC_Admin_Settings::output_fields( $this->sa_aacscwc_get_settings() );
        wp_nonce_field( 'sa_aacscwc_auto_apply_coupons_settings', 'sa_aacscwc_security', false );
    }
    public function sa_aacscwc_get_settings(): array {
        $options = array();
        foreach ( sa_aacscwc_configured_coupon_ids() as $id ) {
            $c = new WC_Coupon( $id );
            if ( $c->get_id() ) {
                $tag = '';
                if ( function_exists( 'sa_aacscwc_coupon_schedule_status' ) ) {
                    $st = sa_aacscwc_coupon_schedule_status( $id );
                    if ( 'annual' === $st['mode'] ) {
                        $tag = sprintf( ' [Annual · P%d · %s]', $st['priority'], $st['active'] ? 'Active' : 'Scheduled' );
                    } elseif ( $st['priority'] !== 0 ) {
                        $tag = sprintf( ' [P%d]', $st['priority'] );
                    }
                }
                $options[$id] = $c->get_code() . ' (' . wc_format_localized_decimal( $c->get_amount() ) . '%)' . $tag;
            } else {
                $options[$id] = sprintf( __( 'Deleted coupon #%d — remove from selection', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), $id );
            }
        }
        return array(
            'section_title' => array( 'name' => __( 'Auto Apply Settings', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'type' => 'title', 'id' => 'sa_aacscwc_auto_apply_settings' ),
            'auto_apply_coupons' => array(
                'name' => __( 'Coupons for automatic discounts', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'id' => 'sa_aacscwc_auto_apply_coupons', 'type' => 'multiselect', 'default' => array(),
                'desc' => __( 'Select public percentage coupons. The highest qualifying minimum-spend tier applies; automatic tiers do not combine. Manual exclusive coupons take priority. These offers are displayed in the storefront. Clear all selections to disable automatic discounts. Set amounts, limits and expiry in Coupons.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
                'class' => 'sa_aacscwc-coupon-search', 'css' => 'width:100%;max-width:600px;', 'options' => $options, 'value' => array_map( 'strval', sa_aacscwc_configured_coupon_ids() ), 'autoload' => false,
                'custom_attributes' => array( 'data-placeholder' => __( 'Search for coupons…', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), 'data-action' => 'sa_aacscwc_json_search_coupons', 'data-security' => wp_create_nonce( 'search-coupons' ) ),
            ),
            'section_end' => array( 'type' => 'sectionend', 'id' => 'sa_aacscwc_auto_apply_settings' ),
        );
    }
    public function sa_aacscwc_json_search_coupons(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_send_json_error( array( 'message' => 'Forbidden' ), 403 ); }
        check_ajax_referer( 'search-coupons', 'security' );
        $term = isset( $_GET['term'] ) && is_scalar( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
        if ( '' === $term ) { wp_send_json( array() ); }
        $found = array();
        $ids = get_posts( array( 'post_type' => 'shop_coupon', 'post_status' => 'publish', 'posts_per_page' => 30, 'fields' => 'ids', 's' => $term, 'meta_key' => 'discount_type', 'meta_value' => 'percent' ) );
        foreach ( $ids as $id ) {
            $c = new WC_Coupon( $id );
            if ( $c->get_amount() > 0 && $c->get_amount() <= 100 && current_user_can( 'edit_post', $id ) ) {
                $tag = ( function_exists( 'sa_aacscwc_coupon_schedule_status' ) && 'annual' === sa_aacscwc_coupon_schedule_status( $id )['mode'] ) ? ' [Annual]' : '';
                $found[$id] = $c->get_code() . ' (' . wc_format_localized_decimal( $c->get_amount() ) . '%)' . $tag;
            }
        }
        wp_send_json( $found );
    }
    public function sa_aacscwc_save_admin_settings(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) || ( $_GET['tab'] ?? '' ) !== self::$tab_slug || sa_aacscwc_old_engine_active() ) { return; }
        if ( empty( $_POST['sa_aacscwc_security'] ) || ! is_string( $_POST['sa_aacscwc_security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sa_aacscwc_security'] ) ), 'sa_aacscwc_auto_apply_coupons_settings' ) ) { return; }
        $raw = $_POST['sa_aacscwc_auto_apply_coupons'] ?? array();
        if ( ! is_array( $raw ) ) { return; }
        $ids = sa_aacscwc_normalize_ids( wp_unslash( $raw ) );
        foreach ( $ids as $id ) {
            $c = new WC_Coupon( $id );
            if ( ! current_user_can( 'edit_post', $id ) || 'publish' !== $c->get_status() || 'percent' !== $c->get_discount_type() || $c->get_amount() <= 0 || $c->get_amount() > 100 ) {
                WC_Admin_Settings::add_error( __( 'Select published percentage coupons with a discount between 0 and 100%. Settings were not changed.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) ); return;
            }
        }
        update_option( 'sa_aacscwc_auto_apply_coupons', $ids, false );
    }
}
SA_AACSCWC_Auto_Apply_Coupons::get_instance();

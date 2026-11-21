<?php
/**
 * StoreApps Plugins Admin Page Base Class
 *
 * @package StoreApps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Prevent duplicate class declaration.
if ( ! class_exists( 'AACSCWC_SA_Plugins_Page' ) ) {

	/**
	 * Class containing all functionality for the plugin page
	 */
	class AACSCWC_SA_Plugins_Page {

		/**
		 * Plugin prefix for UTM params and slugs.
		 *
		 * @var string
		 */
		protected $prefix = 'aacscwc';

		/**
		 * Plugin short prefix.
		 *
		 * @var string
		 */
		protected $short_prefix = 'aac';

		/**
		 * Plugin text domain.
		 *
		 * @var string
		 */
		protected $text_domain = 'auto-apply-coupons-by-smart-coupons-for-woocommerce';

		/**
		 * Admin page slug.
		 *
		 * @var string
		 */
		protected $page_slug = 'aacscwc-sa-plugins';

		/**
		 * Plugin page heading.
		 *
		 * @var string
		 */
		protected $plugin_page_heading = '';

		/**
		 * Constructor.
		 *
		 * @param string $prefix Plugin prefix.
		 * @param string $text_domain Plugin text domain.
		 * @param string $page_slug Admin page slug.
		 */
		public function __construct( $prefix = '', $text_domain = '', $page_slug = '' ) {
			if ( ! empty( $prefix ) ) {
				$this->prefix = $prefix;
			}
			if ( ! empty( $text_domain ) ) {
				$this->text_domain = $text_domain;
			}
			if ( ! empty( $page_slug ) ) {
				$this->page_slug = $page_slug;
			}

			add_action( 'init', array( $this, 'initialize' ) );

			add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
			add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_menu' ), 999 );
		}

		/**
		 * Initialize.
		 */
		public function initialize() {
			$this->plugin_page_heading = __( 'Auto Apply Coupons (AAC) Plugin Picks', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' );
		}

		/**
		 * Register the admin page.
		 */
		public function register_admin_page() {
			add_submenu_page(
				'plugins.php',
				/* translators: Plugin's short prefix */
				sprintf( __( '%s Plugin Picks', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), strtoupper( $this->short_prefix ) ),
				/* translators: Plugin's short prefix */
				'<span title="' . $this->plugin_page_heading . '">' . sprintf( __( '%s Plugin Picks', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), strtoupper( $this->short_prefix ) ) . '</span>',
				'manage_options',
				$this->page_slug,
				array( $this, 'render_admin_page' )
			);
		}

		/**
		 * Get date ranges for daily redirect frequency.
		 * Show menu once daily when current date/time falls within these ranges.
		 *
		 * @return array Array of date ranges. Format: [ 'start' => 'YYYY-MM-DD HH:MM:SS', 'end' => 'YYYY-MM-DD HH:MM:SS' ]
		 */
		protected function get_daily_redirect_date_ranges() {
			// phpcs:disable
			return array(
				// Black Friday to Cyber Monday 2025 (with times in UTC)
				array(
					'start' => '2025-11-28 00:00:00',
					'end'   => '2025-12-02 14:00:00',
				),
				// Add more date ranges as needed
				// [
				// 'start' => '2025-12-25 00:00:00',
				// 'end'   => '2025-12-31 23:59:59',
				// ],
			);
			// phpcs:enable
		}

		/**
		 * Check if current date/time falls within any of the daily redirect date ranges.
		 *
		 * @return bool True if current date/time is within a date range, false otherwise.
		 */
		protected function is_in_daily_redirect_period() {
			try {
				$current_time = new DateTime( 'now', new DateTimeZone( 'UTC' ) );
				$date_ranges  = $this->get_daily_redirect_date_ranges();

				foreach ( $date_ranges as $range ) {
					$start_time = new DateTime( $range['start'], new DateTimeZone( 'UTC' ) );
					$end_time   = new DateTime( $range['end'], new DateTimeZone( 'UTC' ) );

					if ( $current_time >= $start_time && $current_time <= $end_time ) {
						return true;
					}
				}
			} catch ( Exception $e ) {
				// Log error or handle gracefully.
				error_log( 'Error checking daily redirect period: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				return false;
			}

			return false;
		}

		/**
		 * Check if admin bar menu should be displayed.
		 *
		 * @param bool $is_update if menu should be shown, false otherwise.
		 * @return bool
		 */
		protected function should_show_admin_bar_menu( $is_update = false ) {
			// Only for users who can manage plugins.
			if ( ! current_user_can( 'manage_options' ) ) {
				return false;
			}

			$is_in_daily_period = $this->is_in_daily_redirect_period();
			$menu_option_key    = 'aacscwc_sa_plugins_menu_shown_' . ( $is_in_daily_period ? 'daily' : 'monthly' );
			$last_shown         = get_option( $menu_option_key );
			$current_date       = current_time( 'Y-m-d' );

			// For daily menu period: check if shown today.
			if ( $is_in_daily_period ) {
				if ( $last_shown !== $current_date ) {
					if ( $is_update ) {
						// Update only when returning true.
						update_option( $menu_option_key, $current_date );
					}
					return true;
				}
				return false;
			}

			// For monthly menu period: check if shown this month.
			$current_month = current_time( 'Y-m' );
			if ( $last_shown !== $current_month ) {
				if ( $is_update ) {
					// Update only when returning true.
					update_option( $menu_option_key, $current_month );
				}
				return true;
			}

			return false;
		}

		/**
		 * Add menu to admin bar.
		 *
		 * @param WP_Admin_Bar $wp_admin_bar The admin bar object.
		 */
		public function add_admin_bar_menu( $wp_admin_bar ) {
			if ( ! $this->should_show_admin_bar_menu() ) {
				return;
			}

			// Don't show menu if already on the plugins page.
			$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $current_page === $this->page_slug ) {
				return false;
			}

			$menu_url = add_query_arg( 'page', $this->page_slug, admin_url( 'plugins.php' ) );

			$wp_admin_bar->add_menu(
				array(
					'id'    => $this->page_slug . '-menu',
					/* translators: Plugin's short prefix */
					'title' => '<span title="' . $this->plugin_page_heading . '">​📣 ' . sprintf( __( '%s Plugin Picks', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), strtoupper( $this->short_prefix ) ) . '</span>',
					'href'  => $menu_url,
					'meta'  => array(
						'class' => $this->page_slug . '-menu-item',
					),
				)
			);
		}

		/**
		 * Get StoreApps plugins data.
		 *
		 * @return array Array of plugin data.
		 */
		protected function get_storeapps_plugins() {
			return array(
				array(
					'icon'        => 'https://ps.w.org/smart-manager-for-wp-e-commerce/assets/icon-128x128.png', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
					'title'       => 'Smart Manager',
					'link'        => 'https://wordpress.org/plugins/smart-manager-for-wp-e-commerce/',
					'description' => 'Manage and bulk edit WooCommerce products, orders, coupons, posts, users, subscriptions; any WordPress post type and taxonomies (including custom) and custom fields using an Excel-like sheet editor.',
					'price'       => 'Free install',
					'period'      => '',
					'rating'      => '4.4',
					'reviews'     => '281',
				),
				array(
					'icon'        => 'https://ps.w.org/woocommerce-stock-manager/assets/icon-128x128.png', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
					'title'       => 'Stock Manager for WooCommerce',
					'link'        => 'https://wordpress.org/plugins/woocommerce-stock-manager/',
					'description' => 'Stock Manager is a powerful WooCommerce stock management plugin that allows you to manage product stock and their variations from one screen.',
					'price'       => 'Free install',
					'period'      => '',
					'rating'      => '4.2',
					'reviews'     => '130',
				),
				array(
					'icon'        => 'https://ps.w.org/offermative-discount-pricing-related-products-upsell-funnels-for-woocommerce/assets/icon-128x128.png', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
					'title'       => 'Offermative',
					'link'        => 'https://wordpress.org/plugins/offermative-discount-pricing-related-products-upsell-funnels-for-woocommerce/',
					'description' => 'Easy and powerful AI-driven Woo discount rules plugin to boost sales and maximize AOV – without coding.',
					'price'       => 'Free install',
					'period'      => '',
					'rating'      => '4',
					'reviews'     => '8',
				),
				array(
					'icon'        => 'https://ps.w.org/email-subscribers/assets/icon-128x128.png', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
					'title'       => 'Email Subscribers & Newsletters',
					'link'        => 'https://wordpress.org/plugins/email-subscribers/',
					'description' => 'This powerful WordPress email marketing plugin lets you grow your list with subscription forms, send beautiful newsletters, and automate follow-ups without any coding required.',
					'price'       => 'Free install',
					'period'      => '',
					'rating'      => '4.6',
					'reviews'     => '1160',
				),
				array(
					'icon'        => 'https://ps.w.org/url-coupons-by-smart-coupons-for-woocommerce/assets/icon-128x128.png', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
					'title'       => 'URL Coupons',
					'link'        => 'https://wordpress.org/plugins/url-coupons-by-smart-coupons-for-woocommerce/',
					'description' => 'Auto apply discounts for your customers in one click of the URL. Add any personalized coupon code to any custom URL on your site to apply discounts. No more coupon code hassles!',
					'price'       => 'Free install',
					'period'      => '',
					'rating'      => '',
					'reviews'     => '',
				),
				array(
					'icon'        => 'https://s.w.org/plugins/geopattern-icon/auto-apply-coupons-by-smart-coupons-for-woocommerce_f9e4d5.svg', // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent
					'title'       => 'Auto Apply Coupons',
					'link'        => 'https://wordpress.org/plugins/auto-apply-coupons-by-smart-coupons-for-woocommerce/',
					'description' => 'Auto apply discount coupons or promo codes at cart/checkout for customers. No need to create them programmatically. This eliminates manual entry, making shopping experience smooth!',
					'price'       => 'Free install',
					'period'      => '',
					'rating'      => '',
					'reviews'     => '',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2012/08/wc-icon-smart-coupons-160-p8fwgu.png',
					'title'       => 'Smart Coupons',
					'link'        => 'https://woocommerce.com/products/smart-coupons/',
					'description' => 'Advanced discount rules, gift cards, BOGO deals, store credits, dynamic pricing, bulk coupon codes, URL coupons and more with this all-in-one Smart Coupons for WooCommerce plugin.',
					'price'       => '$129',
					'period'      => 'annually',
					'rating'      => '4.4',
					'reviews'     => '228',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2012/05/wc-icon-chained-products-160-uffd4k.png',
					'title'       => 'Chained Products',
					'link'        => 'https://woocommerce.com/products/chained-products/',
					'description' => 'Link products to create full-price or discounted product bundles. Set up BOGOs, giveaways, force sells, composites, mix-and-match products, packages and more. When a customer purchases the main product, all chained products are automatically added to their order.',
					'price'       => '$79',
					'period'      => 'annually',
					'rating'      => '4.5',
					'reviews'     => '25',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2020/07/wc-icon-email-customizer-pro-4rpbh5.png',
					'title'       => 'Email Customizer Pro',
					'link'        => 'https://woocommerce.com/products/email-customizer-pro/',
					'description' => 'Customize email text, colors, images, header and footer to make your emails stand out. Our email customizer plugin helps build your unique brand authority, provide clear content, call-to-actions and make users your loyal fans.',
					'price'       => '$99',
					'period'      => 'annually',
					'rating'      => '4.3',
					'reviews'     => '6',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2020/01/wc-icon-conditional-payment-methods-160-gegd65.png',
					'title'       => 'Conditional Payment Methods',
					'link'        => 'https://woocommerce.com/products/conditional-payment-methods-for-woocommerce/',
					'description' => 'Show or hide payment methods based on the customer\'s billing address, shipping address, order total, user role and other product taxonomies. Show Cash on Delivery for low-priced orders, Stripe for subscription products, and more.',
					'price'       => '$79',
					'period'      => 'annually',
					'rating'      => '',
					'reviews'     => '',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2015/09/wc-icon-smart-refunder-160-w8ln6x.png',
					'title'       => 'Smart Refunder',
					'link'        => 'https://woocommerce.com/products/smart-refunder-for-woocommerce/',
					'description' => 'Empower your customers to request refunds directly from their My Account screen.',
					'price'       => '$79',
					'period'      => 'annually',
					'rating'      => '',
					'reviews'     => '',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2020/07/wc-icon-cashier-160-jhlbln.png',
					'title'       => 'Cashier',
					'link'        => 'https://woocommerce.com/products/cashier/',
					'description' => 'One page checkout, checkout field editor, Buy Now buttons, related products, and more — all rolled into one powerful plugin. Trusted to simplify your checkout and help you increase sales quickly.',
					'price'       => '$149',
					'period'      => 'annually',
					'rating'      => '',
					'reviews'     => '',
				),
				array(
					'icon'        => 'https://woocommerce.com/wp-content/uploads/2025/10/smart-bogo-icon.jpg',
					'title'       => 'Smart BOGO',
					'link'        => 'https://woocommerce.com/products/smart-bogo/',
					'description' => 'Launch hundreds of Buy X Get Y offers within seconds - Buy One Get One Free, Buy One Get 1 at 50% off, Buy 2 Get 1, free gifts, bulk discounts…the simplest yet advanced BOGO for WooCommerce plugin.',
					'price'       => '$49',
					'period'      => 'annually',
					'rating'      => '',
					'reviews'     => '',
				),
			);
		}

		/**
		 * Get hello bar data.
		 *
		 * @return array Hello bar configuration.
		 */
		protected function get_hello_bar_data() {
			return array(
				'text' => __( '🎉 The "Black Friday - Cyber Monday" sale is on! Take up to 40% off WooCommerce Marketplace products this BFCM. Coupon applied at checkout. Sale ends December 2 at 14:00 UTC.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ),
				'link' => 'https://woocommerce.com/vendor/storeapps/',
			);
		}

		/**
		 * Check if hello bar should be displayed based on time.
		 *
		 * @return bool True if hello bar should be shown, false otherwise.
		 */
		protected function should_display_hello_bar() {
			// Set end time: Tuesday, December 2, 2025 at 14:00 UTC.
			$end_time     = new DateTime( '2025-12-02 14:00:00', new DateTimeZone( 'UTC' ) );
			$current_time = new DateTime( 'now', new DateTimeZone( 'UTC' ) );

			return $current_time < $end_time;
		}

		/**
		 * Render the admin page.
		 */
		public function render_admin_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unauthorized', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ) );
			}

			wp_enqueue_style( $this->prefix . '-sa-plugins-page', $this->get_css_path(), array(), SA_AACSCWC_PLUGIN_VERSION, 'all' );
			wp_enqueue_script( 'plugin-install' );
			add_thickbox();

			$plugins            = $this->get_storeapps_plugins();
			$hello_bar          = $this->get_hello_bar_data();
			$show_hello_bar     = $this->should_display_hello_bar();
			$current_plugin_dir = SA_AACSCWC_PLUGIN_DIRNAME;

			?>
			<!-- Hello Bar - Full Width Sticky Link below top menu -->
			<?php if ( $show_hello_bar ) : ?>
				<a class="sa-plugin-hello-bar" href="<?php echo esc_url( $this->build_product_link( $hello_bar['link'] ) ); ?>" target="_blank" rel="noopener noreferrer">
					<div class="sa-plugin-hello-bar__content">
						<p class="sa-plugin-hello-bar__text">
							<?php echo esc_html( $hello_bar['text'] ); ?>
						</p>
						<span class="dashicons dashicons-arrow-right-alt"></span>
					</div>
				</a>
			<?php endif; ?>

			<div class="wrap sa-plugins-wrap">
				<h4 class="sa-plugins-wrap__heading"><?php echo esc_html( $this->plugin_page_heading ); ?></h4>
				<h1 class="sa-plugins-wrap__heading"><?php esc_html_e( 'Power up your WooCommerce store', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ); ?></h1>
				<h3 class="sa-plugins-wrap__heading"><?php esc_html_e( 'Pick from plugins that help you sell more, streamline your workload and build stronger customer loyalty.', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ); ?></h3>
				<div class="sa-plugin-grid">
					<?php foreach ( $plugins as $plugin ) : ?>
						<?php
							// Extract plugin directory name from plugin link.
							$plugin_dir = '';
						if ( stripos( $plugin['link'], 'wordpress.org' ) !== false ) {
							preg_match( '/plugins\/([^\/]+)/', $plugin['link'], $matches );
							$plugin_dir = isset( $matches[1] ) ? $matches[1] : '';
						}

							// Skip if this is the current plugin.
						if ( $plugin_dir === $current_plugin_dir ) {
							continue;
						}

							$is_wordpress_org = stripos( $plugin['link'], 'wordpress.org' ) !== false;
							$link_url         = $this->build_product_link( $plugin['link'] );
							$target           = $is_wordpress_org ? '' : '_blank';
							$rel              = $is_wordpress_org ? '' : 'noopener noreferrer';

							$allowed_html = wp_kses_allowed_html( 'post' );

							$additional_allowed_html = array(
								'svg'  => array(
									'xmlns'        => true,
									'width'        => true,
									'height'       => true,
									'viewbox'      => true,
									'fill'         => true,
									'stroke'       => true,
									'stroke-width' => true,
									'class'        => true,
									'aria-hidden'  => true,
									'role'         => true,
								),
								'path' => array(
									'd'               => true,
									'fill'            => true,
									'stroke'          => true,
									'stroke-width'    => true,
									'stroke-linecap'  => true,
									'stroke-linejoin' => true,
									'class'           => true,
								),
							);

							if ( ! empty( $additional_allowed_html ) ) {
								foreach ( $additional_allowed_html as $tag => $attributes ) {
									if ( ! empty( $attributes ) && array_key_exists( $tag, $allowed_html ) ) {
										$allowed_html[ $tag ] = array_merge( $allowed_html[ $tag ], $attributes );
									} else {
										$allowed_html[ $tag ] = $attributes;
									}
								}
							}
							?>
						<a class="sa-plugin-card sa-plugin-component sa-plugin-card--product sa-plugin-card--has-icon sa-plugin-card--small <?php echo esc_attr( $is_wordpress_org ? 'thickbox open-plugin-details-modal' : '' ); ?>" href="<?php echo esc_url( $link_url ); ?>" <?php echo $target ? 'target="' . esc_attr( $target ) . '"' : ''; ?> <?php echo $rel ? 'rel="' . esc_attr( $rel ) . '"' : ''; ?>>
							<header class="sa-plugin-card__header">
								<?php if ( ! empty( $plugin['icon'] ) ) : ?>
									<img class="sa-plugin-card__icon" src="<?php echo esc_url( $plugin['icon'] ); ?>" alt="<?php echo esc_attr( $plugin['title'] ); ?>" loading="lazy">
								<?php endif; ?>

								<div class="sa-plugin-card__title-container">
									<h3 class="sa-plugin-card__title sa-plugin-card__title--has-link">
										<span class="sa-plugin-card__title-text">
											<?php echo esc_html( $plugin['title'] ); ?>
										</span>
									</h3>
									<div class="sa-plugin-card__vendor">
										<?php esc_html_e( 'by ', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ); ?><span class="sa-plugin-card__vendor-name">StoreApps</span>
									</div>
								</div>
							</header>

							<div class="sa-plugin-card__content">
								<p><?php echo esc_html( $plugin['description'] ); ?></p>

								<footer class="sa-plugin-card-product__footer">
									<div class="sa-plugin-card-product__footer-bottom-row">
										<div class="sa-plugin-product-card">
											<span class="sa-plugin-product-card__price">
												<span class="screen-reader-text">
													<?php esc_html_e( 'Price ', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ); ?><?php echo esc_html( $plugin['price'] ); ?> <?php echo esc_html( $plugin['period'] ); ?>
												</span>
												<span aria-hidden="true">
													<?php echo esc_html( $plugin['price'] ); ?>
												</span>
											</span>
											<span class="sa-plugin-product-card__period" aria-hidden="true"><?php echo esc_html( $plugin['period'] ); ?> </span>
										</div>

										<?php if ( ! empty( $plugin['rating'] ) && ! empty( $plugin['reviews'] ) ) : ?>
											<div class="sa-plugin-card-product__footer-reviews">
												<div class="sa-plugin-rating-summary">
													<span class="screen-reader-text">
														<?php /* translators: Plugin's rating */ ?>
														<?php printf( esc_html__( 'Rated %s out of 5 stars', 'auto-apply-coupons-by-smart-coupons-for-woocommerce' ), esc_html( $plugin['rating'] ) ); ?>
													</span>
													<div class="sa-plugin-rating-summary__stars">
														<?php echo wp_kses( $this->render_stars( floatval( $plugin['rating'] ) ), $allowed_html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
													</div>
													<span class="sa-plugin-rating-summary__rating" aria-hidden="true">
														<?php echo esc_html( $plugin['rating'] ); ?>
													</span>
													<span class="sa-plugin-rating-summary__review-count" aria-hidden="true">
														(<?php echo esc_html( $plugin['reviews'] ); ?>)
													</span>
												</div>
											</div>
										<?php endif; ?>
									</div>
								</footer>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
				<h3 class="sa-plugins-wrap__heading">More than 250,000 people use our plugins. Easy to setup and deliver quick results.</h3>
				<p style="text-align: center;">
					<a class="button button-primary button-hero" href="<?php echo esc_url( $this->build_product_link( 'https://woocommerce.com/vendor/storeapps/' ) ); ?>" target="_blank" rel="noopener">View all our plugins</a>
				</p>
			</div>
			<?php
			$this->should_show_admin_bar_menu( true );
		}

		/**
		 * Render star rating SVG.
		 *
		 * @param float $rating Rating value (0-5).
		 * @return string Star SVG markup.
		 */
		protected function render_stars( $rating ) {
			$stars_html = '';
			for ( $i = 1; $i <= 5; $i++ ) {
				$star_class = 'sa-plugin-star sa-plugin-rating-summary__star sa-plugin-star__' . $i;
				if ( $rating >= $i ) {
					$clip_style = '';
				} elseif ( $rating > $i - 1 ) {
					$clip_style = 'half';
				} else {
					$clip_style = 'empty';
				}

				$stars_html .= '<svg class="' . esc_attr( $star_class ) . ' sa-plugin-star__' . esc_attr( $clip_style ) . '" width="24" height="24" viewBox="0 0 24 24" role="img" aria-hidden="true">';
				$stars_html .= '<path d="M11.6175 18.3126L17.4016 21.2832C17.9771 21.5788 18.6432 21.091 18.5352 20.4531L17.5256 14.4916L22.2421 9.44552C22.6687 8.98913 22.4178 8.24151 21.8023 8.13483L15.5158 7.04526L12.305 1.24251C12.006 0.702085 11.2291 0.702085 10.93 1.24251L7.71933 7.04526L1.43282 8.13483C0.817277 8.24151 0.566397 8.98913 0.992984 9.44552L5.70949 14.4916L4.69988 20.4531C4.59184 21.091 5.25798 21.5788 5.83352 21.2832L11.6175 18.3126Z" fill="#dcdcde"></path>';
				$stars_html .= '<path class="sa-plugin-star__foreground--' . esc_attr( $clip_style ) . '" d="M11.6175 18.3126L17.4016 21.2832C17.9771 21.5788 18.6432 21.091 18.5352 20.4531L17.5256 14.4916L22.2421 9.44552C22.6687 8.98913 22.4178 8.24151 21.8023 8.13483L15.5158 7.04526L12.305 1.24251C12.006 0.702085 11.2291 0.702085 10.93 1.24251L7.71933 7.04526L1.43282 8.13483C0.817277 8.24151 0.566397 8.98913 0.992984 9.44552L5.70949 14.4916L4.69988 20.4531C4.59184 21.091 5.25798 21.5788 5.83352 21.2832L11.6175 18.3126Z" fill="#f0c930"></path>';
				$stars_html .= '</svg>';
			}
			return $stars_html;
		}

		/**
		 * Build product link with UTM parameters.
		 *
		 * @param string $base_url Base product URL.
		 * @return string Full URL with UTM params.
		 */
		protected function build_product_link( $base_url ) {
			if ( stripos( $base_url, 'wordpress.org' ) !== false ) {
				// Extract plugin slug from wordpress.org URL.
				// Format: https://wordpress.org/plugins/{plugin-slug}/ .
				preg_match( '/plugins\/([^\/]+)/', $base_url, $matches );
				if ( ! empty( $matches[1] ) ) {
					$plugin_slug = $matches[1];
					// Return WordPress admin plugin install URL.
					return wp_nonce_url(
						add_query_arg(
							array(
								'tab'       => 'plugin-information',
								'plugin'    => $plugin_slug,
								'TB_iframe' => 'true',
								'width'     => 772,
								'height'    => 539,
							),
							admin_url( 'plugin-install.php' )
						),
						'install-plugin_' . $plugin_slug
					);
				}
				return $base_url;
			}
			return add_query_arg(
				array(
					'utm_source'   => 'in_app',
					'utm_medium'   => $this->prefix,
					'utm_campaign' => 'in_app_marketplace',
				),
				$base_url
			);
		}

		/**
		 * Get CSS file path.
		 *
		 * @return string CSS file URL.
		 */
		protected function get_css_path() {
			$css_file = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'sa-plugins-page.css' : 'sa-plugins-page.min.css';
			return SA_AACSCWC_PLUGIN_URL . 'assets/css/' . $css_file;
		}
	}
}

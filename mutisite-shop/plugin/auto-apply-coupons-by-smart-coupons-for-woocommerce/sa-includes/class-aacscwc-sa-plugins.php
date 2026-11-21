<?php
/**
 * Auto-Apply Coupons StoreApps Plugins Page
 *
 * @package AutoApplyCoupons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once SA_AACSCWC_PLUGIN_DIRPATH . 'sa-includes/class-aacscwc-sa-plugins-page.php';

if ( ! class_exists( 'AACSCWC_SA_Plugins' ) ) {

	/**
	 * Class to initialize plugins page for this plugin
	 */
	class AACSCWC_SA_Plugins extends AACSCWC_SA_Plugins_Page {

		/**
		 * Constructor.
		 */
		public function __construct() {
			parent::__construct(
				'aacscwc',
				'auto-apply-coupons-by-smart-coupons-for-woocommerce',
				'aacscwc-sa-plugins'
			);
		}

		/**
		 * Get CSS file path for this plugin.
		 *
		 * @return string CSS file URL.
		 */
		protected function get_css_path() {
			$css_file = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'sa-plugins-page.css' : 'sa-plugins-page.min.css';
			return SA_AACSCWC_PLUGIN_URL . 'assets/css/' . $css_file;
		}
	}

	// Initialize the page.
	new AACSCWC_SA_Plugins();
}

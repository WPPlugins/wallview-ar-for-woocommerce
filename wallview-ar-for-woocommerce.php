<?php
/**
 * Plugin Name:       WallView AR for WooCommerce
 * Description:       Lets shoppers see posters, canvases and framed photos on their own wall at their exact size, in 3D and in augmented reality (iPhone and Android). Everything runs in the browser: no account, no external service.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Maxi Cards
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wallview-ar-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 *
 * @package WallView
 */

defined( 'ABSPATH' ) || exit;

define( 'WALLVIEW_VERSION', '1.0.0' );
define( 'WALLVIEW_FILE', __FILE__ );
define( 'WALLVIEW_DIR', plugin_dir_path( __FILE__ ) );
define( 'WALLVIEW_URL', plugin_dir_url( __FILE__ ) );

require_once WALLVIEW_DIR . 'includes/class-wallview-options.php';
require_once WALLVIEW_DIR . 'includes/class-wallview-sizes.php';
require_once WALLVIEW_DIR . 'includes/class-wallview-config.php';
require_once WALLVIEW_DIR . 'includes/class-wallview-frontend.php';
require_once WALLVIEW_DIR . 'includes/class-wallview-settings.php';
require_once WALLVIEW_DIR . 'includes/class-wallview-product-admin.php';

/**
 * Declares compatibility with WooCommerce features (High-Performance Order Storage, cart and checkout blocks).
 * WallView never touches orders, the cart or the checkout.
 */
function wallview_declare_wc_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WALLVIEW_FILE, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WALLVIEW_FILE, true );
	}
}
add_action( 'before_woocommerce_init', 'wallview_declare_wc_compatibility' );

/**
 * Starts the plugin once all plugins are loaded (WooCommerce must be active).
 */
function wallview_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'wallview_missing_wc_notice' );
		return;
	}
	WallView_Frontend::init();
	WallView_Settings::init();
	WallView_Product_Admin::init();
}
add_action( 'plugins_loaded', 'wallview_init' );

/**
 * Admin notice shown when WooCommerce is not active.
 */
function wallview_missing_wc_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>' . esc_html__( 'WallView AR for WooCommerce needs WooCommerce to be installed and active.', 'wallview-ar-for-woocommerce' ) . '</p></div>';
}

/**
 * Adds a "Settings" link on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function wallview_action_links( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=wallview' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wallview-ar-for-woocommerce' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( WALLVIEW_FILE ), 'wallview_action_links' );

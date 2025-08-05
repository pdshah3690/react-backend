<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://google.com
 * @since             1.0.0
 * @package           Ylt
 *
 * @wordpress-plugin
 * Plugin Name:       YLT
 * Plugin URI:        https://google.com
 * Description:       This is a description of the plugin.
 * Version:           1.0.0
 * Author:            Parth Shah
 * Author URI:        https://google.com/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       ylt
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'YLT_VERSION', '1.0.3' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-ylt-activator.php
 */
function activate_ylt() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-ylt-activator.php';
	Ylt_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-ylt-deactivator.php
 */
function deactivate_ylt() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-ylt-deactivator.php';
	Ylt_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_ylt' );
register_deactivation_hook( __FILE__, 'deactivate_ylt' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-ylt.php';

/**
 * The core plugin class that is used to define reusable common methods.
 */
require plugin_dir_path( __FILE__ ) . 'functions.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_ylt() {

	$plugin = new Ylt();
	$plugin->run();

}
run_ylt();

add_action('init', function() {
    if( !empty($_SERVER['HTTP_ORIGIN'])) {
        header("Access-Control-Allow-Origin: " . esc_url_raw($_SERVER['HTTP_ORIGIN']));
    }
    header("Access-Control-Allow-Credentials: true");
});

add_filter('rest_pre_serve_request', function($served, $result, $request, $server) {
    if (strpos($request->get_route(), 'wc/store/v1') !== false) {
        $headers = $server->get_headers($result);
        $exposed = isset($headers['Access-Control-Expose-Headers']) ? $headers['Access-Control-Expose-Headers'] : '';
        if ($exposed) {
            $exposed_headers = explode(', ', $exposed);
            $exposed_headers = array_merge($exposed_headers, ['Cart-Token', 'Nonce', 'X-WC-Session']);
            $exposed_headers = array_unique($exposed_headers);
            $exposed = implode(', ', $exposed_headers);
        } else {
            $exposed = 'Cart-Token, Nonce, X-WP-Total, X-WP-TotalPages, X-WC-Session';
        }

        header('Access-Control-Expose-Headers: ' . $exposed);

        error_log('Current exposed headers: ' . $exposed);
    }

    return $served;
}, 10, 4);

add_filter('rest_allowed_cors_headers', function($allowed_headers) {
    return array_merge($allowed_headers, [
        'X-WC-Session',
        'Cart-Token',
        'Nonce',
        'X-WP-Total',
        'X-WP-TotalPages'
    ]);
});

add_action('admin_head', function () {
    $user = wp_get_current_user();
    if (in_array('ylt_demo_team', (array) $user->roles) || in_array('ylt_sales_team', (array) $user->roles)) {
        echo '<style>.post-type-salon .row-actions, .post-type-salon .page-title-action, .post-type-shop_coupon .page-title-action, .woocommerce_page_wc-orders .page-title-action { display: none !important; }</style>';
    }
});
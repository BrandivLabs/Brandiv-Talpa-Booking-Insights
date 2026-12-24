<?php
/**
 * Plugin Name: Brandiv Talpa Booking Insights
 * Description: Tracks the appointment booking journey on talpadent.lu and shows analytics in WP Admin.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Brandiv Labs
 * Text Domain: btbi
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'BTBI_VERSION', '1.0.0' );
define( 'BTBI_DB_VERSION', '4' );
define( 'BTBI_FILE', __FILE__ );
define( 'BTBI_DIR', plugin_dir_path( __FILE__ ) );
define( 'BTBI_URL', plugin_dir_url( __FILE__ ) );
define( 'BTBI_PREFIX', 'btbi_' );

require_once BTBI_DIR . 'includes/class-btbi-logger.php';
require_once BTBI_DIR . 'includes/class-btbi-source.php';
require_once BTBI_DIR . 'includes/class-btbi-sessions.php';
require_once BTBI_DIR . 'includes/class-btbi-settings.php';
require_once BTBI_DIR . 'includes/class-btbi-tracker.php';
require_once BTBI_DIR . 'includes/class-btbi-stats.php';
require_once BTBI_DIR . 'includes/class-btbi-leads.php';
require_once BTBI_DIR . 'includes/class-btbi-crypto.php';
require_once BTBI_DIR . 'includes/class-btbi-bookings.php';
require_once BTBI_DIR . 'includes/class-btbi-import.php';
require_once BTBI_DIR . 'includes/class-btbi-gsc.php';
require_once BTBI_DIR . 'includes/class-btbi-report.php';
require_once BTBI_DIR . 'includes/class-btbi-cron.php';
require_once BTBI_DIR . 'includes/class-btbi-admin.php';
require_once BTBI_DIR . 'includes/class-btbi-install.php';

register_activation_hook( BTBI_FILE, array( 'BTBI_Install', 'activate' ) );
register_deactivation_hook( BTBI_FILE, array( 'BTBI_Install', 'deactivate' ) );

add_action( 'plugins_loaded', 'btbi_init' );

function btbi_init() {
    load_plugin_textdomain( 'btbi', false, dirname( plugin_basename( BTBI_FILE ) ) . '/languages' );
    BTBI_Install::maybe_upgrade();
    BTBI_Settings::init();
    BTBI_Tracker::init();
    BTBI_Cron::init();
    BTBI_GSC::init();

    // REST requests are never is_admin(), so admin routes must register on every request.
    add_action( 'rest_api_init', array( 'BTBI_Admin', 'register_rest_routes' ) );

    if ( is_admin() ) {
        BTBI_Admin::init();
        BTBI_Import::init();
        BTBI_GSC::init_admin();
        BTBI_Report::init_admin();
    }
}

function btbi_db() {
    global $wpdb;
    return $wpdb;
}

function btbi_table( $name ) {
    return btbi_db()->prefix . BTBI_PREFIX . $name;
}

function btbi_option( $key, $default = null ) {
    return BTBI_Settings::get( $key, $default );
}

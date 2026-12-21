<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'btbi_settings', array() );
if ( empty( $settings['delete_on_uninstall'] ) || $settings['delete_on_uninstall'] !== '1' ) {
    return;
}

require_once __DIR__ . '/includes/class-btbi-logger.php';
require_once __DIR__ . '/includes/class-btbi-install.php';

BTBI_Install::drop_all();

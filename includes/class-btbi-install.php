<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Install {

    public static function activate() {
        self::create_tables();
        self::create_roles();
        self::schedule_cron();
        update_option( 'btbi_db_version', BTBI_DB_VERSION );
        BTBI_Logger::info( 'system', 'Plugin activated.' );
    }

    public static function deactivate() {
        wp_clear_scheduled_hook( 'btbi_cron_lead_lifecycle' );
        wp_clear_scheduled_hook( 'btbi_cron_daily_summary' );
        wp_clear_scheduled_hook( 'btbi_cron_gsc_sync' );
        wp_clear_scheduled_hook( 'btbi_cron_purge' );
        BTBI_Logger::info( 'system', 'Plugin deactivated.' );
    }

    public static function maybe_upgrade() {
        $installed = get_option( 'btbi_db_version', '0' );
        if ( version_compare( $installed, BTBI_DB_VERSION, '<' ) ) {
            self::create_tables();
            self::create_roles();
            self::schedule_cron();
            BTBI_GSC::migrate_legacy_key();
            update_option( 'btbi_db_version', BTBI_DB_VERSION );
        }
    }

    private static function create_tables() {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $p       = $wpdb->prefix . BTBI_PREFIX;

        $sql = "
CREATE TABLE {$p}sessions (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    session_key char(32) NOT NULL,
    fingerprint varchar(64) DEFAULT '' NOT NULL,
    started_at datetime NOT NULL,
    last_seen datetime NOT NULL,
    landing_path varchar(255) DEFAULT '' NOT NULL,
    referrer_host varchar(190) DEFAULT '' NOT NULL,
    source_type varchar(20) DEFAULT '' NOT NULL,
    source_name varchar(60) DEFAULT '' NOT NULL,
    channel_group varchar(20) DEFAULT '' NOT NULL,
    channel_sub varchar(40) DEFAULT '' NOT NULL,
    utm_source varchar(190) DEFAULT '' NOT NULL,
    utm_medium varchar(190) DEFAULT '' NOT NULL,
    utm_campaign varchar(190) DEFAULT '' NOT NULL,
    device varchar(10) DEFAULT '' NOT NULL,
    lang varchar(10) DEFAULT '' NOT NULL,
    consent tinyint(1) DEFAULT 0 NOT NULL,
    pageviews smallint(5) unsigned DEFAULT 0 NOT NULL,
    appt_clicks smallint(5) unsigned DEFAULT 0 NOT NULL,
    popup_opens smallint(5) unsigned DEFAULT 0 NOT NULL,
    widget_interactions smallint(5) unsigned DEFAULT 0 NOT NULL,
    popup_ms int(10) unsigned DEFAULT 0 NOT NULL,
    booking_intent tinyint(1) DEFAULT 0 NOT NULL,
    lead_status varchar(20) DEFAULT 'visitor' NOT NULL,
    lead_status_at datetime DEFAULT NULL,
    recovered_booking_id bigint(20) unsigned DEFAULT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY session_key (session_key),
    KEY started_at (started_at),
    KEY source_started (source_type, started_at),
    KEY channel_started (channel_group, started_at),
    KEY lead_started (lead_status, started_at),
    KEY fingerprint (fingerprint)
) $charset;

CREATE TABLE {$p}events (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    session_key char(32) NOT NULL,
    created_at datetime NOT NULL,
    type varchar(30) NOT NULL,
    path varchar(255) DEFAULT '' NOT NULL,
    label varchar(190) DEFAULT '' NOT NULL,
    value int(11) DEFAULT 0 NOT NULL,
    PRIMARY KEY  (id),
    KEY session_created (session_key, created_at),
    KEY type_created (type, created_at)
) $charset;

CREATE TABLE {$p}bookings (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    external_id varchar(100) DEFAULT '' NOT NULL,
    booked_at datetime NOT NULL,
    booked_at_exact tinyint(1) DEFAULT 1 NOT NULL,
    appointment_at datetime DEFAULT NULL,
    customer_name varchar(255) DEFAULT '' NOT NULL,
    customer_email varchar(255) DEFAULT '' NOT NULL,
    customer_phone varchar(255) DEFAULT '' NOT NULL,
    service varchar(190) DEFAULT '' NOT NULL,
    service_category varchar(100) DEFAULT '' NOT NULL,
    practitioner varchar(100) DEFAULT '' NOT NULL,
    value_cents int(10) unsigned DEFAULT 0 NOT NULL,
    currency char(3) DEFAULT 'EUR' NOT NULL,
    channel_group varchar(20) DEFAULT '' NOT NULL,
    channel_sub varchar(40) DEFAULT '' NOT NULL,
    heard_about_us varchar(100) DEFAULT '' NOT NULL,
    session_id bigint(20) unsigned DEFAULT NULL,
    landing_path varchar(255) DEFAULT '' NOT NULL,
    attribution_method varchar(20) DEFAULT '' NOT NULL,
    source varchar(20) DEFAULT '' NOT NULL,
    import_batch varchar(50) DEFAULT '' NOT NULL,
    created_at datetime NOT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY external_id (external_id),
    KEY booked_at (booked_at),
    KEY channel_booked (channel_group, booked_at),
    KEY session_id (session_id)
) $charset;

CREATE TABLE {$p}gsc (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    day date NOT NULL,
    page varchar(255) NOT NULL,
    query varchar(255) DEFAULT '' NOT NULL,
    clicks smallint(5) unsigned DEFAULT 0 NOT NULL,
    impressions int(10) unsigned DEFAULT 0 NOT NULL,
    position decimal(5,1) DEFAULT 0.0 NOT NULL,
    row_hash char(32) NOT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY row_hash (row_hash),
    KEY day_page (day, page)
) $charset;

CREATE TABLE {$p}service_prices (
    id int(10) unsigned NOT NULL AUTO_INCREMENT,
    service_name varchar(190) NOT NULL,
    default_value_cents int(10) unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY service_name (service_name)
) $charset;

CREATE TABLE {$p}daily_summary (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    day date NOT NULL,
    channel_group varchar(20) DEFAULT '' NOT NULL,
    channel_sub varchar(40) DEFAULT '' NOT NULL,
    visits int(10) unsigned DEFAULT 0 NOT NULL,
    pageviews int(10) unsigned DEFAULT 0 NOT NULL,
    appt_clicks int(10) unsigned DEFAULT 0 NOT NULL,
    popup_opens int(10) unsigned DEFAULT 0 NOT NULL,
    widget_interactions int(10) unsigned DEFAULT 0 NOT NULL,
    bookings int(10) unsigned DEFAULT 0 NOT NULL,
    revenue_cents bigint(20) unsigned DEFAULT 0 NOT NULL,
    abandoned int(10) unsigned DEFAULT 0 NOT NULL,
    recovered int(10) unsigned DEFAULT 0 NOT NULL,
    lost int(10) unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY day_channel (day, channel_group, channel_sub)
) $charset;

CREATE TABLE {$p}logs (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    created_at datetime NOT NULL,
    type varchar(20) NOT NULL,
    severity varchar(10) DEFAULT 'info' NOT NULL,
    message text NOT NULL,
    context text DEFAULT '' NOT NULL,
    PRIMARY KEY  (id),
    KEY type_created (type, created_at)
) $charset;
";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    private static function create_roles() {
        $cap = 'btbi_view_stats';

        remove_role( 'btbi_viewer' );
        add_role( 'btbi_viewer', __( 'Booking Insights Viewer', 'btbi' ), array(
            'read'          => true,
            $cap            => true,
        ) );

        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $admin->add_cap( $cap );
            $admin->add_cap( 'btbi_manage' );
        }
    }

    private static function schedule_cron() {
        if ( ! wp_next_scheduled( 'btbi_cron_lead_lifecycle' ) ) {
            wp_schedule_event( time(), 'btbi_six_hours', 'btbi_cron_lead_lifecycle' );
        }
        if ( ! wp_next_scheduled( 'btbi_cron_daily_summary' ) ) {
            wp_schedule_event( strtotime( 'tomorrow 03:00' ), 'daily', 'btbi_cron_daily_summary' );
        }
        if ( ! wp_next_scheduled( 'btbi_cron_gsc_sync' ) ) {
            wp_schedule_event( strtotime( 'tomorrow 05:00' ), 'daily', 'btbi_cron_gsc_sync' );
        }
        if ( ! wp_next_scheduled( 'btbi_cron_purge' ) ) {
            wp_schedule_event( strtotime( 'tomorrow 04:00' ), 'daily', 'btbi_cron_purge' );
        }
    }

    public static function drop_all() {
        global $wpdb;
        $p = $wpdb->prefix . BTBI_PREFIX;
        $tables = array( 'sessions', 'events', 'bookings', 'gsc', 'service_prices', 'daily_summary', 'logs' );
        foreach ( $tables as $t ) {
            $wpdb->query( "DROP TABLE IF EXISTS {$p}{$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL
        }
        delete_option( 'btbi_db_version' );
        delete_option( 'btbi_settings' );
        delete_option( 'btbi_gsc_key' );
        delete_option( 'btbi_gsc_status' );
        delete_option( 'btbi_gsc_backfill' );
        delete_option( 'btbi_report_last_sent' );
        delete_option( 'btbi_cache_ver' );
        delete_transient( 'btbi_gsc_token' );
        wp_clear_scheduled_hook( 'btbi_gsc_backfill_step' );
        remove_role( 'btbi_viewer' );
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $admin->remove_cap( 'btbi_view_stats' );
            $admin->remove_cap( 'btbi_manage' );
        }
    }
}

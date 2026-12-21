<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Settings {

    private static $defaults = array(
        'consent_mode'       => 'consent',
        'button_regex'       => 'appointment|rendez-vous|termin|afspraak|prendre rdv|book',
        'button_selector'    => '',
        'booking_hosts'      => 'doctena.com,doctena.lu',
        'exclude_admins'     => '1',
        'retention_months'   => 25,
        'log_retention_days' => 90,
        'default_value'      => 0,
        'avg_booking_value'  => 8000, // cents
        'gsc_key_json'       => '',
        'gsc_property'       => '',
        'delete_on_uninstall' => '0',
    );

    public static function init() {
        add_action( 'admin_init', array( __CLASS__, 'register' ) );
    }

    public static function register() {
        register_setting( 'btbi_settings', 'btbi_settings', array(
            'type'              => 'array',
            'sanitize_callback' => array( __CLASS__, 'sanitize' ),
        ) );
    }

    public static function get( $key, $default = null ) {
        $opts = get_option( 'btbi_settings', array() );
        if ( isset( $opts[ $key ] ) ) {
            return $opts[ $key ];
        }
        if ( $default !== null ) {
            return $default;
        }
        return self::$defaults[ $key ] ?? null;
    }

    public static function get_all() {
        return wp_parse_args( get_option( 'btbi_settings', array() ), self::$defaults );
    }

    public static function sanitize( $input ) {
        $clean = array();

        $clean['consent_mode']       = in_array( $input['consent_mode'] ?? '', array( 'consent', 'always' ), true )
            ? $input['consent_mode'] : 'consent';
        $clean['button_regex']       = sanitize_text_field( $input['button_regex'] ?? self::$defaults['button_regex'] );
        $clean['button_selector']    = sanitize_text_field( $input['button_selector'] ?? '' );
        $clean['booking_hosts']      = sanitize_text_field( $input['booking_hosts'] ?? self::$defaults['booking_hosts'] );
        $clean['exclude_admins']     = ! empty( $input['exclude_admins'] ) ? '1' : '0';
        $clean['retention_months']   = max( 1, intval( $input['retention_months'] ?? 25 ) );
        $clean['log_retention_days'] = max( 7, intval( $input['log_retention_days'] ?? 90 ) );
        $clean['default_value']      = max( 0, intval( $input['default_value'] ?? 0 ) );
        $clean['avg_booking_value']  = max( 0, intval( $input['avg_booking_value'] ?? 8000 ) );
        $clean['gsc_property']       = sanitize_text_field( $input['gsc_property'] ?? '' );
        $clean['delete_on_uninstall'] = ! empty( $input['delete_on_uninstall'] ) ? '1' : '0';

        // GSC key: keep existing if not re-uploaded
        $existing = get_option( 'btbi_settings', array() );
        $clean['gsc_key_json'] = $existing['gsc_key_json'] ?? '';

        if ( ! empty( $_FILES['btbi_gsc_key_file']['tmp_name'] ) ) {
            $json = file_get_contents( $_FILES['btbi_gsc_key_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
            $data = json_decode( $json, true );
            if ( $data && isset( $data['client_email'], $data['private_key'] ) ) {
                $clean['gsc_key_json'] = $json;
            }
        }

        return $clean;
    }

    public static function tracker_config() {
        $settings = self::get_all();
        return array(
            'endpoint'       => rest_url( 'btbi/v1/collect' ),
            'buttonRegex'    => $settings['button_regex'],
            'buttonSelector' => $settings['button_selector'],
            'bookingHosts'   => array_map( 'trim', explode( ',', $settings['booking_hosts'] ) ),
            'consentMode'    => $settings['consent_mode'],
        );
    }
}

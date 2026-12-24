<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Settings {

    private static $defaults = array(
        'consent_mode'       => 'consent',
        'button_regex'       => 'appointment|rendez-vous|termin|afspraak|prendre rdv|book',
        'button_selector'    => '',
        'modal_selector'     => '#dc-modal',
        'booking_hosts'      => 'doctena.com,doctena.lu',
        'exclude_admins'     => '1',
        'retention_months'   => 25,
        'log_retention_days' => 90,
        'default_value'      => 0,
        'avg_booking_value'  => 8000, // cents
        'gsc_property'       => '',
        'report_enabled'     => '0',
        'report_recipients'  => '',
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
        $clean['modal_selector']     = sanitize_text_field( $input['modal_selector'] ?? self::$defaults['modal_selector'] );
        $clean['booking_hosts']      = sanitize_text_field( $input['booking_hosts'] ?? self::$defaults['booking_hosts'] );
        $clean['exclude_admins']     = ! empty( $input['exclude_admins'] ) ? '1' : '0';
        $clean['retention_months']   = max( 1, intval( $input['retention_months'] ?? 25 ) );
        $clean['log_retention_days'] = max( 7, intval( $input['log_retention_days'] ?? 90 ) );
        $clean['default_value']      = max( 0, intval( $input['default_value'] ?? 0 ) );
        $clean['avg_booking_value']  = max( 0, intval( $input['avg_booking_value'] ?? 8000 ) );
        $property = trim( sanitize_text_field( $input['gsc_property'] ?? '' ) );
        // A bare domain means a domain property, which the API names "sc-domain:".
        if ( $property !== '' && strpos( $property, 'sc-domain:' ) !== 0 && ! preg_match( '#^https?://#', $property ) ) {
            $property = 'sc-domain:' . preg_replace( '#^www\.#', '', $property );
        }
        if ( preg_match( '#^https?://#', $property ) ) {
            $property = trailingslashit( $property );
        }
        $clean['gsc_property'] = $property;
        $clean['delete_on_uninstall'] = ! empty( $input['delete_on_uninstall'] ) ? '1' : '0';
        $clean['report_enabled']      = ! empty( $input['report_enabled'] ) ? '1' : '0';

        $emails = array();
        $bad    = array();
        foreach ( preg_split( '/[\s,;]+/', (string) ( $input['report_recipients'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY ) as $e ) {
            $e = sanitize_email( $e );
            if ( is_email( $e ) ) {
                $emails[] = $e;
            } else {
                $bad[] = $e;
            }
        }
        $clean['report_recipients'] = implode( ', ', array_unique( $emails ) );
        if ( $bad ) {
            add_settings_error( 'btbi_settings', 'btbi_report_to', __( 'Some report email addresses were not valid and were removed.', 'btbi' ) );
        }

        $file = $_FILES['btbi_gsc_key_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        if ( $file && ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) === UPLOAD_ERR_OK && is_uploaded_file( $file['tmp_name'] ) && $file['size'] < 20000 ) {
            $saved = BTBI_GSC::save_key( file_get_contents( $file['tmp_name'] ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
            if ( is_wp_error( $saved ) ) {
                add_settings_error( 'btbi_settings', 'btbi_gsc_key', $saved->get_error_message() );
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
            'modalSelector'  => $settings['modal_selector'],
            'bookingHosts'   => array_map( 'trim', explode( ',', $settings['booking_hosts'] ) ),
            'consentMode'    => $settings['consent_mode'],
        );
    }
}

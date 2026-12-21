<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Sessions {

    public static function find( $session_key ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM " . btbi_table( 'sessions' ) . " WHERE session_key = %s",
            $session_key
        ) );
    }

    public static function create( $session_key, $ctx ) {
        global $wpdb;

        $source = BTBI_Source::classify( $ctx );
        $now    = current_time( 'mysql' );

        $data = array(
            'session_key'   => $session_key,
            'fingerprint'   => sanitize_text_field( $ctx['fp'] ?? '' ),
            'started_at'    => $now,
            'last_seen'     => $now,
            'landing_path'  => self::clean_path( $ctx['landing'] ?? '' ),
            'referrer_host' => sanitize_text_field( $ctx['ref'] ?? '' ),
            'source_type'   => $source['source_type'],
            'source_name'   => $source['source_name'],
            'channel_group' => $source['channel_group'],
            'channel_sub'   => $source['channel_sub'],
            'utm_source'    => sanitize_text_field( $ctx['utm_source'] ?? '' ),
            'utm_medium'    => sanitize_text_field( $ctx['utm_medium'] ?? '' ),
            'utm_campaign'  => sanitize_text_field( $ctx['utm_campaign'] ?? '' ),
            'device'        => self::validate_device( $ctx['device'] ?? '' ),
            'lang'          => sanitize_text_field( substr( $ctx['lang'] ?? '', 0, 10 ) ),
            'consent'       => ! empty( $ctx['consent'] ) ? 1 : 0,
            'lead_status'   => 'visitor',
            'lead_status_at' => $now,
        );

        $wpdb->insert( btbi_table( 'sessions' ), $data );
        return $wpdb->insert_id;
    }

    public static function touch( $session_key ) {
        global $wpdb;
        $wpdb->update(
            btbi_table( 'sessions' ),
            array( 'last_seen' => current_time( 'mysql' ) ),
            array( 'session_key' => $session_key ),
            array( '%s' ),
            array( '%s' )
        );
    }

    public static function increment( $session_key, $counters ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );
        $sets  = array();
        $allowed = array( 'pageviews', 'appt_clicks', 'popup_opens', 'widget_interactions', 'popup_ms' );

        foreach ( $counters as $col => $val ) {
            if ( in_array( $col, $allowed, true ) ) {
                $sets[] = $wpdb->prepare( "{$col} = {$col} + %d", intval( $val ) );
            }
        }
        if ( empty( $sets ) ) {
            return;
        }

        $sets[] = $wpdb->prepare( 'last_seen = %s', current_time( 'mysql' ) );
        $set_sql = implode( ', ', $sets );

        $wpdb->query( $wpdb->prepare(
            "UPDATE {$table} SET {$set_sql} WHERE session_key = %s", // phpcs:ignore WordPress.DB.PreparedSQL
            $session_key
        ) );
    }

    public static function mark_intent( $session_key ) {
        global $wpdb;
        $now = current_time( 'mysql' );
        $wpdb->query( $wpdb->prepare(
            "UPDATE " . btbi_table( 'sessions' ) . "
             SET booking_intent = 1,
                 lead_status = CASE WHEN lead_status = 'visitor' THEN 'intent' ELSE lead_status END,
                 lead_status_at = CASE WHEN lead_status = 'visitor' THEN %s ELSE lead_status_at END
             WHERE session_key = %s",
            $now,
            $session_key
        ) );
    }

    public static function find_by_fingerprint( $fingerprint, $exclude_key = '' ) {
        global $wpdb;
        if ( empty( $fingerprint ) ) {
            return null;
        }
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM " . btbi_table( 'sessions' ) . "
             WHERE fingerprint = %s AND session_key != %s AND lead_status = 'abandoned'
             ORDER BY started_at DESC LIMIT 1",
            $fingerprint,
            $exclude_key
        ) );
    }

    private static function clean_path( $path ) {
        $path = wp_parse_url( $path, PHP_URL_PATH );
        return sanitize_text_field( $path ?: '/' );
    }

    private static function validate_device( $device ) {
        return in_array( $device, array( 'mobile', 'tablet', 'desktop' ), true ) ? $device : 'desktop';
    }
}

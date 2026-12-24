<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Bookings {

    const MATCH_WINDOW_BEFORE = 24 * HOUR_IN_SECONDS;
    // Doctena and WordPress clocks can drift; allow a visit to end slightly after the booking time.
    const MATCH_WINDOW_AFTER  = 2 * HOUR_IN_SECONDS;
    const RECOVERY_LOOKBACK   = 30 * DAY_IN_SECONDS;

    private static $manual_channels = array(
        'seo_organic', 'maps', 'direct', 'direct_wom', 'direct_returning', 'staff_phone',
        'paid_google', 'paid_microsoft', 'social', 'email', 'ai', 'referral',
    );

    public static function manual_channels() {
        return self::$manual_channels;
    }

    public static function group_for_sub( $sub ) {
        if ( in_array( $sub, array( 'seo_organic', 'maps' ), true ) ) {
            return 'seo_maps';
        }
        if ( strpos( $sub, 'direct' ) === 0 ) {
            return 'direct';
        }
        if ( $sub === 'staff_phone' ) {
            return 'staff_phone';
        }
        return 'other';
    }

    /** @return string The attribution method applied. */
    public static function attribute( $booking ) {
        global $wpdb;
        $bt = btbi_table( 'bookings' );

        if ( $booking->attribution_method === 'manual' ) {
            return 'manual';
        }

        if ( in_array( $booking->source, array( 'phone', 'walkin' ), true ) ) {
            self::set_channel( $booking->id, 'staff_phone', 'offline', null, '' );
            return 'offline';
        }

        $session = $booking->booked_at_exact ? self::find_session( $booking ) : null;

        if ( ! $session ) {
            self::set_channel( $booking->id, 'staff_phone', 'unmatched', null, '' );
            return 'unmatched';
        }

        $wpdb->update(
            $bt,
            array(
                'channel_group'      => $session->channel_group,
                'channel_sub'        => $session->channel_sub,
                'session_id'         => $session->id,
                'landing_path'       => $session->landing_path,
                'attribution_method' => 'auto_time',
            ),
            array( 'id' => $booking->id )
        );

        $st = btbi_table( 'sessions' );
        $wpdb->update(
            $st,
            array( 'lead_status' => 'converted', 'lead_status_at' => $booking->booked_at ),
            array( 'id' => $session->id )
        );

        self::mark_recovered( $session, $booking );

        return 'auto_time';
    }

    private static function find_session( $booking ) {
        global $wpdb;
        $st     = btbi_table( 'sessions' );
        $bt     = btbi_table( 'bookings' );
        $booked = strtotime( $booking->booked_at );

        return $wpdb->get_row( $wpdb->prepare(
            "SELECT s.* FROM {$st} s
             WHERE s.booking_intent = 1
               AND s.lead_status IN ('intent','abandoned','lost','converted')
               AND s.last_seen >= %s
               AND s.started_at <= %s
               AND NOT EXISTS (SELECT 1 FROM {$bt} b WHERE b.session_id = s.id AND b.id != %d)
             ORDER BY s.popup_ms DESC, s.last_seen DESC
             LIMIT 1",
            gmdate( 'Y-m-d H:i:s', $booked - self::MATCH_WINDOW_BEFORE ),
            gmdate( 'Y-m-d H:i:s', $booked + self::MATCH_WINDOW_AFTER ),
            $booking->id
        ) );
    }

    // An earlier abandoned visit by the same device, followed by this booking, counts as recovered.
    private static function mark_recovered( $session, $booking ) {
        global $wpdb;
        if ( empty( $session->fingerprint ) ) {
            return;
        }
        $st = btbi_table( 'sessions' );

        $count = $wpdb->query( $wpdb->prepare(
            "UPDATE {$st}
             SET lead_status = 'recovered', lead_status_at = %s, recovered_booking_id = %d
             WHERE fingerprint = %s
               AND id != %d
               AND booking_intent = 1
               AND lead_status IN ('abandoned','lost')
               AND started_at < %s
               AND started_at >= %s",
            $booking->booked_at,
            $booking->id,
            $session->fingerprint,
            $session->id,
            $session->started_at,
            gmdate( 'Y-m-d H:i:s', strtotime( $booking->booked_at ) - self::RECOVERY_LOOKBACK )
        ) );

        if ( $count > 0 ) {
            BTBI_Logger::info( 'tracking', "Booking #{$booking->id} recovered {$count} abandoned session(s)." );
        }
    }

    private static function set_channel( $id, $sub, $method, $session_id, $landing ) {
        global $wpdb;
        $wpdb->update(
            btbi_table( 'bookings' ),
            array(
                'channel_group'      => self::group_for_sub( $sub ),
                'channel_sub'        => $sub,
                'session_id'         => $session_id,
                'landing_path'       => $landing,
                'attribution_method' => $method,
            ),
            array( 'id' => $id )
        );
    }

    /** @return array Counts per attribution method. */
    public static function attribute_all( $batch = '' ) {
        global $wpdb;
        $bt = btbi_table( 'bookings' );

        $sql = "SELECT * FROM {$bt} WHERE attribution_method != 'manual'";
        if ( $batch !== '' ) {
            $sql .= $wpdb->prepare( ' AND import_batch = %s', $batch );
        }
        // Oldest first so an earlier booking claims its visit before a later one can.
        $rows = $wpdb->get_results( $sql . ' ORDER BY booked_at ASC' ); // phpcs:ignore WordPress.DB.PreparedSQL

        $counts = array( 'auto_time' => 0, 'offline' => 0, 'unmatched' => 0 );
        foreach ( $rows as $row ) {
            $method = self::attribute( $row );
            if ( isset( $counts[ $method ] ) ) {
                $counts[ $method ]++;
            }
        }
        BTBI_Stats::bump_cache();
        return $counts;
    }

    public static function set_manual( $id, $sub ) {
        global $wpdb;
        if ( ! in_array( $sub, self::$manual_channels, true ) ) {
            return false;
        }
        $updated = $wpdb->update(
            btbi_table( 'bookings' ),
            array(
                'channel_group'      => self::group_for_sub( $sub ),
                'channel_sub'        => $sub,
                'attribution_method' => 'manual',
            ),
            array( 'id' => (int) $id )
        );
        BTBI_Stats::bump_cache();
        return $updated !== false;
    }

    public static function price_for_service( $service ) {
        global $wpdb;
        if ( $service === '' ) {
            return 0;
        }
        return (int) $wpdb->get_var( $wpdb->prepare(
            'SELECT default_value_cents FROM ' . btbi_table( 'service_prices' ) . ' WHERE service_name = %s',
            $service
        ) );
    }

    public static function prices() {
        global $wpdb;
        return $wpdb->get_results( 'SELECT service_name, default_value_cents FROM ' . btbi_table( 'service_prices' ) . ' ORDER BY service_name' ); // phpcs:ignore
    }

    public static function unpriced_services() {
        global $wpdb;
        $bt = btbi_table( 'bookings' );
        $pt = btbi_table( 'service_prices' );
        return $wpdb->get_col(
            "SELECT DISTINCT b.service FROM {$bt} b
             LEFT JOIN {$pt} p ON p.service_name = b.service
             WHERE b.service != '' AND p.id IS NULL
             ORDER BY b.service LIMIT 50" // phpcs:ignore
        );
    }

    /** Replace the price list; optionally fill bookings that have no value. */
    public static function save_prices( $rows, $apply_to_empty ) {
        global $wpdb;
        $pt = btbi_table( 'service_prices' );
        $wpdb->query( "DELETE FROM {$pt}" ); // phpcs:ignore

        $saved = 0;
        foreach ( $rows as $name => $cents ) {
            $wpdb->insert( $pt, array( 'service_name' => $name, 'default_value_cents' => $cents ) );
            $saved++;
        }

        $applied = 0;
        if ( $apply_to_empty ) {
            $bt      = btbi_table( 'bookings' );
            $applied = (int) $wpdb->query(
                "UPDATE {$bt} b INNER JOIN {$pt} p ON p.service_name = b.service
                 SET b.value_cents = p.default_value_cents
                 WHERE b.value_cents = 0" // phpcs:ignore
            );
        }
        BTBI_Stats::bump_cache();
        return array( 'saved' => $saved, 'applied' => $applied );
    }

    /** Patient details for display: full for managers, initials and masked phone otherwise. */
    public static function customer_fields( $row, $full ) {
        $name  = BTBI_Crypto::decrypt( $row->customer_name ?? '' );
        $phone = BTBI_Crypto::decrypt( $row->customer_phone ?? '' );

        if ( $full ) {
            return array(
                'customer_name'  => $name,
                'customer_email' => BTBI_Crypto::decrypt( $row->customer_email ?? '' ),
                'customer_phone' => $phone,
            );
        }
        return array(
            'customer_name'  => BTBI_Crypto::initials( $name ),
            'customer_email' => '',
            'customer_phone' => BTBI_Crypto::mask_phone( $phone ),
        );
    }
}

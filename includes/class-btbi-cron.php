<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Cron {

    public static function init() {
        add_filter( 'cron_schedules', array( __CLASS__, 'add_schedules' ) );
        add_action( 'btbi_cron_lead_lifecycle', array( __CLASS__, 'lead_lifecycle' ) );
        add_action( 'btbi_cron_daily_summary', array( __CLASS__, 'rebuild_daily_summary' ) );
        add_action( 'btbi_cron_purge', array( __CLASS__, 'purge' ) );
    }

    public static function add_schedules( $schedules ) {
        $schedules['btbi_six_hours'] = array(
            'interval' => 6 * HOUR_IN_SECONDS,
            'display'  => __( 'Every 6 hours', 'btbi' ),
        );
        return $schedules;
    }

    /**
     * Move intent → abandoned (24h), abandoned → lost (30d).
     */
    public static function lead_lifecycle() {
        global $wpdb;
        $table = btbi_table( 'sessions' );
        $now   = current_time( 'mysql' );

        // Stored times are WordPress local time (current_time), so cutoffs must be too.
        $cutoff_24h = wp_date( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS );
        $abandoned = $wpdb->query( $wpdb->prepare(
            "UPDATE {$table}
             SET lead_status = 'abandoned', lead_status_at = %s
             WHERE lead_status = 'intent'
               AND booking_intent = 1
               AND last_seen < %s",
            $now,
            $cutoff_24h
        ) );

        // Abandoned → Lost: no recovery within 30 days
        $cutoff_30d = wp_date( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
        $lost = $wpdb->query( $wpdb->prepare(
            "UPDATE {$table}
             SET lead_status = 'lost', lead_status_at = %s
             WHERE lead_status = 'abandoned'
               AND lead_status_at < %s",
            $now,
            $cutoff_30d
        ) );

        if ( $abandoned > 0 || $lost > 0 ) {
            BTBI_Logger::info( 'system', "Lead lifecycle: {$abandoned} abandoned, {$lost} lost." );
        }
    }

    /**
     * Rebuild yesterday's daily summary row.
     */
    public static function rebuild_daily_summary() {
        global $wpdb;
        $yesterday = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
        self::build_summary_for_day( $yesterday );
        BTBI_Logger::info( 'system', "Daily summary rebuilt for {$yesterday}." );
        BTBI_Report::maybe_send_monthly();
    }

    public static function build_summary_for_day( $day ) {
        global $wpdb;
        $sessions_table = btbi_table( 'sessions' );
        $bookings_table = btbi_table( 'bookings' );
        $summary_table  = btbi_table( 'daily_summary' );

        // Delete existing rows for this day
        $wpdb->delete( $summary_table, array( 'day' => $day ), array( '%s' ) );

        // Aggregate sessions
        $session_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_group, channel_sub,
                    COUNT(*) as visits,
                    SUM(pageviews) as pageviews,
                    SUM(appt_clicks) as appt_clicks,
                    SUM(popup_opens) as popup_opens,
                    SUM(widget_interactions) as widget_interactions,
                    SUM(CASE WHEN lead_status = 'abandoned' THEN 1 ELSE 0 END) as abandoned,
                    SUM(CASE WHEN lead_status = 'recovered' THEN 1 ELSE 0 END) as recovered,
                    SUM(CASE WHEN lead_status = 'lost' THEN 1 ELSE 0 END) as lost
             FROM {$sessions_table}
             WHERE DATE(started_at) = %s
             GROUP BY channel_group, channel_sub",
            $day
        ) );

        // Aggregate bookings
        $booking_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_group, channel_sub,
                    COUNT(*) as bookings,
                    SUM(value_cents) as revenue_cents
             FROM {$bookings_table}
             WHERE DATE(booked_at) = %s
             GROUP BY channel_group, channel_sub",
            $day
        ) );

        // Merge into summary
        $merged = array();
        foreach ( $session_rows as $row ) {
            $key = $row->channel_group . '|' . $row->channel_sub;
            $merged[ $key ] = array(
                'day'                 => $day,
                'channel_group'       => $row->channel_group,
                'channel_sub'         => $row->channel_sub,
                'visits'              => (int) $row->visits,
                'pageviews'           => (int) $row->pageviews,
                'appt_clicks'         => (int) $row->appt_clicks,
                'popup_opens'         => (int) $row->popup_opens,
                'widget_interactions' => (int) $row->widget_interactions,
                'bookings'            => 0,
                'revenue_cents'       => 0,
                'abandoned'           => (int) $row->abandoned,
                'recovered'           => (int) $row->recovered,
                'lost'                => (int) $row->lost,
            );
        }

        foreach ( $booking_rows as $row ) {
            $key = $row->channel_group . '|' . $row->channel_sub;
            if ( ! isset( $merged[ $key ] ) ) {
                $merged[ $key ] = array(
                    'day'                 => $day,
                    'channel_group'       => $row->channel_group,
                    'channel_sub'         => $row->channel_sub,
                    'visits'              => 0,
                    'pageviews'           => 0,
                    'appt_clicks'         => 0,
                    'popup_opens'         => 0,
                    'widget_interactions' => 0,
                    'bookings'            => 0,
                    'revenue_cents'       => 0,
                    'abandoned'           => 0,
                    'recovered'           => 0,
                    'lost'                => 0,
                );
            }
            $merged[ $key ]['bookings']      = (int) $row->bookings;
            $merged[ $key ]['revenue_cents']  = (int) $row->revenue_cents;
        }

        foreach ( $merged as $data ) {
            $wpdb->insert( $summary_table, $data );
        }
    }

    /**
     * Purge old data.
     */
    public static function purge() {
        global $wpdb;

        $retention = (int) BTBI_Settings::get( 'retention_months', 25 );
        $cutoff    = wp_date( 'Y-m-d H:i:s', strtotime( "-{$retention} months" ) );

        $events_deleted = $wpdb->query( $wpdb->prepare(
            "DELETE FROM " . btbi_table( 'events' ) . " WHERE created_at < %s",
            $cutoff
        ) );
        $sessions_deleted = $wpdb->query( $wpdb->prepare(
            "DELETE FROM " . btbi_table( 'sessions' ) . " WHERE started_at < %s",
            $cutoff
        ) );

        $log_days = (int) BTBI_Settings::get( 'log_retention_days', 90 );
        BTBI_Logger::purge( $log_days );

        if ( $events_deleted > 0 || $sessions_deleted > 0 ) {
            BTBI_Logger::info( 'system', "Purged {$sessions_deleted} sessions and {$events_deleted} events older than {$retention} months." );
        }
    }
}

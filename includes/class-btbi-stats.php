<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Stats {

    /**
     * KPI tiles: revenue + booking count per channel group.
     */
    public static function kpis( $from, $to ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $groups = array( 'seo_maps', 'direct', 'staff_phone', 'other' );
        $result = array();

        // Visit counts per channel group
        $visits = $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_group, COUNT(*) as cnt
             FROM {$st} WHERE started_at >= %s AND started_at < %s
             GROUP BY channel_group",
            self::lo( $from ), self::hi( $to )
        ) );
        $visit_map = array();
        foreach ( $visits as $r ) {
            $g               = in_array( $r->channel_group, $groups, true ) ? $r->channel_group : 'other';
            $visit_map[ $g ] = ( $visit_map[ $g ] ?? 0 ) + (int) $r->cnt;
        }

        // Booking counts + revenue per channel group
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_group, COUNT(*) as cnt, SUM(value_cents) as revenue
             FROM {$bt} WHERE booked_at >= %s AND booked_at < %s
             GROUP BY channel_group",
            self::lo( $from ), self::hi( $to )
        ) );
        $book_map = array();
        $rev_map  = array();
        foreach ( $bookings as $r ) {
            $g              = in_array( $r->channel_group, $groups, true ) ? $r->channel_group : 'other';
            $book_map[ $g ] = ( $book_map[ $g ] ?? 0 ) + (int) $r->cnt;
            $rev_map[ $g ]  = ( $rev_map[ $g ] ?? 0 ) + (int) $r->revenue;
        }

        // Totals
        $total_visits   = 0;
        $total_bookings = 0;
        $total_revenue  = 0;

        foreach ( $groups as $g ) {
            $v = $visit_map[ $g ] ?? 0;
            $b = $book_map[ $g ] ?? 0;
            $r = $rev_map[ $g ] ?? 0;
            $result[ $g ] = array(
                'visits'   => $v,
                'bookings' => $b,
                'revenue'  => $r,
            );
            $total_visits   += $v;
            $total_bookings += $b;
            $total_revenue  += $r;
        }

        // Funnel totals
        $funnel_row = $wpdb->get_row( $wpdb->prepare(
            "SELECT SUM(appt_clicks) as clicks, SUM(popup_opens) as popups, SUM(widget_interactions) as interactions
             FROM {$st} WHERE started_at >= %s AND started_at < %s",
            self::lo( $from ), self::hi( $to )
        ) );

        $result['totals'] = array(
            'visits'       => $total_visits,
            'bookings'     => $total_bookings,
            'revenue'      => $total_revenue,
            'appt_clicks'  => (int) ( $funnel_row->clicks ?? 0 ),
            'popup_opens'  => (int) ( $funnel_row->popups ?? 0 ),
            'widget_interactions' => (int) ( $funnel_row->interactions ?? 0 ),
        );

        return $result;
    }

    /**
     * Compare KPIs: current vs previous period.
     */
    public static function kpis_compared( $from, $to ) {
        list( $prev_from, $prev_to ) = self::previous_range( $from, $to );

        $current  = self::kpis( $from, $to );
        $previous = self::kpis( $prev_from, $prev_to );

        return array(
            'current'  => $current,
            'previous' => $previous,
            'period'   => array( 'from' => $from, 'to' => $to ),
            'prev_period' => array( 'from' => $prev_from, 'to' => $prev_to ),
        );
    }

    /** The same number of days immediately before the range. */
    public static function previous_range( $from, $to ) {
        $days    = (int) round( ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS ) + 1;
        $prev_to = gmdate( 'Y-m-d', strtotime( $from . ' -1 day' ) );
        return array( gmdate( 'Y-m-d', strtotime( $prev_to . ' -' . ( $days - 1 ) . ' days' ) ), $prev_to );
    }

    /** Every bucket in the range, so charts show quiet days as zero instead of skipping them. */
    public static function periods( $from, $to, $group_by ) {
        // 'o-\\WW' matches MySQL's '%x-W%v' (ISO weeks).
        $format = $group_by === 'week' ? 'o-\\WW' : ( $group_by === 'month' ? 'Y-m' : 'Y-m-d' );
        $out    = array();
        $end    = strtotime( $to );
        for ( $day = strtotime( $from ); $day <= $end; $day = strtotime( '+1 day', $day ) ) {
            $out[ gmdate( $format, $day ) ] = true;
        }
        return array_map( 'strval', array_keys( $out ) );
    }

    /** Revenue and booking totals per bucket of the previous period, lined up with the current one. */
    public static function previous_trend( $from, $to, $group_by = 'day' ) {
        list( $pf, $pt ) = self::previous_range( $from, $to );
        $t               = self::trend( $pf, $pt, $group_by );
        $rev             = array_fill_keys( $t['periods'], 0 );
        foreach ( $t['bookings'] as $r ) {
            $rev[ $r->period ] = ( $rev[ $r->period ] ?? 0 ) + (int) $r->revenue;
        }
        return array( 'periods' => $t['periods'], 'revenue' => array_values( $rev ) );
    }

    /**
     * Trend data: visits, clicks, bookings, revenue per time bucket.
     */
    public static function trend( $from, $to, $group_by = 'day' ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $date_expr = self::date_group_expr( 'started_at', $group_by );
        $date_expr_b = self::date_group_expr( 'booked_at', $group_by );

        // Session trend by channel group
        $sessions = $wpdb->get_results( $wpdb->prepare(
            "SELECT {$date_expr} as period, channel_group,
                    COUNT(*) as visits,
                    SUM(appt_clicks) as appt_clicks,
                    SUM(popup_opens) as popup_opens,
                    SUM(widget_interactions) as interactions
             FROM {$st}
             WHERE started_at >= %s AND started_at < %s
             GROUP BY period, channel_group
             ORDER BY period",
            self::lo( $from ), self::hi( $to )
        ) );

        // Booking trend by channel group
        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT {$date_expr_b} as period, channel_group,
                    COUNT(*) as bookings,
                    SUM(value_cents) as revenue
             FROM {$bt}
             WHERE booked_at >= %s AND booked_at < %s
             GROUP BY period, channel_group
             ORDER BY period",
            self::lo( $from ), self::hi( $to )
        ) );

        return array(
            'periods'  => self::periods( $from, $to, $group_by ),
            'sessions' => $sessions,
            'bookings' => $bookings,
        );
    }

    /**
     * Funnel: visit → click → popup → interact → booking.
     */
    public static function funnel( $from, $to ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as visits,
                    SUM(CASE WHEN appt_clicks > 0 THEN 1 ELSE 0 END) as clicked,
                    SUM(CASE WHEN popup_opens > 0 THEN 1 ELSE 0 END) as popup_opened,
                    SUM(CASE WHEN widget_interactions > 0 THEN 1 ELSE 0 END) as started_booking
             FROM {$st}
             WHERE started_at >= %s AND started_at < %s",
            self::lo( $from ), self::hi( $to )
        ) );

        // Phone bookings never pass through the website, so they are not a funnel step.
        $confirmed = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$bt} WHERE channel_group != 'staff_phone' AND booked_at >= %s AND booked_at < %s",
            self::lo( $from ), self::hi( $to )
        ) );

        $steps = array(
            array( 'label' => 'Visits',           'value' => (int) $row->visits ),
            array( 'label' => 'Clicked appointment', 'value' => (int) $row->clicked ),
            array( 'label' => 'Popup opened',      'value' => (int) $row->popup_opened ),
            array( 'label' => 'Started booking',   'value' => (int) $row->started_booking ),
            array( 'label' => 'Confirmed booking', 'value' => $confirmed ),
        );

        // Add drop-off percentages
        for ( $i = 1; $i < count( $steps ); $i++ ) {
            $prev = $steps[ $i - 1 ]['value'];
            $steps[ $i ]['dropoff'] = $prev > 0
                ? max( 0, round( ( $prev - $steps[ $i ]['value'] ) / $prev * 100, 1 ) )
                : 0;
            $steps[ $i ]['rate'] = $prev > 0
                ? round( $steps[ $i ]['value'] / $prev * 100, 1 )
                : 0;
        }

        return $steps;
    }

    /**
     * Channels detail: sub-channel breakdown with visits, bookings, revenue.
     */
    public static function channels( $from, $to ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $visits = $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_sub, COUNT(*) as visits, SUM(appt_clicks) as clicks
             FROM {$st} WHERE started_at >= %s AND started_at < %s
             GROUP BY channel_sub ORDER BY visits DESC",
            self::lo( $from ), self::hi( $to )
        ) );

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_sub, COUNT(*) as bookings, SUM(value_cents) as revenue
             FROM {$bt} WHERE booked_at >= %s AND booked_at < %s
             GROUP BY channel_sub",
            self::lo( $from ), self::hi( $to )
        ) );

        $book_map = array();
        foreach ( $bookings as $b ) {
            $book_map[ $b->channel_sub ] = array(
                'bookings' => (int) $b->bookings,
                'revenue'  => (int) $b->revenue,
            );
        }

        $seen = array();
        foreach ( $visits as $v ) {
            $seen[ $v->channel_sub ] = true;
        }
        foreach ( array_keys( $book_map ) as $sub ) {
            if ( ! isset( $seen[ $sub ] ) ) {
                $visits[] = (object) array( 'channel_sub' => $sub, 'visits' => 0, 'clicks' => 0 );
            }
        }

        $result = array();
        foreach ( $visits as $v ) {
            $sub = (string) $v->channel_sub;
            $bk  = $book_map[ $sub ] ?? array( 'bookings' => 0, 'revenue' => 0 );
            $result[] = array(
                'channel_sub' => $sub,
                'group'       => BTBI_Bookings::group_for_sub( $sub ),
                'label'       => $sub === '' ? __( 'Unknown', 'btbi' ) : BTBI_Source::channel_sub_label( $sub ),
                'visits'      => (int) $v->visits,
                'clicks'      => (int) $v->clicks,
                'bookings'    => $bk['bookings'],
                'revenue'     => $bk['revenue'],
            );
        }
        usort( $result, function ( $a, $b ) {
            return array( $b['bookings'], $b['visits'] ) <=> array( $a['bookings'], $a['visits'] );
        } );

        return $result;
    }

    /**
     * Heard about us: aggregation from bookings table.
     */
    public static function heard_about_us( $from, $to ) {
        global $wpdb;
        $bt = btbi_table( 'bookings' );

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT heard_about_us as label, COUNT(*) as cnt, SUM(value_cents) as revenue
             FROM {$bt}
             WHERE booked_at >= %s AND booked_at < %s AND heard_about_us != ''
             GROUP BY heard_about_us
             ORDER BY cnt DESC",
            self::lo( $from ), self::hi( $to )
        ) );
    }

    /**
     * Calendar heatmap: appointment clicks by weekday × hour.
     */
    public static function heatmap( $from, $to ) {
        global $wpdb;
        $et = btbi_table( 'events' );

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT DAYOFWEEK(created_at) as dow, HOUR(created_at) as hour, COUNT(*) as cnt
             FROM {$et}
             WHERE type = 'appt_click' AND created_at >= %s AND created_at < %s
             GROUP BY dow, hour
             ORDER BY dow, hour",
            self::lo( $from ), self::hi( $to )
        ) );
    }

    /**
     * Top landing pages with visits, organic visits, clicks, bookings, revenue.
     */
    public static function landing_pages( $from, $to, $limit = 20 ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $pages = $wpdb->get_results( $wpdb->prepare(
            "SELECT landing_path,
                    COUNT(*) as visits,
                    SUM(CASE WHEN source_type = 'organic' THEN 1 ELSE 0 END) as organic_visits,
                    SUM(appt_clicks) as appt_clicks,
                    SUM(widget_interactions) as interactions
             FROM {$st}
             WHERE started_at >= %s AND started_at < %s AND landing_path != ''
             GROUP BY landing_path
             ORDER BY visits DESC
             LIMIT %d",
            self::lo( $from ), self::hi( $to ), $limit
        ) );

        // Bookings per landing path
        $book_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT landing_path, COUNT(*) as bookings, SUM(value_cents) as revenue
             FROM {$bt}
             WHERE booked_at >= %s AND booked_at < %s AND landing_path != ''
             GROUP BY landing_path",
            self::lo( $from ), self::hi( $to )
        ) );
        $book_map = array();
        foreach ( $book_rows as $b ) {
            $book_map[ $b->landing_path ] = array( 'bookings' => (int) $b->bookings, 'revenue' => (int) $b->revenue );
        }

        $gsc = BTBI_Leads::gsc_pages( $from, $to );

        $result = array();
        foreach ( $pages as $p ) {
            $bk = $book_map[ $p->landing_path ] ?? array( 'bookings' => 0, 'revenue' => 0 );
            $v  = (int) $p->visits;
            $result[] = array(
                'page'           => $p->landing_path,
                'gsc_clicks'     => $gsc[ $p->landing_path ]['clicks'] ?? 0,
                'gsc_impressions' => $gsc[ $p->landing_path ]['impressions'] ?? 0,
                'visits'         => $v,
                'organic_visits' => (int) $p->organic_visits,
                'appt_clicks'    => (int) $p->appt_clicks,
                'bookings'       => $bk['bookings'],
                'revenue'        => $bk['revenue'],
                'conversion'     => $v > 0 ? round( $bk['bookings'] / $v * 100, 1 ) : 0,
            );
        }

        return $result;
    }

    /**
     * Conversion rate trend: website bookings / visits per time bucket (phone bookings excluded).
     */
    public static function conversion_trend( $from, $to, $group_by = 'day' ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $date_expr   = self::date_group_expr( 'started_at', $group_by );
        $date_expr_b = self::date_group_expr( 'booked_at', $group_by );

        $visits = $wpdb->get_results( $wpdb->prepare(
            "SELECT {$date_expr} as period, COUNT(*) as visits
             FROM {$st} WHERE started_at >= %s AND started_at < %s
             GROUP BY period ORDER BY period",
            self::lo( $from ), self::hi( $to )
        ) );

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT {$date_expr_b} as period, COUNT(*) as bookings
             FROM {$bt} WHERE channel_group != 'staff_phone' AND booked_at >= %s AND booked_at < %s
             GROUP BY period ORDER BY period",
            self::lo( $from ), self::hi( $to )
        ) );

        $visit_map = array();
        foreach ( $visits as $v ) {
            $visit_map[ $v->period ] = (int) $v->visits;
        }
        $book_map = array();
        foreach ( $bookings as $b ) {
            $book_map[ $b->period ] = (int) $b->bookings;
        }

        $result = array();
        foreach ( self::periods( $from, $to, $group_by ) as $p ) {
            $v = $visit_map[ $p ] ?? 0;
            $b = $book_map[ $p ] ?? 0;
            $result[] = array(
                'period'     => $p,
                'visits'     => $v,
                'bookings'   => $b,
                'rate'       => $v > 0 ? round( $b / $v * 100, 2 ) : null,
            );
        }

        return $result;
    }

    /**
     * CSV export: daily summary.
     */
    public static function csv_daily( $from, $to ) {
        global $wpdb;
        $st = btbi_table( 'sessions' );
        $bt = btbi_table( 'bookings' );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE(started_at) as day,
                    COUNT(*) as visits,
                    SUM(appt_clicks) as appt_clicks,
                    SUM(popup_opens) as popup_opens,
                    SUM(widget_interactions) as interactions,
                    SUM(CASE WHEN source_type = 'organic' THEN 1 ELSE 0 END) as organic,
                    SUM(CASE WHEN channel_group = 'direct' THEN 1 ELSE 0 END) as direct,
                    SUM(CASE WHEN source_type = 'paid' THEN 1 ELSE 0 END) as paid
             FROM {$st}
             WHERE started_at >= %s AND started_at < %s
             GROUP BY day ORDER BY day",
            self::lo( $from ), self::hi( $to )
        ) );

        $book_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT DATE(booked_at) as day, COUNT(*) as bookings, SUM(value_cents) as revenue
             FROM {$bt} WHERE booked_at >= %s AND booked_at < %s
             GROUP BY day",
            self::lo( $from ), self::hi( $to )
        ) );
        $book_map = array();
        foreach ( $book_rows as $b ) {
            $book_map[ $b->day ] = array( 'bookings' => (int) $b->bookings, 'revenue' => (int) $b->revenue );
        }

        $csv = array();
        $csv[] = array( 'Date', 'Visits', 'Organic', 'Direct', 'Paid', 'Appt Clicks', 'Popup Opens', 'Started Booking', 'Bookings', 'Revenue (EUR)' );
        $by_day = array();
        foreach ( $rows as $r ) {
            $by_day[ $r->day ] = $r;
        }
        foreach ( self::periods( $from, $to, 'day' ) as $day ) {
            $r  = $by_day[ $day ] ?? null;
            $bk = $book_map[ $day ] ?? array( 'bookings' => 0, 'revenue' => 0 );
            $csv[] = array(
                $day,
                $r->visits ?? 0,
                $r->organic ?? 0,
                $r->direct ?? 0,
                $r->paid ?? 0,
                $r->appt_clicks ?? 0,
                $r->popup_opens ?? 0,
                $r->interactions ?? 0,
                $bk['bookings'],
                number_format( $bk['revenue'] / 100, 2, '.', '' ),
            );
        }

        return $csv;
    }

    // Range bounds keep date filters index-friendly (DATE(col) BETWEEN … forces a full scan).
    private static function lo( $from ) {
        return $from . ' 00:00:00';
    }

    private static function hi( $to ) {
        return gmdate( 'Y-m-d', strtotime( $to . ' +1 day' ) ) . ' 00:00:00';
    }

    // Results are cached briefly; bump_cache() invalidates after imports and syncs.
    public static function cached( $name, $args, $callback ) {
        $key  = 'btbi_c_' . md5( BTBI_VERSION . '|' . $name . '|' . wp_json_encode( $args ) . '|' . get_option( 'btbi_cache_ver', '1' ) );
        $data = get_transient( $key );
        if ( $data === false ) {
            $data = call_user_func_array( $callback, $args );
            set_transient( $key, $data, 5 * MINUTE_IN_SECONDS );
        }
        return $data;
    }

    public static function bump_cache() {
        update_option( 'btbi_cache_ver', (string) microtime( true ), false );
    }

    public static function date_group_expr( $col, $group_by ) {
        switch ( $group_by ) {
            case 'week':
                return "DATE_FORMAT({$col}, '%x-W%v')";
            case 'month':
                return "DATE_FORMAT({$col}, '%Y-%m')";
            default: // day
                return "DATE({$col})";
        }
    }
}

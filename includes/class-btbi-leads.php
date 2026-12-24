<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Leads {

    // Optional channel filter shared by tiles, charts and tables so they always agree.
    private static function channel_sql( $channel, $col = 'channel_sub' ) {
        global $wpdb;
        return $channel ? $wpdb->prepare( " AND {$col} = %s", sanitize_text_field( $channel ) ) : ''; // phpcs:ignore WordPress.DB.PreparedSQL
    }

    private static function bookings_filter_sql( $args ) {
        global $wpdb;
        $sql = self::channel_sql( $args['channel'] ?? '', 'channel_group' );
        if ( ! empty( $args['search'] ) ) {
            $like = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
            $sql .= $wpdb->prepare(
                ' AND (service LIKE %s OR practitioner LIKE %s OR heard_about_us LIKE %s OR landing_path LIKE %s OR channel_sub LIKE %s)',
                $like, $like, $like, $like, $like
            );
        }
        return $sql;
    }

    /** Rows for the bookings CSV, using the same filters as the screen. */
    public static function bookings_for_export( $from, $to, $args = array() ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            'SELECT * FROM ' . btbi_table( 'bookings' ) . ' WHERE booked_at >= %s AND booked_at <= %s',
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . self::bookings_filter_sql( $args ) . ' ORDER BY booked_at DESC' ); // phpcs:ignore WordPress.DB.PreparedSQL
    }

    /** Stacked chart for a lead screen: rows of period, series, value. Long ranges group by week or month. */
    public static function trend( $screen, $from, $to, $args = array() ) {
        global $wpdb;
        $st      = btbi_table( 'sessions' );
        $bt      = btbi_table( 'bookings' );
        $channel = $args['channel'] ?? '';
        $map     = array(
            'abandoned' => array( $st, 'started_at', 'lead_status', 'COUNT(*)', "booking_intent = 1 AND lead_status IN ('intent','abandoned','recovered','lost')" . self::channel_sql( $channel ) ),
            'recovered' => array( $st, 'lead_status_at', "'recovered'", 'COUNT(*)', "lead_status = 'recovered'" ),
            'lost'      => array( $st, 'lead_status_at', "'lost'", 'COUNT(*)', "lead_status = 'lost'" . self::channel_sql( $channel ) ),
            'direct'    => array( $st, 'started_at', 'channel_sub', 'COUNT(*)', "channel_group = 'direct'" . self::channel_sql( $channel ) ),
            'bookings'  => array( $bt, 'booked_at', 'channel_group', 'COUNT(*)', '1=1' . self::bookings_filter_sql( $args ) ),
        );
        if ( ! isset( $map[ $screen ] ) ) {
            return array( 'group' => 'day', 'periods' => array(), 'rows' => array() );
        }
        list( $table, $col, $series, $value, $where ) = $map[ $screen ];

        $days  = ( strtotime( $to ) - strtotime( $from ) ) / DAY_IN_SECONDS + 1;
        $group = $days > 200 ? 'month' : ( $days > 62 ? 'week' : 'day' );
        $rows  = $wpdb->get_results( $wpdb->prepare(
            'SELECT ' . str_replace( '%', '%%', BTBI_Stats::date_group_expr( $col, $group ) ) . " AS period, {$series} AS series, {$value} AS value
             FROM {$table} WHERE {$col} >= %s AND {$col} <= %s", // phpcs:ignore WordPress.DB.PreparedSQL
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . " AND {$where} GROUP BY period, series ORDER BY period" ); // phpcs:ignore WordPress.DB.PreparedSQL
        foreach ( $rows as $r ) {
            $r->value = (int) $r->value;
        }
        return array( 'group' => $group, 'periods' => BTBI_Stats::periods( $from, $to, $group ), 'rows' => $rows );
    }

    public static function abandoned( $from, $to, $args = array() ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

        // 'intent' = started booking less than 24 h ago, not yet counted as abandoned.
        $where   = array( "lead_status IN ('intent','abandoned','recovered','lost')", "booking_intent = 1" );
        $prepare = array();

        $where[]   = 'started_at >= %s';
        $prepare[] = $from . ' 00:00:00';
        $where[]   = 'started_at <= %s';
        $prepare[] = $to . ' 23:59:59';

        if ( ! empty( $args['channel'] ) ) {
            $where[]   = 'channel_sub = %s';
            $prepare[] = sanitize_text_field( $args['channel'] );
        }
        if ( ! empty( $args['status'] ) ) {
            $where[]   = 'lead_status = %s';
            $prepare[] = sanitize_text_field( $args['status'] );
        }

        $where_sql = 'WHERE ' . implode( ' AND ', $where );
        $order     = 'ORDER BY started_at DESC';

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = max( 1, min( 100, intval( $args['per_page'] ?? 25 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where_sql}", // phpcs:ignore
            ...$prepare
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT session_key, started_at, landing_path, source_name, channel_sub,
                    pageviews, popup_ms, last_seen, lead_status, device
             FROM {$table} {$where_sql} {$order} LIMIT %d OFFSET %d", // phpcs:ignore
            ...array_merge( $prepare, array( $per_page, $offset ) )
        ) );

        return array(
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => max( 1, (int) ceil( $total / $per_page ) ),
        );
    }

    public static function abandoned_kpis( $from, $to, $channel = '' ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );
        $extra = self::channel_sql( $channel );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN lead_status = 'recovered' THEN 1 ELSE 0 END) as recovered,
                AVG(CASE WHEN popup_ms > 0 THEN popup_ms ELSE NULL END) as avg_popup_ms
             FROM {$table}
             WHERE lead_status IN ('abandoned','recovered','lost')
               AND booking_intent = 1
               AND started_at >= %s AND started_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra ); // phpcs:ignore WordPress.DB.PreparedSQL

        $total     = (int) ( $row->total ?? 0 );
        $recovered = (int) ( $row->recovered ?? 0 );
        $rate      = $total > 0 ? round( $recovered / $total * 100, 1 ) : 0;

        $top_page = $wpdb->get_var( $wpdb->prepare(
            "SELECT landing_path FROM {$table}
             WHERE lead_status IN ('abandoned','recovered','lost')
               AND booking_intent = 1
               AND started_at >= %s AND started_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra . ' GROUP BY landing_path ORDER BY COUNT(*) DESC LIMIT 1' ); // phpcs:ignore WordPress.DB.PreparedSQL

        return array(
            'total'          => $total,
            'recovery_rate'  => $rate,
            'avg_popup_ms'   => (int) ( $row->avg_popup_ms ?? 0 ),
            'top_page'       => $top_page ?: '—',
        );
    }

    public static function recovered( $from, $to, $args = array() ) {
        global $wpdb;
        $sess  = btbi_table( 'sessions' );
        $book  = btbi_table( 'bookings' );

        $where   = array( "s.lead_status = 'recovered'" );
        $prepare = array();

        $where[]   = 's.lead_status_at >= %s';
        $prepare[] = $from . ' 00:00:00';
        $where[]   = 's.lead_status_at <= %s';
        $prepare[] = $to . ' 23:59:59';

        $where_sql = 'WHERE ' . implode( ' AND ', $where );

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = max( 1, min( 100, intval( $args['per_page'] ?? 25 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$sess} s {$where_sql}", // phpcs:ignore
            ...$prepare
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT s.session_key, s.started_at, s.lead_status_at as recovery_date,
                    DATEDIFF(s.lead_status_at, s.started_at) as days_to_recover,
                    s.channel_sub as original_channel, s.landing_path as original_landing,
                    s.source_name as original_source,
                    b.service, b.value_cents, b.channel_sub as return_channel,
                    b.landing_path as return_landing
             FROM {$sess} s
             LEFT JOIN {$book} b ON b.id = s.recovered_booking_id
             {$where_sql}
             ORDER BY s.lead_status_at DESC
             LIMIT %d OFFSET %d", // phpcs:ignore
            ...array_merge( $prepare, array( $per_page, $offset ) )
        ) );

        return array(
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => max( 1, (int) ceil( $total / $per_page ) ),
        );
    }

    public static function recovered_kpis( $from, $to ) {
        global $wpdb;
        $sess = btbi_table( 'sessions' );
        $book = btbi_table( 'bookings' );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as total,
                    AVG(DATEDIFF(s.lead_status_at, s.started_at)) as avg_days
             FROM {$sess} s
             WHERE s.lead_status = 'recovered'
               AND s.lead_status_at >= %s AND s.lead_status_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $revenue = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(b.value_cents), 0)
             FROM {$book} b
             WHERE b.id IN (
                SELECT s.recovered_booking_id FROM {$sess} s
                WHERE s.lead_status = 'recovered' AND s.recovered_booking_id IS NOT NULL
                  AND s.lead_status_at >= %s AND s.lead_status_at <= %s
             )",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $count = (int) ( $row->total ?? 0 );
        // Same definition as the Abandoned screen, so both show the same rate.
        $rate  = self::abandoned_kpis( $from, $to )['recovery_rate'];

        return array(
            'count'         => $count,
            'revenue_cents' => $revenue,
            'avg_days'      => round( (float) ( $row->avg_days ?? 0 ), 1 ),
            'recovery_rate' => $rate,
        );
    }

    public static function lost( $from, $to, $args = array() ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

        $where   = array( "lead_status = 'lost'" );
        $prepare = array();

        $where[]   = 'lead_status_at >= %s';
        $prepare[] = $from . ' 00:00:00';
        $where[]   = 'lead_status_at <= %s';
        $prepare[] = $to . ' 23:59:59';

        if ( ! empty( $args['channel'] ) ) {
            $where[]   = 'channel_sub = %s';
            $prepare[] = sanitize_text_field( $args['channel'] );
        }

        $where_sql = 'WHERE ' . implode( ' AND ', $where );

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = max( 1, min( 100, intval( $args['per_page'] ?? 25 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where_sql}", // phpcs:ignore
            ...$prepare
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT session_key, started_at, channel_sub, source_name, landing_path,
                    pageviews, popup_ms, widget_interactions,
                    (pageviews + FLOOR(popup_ms / 1000) * 2 + widget_interactions * 5) as engagement
             FROM {$table} {$where_sql}
             ORDER BY started_at DESC
             LIMIT %d OFFSET %d", // phpcs:ignore
            ...array_merge( $prepare, array( $per_page, $offset ) )
        ) );

        return array(
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => max( 1, (int) ceil( $total / $per_page ) ),
        );
    }

    public static function lost_kpis( $from, $to, $channel = '' ) {
        global $wpdb;
        $extra   = self::channel_sql( $channel );
        $table   = btbi_table( 'sessions' );
        $avg_val = (int) BTBI_Settings::get( 'avg_booking_value', 8000 );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as total FROM {$table}
             WHERE lead_status = 'lost'
               AND lead_status_at >= %s AND lead_status_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra ); // phpcs:ignore WordPress.DB.PreparedSQL

        $count    = (int) ( $row->total ?? 0 );
        $est_lost = $count * $avg_val;

        $top_channel = $wpdb->get_var( $wpdb->prepare(
            "SELECT channel_sub FROM {$table}
             WHERE lead_status = 'lost'
               AND lead_status_at >= %s AND lead_status_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra . ' GROUP BY channel_sub ORDER BY COUNT(*) DESC LIMIT 1' ); // phpcs:ignore WordPress.DB.PreparedSQL

        $top_page = $wpdb->get_var( $wpdb->prepare(
            "SELECT landing_path FROM {$table}
             WHERE lead_status = 'lost'
               AND lead_status_at >= %s AND lead_status_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra . ' GROUP BY landing_path ORDER BY COUNT(*) DESC LIMIT 1' ); // phpcs:ignore WordPress.DB.PreparedSQL

        return array(
            'count'              => $count,
            'estimated_lost'     => $est_lost,
            'top_losing_channel' => $top_channel ?: '—',
            'top_losing_page'    => $top_page ?: '—',
        );
    }

    public static function search_leads( $from, $to, $args = array() ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

        $where   = array( "source_type = 'organic'" );
        $prepare = array();

        $where[]   = 'started_at >= %s';
        $prepare[] = $from . ' 00:00:00';
        $where[]   = 'started_at <= %s';
        $prepare[] = $to . ' 23:59:59';

        $where_sql = 'WHERE ' . implode( ' AND ', $where );

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = max( 1, min( 100, intval( $args['per_page'] ?? 25 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where_sql}", // phpcs:ignore
            ...$prepare
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT session_key, started_at, source_name, landing_path,
                    pageviews, appt_clicks, popup_opens, widget_interactions,
                    booking_intent, lead_status, device
             FROM {$table} {$where_sql}
             ORDER BY started_at DESC
             LIMIT %d OFFSET %d", // phpcs:ignore
            ...array_merge( $prepare, array( $per_page, $offset ) )
        ) );

        return array(
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => max( 1, (int) ceil( $total / $per_page ) ),
        );
    }

    public static function search_kpis( $from, $to ) {
        global $wpdb;
        $sess = btbi_table( 'sessions' );
        $book = btbi_table( 'bookings' );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as visits,
                    SUM(CASE WHEN booking_intent = 1 THEN 1 ELSE 0 END) as intents
             FROM {$sess}
             WHERE source_type = 'organic'
               AND started_at >= %s AND started_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $bookings = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as cnt, COALESCE(SUM(value_cents), 0) as rev
             FROM {$book}
             WHERE channel_sub = 'seo_organic'
               AND booked_at >= %s AND booked_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $visits  = (int) ( $row->visits ?? 0 );
        $bk_cnt  = (int) ( $bookings->cnt ?? 0 );
        $rate    = $visits > 0 ? round( $bk_cnt / $visits * 100, 1 ) : 0;

        $gsc = $wpdb->get_row( $wpdb->prepare(
            'SELECT SUM(clicks) AS clicks, SUM(impressions) AS impressions,
                    SUM(position * impressions) / NULLIF(SUM(impressions), 0) AS position
             FROM ' . btbi_table( 'gsc' ) . " WHERE query = '' AND day BETWEEN %s AND %s",
            $from,
            $to
        ) );
        $g_clicks = (int) ( $gsc->clicks ?? 0 );
        $g_impr   = (int) ( $gsc->impressions ?? 0 );

        return array(
            'visits'          => $visits,
            'bookings'        => $bk_cnt,
            'revenue_cents'   => (int) ( $bookings->rev ?? 0 ),
            'conversion_rate' => $rate,
            'gsc_connected'   => BTBI_GSC::is_configured(),
            'gsc_clicks'      => $g_clicks,
            'gsc_impressions' => $g_impr,
            'gsc_ctr'         => $g_impr > 0 ? round( $g_clicks / $g_impr * 100, 1 ) : 0,
            'gsc_position'    => isset( $gsc->position ) ? round( (float) $gsc->position, 1 ) : null,
        );
    }

    /** Google clicks/impressions per page path from the exact page-total rows. */
    public static function gsc_pages( $from, $to ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT page, SUM(clicks) AS clicks, SUM(impressions) AS impressions,
                    SUM(position * impressions) / NULLIF(SUM(impressions), 0) AS position
             FROM ' . btbi_table( 'gsc' ) . "
             WHERE query = '' AND day BETWEEN %s AND %s
             GROUP BY page",
            $from,
            $to
        ) );
        $map = array();
        foreach ( $rows as $r ) {
            $map[ $r->page ] = array(
                'clicks'      => (int) $r->clicks,
                'impressions' => (int) $r->impressions,
                'position'    => $r->position !== null ? round( (float) $r->position, 1 ) : null,
            );
        }
        return $map;
    }

    public static function search_landing_pages( $from, $to ) {
        global $wpdb;
        $sess = btbi_table( 'sessions' );
        $book = btbi_table( 'bookings' );

        $visits = $wpdb->get_results( $wpdb->prepare(
            "SELECT landing_path AS page, COUNT(*) AS visits, SUM(appt_clicks) AS appt_clicks,
                    SUM(CASE WHEN booking_intent = 1 THEN 1 ELSE 0 END) AS intents
             FROM {$sess}
             WHERE source_type = 'organic' AND started_at >= %s AND started_at <= %s
             GROUP BY landing_path",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ), OBJECT_K );

        $bookings = $wpdb->get_results( $wpdb->prepare(
            "SELECT landing_path AS page, COUNT(*) AS bookings, SUM(value_cents) AS revenue
             FROM {$book}
             WHERE channel_sub = 'seo_organic' AND booked_at >= %s AND booked_at <= %s
             GROUP BY landing_path",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ), OBJECT_K );

        $gsc   = self::gsc_pages( $from, $to );
        $pages = array_unique( array_merge( array_keys( $gsc ), array_keys( $visits ), array_keys( $bookings ) ) );

        $out = array();
        foreach ( $pages as $page ) {
            $v  = $visits[ $page ] ?? null;
            $b  = $bookings[ $page ] ?? null;
            $g  = $gsc[ $page ] ?? array( 'clicks' => 0, 'impressions' => 0, 'position' => null );
            $vc = $v ? (int) $v->visits : 0;
            $bc = $b ? (int) $b->bookings : 0;
            $out[] = array(
                'page'            => $page,
                'gsc_impressions' => $g['impressions'],
                'gsc_clicks'      => $g['clicks'],
                'gsc_position'    => $g['position'],
                'visits'          => $vc,
                'appt_clicks'     => $v ? (int) $v->appt_clicks : 0,
                'intents'         => $v ? (int) $v->intents : 0,
                'bookings'        => $bc,
                'revenue_cents'   => $b ? (int) $b->revenue : 0,
                'conversion'      => $vc > 0 ? round( $bc / $vc * 100, 1 ) : 0,
            );
        }
        usort( $out, function ( $a, $b ) {
            return array( $b['gsc_clicks'], $b['visits'] ) <=> array( $a['gsc_clicks'], $a['visits'] );
        } );
        return array_slice( $out, 0, 25 );
    }

    public static function search_queries( $from, $to, $limit = 50 ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT query, SUM(clicks) AS clicks, SUM(impressions) AS impressions,
                    SUM(position * impressions) / NULLIF(SUM(impressions), 0) AS position,
                    COUNT(DISTINCT page) AS pages
             FROM ' . btbi_table( 'gsc' ) . "
             WHERE query != '' AND day BETWEEN %s AND %s
             GROUP BY query
             ORDER BY clicks DESC, impressions DESC
             LIMIT %d",
            $from,
            $to,
            $limit
        ) );
        foreach ( $rows as $r ) {
            $r->clicks      = (int) $r->clicks;
            $r->impressions = (int) $r->impressions;
            $r->ctr         = $r->impressions > 0 ? round( $r->clicks / $r->impressions * 100, 1 ) : 0;
            $r->position    = $r->position !== null ? round( (float) $r->position, 1 ) : null;
            $r->pages       = (int) $r->pages;
        }
        return $rows;
    }

    /** Daily Google clicks and impressions next to our organic visits and search bookings. */
    public static function search_trend( $from, $to ) {
        global $wpdb;

        $gsc = $wpdb->get_results( $wpdb->prepare(
            'SELECT day, SUM(clicks) AS clicks, SUM(impressions) AS impressions FROM ' . btbi_table( 'gsc' ) . "
             WHERE query = '' AND day BETWEEN %s AND %s GROUP BY day",
            $from,
            $to
        ), OBJECT_K );

        $visits = $wpdb->get_results( $wpdb->prepare(
            'SELECT DATE(started_at) AS day, COUNT(*) AS visits, SUM(appt_clicks) AS appt_clicks FROM ' . btbi_table( 'sessions' ) . "
             WHERE source_type = 'organic' AND started_at >= %s AND started_at <= %s GROUP BY DATE(started_at)",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ), OBJECT_K );

        $bookings = $wpdb->get_results( $wpdb->prepare(
            'SELECT DATE(booked_at) AS day, COUNT(*) AS bookings FROM ' . btbi_table( 'bookings' ) . "
             WHERE channel_sub = 'seo_organic' AND booked_at >= %s AND booked_at <= %s GROUP BY DATE(booked_at)",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ), OBJECT_K );

        $out = array( 'labels' => array(), 'gsc_clicks' => array(), 'gsc_impressions' => array(), 'visits' => array(), 'appt_clicks' => array(), 'bookings' => array() );
        $day = strtotime( $from );
        $end = strtotime( $to );
        while ( $day <= $end ) {
            $d                        = gmdate( 'Y-m-d', $day );
            $out['labels'][]          = $d;
            $out['gsc_clicks'][]      = isset( $gsc[ $d ] ) ? (int) $gsc[ $d ]->clicks : null; // Not published yet, rather than zero.
            $out['gsc_impressions'][] = isset( $gsc[ $d ] ) ? (int) $gsc[ $d ]->impressions : null;
            $out['visits'][]          = isset( $visits[ $d ] ) ? (int) $visits[ $d ]->visits : 0;
            $out['appt_clicks'][]     = isset( $visits[ $d ] ) ? (int) $visits[ $d ]->appt_clicks : 0;
            $out['bookings'][]        = isset( $bookings[ $d ] ) ? (int) $bookings[ $d ]->bookings : 0;
            $day                      = strtotime( '+1 day', $day );
        }
        return $out;
    }

    public static function direct_leads( $from, $to, $args = array() ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

        $where   = array( "channel_group = 'direct'" );
        $prepare = array();

        $where[]   = 'started_at >= %s';
        $prepare[] = $from . ' 00:00:00';
        $where[]   = 'started_at <= %s';
        $prepare[] = $to . ' 23:59:59';

        if ( ! empty( $args['channel'] ) ) {
            $where[]   = 'channel_sub = %s';
            $prepare[] = sanitize_text_field( $args['channel'] );
        }

        $where_sql = 'WHERE ' . implode( ' AND ', $where );

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = max( 1, min( 100, intval( $args['per_page'] ?? 25 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where_sql}", // phpcs:ignore
            ...$prepare
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT session_key, started_at, channel_sub, source_name, landing_path,
                    pageviews, appt_clicks, popup_opens, widget_interactions,
                    booking_intent, lead_status, device
             FROM {$table} {$where_sql}
             ORDER BY started_at DESC
             LIMIT %d OFFSET %d", // phpcs:ignore
            ...array_merge( $prepare, array( $per_page, $offset ) )
        ) );

        return array(
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => max( 1, (int) ceil( $total / $per_page ) ),
        );
    }

    public static function direct_kpis( $from, $to, $channel = '' ) {
        global $wpdb;
        $extra = self::channel_sql( $channel );
        $sess = btbi_table( 'sessions' );
        $book = btbi_table( 'bookings' );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as visits,
                    SUM(CASE WHEN booking_intent = 1 THEN 1 ELSE 0 END) as intents
             FROM {$sess}
             WHERE channel_group = 'direct'
               AND started_at >= %s AND started_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra ); // phpcs:ignore WordPress.DB.PreparedSQL

        $bookings = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as cnt, COALESCE(SUM(value_cents), 0) as rev
             FROM {$book}
             WHERE channel_group = 'direct'
               AND booked_at >= %s AND booked_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra ); // phpcs:ignore WordPress.DB.PreparedSQL

        $visits = (int) ( $row->visits ?? 0 );
        $bk_cnt = (int) ( $bookings->cnt ?? 0 );
        $rate   = $visits > 0 ? round( $bk_cnt / $visits * 100, 1 ) : 0;

        return array(
            'visits'          => $visits,
            'bookings'        => $bk_cnt,
            'revenue_cents'   => (int) ( $bookings->rev ?? 0 ),
            'conversion_rate' => $rate,
        );
    }

    public static function direct_subchannel_breakdown( $from, $to ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT channel_sub, COUNT(*) as visits,
                    SUM(appt_clicks) as appt_clicks,
                    SUM(CASE WHEN booking_intent = 1 THEN 1 ELSE 0 END) as intents
             FROM {$table}
             WHERE channel_group = 'direct'
               AND started_at >= %s AND started_at <= %s
             GROUP BY channel_sub
             ORDER BY visits DESC",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );
    }

    public static function all_bookings( $from, $to, $args = array() ) {
        global $wpdb;
        $table = btbi_table( 'bookings' );

        $where   = array();
        $prepare = array();

        $where[]   = 'booked_at >= %s';
        $prepare[] = $from . ' 00:00:00';
        $where[]   = 'booked_at <= %s';
        $prepare[] = $to . ' 23:59:59';

        if ( ! empty( $args['channel'] ) ) {
            $where[]   = 'channel_group = %s';
            $prepare[] = sanitize_text_field( $args['channel'] );
        }

        if ( ! empty( $args['search'] ) ) {
            $like      = '%' . $wpdb->esc_like( sanitize_text_field( $args['search'] ) ) . '%';
            $where[]   = '(service LIKE %s OR practitioner LIKE %s OR heard_about_us LIKE %s OR landing_path LIKE %s OR channel_sub LIKE %s)';
            array_push( $prepare, $like, $like, $like, $like, $like );
        }

        $where_sql = 'WHERE ' . implode( ' AND ', $where );

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = max( 1, min( 100, intval( $args['per_page'] ?? 25 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} {$where_sql}", // phpcs:ignore
            ...$prepare
        ) );

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, booked_at, booked_at_exact, appointment_at, service, service_category, practitioner,
                    value_cents, currency, channel_group, channel_sub, heard_about_us, landing_path,
                    attribution_method, source, customer_name, customer_email, customer_phone
             FROM {$table} {$where_sql}
             ORDER BY booked_at DESC
             LIMIT %d OFFSET %d", // phpcs:ignore
            ...array_merge( $prepare, array( $per_page, $offset ) )
        ) );

        $full = current_user_can( 'btbi_manage' );
        foreach ( $rows as $row ) {
            foreach ( BTBI_Bookings::customer_fields( $row, $full ) as $k => $v ) {
                $row->$k = $v;
            }
        }

        return array(
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'pages'    => max( 1, (int) ceil( $total / $per_page ) ),
            'has_pii'  => $full,
            'channels' => $full ? BTBI_Bookings::manual_channels() : array(),
        );
    }

    public static function bookings_kpis( $from, $to, $args = array() ) {
        global $wpdb;
        $extra = self::bookings_filter_sql( $args );
        $table = btbi_table( 'bookings' );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as total,
                    COALESCE(SUM(value_cents), 0) as revenue,
                    AVG(value_cents) as avg_value
             FROM {$table}
             WHERE booked_at >= %s AND booked_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra ); // phpcs:ignore WordPress.DB.PreparedSQL

        $top_service = $wpdb->get_var( $wpdb->prepare(
            "SELECT service FROM {$table}
             WHERE booked_at >= %s AND booked_at <= %s AND service != ''",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) . $extra . ' GROUP BY service ORDER BY COUNT(*) DESC LIMIT 1' ); // phpcs:ignore WordPress.DB.PreparedSQL

        return array(
            'total'        => (int) ( $row->total ?? 0 ),
            'revenue_cents' => (int) ( $row->revenue ?? 0 ),
            'avg_value'    => (int) ( $row->avg_value ?? 0 ),
            'top_service'  => $top_service ?: '—',
        );
    }
}

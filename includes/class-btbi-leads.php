<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Leads {

    public static function abandoned( $from, $to, $args = array() ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

        $where   = array( "lead_status IN ('abandoned','recovered','lost')", "booking_intent = 1" );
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

    public static function abandoned_kpis( $from, $to ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );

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
        ) );

        $total     = (int) ( $row->total ?? 0 );
        $recovered = (int) ( $row->recovered ?? 0 );
        $rate      = $total > 0 ? round( $recovered / $total * 100, 1 ) : 0;

        $top_page = $wpdb->get_var( $wpdb->prepare(
            "SELECT landing_path FROM {$table}
             WHERE lead_status IN ('abandoned','recovered','lost')
               AND booking_intent = 1
               AND started_at >= %s AND started_at <= %s
             GROUP BY landing_path ORDER BY COUNT(*) DESC LIMIT 1",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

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
             FROM {$sess} s
             INNER JOIN {$book} b ON b.id = s.recovered_booking_id
             WHERE s.lead_status = 'recovered'
               AND s.lead_status_at >= %s AND s.lead_status_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $total_intent = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$sess}
             WHERE lead_status IN ('abandoned','recovered','lost')
               AND booking_intent = 1
               AND started_at >= %s AND started_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $count = (int) ( $row->total ?? 0 );
        $rate  = $total_intent > 0 ? round( $count / $total_intent * 100, 1 ) : 0;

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

    public static function lost_kpis( $from, $to ) {
        global $wpdb;
        $table   = btbi_table( 'sessions' );
        $avg_val = (int) BTBI_Settings::get( 'avg_booking_value', 8000 );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as total FROM {$table}
             WHERE lead_status = 'lost'
               AND lead_status_at >= %s AND lead_status_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $count    = (int) ( $row->total ?? 0 );
        $est_lost = $count * $avg_val;

        $top_channel = $wpdb->get_var( $wpdb->prepare(
            "SELECT channel_sub FROM {$table}
             WHERE lead_status = 'lost'
               AND lead_status_at >= %s AND lead_status_at <= %s
             GROUP BY channel_sub ORDER BY COUNT(*) DESC LIMIT 1",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $top_page = $wpdb->get_var( $wpdb->prepare(
            "SELECT landing_path FROM {$table}
             WHERE lead_status = 'lost'
               AND lead_status_at >= %s AND lead_status_at <= %s
             GROUP BY landing_path ORDER BY COUNT(*) DESC LIMIT 1",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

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

        return array(
            'visits'          => $visits,
            'bookings'        => $bk_cnt,
            'revenue_cents'   => (int) ( $bookings->rev ?? 0 ),
            'conversion_rate' => $rate,
        );
    }

    public static function search_landing_pages( $from, $to ) {
        global $wpdb;
        $sess = btbi_table( 'sessions' );
        $book = btbi_table( 'bookings' );

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT s.landing_path as page,
                    COUNT(*) as visits,
                    SUM(s.appt_clicks) as appt_clicks,
                    SUM(CASE WHEN s.booking_intent = 1 THEN 1 ELSE 0 END) as intents,
                    COALESCE(bk.bookings, 0) as bookings,
                    COALESCE(bk.revenue, 0) as revenue_cents,
                    ROUND(COALESCE(bk.bookings, 0) / COUNT(*) * 100, 1) as conversion
             FROM {$sess} s
             LEFT JOIN (
                 SELECT landing_path, COUNT(*) as bookings, SUM(value_cents) as revenue
                 FROM {$book}
                 WHERE channel_sub = 'seo_organic'
                   AND booked_at >= %s AND booked_at <= %s
                 GROUP BY landing_path
             ) bk ON bk.landing_path = s.landing_path
             WHERE s.source_type = 'organic'
               AND s.started_at >= %s AND s.started_at <= %s
             GROUP BY s.landing_path
             ORDER BY visits DESC
             LIMIT 20",
            $from . ' 00:00:00',
            $to . ' 23:59:59',
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );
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

    public static function direct_kpis( $from, $to ) {
        global $wpdb;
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
        ) );

        $bookings = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as cnt, COALESCE(SUM(value_cents), 0) as rev
             FROM {$book}
             WHERE channel_group = 'direct'
               AND booked_at >= %s AND booked_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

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

    public static function bookings_kpis( $from, $to ) {
        global $wpdb;
        $table = btbi_table( 'bookings' );

        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) as total,
                    COALESCE(SUM(value_cents), 0) as revenue,
                    AVG(value_cents) as avg_value
             FROM {$table}
             WHERE booked_at >= %s AND booked_at <= %s",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        $top_service = $wpdb->get_var( $wpdb->prepare(
            "SELECT service FROM {$table}
             WHERE booked_at >= %s AND booked_at <= %s
             GROUP BY service ORDER BY COUNT(*) DESC LIMIT 1",
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ) );

        return array(
            'total'        => (int) ( $row->total ?? 0 ),
            'revenue_cents' => (int) ( $row->revenue ?? 0 ),
            'avg_value'    => (int) ( $row->avg_value ?? 0 ),
            'top_service'  => $top_service ?: '—',
        );
    }
}

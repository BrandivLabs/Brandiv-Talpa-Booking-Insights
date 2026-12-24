<?php
defined( 'ABSPATH' ) || exit;

// Monthly summary: one HTML builder shared by the printable admin page and the email, aggregates only (no patient data).
class BTBI_Report {

    const LAST_SENT_OPTION = 'btbi_report_last_sent';

    public static function init_admin() {
        add_action( 'admin_post_btbi_send_report', array( __CLASS__, 'handle_send' ) );
    }

    public static function previous_month() {
        return wp_date( 'Y-m', strtotime( wp_date( 'Y-m-01' ) . ' -1 month' ) );
    }

    public static function sanitize_month( $month ) {
        return preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month ) ? $month : self::previous_month();
    }

    public static function data( $month ) {
        $month = self::sanitize_month( $month );
        $from  = $month . '-01';
        $to    = gmdate( 'Y-m-t', strtotime( $from ) );
        $pfrom = gmdate( 'Y-m-01', strtotime( $from . ' -1 month' ) );
        $pto   = gmdate( 'Y-m-t', strtotime( $pfrom ) );

        return array(
            'month'     => $month,
            'label'     => wp_date( 'F Y', strtotime( $from . ' 12:00:00' ) ),
            'prev_label' => wp_date( 'F Y', strtotime( $pfrom . ' 12:00:00' ) ),
            'from'      => $from,
            'to'        => $to,
            'kpis'      => BTBI_Stats::kpis( $from, $to ),
            'prev'      => BTBI_Stats::kpis( $pfrom, $pto ),
            'funnel'    => BTBI_Stats::funnel( $from, $to ),
            'channels'  => array_slice( BTBI_Stats::channels( $from, $to ), 0, 12 ),
            'heard'     => array_slice( BTBI_Stats::heard_about_us( $from, $to ), 0, 8 ),
            'pages'     => array_slice( BTBI_Stats::landing_pages( $from, $to, 10 ), 0, 10 ),
            'abandoned' => BTBI_Leads::abandoned_kpis( $from, $to ),
            'recovered' => BTBI_Leads::recovered_kpis( $from, $to ),
            'lost'      => BTBI_Leads::lost_kpis( $from, $to ),
            'search'    => BTBI_Leads::search_kpis( $from, $to ),
            'queries'   => BTBI_GSC::is_configured() ? array_slice( BTBI_Leads::search_queries( $from, $to, 10 ), 0, 10 ) : array(),
            'site'      => wp_parse_url( home_url(), PHP_URL_HOST ),
        );
    }

    private static function eur( $cents ) {
        return '€' . number_format_i18n( (int) $cents / 100 );
    }

    private static function change( $now, $before ) {
        if ( (int) $before === 0 ) {
            return (int) $now > 0 ? '<span style="color:#15803d;">' . esc_html__( 'new', 'btbi' ) . '</span>' : '<span style="color:#64748b;">—</span>';
        }
        $pct   = round( ( $now - $before ) / $before * 100 );
        $color = $pct >= 0 ? '#15803d' : '#b91c1c';
        return '<span style="color:' . $color . ';">' . ( $pct >= 0 ? '+' : '' ) . esc_html( $pct ) . '%</span>';
    }

    private static function table( $caption, $headers, $rows ) {
        $th  = 'style="text-align:left;padding:6px 8px;border-bottom:1px solid #c5cdd9;font-size:12px;font-weight:600;color:#5b6780;"';
        $td  = 'style="padding:8px;border-bottom:1px solid #e8ecf2;font-size:13px;"';
        $out = '<table role="table" style="width:100%;border-collapse:collapse;margin:8px 0 20px;"><caption style="text-align:left;font-weight:600;font-size:15px;padding:4px 0 8px;color:#0f172a;">' . esc_html( $caption ) . '</caption><thead><tr>';
        foreach ( $headers as $h ) {
            $out .= '<th scope="col" ' . $th . '>' . esc_html( $h ) . '</th>';
        }
        $out .= '</tr></thead><tbody>';
        if ( ! $rows ) {
            $out .= '<tr><td ' . $td . ' colspan="' . count( $headers ) . '">' . esc_html__( 'No data for this month.', 'btbi' ) . '</td></tr>';
        }
        foreach ( $rows as $cells ) {
            $out .= '<tr>';
            foreach ( $cells as $c ) {
                // Cells are pre-escaped by callers (some contain the coloured change markup).
                $out .= '<td ' . $td . '>' . $c . '</td>';
            }
            $out .= '</tr>';
        }
        return $out . '</tbody></table>';
    }

    public static function render( $d ) {
        $k      = $d['kpis'];
        $p      = $d['prev'];
        $groups = array(
            'seo_maps'    => array( __( 'SEO & Maps', 'btbi' ), '#257de0' ),
            'direct'      => array( __( 'Direct', 'btbi' ), '#00b894' ),
            'staff_phone' => array( __( 'Staff / Phone', 'btbi' ), '#f47230' ),
            'other'       => array( __( 'Other', 'btbi' ), '#6a4ce2' ),
        );

        $h  = '<div style="font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#0f172a;max-width:760px;">';
        $h .= '<div style="background:#14213a;color:#ffffff;border-radius:12px;padding:22px 24px;margin:0 0 16px;-webkit-print-color-adjust:exact;print-color-adjust:exact;"><h1 style="font-size:24px;font-weight:650;line-height:1.25;margin:0 0 6px;color:#ffffff;">' . esc_html( sprintf(
            /* translators: %s: month and year */
            __( 'Booking Insights — %s', 'btbi' ),
            $d['label']
        ) ) . '</h1>';
        $h .= '<p style="margin:0;color:#c3cde0;font-size:13px;">' . esc_html( $d['site'] ) . ' · ' . esc_html( sprintf(
            /* translators: %s: previous month */
            __( 'Changes are compared with %s.', 'btbi' ),
            $d['prev_label']
        ) ) . '</p></div>';

        // Headline numbers.
        $h .= '<table role="presentation" style="width:calc(100% + 16px);border-collapse:separate;border-spacing:8px 0;margin:0 -8px 16px;"><tr>';
        $tiles = array(
            array( __( 'Revenue', 'btbi' ), self::eur( $k['totals']['revenue'] ), self::change( $k['totals']['revenue'], $p['totals']['revenue'] ) ),
            array( __( 'Bookings', 'btbi' ), number_format_i18n( $k['totals']['bookings'] ), self::change( $k['totals']['bookings'], $p['totals']['bookings'] ) ),
            array( __( 'Website visits', 'btbi' ), number_format_i18n( $k['totals']['visits'] ), self::change( $k['totals']['visits'], $p['totals']['visits'] ) ),
            array( __( 'Appointment clicks', 'btbi' ), number_format_i18n( $k['totals']['appt_clicks'] ), self::change( $k['totals']['appt_clicks'], $p['totals']['appt_clicks'] ) ),
        );
        foreach ( $tiles as $t ) {
            $h .= '<td style="background:#f4f6fa;border-radius:10px;padding:14px;vertical-align:top;width:25%;">'
                . '<div style="font-size:13px;color:#5b6780;">' . esc_html( $t[0] ) . '</div>'
                . '<div style="font-size:26px;font-weight:650;margin:2px 0;color:#14213a;">' . esc_html( $t[1] ) . '</div>'
                . '<div style="font-size:12px;">' . $t[2] . '</div></td>';
        }
        $h .= '</tr></table>';

        $rows = array();
        foreach ( $groups as $key => $g ) {
            $rows[] = array(
                '<span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:' . $g[1] . ';margin-right:6px;"></span>' . esc_html( $g[0] ),
                esc_html( self::eur( $k[ $key ]['revenue'] ) ),
                esc_html( number_format_i18n( $k[ $key ]['bookings'] ) ),
                self::change( $k[ $key ]['bookings'], $p[ $key ]['bookings'] ),
                esc_html( number_format_i18n( $k[ $key ]['visits'] ) ),
            );
        }
        $h .= self::table( __( 'Revenue by channel', 'btbi' ), array( __( 'Channel', 'btbi' ), __( 'Revenue', 'btbi' ), __( 'Bookings', 'btbi' ), __( 'vs last month', 'btbi' ), __( 'Visits', 'btbi' ) ), $rows );

        $rows = array();
        foreach ( $d['funnel'] as $step ) {
            $rows[] = array(
                esc_html( self::funnel_label( $step['label'] ) ),
                esc_html( number_format_i18n( $step['value'] ) ),
                isset( $step['rate'] ) ? esc_html( $step['rate'] . '%' ) : '—',
            );
        }
        $h .= self::table( __( 'Booking funnel', 'btbi' ), array( __( 'Step', 'btbi' ), __( 'Visitors', 'btbi' ), __( 'Of previous step', 'btbi' ) ), $rows );

        $ab = $d['abandoned'];
        $rc = $d['recovered'];
        $lo = $d['lost'];
        $h .= self::table( __( 'Leads', 'btbi' ), array( __( 'Measure', 'btbi' ), __( 'This month', 'btbi' ) ), array(
            array( esc_html__( 'Started booking but did not finish', 'btbi' ), esc_html( number_format_i18n( $ab['total'] ) ) ),
            array( esc_html__( 'Came back and booked (recovered)', 'btbi' ), esc_html( number_format_i18n( $rc['count'] ) . ' · ' . self::eur( $rc['revenue_cents'] ) ) ),
            array( esc_html__( 'Lost leads (no return within 30 days)', 'btbi' ), esc_html( number_format_i18n( $lo['count'] ) ) ),
            array( esc_html__( 'Estimated revenue from lost leads', 'btbi' ), esc_html( self::eur( $lo['estimated_lost'] ) ) ),
        ) );

        $rows = array();
        foreach ( $d['channels'] as $c ) {
            if ( ! $c['visits'] && ! $c['bookings'] ) {
                continue;
            }
            $rows[] = array( esc_html( $c['label'] ), esc_html( number_format_i18n( $c['visits'] ) ), esc_html( number_format_i18n( $c['bookings'] ) ), esc_html( self::eur( $c['revenue'] ) ) );
        }
        $h .= self::table( __( 'Channels in detail', 'btbi' ), array( __( 'Channel', 'btbi' ), __( 'Visits', 'btbi' ), __( 'Bookings', 'btbi' ), __( 'Revenue', 'btbi' ) ), $rows );

        if ( $d['heard'] ) {
            $rows = array();
            foreach ( $d['heard'] as $r ) {
                $rows[] = array( esc_html( $r->label ), esc_html( number_format_i18n( $r->cnt ) ), esc_html( self::eur( $r->revenue ) ) );
            }
            $h .= self::table( __( 'How patients heard about us', 'btbi' ), array( __( 'Answer', 'btbi' ), __( 'Bookings', 'btbi' ), __( 'Revenue', 'btbi' ) ), $rows );
        }

        $s  = $d['search'];
        $sr = array(
            array( esc_html__( 'Visits from search engines', 'btbi' ), esc_html( number_format_i18n( $s['visits'] ) ) ),
            array( esc_html__( 'Bookings from search', 'btbi' ), esc_html( number_format_i18n( $s['bookings'] ) . ' · ' . self::eur( $s['revenue_cents'] ) ) ),
        );
        if ( $s['gsc_connected'] ) {
            $sr[] = array( esc_html__( 'Google clicks / impressions', 'btbi' ), esc_html( number_format_i18n( $s['gsc_clicks'] ) . ' / ' . number_format_i18n( $s['gsc_impressions'] ) . ' (CTR ' . $s['gsc_ctr'] . '%)' ) );
            if ( $s['gsc_position'] !== null ) {
                $sr[] = array( esc_html__( 'Average position in Google', 'btbi' ), esc_html( $s['gsc_position'] ) );
            }
        }
        $h .= self::table( __( 'Google search', 'btbi' ), array( __( 'Measure', 'btbi' ), __( 'This month', 'btbi' ) ), $sr );

        if ( $d['queries'] ) {
            $rows = array();
            foreach ( $d['queries'] as $q ) {
                $rows[] = array( esc_html( $q->query ), esc_html( number_format_i18n( $q->clicks ) ), esc_html( number_format_i18n( $q->impressions ) ), esc_html( $q->position ?? '—' ) );
            }
            $h .= self::table( __( 'Top search queries', 'btbi' ), array( __( 'Query', 'btbi' ), __( 'Clicks', 'btbi' ), __( 'Impressions', 'btbi' ), __( 'Position', 'btbi' ) ), $rows );
        }

        $rows = array();
        foreach ( $d['pages'] as $pg ) {
            $rows[] = array( esc_html( $pg['page'] ), esc_html( number_format_i18n( $pg['visits'] ) ), esc_html( number_format_i18n( $pg['appt_clicks'] ) ), esc_html( number_format_i18n( $pg['bookings'] ) ), esc_html( self::eur( $pg['revenue'] ) ) );
        }
        $h .= self::table( __( 'Top landing pages', 'btbi' ), array( __( 'Page', 'btbi' ), __( 'Visits', 'btbi' ), __( 'Appt clicks', 'btbi' ), __( 'Bookings', 'btbi' ), __( 'Revenue', 'btbi' ) ), $rows );

        $h .= '<p style="color:#5b6780;font-size:12px;margin-top:24px;">' . esc_html__( 'Bookings come from the Doctena import; bookings with no matching website visit are counted as Staff / Phone. Revenue uses booking values or the service price list. Generated by Brandiv Talpa Booking Insights.', 'btbi' ) . '</p>';
        return $h . '</div>';
    }

    private static function funnel_label( $label ) {
        $map = array(
            'Visits'              => __( 'Visits', 'btbi' ),
            'Clicked appointment' => __( 'Clicked appointment', 'btbi' ),
            'Popup opened'        => __( 'Opened booking window', 'btbi' ),
            'Started booking'     => __( 'Started booking', 'btbi' ),
            'Confirmed booking'   => __( 'Confirmed booking', 'btbi' ),
        );
        return $map[ $label ] ?? $label;
    }

    public static function recipients() {
        $list = array();
        foreach ( preg_split( '/[\s,;]+/', (string) BTBI_Settings::get( 'report_recipients', '' ) ) as $e ) {
            $e = sanitize_email( $e );
            if ( is_email( $e ) ) {
                $list[] = $e;
            }
        }
        return array_values( array_unique( $list ) );
    }

    public static function send( $month, $to = null ) {
        $to = $to ?: self::recipients();
        if ( ! $to ) {
            return new WP_Error( 'btbi_report_to', __( 'Add at least one recipient email address first.', 'btbi' ) );
        }
        $d       = self::data( $month );
        $subject = sprintf(
            /* translators: 1: month, 2: site host */
            __( 'Booking Insights report — %1$s — %2$s', 'btbi' ),
            $d['label'],
            $d['site']
        );
        $body = '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#ffffff;">' . self::render( $d )
            . '<p style="font-family:Arial,sans-serif;font-size:12px;color:#64748b;"><a href="' . esc_url( admin_url( 'admin.php?page=btbi-report&month=' . $d['month'] ) ) . '">'
            . esc_html__( 'Open this report in WordPress', 'btbi' ) . '</a></p></body></html>';

        $sent = wp_mail( $to, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
        if ( ! $sent ) {
            BTBI_Logger::error( 'system', "Monthly report for {$d['month']} could not be sent (wp_mail failed)." );
            return new WP_Error( 'btbi_report_mail', __( 'WordPress could not send the email. Check the site\'s mail settings (e.g. WP Mail SMTP).', 'btbi' ) );
        }
        BTBI_Logger::info( 'system', sprintf( 'Monthly report for %s sent to %d recipient(s).', $d['month'], count( $to ) ) );
        return true;
    }

    // Called by the daily cron: send last month's report early in the month, once.
    public static function maybe_send_monthly() {
        if ( BTBI_Settings::get( 'report_enabled', '0' ) !== '1' || ! self::recipients() ) {
            return;
        }
        $month = self::previous_month();
        if ( (int) wp_date( 'j' ) > 3 || get_option( self::LAST_SENT_OPTION ) === $month ) {
            return;
        }
        if ( self::send( $month ) === true ) {
            update_option( self::LAST_SENT_OPTION, $month, false );
        }
    }

    public static function handle_send() {
        if ( ! current_user_can( 'btbi_manage' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'btbi' ), 403 );
        }
        check_admin_referer( 'btbi_send_report' );
        $month = self::sanitize_month( sanitize_text_field( wp_unslash( $_POST['month'] ?? '' ) ) );
        $to    = ! empty( $_POST['to_me'] ) ? array( wp_get_current_user()->user_email ) : null;
        $res   = self::send( $month, $to );

        set_transient( 'btbi_report_notice_' . get_current_user_id(), is_wp_error( $res )
            ? array( 'type' => 'error', 'text' => $res->get_error_message() )
            : array( 'type' => 'success', 'text' => __( 'Report sent.', 'btbi' ) ), 5 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( 'admin.php?page=btbi-report&month=' . $month ) );
        exit;
    }
}

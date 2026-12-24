<?php
defined( 'ABSPATH' ) || exit;

class BTBI_GSC {

    const KEY_OPTION      = 'btbi_gsc_key';
    const STATUS_OPTION   = 'btbi_gsc_status';
    const BACKFILL_OPTION = 'btbi_gsc_backfill';
    const TOKEN_TRANSIENT = 'btbi_gsc_token';
    const SCOPE           = 'https://www.googleapis.com/auth/webmasters.readonly';
    const TOKEN_URL       = 'https://oauth2.googleapis.com/token';
    const API_BASE        = 'https://searchconsole.googleapis.com/webmasters/v3/sites/';
    const ROW_LIMIT       = 25000;
    const RECENT_DAYS     = 5;
    const BACKFILL_MONTHS = 16;

    public static function init() {
        add_action( 'btbi_cron_gsc_sync', array( __CLASS__, 'sync_recent' ) );
        add_action( 'btbi_gsc_backfill_step', array( __CLASS__, 'backfill_step' ) );
    }

    public static function init_admin() {
        add_action( 'admin_post_btbi_gsc_sync_now', array( __CLASS__, 'handle_sync_now' ) );
        add_action( 'admin_post_btbi_gsc_backfill', array( __CLASS__, 'handle_backfill' ) );
        add_action( 'admin_post_btbi_gsc_remove_key', array( __CLASS__, 'handle_remove_key' ) );
    }

    // ---------- Key storage ----------

    /** @return true|WP_Error */
    public static function save_key( $json ) {
        $data = json_decode( (string) $json, true );
        if ( ! is_array( $data ) || ( $data['type'] ?? '' ) !== 'service_account' || empty( $data['client_email'] ) || empty( $data['private_key'] ) ) {
            return new WP_Error( 'btbi_gsc_key', __( 'That file is not a Google service account key. Download a JSON key from Google Cloud → IAM & Admin → Service Accounts → Keys.', 'btbi' ) );
        }
        if ( ! openssl_pkey_get_private( $data['private_key'] ) ) {
            return new WP_Error( 'btbi_gsc_key', __( 'The private key inside the JSON file could not be read.', 'btbi' ) );
        }
        $keep = array(
            'client_email' => sanitize_email( $data['client_email'] ),
            'private_key'  => $data['private_key'],
        );
        // Encrypted and not autoloaded, so the key is never loaded on ordinary page views.
        delete_option( self::KEY_OPTION );
        add_option( self::KEY_OPTION, BTBI_Crypto::encrypt( wp_json_encode( $keep ) ), '', false );
        delete_transient( self::TOKEN_TRANSIENT );
        self::set_status( array( 'last_error' => '' ) );
        BTBI_Logger::info( 'sync', 'Search Console key saved for ' . $keep['client_email'] . '.' );
        return true;
    }

    private static function key() {
        $stored = get_option( self::KEY_OPTION, '' );
        if ( $stored === '' ) {
            return null;
        }
        $data = json_decode( BTBI_Crypto::decrypt( $stored ), true );
        return ( is_array( $data ) && ! empty( $data['private_key'] ) ) ? $data : null;
    }

    public static function client_email() {
        $key = self::key();
        return $key ? $key['client_email'] : '';
    }

    public static function delete_key() {
        delete_option( self::KEY_OPTION );
        delete_transient( self::TOKEN_TRANSIENT );
        wp_clear_scheduled_hook( 'btbi_gsc_backfill_step' );
        delete_option( self::BACKFILL_OPTION );
        BTBI_Logger::info( 'sync', 'Search Console key removed.' );
    }

    // Earlier versions kept the key in the autoloaded btbi_settings option.
    public static function migrate_legacy_key() {
        $settings = get_option( 'btbi_settings', array() );
        if ( empty( $settings['gsc_key_json'] ) ) {
            return;
        }
        if ( ! self::key() ) {
            self::save_key( $settings['gsc_key_json'] );
        }
        unset( $settings['gsc_key_json'] );
        update_option( 'btbi_settings', $settings );
    }

    public static function property() {
        return trim( (string) BTBI_Settings::get( 'gsc_property', '' ) );
    }

    public static function is_configured() {
        return self::key() !== null && self::property() !== '';
    }

    // ---------- Auth ----------

    private static function b64url( $data ) {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    public static function build_jwt( $client_email, $private_key, $now = null ) {
        $now     = $now ?: time();
        $header  = self::b64url( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) );
        $claims  = self::b64url( wp_json_encode( array(
            'iss'   => $client_email,
            'scope' => self::SCOPE,
            'aud'   => self::TOKEN_URL,
            'iat'   => $now,
            'exp'   => $now + 3600,
        ) ) );
        $signature = '';
        if ( ! openssl_sign( $header . '.' . $claims, $signature, $private_key, OPENSSL_ALGO_SHA256 ) ) {
            return new WP_Error( 'btbi_gsc_sign', __( 'Could not sign the Google login token with this key.', 'btbi' ) );
        }
        return $header . '.' . $claims . '.' . self::b64url( $signature );
    }

    /** @return string|WP_Error */
    private static function access_token() {
        $cached = get_transient( self::TOKEN_TRANSIENT );
        if ( $cached ) {
            return BTBI_Crypto::decrypt( $cached );
        }
        $key = self::key();
        if ( ! $key ) {
            return new WP_Error( 'btbi_gsc_nokey', __( 'No Search Console key uploaded.', 'btbi' ) );
        }
        $jwt = self::build_jwt( $key['client_email'], $key['private_key'] );
        if ( is_wp_error( $jwt ) ) {
            return $jwt;
        }

        $resp = wp_remote_post( self::TOKEN_URL, array(
            'timeout' => 20,
            'body'    => array(
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ),
        ) );
        if ( is_wp_error( $resp ) ) {
            return new WP_Error( 'btbi_gsc_http', __( 'Could not reach Google: ', 'btbi' ) . $resp->get_error_message() );
        }
        $body = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( empty( $body['access_token'] ) ) {
            $detail = $body['error_description'] ?? ( $body['error'] ?? wp_remote_retrieve_response_code( $resp ) );
            return new WP_Error( 'btbi_gsc_auth', sprintf(
                /* translators: %s: error from Google */
                __( 'Google rejected the service account login (%s). Check that the key is current and the server clock is correct.', 'btbi' ),
                is_scalar( $detail ) ? $detail : ''
            ) );
        }
        $ttl = max( 60, (int) ( $body['expires_in'] ?? 3600 ) - 300 );
        set_transient( self::TOKEN_TRANSIENT, BTBI_Crypto::encrypt( $body['access_token'] ), $ttl );
        return $body['access_token'];
    }

    // ---------- API ----------

    /** @return array|WP_Error Rows from searchAnalytics.query */
    private static function query( $body ) {
        $token = self::access_token();
        if ( is_wp_error( $token ) ) {
            return $token;
        }
        $url  = self::API_BASE . rawurlencode( self::property() ) . '/searchAnalytics/query';
        $resp = wp_remote_post( $url, array(
            'timeout' => 45,
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( $body ),
        ) );
        if ( is_wp_error( $resp ) ) {
            return new WP_Error( 'btbi_gsc_http', __( 'Could not reach Google: ', 'btbi' ) . $resp->get_error_message() );
        }

        $code = (int) wp_remote_retrieve_response_code( $resp );
        $data = json_decode( wp_remote_retrieve_body( $resp ), true );
        if ( $code === 200 ) {
            return $data['rows'] ?? array();
        }
        if ( $code === 401 ) {
            delete_transient( self::TOKEN_TRANSIENT );
        }
        $google = is_array( $data ) ? ( $data['error']['message'] ?? '' ) : '';
        if ( $code === 403 || $code === 404 ) {
            return new WP_Error( 'btbi_gsc_access', sprintf(
                /* translators: 1: service account email, 2: property */
                __( 'Google says this service account cannot read "%2$s". In Search Console → Settings → Users and permissions, add %1$s with "Restricted" access, and check the property is spelled exactly as shown in Search Console (sc-domain:example.com or https://example.com/).', 'btbi' ),
                self::client_email(),
                self::property()
            ) . ( $google ? ' [' . $google . ']' : '' ) );
        }
        return new WP_Error( 'btbi_gsc_api', sprintf(
            /* translators: 1: HTTP code, 2: message from Google */
            __( 'Search Console API error %1$d: %2$s', 'btbi' ),
            $code,
            $google
        ) );
    }

    public static function normalise_page( $url ) {
        $path = wp_parse_url( (string) $url, PHP_URL_PATH );
        return mb_substr( $path ?: '/', 0, 255 );
    }

    /** Fetch one date range for one dimension set and add it into $agg. @return int|WP_Error rows fetched */
    private static function fetch_into( $start, $end, $dimensions, &$agg ) {
        $start_row = 0;
        $fetched   = 0;
        do {
            $rows = self::query( array(
                'startDate'  => $start,
                'endDate'    => $end,
                'dimensions' => $dimensions,
                'rowLimit'   => self::ROW_LIMIT,
                'startRow'   => $start_row,
                'dataState'  => 'final',
            ) );
            if ( is_wp_error( $rows ) ) {
                return $rows;
            }
            foreach ( $rows as $r ) {
                $day   = $r['keys'][0] ?? '';
                $page  = self::normalise_page( $r['keys'][1] ?? '' );
                $query = isset( $r['keys'][2] ) ? mb_substr( (string) $r['keys'][2], 0, 255 ) : '';
                // Several URLs (fragments, query strings) can share one path: sum them.
                $hash = md5( $day . '|' . $page . '|' . $query );
                if ( ! isset( $agg[ $hash ] ) ) {
                    $agg[ $hash ] = array( $day, $page, $query, 0, 0, 0.0 );
                }
                $impr                = (int) ( $r['impressions'] ?? 0 );
                $agg[ $hash ][3]    += (int) ( $r['clicks'] ?? 0 );
                $agg[ $hash ][4]    += $impr;
                $agg[ $hash ][5]    += (float) ( $r['position'] ?? 0 ) * max( 1, $impr );
            }
            $fetched   += count( $rows );
            $start_row += self::ROW_LIMIT;
        } while ( count( $rows ) === self::ROW_LIMIT );
        return $fetched;
    }

    private static function upsert( $agg ) {
        global $wpdb;
        $table = btbi_table( 'gsc' );
        foreach ( array_chunk( $agg, 500, true ) as $chunk ) {
            $values = array();
            foreach ( $chunk as $hash => $a ) {
                $position = $a[4] > 0 ? $a[5] / $a[4] : $a[5];
                $values[] = $wpdb->prepare( '(%s,%s,%s,%d,%d,%f,%s)', $a[0], $a[1], $a[2], min( 65535, $a[3] ), $a[4], round( $position, 1 ), $hash );
            }
            $wpdb->query(
                "INSERT INTO {$table} (day, page, query, clicks, impressions, position, row_hash) VALUES " . implode( ',', $values ) . // phpcs:ignore WordPress.DB.PreparedSQL
                ' ON DUPLICATE KEY UPDATE clicks = VALUES(clicks), impressions = VALUES(impressions), position = VALUES(position)'
            );
        }
        BTBI_Stats::bump_cache();
    }

    // Rows with query = '' are exact page totals; query rows omit anonymised queries, so they sum lower.
    public static function sync_range( $start, $end ) {
        if ( ! self::is_configured() ) {
            return new WP_Error( 'btbi_gsc_config', __( 'Upload a service account key and set the property first.', 'btbi' ) );
        }
        $agg = array();
        foreach ( array( array( 'date', 'page' ), array( 'date', 'page', 'query' ) ) as $dims ) {
            $res = self::fetch_into( $start, $end, $dims, $agg );
            if ( is_wp_error( $res ) ) {
                return $res;
            }
        }
        self::upsert( $agg );
        return count( $agg );
    }

    public static function sync_recent() {
        if ( ! self::is_configured() ) {
            return null;
        }
        $end   = gmdate( 'Y-m-d', strtotime( '-1 day' ) );
        $start = gmdate( 'Y-m-d', strtotime( '-' . self::RECENT_DAYS . ' days' ) );
        $res   = self::sync_range( $start, $end );
        self::record( $res, "{$start} to {$end}" );
        return $res;
    }

    private static function record( $res, $range ) {
        if ( is_wp_error( $res ) ) {
            self::set_status( array( 'last_error' => $res->get_error_message(), 'last_error_at' => current_time( 'mysql' ) ) );
            BTBI_Logger::error( 'sync', 'Search Console sync failed (' . $range . '): ' . $res->get_error_message() );
        } else {
            self::set_status( array( 'last_sync' => current_time( 'mysql' ), 'last_range' => $range, 'last_rows' => $res, 'last_error' => '' ) );
            BTBI_Logger::info( 'sync', "Search Console synced {$range}: {$res} rows." );
        }
    }

    // ---------- Backfill (one month per cron run so no request times out) ----------

    public static function start_backfill() {
        $end  = gmdate( 'Y-m-d', strtotime( '-1 day' ) );
        $stop = gmdate( 'Y-m-d', strtotime( '-' . self::BACKFILL_MONTHS . ' months' ) );
        update_option( self::BACKFILL_OPTION, array(
            'next_end' => $end,
            'stop'     => $stop,
            'done'     => 0,
            'total'    => self::BACKFILL_MONTHS,
            'rows'     => 0,
            'started'  => current_time( 'mysql' ),
            'state'    => 'running',
            'error'    => '',
        ), false );
        wp_clear_scheduled_hook( 'btbi_gsc_backfill_step' );
        wp_schedule_single_event( time(), 'btbi_gsc_backfill_step' );
        spawn_cron();
        BTBI_Logger::info( 'sync', "Search Console backfill started ({$stop} to {$end})." );
    }

    public static function backfill_step() {
        $bf = get_option( self::BACKFILL_OPTION );
        if ( ! is_array( $bf ) || $bf['state'] !== 'running' ) {
            return;
        }
        if ( function_exists( 'set_time_limit' ) ) {
            @set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
        }

        $end   = $bf['next_end'];
        $start = gmdate( 'Y-m-d', max( strtotime( $bf['stop'] ), strtotime( $end . ' -1 month +1 day' ) ) );
        $res   = self::sync_range( $start, $end );

        if ( is_wp_error( $res ) ) {
            $bf['state'] = 'failed';
            $bf['error'] = $res->get_error_message();
            update_option( self::BACKFILL_OPTION, $bf, false );
            self::record( $res, "backfill {$start} to {$end}" );
            return;
        }

        $bf['done']++;
        $bf['rows']    += $res;
        $bf['next_end'] = gmdate( 'Y-m-d', strtotime( $start . ' -1 day' ) );

        if ( strtotime( $start ) <= strtotime( $bf['stop'] ) ) {
            $bf['state']    = 'done';
            $bf['finished'] = current_time( 'mysql' );
            self::set_status( array( 'last_sync' => current_time( 'mysql' ), 'last_error' => '' ) );
            BTBI_Logger::info( 'sync', "Search Console backfill finished: {$bf['rows']} rows from {$bf['stop']}." );
        } else {
            wp_schedule_single_event( time() + 30, 'btbi_gsc_backfill_step' );
        }
        update_option( self::BACKFILL_OPTION, $bf, false );
    }

    // ---------- Status ----------

    private static function set_status( $changes ) {
        $status = get_option( self::STATUS_OPTION, array() );
        update_option( self::STATUS_OPTION, array_merge( is_array( $status ) ? $status : array(), $changes ), false );
    }

    public static function status() {
        global $wpdb;
        $table = btbi_table( 'gsc' );
        $range = $wpdb->get_row( "SELECT MIN(day) AS first_day, MAX(day) AS last_day, COUNT(*) AS rows_total FROM {$table}" ); // phpcs:ignore
        return array_merge(
            array( 'last_sync' => '', 'last_range' => '', 'last_rows' => 0, 'last_error' => '', 'last_error_at' => '' ),
            (array) get_option( self::STATUS_OPTION, array() ),
            array(
                'client_email' => self::client_email(),
                'property'     => self::property(),
                'first_day'    => $range->first_day ?? '',
                'last_day'     => $range->last_day ?? '',
                'rows_total'   => (int) ( $range->rows_total ?? 0 ),
                'backfill'     => get_option( self::BACKFILL_OPTION, null ),
                'next_sync'    => wp_next_scheduled( 'btbi_cron_gsc_sync' ),
            )
        );
    }

    // ---------- Admin actions ----------

    private static function guard( $action ) {
        if ( ! current_user_can( 'btbi_manage' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'btbi' ), 403 );
        }
        check_admin_referer( $action );
    }

    private static function finish( $notice, $type = 'success' ) {
        set_transient( 'btbi_gsc_notice_' . get_current_user_id(), array( 'type' => $type, 'text' => $notice ), 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( 'admin.php?page=btbi-settings#btbi-gsc' ) );
        exit;
    }

    public static function pop_notice() {
        $key    = 'btbi_gsc_notice_' . get_current_user_id();
        $notice = get_transient( $key );
        if ( $notice !== false ) {
            delete_transient( $key );
        }
        return $notice;
    }

    public static function handle_sync_now() {
        self::guard( 'btbi_gsc_sync_now' );
        $res = self::sync_recent();
        if ( $res === null ) {
            self::finish( __( 'Upload a service account key and set the property first.', 'btbi' ), 'error' );
        }
        if ( is_wp_error( $res ) ) {
            self::finish( $res->get_error_message(), 'error' );
        }
        /* translators: %d: number of rows */
        self::finish( sprintf( __( 'Connected. Synced the last %1$d days (%2$d rows).', 'btbi' ), self::RECENT_DAYS, $res ) );
    }

    public static function handle_backfill() {
        self::guard( 'btbi_gsc_backfill' );
        if ( ! self::is_configured() ) {
            self::finish( __( 'Upload a service account key and set the property first.', 'btbi' ), 'error' );
        }
        self::start_backfill();
        self::finish( __( 'Backfill started. It runs in the background one month at a time; refresh this page to see progress.', 'btbi' ) );
    }

    public static function handle_remove_key() {
        self::guard( 'btbi_gsc_remove_key' );
        self::delete_key();
        self::finish( __( 'Search Console key removed. Synced data is kept.', 'btbi' ) );
    }
}

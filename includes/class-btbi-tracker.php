<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Tracker {

    private static $valid_events = array(
        'pageview', 'appt_click', 'popup_open', 'widget_interact',
        'popup_close', 'booking_outbound', 'phone_click', 'email_click',
        'booking_complete',
    );

    private static $counter_map = array(
        'pageview'         => 'pageviews',
        'appt_click'       => 'appt_clicks',
        'popup_open'       => 'popup_opens',
        'widget_interact'  => 'widget_interactions',
    );

    public static function init() {
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
    }

    public static function enqueue() {
        if ( self::should_exclude() ) {
            return;
        }

        wp_enqueue_script(
            'btbi-tracker',
            BTBI_URL . 'assets/js/tracker.js',
            array(),
            BTBI_VERSION,
            true
        );

        wp_localize_script( 'btbi-tracker', 'btbiConfig', BTBI_Settings::tracker_config() );
    }

    private static function should_exclude() {
        if ( BTBI_Settings::get( 'exclude_admins', '1' ) === '1' && is_user_logged_in() ) {
            $user = wp_get_current_user();
            if ( $user->has_cap( 'edit_posts' ) ) {
                return true;
            }
        }
        return false;
    }

    public static function register_routes() {
        register_rest_route( 'btbi/v1', '/collect', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'handle_collect' ),
            'permission_callback' => '__return_true',
        ) );
    }

    public static function handle_collect( $request ) {
        $body = $request->get_json_params();
        if ( empty( $body ) ) {
            $raw = $request->get_body();
            $body = json_decode( $raw, true );
        }

        if ( ! is_array( $body ) ) {
            return new WP_REST_Response( array( 'error' => 'Invalid payload' ), 400 );
        }

        // Validate session key
        $sid = $body['sid'] ?? '';
        if ( ! preg_match( '/^[a-f0-9]{32}$/', $sid ) ) {
            return new WP_REST_Response( array( 'error' => 'Invalid sid' ), 400 );
        }

        // Bot detection
        $ua = $request->get_header( 'user-agent' ) ?? '';
        if ( self::is_bot( $ua ) ) {
            return new WP_REST_Response( array( 'ok' => true ), 200 );
        }

        // Rate limiting: max 10 requests per sid per minute
        $rate_key = 'btbi_rate_' . $sid;
        $count = (int) get_transient( $rate_key );
        if ( $count >= 10 ) {
            return new WP_REST_Response( array( 'error' => 'Rate limited' ), 429 );
        }
        set_transient( $rate_key, $count + 1, 60 );

        // Events
        $events = $body['events'] ?? array();
        if ( ! is_array( $events ) || count( $events ) > 25 ) {
            return new WP_REST_Response( array( 'error' => 'Invalid events' ), 400 );
        }

        // Check if session exists
        $session = BTBI_Sessions::find( $sid );
        $is_new  = ! $session;

        if ( $is_new ) {
            $ctx = $body['ctx'] ?? array();
            $ctx['consent'] = $body['consent'] ?? false;
            $ctx['fp']      = $body['fp'] ?? '';
            BTBI_Sessions::create( $sid, $ctx );
        }

        // Process events
        $counters     = array();
        $has_popup    = false;
        $has_interact = false;

        foreach ( $events as $event ) {
            $type = $event['t'] ?? '';
            if ( ! in_array( $type, self::$valid_events, true ) ) {
                continue;
            }

            $path  = sanitize_text_field( self::strip_query( $event['p'] ?? '' ) );
            $label = sanitize_text_field( substr( $event['l'] ?? '', 0, 190 ) );
            $value = intval( $event['v'] ?? 0 );

            self::insert_event( $sid, $type, $path, $label, $value );

            // Accumulate counters
            if ( isset( self::$counter_map[ $type ] ) ) {
                $col = self::$counter_map[ $type ];
                $counters[ $col ] = ( $counters[ $col ] ?? 0 ) + 1;
            }

            if ( $type === 'popup_close' && $value > 0 ) {
                $counters['popup_ms'] = ( $counters['popup_ms'] ?? 0 ) + $value;
            }

            if ( $type === 'popup_open' ) {
                $has_popup = true;
            }
            if ( $type === 'widget_interact' ) {
                $has_interact = true;
            }
        }

        // Update session counters
        if ( ! empty( $counters ) ) {
            BTBI_Sessions::increment( $sid, $counters );
        } elseif ( ! $is_new ) {
            BTBI_Sessions::touch( $sid );
        }

        // Mark booking intent if both popup and interact happened
        if ( $has_popup && $has_interact ) {
            BTBI_Sessions::mark_intent( $sid );
        } elseif ( $has_interact && ! $is_new ) {
            // Check if popup was already recorded in a previous request
            $session = BTBI_Sessions::find( $sid );
            if ( $session && $session->popup_opens > 0 ) {
                BTBI_Sessions::mark_intent( $sid );
            }
        } elseif ( $has_popup && ! $is_new ) {
            $session = BTBI_Sessions::find( $sid );
            if ( $session && $session->widget_interactions > 0 ) {
                BTBI_Sessions::mark_intent( $sid );
            }
        }

        // Check for recovery: does this fingerprint match an abandoned session?
        $fp = sanitize_text_field( $body['fp'] ?? '' );
        if ( $fp && $has_interact ) {
            $abandoned = BTBI_Sessions::find_by_fingerprint( $fp, $sid );
            if ( $abandoned ) {
                global $wpdb;
                $wpdb->update(
                    btbi_table( 'sessions' ),
                    array(
                        'lead_status'    => 'recovered',
                        'lead_status_at' => current_time( 'mysql' ),
                    ),
                    array( 'id' => $abandoned->id ),
                    array( '%s', '%s' ),
                    array( '%d' )
                );
                BTBI_Logger::info( 'tracking', 'Recovered abandoned session.', array(
                    'original_session' => $abandoned->session_key,
                    'new_session'      => $sid,
                ) );
            }
        }

        return new WP_REST_Response( array( 'ok' => true ), 200 );
    }

    private static function insert_event( $sid, $type, $path, $label, $value ) {
        global $wpdb;
        $wpdb->insert( btbi_table( 'events' ), array(
            'session_key' => $sid,
            'created_at'  => current_time( 'mysql' ),
            'type'        => $type,
            'path'        => $path,
            'label'       => $label,
            'value'       => $value,
        ), array( '%s', '%s', '%s', '%s', '%s', '%d' ) );
    }

    private static function strip_query( $url ) {
        $path = wp_parse_url( $url, PHP_URL_PATH );
        return $path ?: '/';
    }

    private static function is_bot( $ua ) {
        $ua = strtolower( $ua );
        $bots = array(
            'bot', 'crawl', 'spider', 'slurp', 'mediapartners', 'ia_archiver',
            'facebookexternalhit', 'twitterbot', 'linkedinbot', 'whatsapp',
            'telegrambot', 'pingdom', 'uptimerobot', 'gtmetrix', 'lighthouse',
            'pagespeed', 'headlesschrome', 'phantomjs', 'wget', 'curl',
            'python-requests', 'go-http-client', 'apache-httpclient',
        );
        foreach ( $bots as $b ) {
            if ( str_contains( $ua, $b ) ) {
                return true;
            }
        }
        return false;
    }
}

<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Logger {

    private static $table_ready = null;

    public static function log( $type, $severity, $message, $context = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'btbi_logs';

        // Table may not exist during activation; checked once per request. MySQL on Windows/macOS returns lowercase names.
        if ( self::$table_ready !== true ) {
            $found             = (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
            self::$table_ready = strcasecmp( $found, $table ) === 0;
            if ( ! self::$table_ready ) {
                self::$table_ready = null;
                return;
            }
        }

        $wpdb->insert( $table, array(
            'created_at' => current_time( 'mysql' ),
            'type'       => sanitize_key( $type ),
            'severity'   => sanitize_key( $severity ),
            'message'    => sanitize_text_field( $message ),
            'context'    => wp_json_encode( $context ),
        ), array( '%s', '%s', '%s', '%s', '%s' ) );
    }

    public static function info( $type, $message, $context = array() ) {
        self::log( $type, 'info', $message, $context );
    }

    public static function warning( $type, $message, $context = array() ) {
        self::log( $type, 'warning', $message, $context );
    }

    public static function error( $type, $message, $context = array() ) {
        self::log( $type, 'error', $message, $context );
    }

    public static function tracking( $message, $context = array() ) {
        self::info( 'tracking', $message, $context );
    }

    public static function query( $args = array() ) {
        global $wpdb;
        $table = $wpdb->prefix . 'btbi_logs';

        $where  = array( '1=1' );
        $values = array();

        if ( ! empty( $args['type'] ) ) {
            $where[]  = 'type = %s';
            $values[] = $args['type'];
        }
        if ( ! empty( $args['severity'] ) ) {
            $where[]  = 'severity = %s';
            $values[] = $args['severity'];
        }
        if ( ! empty( $args['from'] ) ) {
            $where[]  = 'created_at >= %s';
            $values[] = $args['from'];
        }
        if ( ! empty( $args['to'] ) ) {
            $where[]  = 'created_at <= %s';
            $values[] = $args['to'] . ' 23:59:59';
        }

        $page     = max( 1, intval( $args['page'] ?? 1 ) );
        $per_page = min( 100, max( 10, intval( $args['per_page'] ?? 50 ) ) );
        $offset   = ( $page - 1 ) * $per_page;

        $where_sql = implode( ' AND ', $where );

        $count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
        $data_sql  = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY created_at DESC LIMIT %d OFFSET %d";

        if ( $values ) {
            $total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $values ) ); // phpcs:ignore WordPress.DB.PreparedSQL
            $rows  = $wpdb->get_results( $wpdb->prepare( $data_sql, array_merge( $values, array( $per_page, $offset ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
        } else {
            $total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL
            $rows  = $wpdb->get_results( $wpdb->prepare( $data_sql, $per_page, $offset ) ); // phpcs:ignore WordPress.DB.PreparedSQL
        }

        return array(
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $per_page,
            'pages'    => (int) ceil( $total / $per_page ),
        );
    }

    public static function purge( $days = 90 ) {
        global $wpdb;
        $table  = $wpdb->prefix . 'btbi_logs';
        $cutoff = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );
        $deleted = $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$table} WHERE created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL
            $cutoff
        ) );
        if ( $deleted > 0 ) {
            self::info( 'system', "Purged {$deleted} log entries older than {$days} days." );
        }
        return $deleted;
    }
}

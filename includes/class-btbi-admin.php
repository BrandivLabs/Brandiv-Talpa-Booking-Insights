<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Admin {

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
    }

    public static function register_menus() {
        $cap = 'btbi_view_stats';

        add_menu_page(
            __( 'Booking Insights', 'btbi' ),
            __( 'Booking Insights', 'btbi' ),
            $cap,
            'btbi-overview',
            array( __CLASS__, 'render_overview' ),
            'dashicons-chart-area',
            30
        );

        add_submenu_page( 'btbi-overview', __( 'Overview', 'btbi' ), __( 'Overview', 'btbi' ), $cap, 'btbi-overview', array( __CLASS__, 'render_overview' ) );
        add_submenu_page( 'btbi-overview', __( 'Abandoned Bookings', 'btbi' ), __( 'Abandoned', 'btbi' ), $cap, 'btbi-abandoned', array( __CLASS__, 'render_abandoned' ) );
        add_submenu_page( 'btbi-overview', __( 'Recovered Bookings', 'btbi' ), __( 'Recovered', 'btbi' ), $cap, 'btbi-recovered', array( __CLASS__, 'render_recovered' ) );
        add_submenu_page( 'btbi-overview', __( 'Lost Leads', 'btbi' ), __( 'Lost Leads', 'btbi' ), $cap, 'btbi-lost', array( __CLASS__, 'render_lost' ) );
        add_submenu_page( 'btbi-overview', __( 'Google Search Leads', 'btbi' ), __( 'Google Search', 'btbi' ), $cap, 'btbi-search', array( __CLASS__, 'render_search' ) );
        add_submenu_page( 'btbi-overview', __( 'Direct Leads', 'btbi' ), __( 'Direct Leads', 'btbi' ), $cap, 'btbi-direct', array( __CLASS__, 'render_direct' ) );
        add_submenu_page( 'btbi-overview', __( 'All Bookings', 'btbi' ), __( 'All Bookings', 'btbi' ), $cap, 'btbi-bookings', array( __CLASS__, 'render_bookings' ) );
        add_submenu_page( 'btbi-overview', __( 'Monthly Report', 'btbi' ), __( 'Monthly Report', 'btbi' ), $cap, 'btbi-report', array( __CLASS__, 'render_report' ) );
        add_submenu_page( 'btbi-overview', __( 'Logs', 'btbi' ), __( 'Logs', 'btbi' ), $cap, 'btbi-logs', array( __CLASS__, 'render_logs' ) );

        // Settings: admin only
        add_submenu_page( 'btbi-overview', __( 'Settings', 'btbi' ), __( 'Settings', 'btbi' ), 'btbi_manage', 'btbi-settings', array( __CLASS__, 'render_settings' ) );
    }

    public static function enqueue( $hook ) {
        if ( strpos( $hook, 'btbi-' ) === false ) {
            return;
        }

        wp_enqueue_style( 'btbi-admin', BTBI_URL . 'assets/css/admin.css', array(), BTBI_VERSION );

        $admin_data = array(
            'restUrl' => rest_url( 'btbi/v1/' ),
            'nonce'     => wp_create_nonce( 'wp_rest' ),
            'canManage' => current_user_can( 'btbi_manage' ),
            'today'     => wp_date( 'Y-m-d' ),
        );

        $is_overview = strpos( $hook, 'btbi-overview' ) !== false
                    || $hook === 'toplevel_page_btbi-overview';

        // The report and settings screens are plain server-rendered pages.
        if ( strpos( $hook, 'btbi-report' ) !== false || strpos( $hook, 'btbi-settings' ) !== false ) {
            return;
        }

        $screen = $is_overview ? 'dashboard' : 'screens';
        wp_enqueue_script( 'btbi-chartjs', BTBI_URL . 'assets/js/chart.umd.js', array(), '4.4.7', true );
        wp_enqueue_script( 'btbi-core', BTBI_URL . 'assets/js/core.js', array( 'btbi-chartjs', 'wp-i18n' ), BTBI_VERSION, true );
        wp_enqueue_script( "btbi-{$screen}", BTBI_URL . "assets/js/{$screen}.js", array( 'btbi-core' ), BTBI_VERSION, true );
        wp_localize_script( 'btbi-core', 'btbiAdmin', $admin_data );
        wp_set_script_translations( 'btbi-core', 'btbi', BTBI_DIR . 'languages' );
        wp_set_script_translations( "btbi-{$screen}", 'btbi', BTBI_DIR . 'languages' );
    }

    /** Opens the page: product bar with tabs, title, optional actions and the shared date range. */
    public static function page_start( $title, $intro = '', $with_range = true, $actions = '' ) {
        $tabs = array(
            'btbi-overview'  => __( 'Overview', 'btbi' ),
            'btbi-abandoned' => __( 'Abandoned', 'btbi' ),
            'btbi-recovered' => __( 'Recovered', 'btbi' ),
            'btbi-lost'      => __( 'Lost Leads', 'btbi' ),
            'btbi-search'    => __( 'Google Search', 'btbi' ),
            'btbi-direct'    => __( 'Direct Leads', 'btbi' ),
            'btbi-bookings'  => __( 'All Bookings', 'btbi' ),
            'btbi-report'    => __( 'Monthly Report', 'btbi' ),
            'btbi-logs'      => __( 'Logs', 'btbi' ),
        );
        if ( current_user_can( 'btbi_manage' ) ) {
            $tabs['btbi-settings'] = __( 'Settings', 'btbi' );
        }
        $current = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
        ?>
        <div class="wrap btbi-wrap">
        <div class="btbi-bar btbi-no-print">
            <a class="btbi-brand" href="<?php echo esc_url( admin_url( 'admin.php?page=btbi-overview' ) ); ?>">
                <svg viewBox="0 0 28 28" width="28" height="28" aria-hidden="true"><rect width="28" height="28" rx="7" fill="#257de0"/><path d="M7 20v-5M12 20V9M17 20v-8M22 20V6" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/></svg>
                <span><?php esc_html_e( 'Booking Insights', 'btbi' ); ?></span>
            </a>
            <nav class="btbi-nav" aria-label="<?php esc_attr_e( 'Booking Insights screens', 'btbi' ); ?>">
                <?php foreach ( $tabs as $slug => $label ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"<?php echo $slug === $current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
                <?php endforeach; ?>
            </nav>
            <script>(function (n) { var a = n.querySelector('[aria-current]'); if (a) n.scrollLeft = a.offsetLeft - n.offsetLeft - n.clientWidth / 2 + a.offsetWidth / 2; })(document.querySelector('.btbi-nav'));</script>
        </div>
        <div class="btbi-head btbi-no-print">
            <div>
                <h1><?php echo esc_html( $title ); ?></h1>
                <?php if ( $intro ) : ?><p><?php echo esc_html( $intro ); ?></p><?php endif; ?>
            </div>
            <?php if ( $actions ) : ?><div class="btbi-head__actions"><?php echo $actions; // phpcs:ignore WordPress.Security.EscapeOutput -- static markup from the templates ?></div><?php endif; ?>
        </div>
        <hr class="wp-header-end">
        <?php
        if ( $with_range ) {
            self::range_bar();
        }
    }

    private static function range_bar() {
        $presets = array(
            '7'          => __( '7 days', 'btbi' ),
            '30'         => __( '30 days', 'btbi' ),
            '90'         => __( '90 days', 'btbi' ),
            'this_month' => __( 'This month', 'btbi' ),
            'last_month' => __( 'Last month', 'btbi' ),
            'this_year'  => __( 'This year', 'btbi' ),
            '365'        => __( '12 months', 'btbi' ),
        );
        ?>
        <div class="btbi-range" id="btbi-range">
            <div class="btbi-seg" role="group" aria-label="<?php esc_attr_e( 'Date range', 'btbi' ); ?>">
                <?php foreach ( $presets as $key => $label ) : ?>
                    <button type="button" data-preset="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
                <?php endforeach; ?>
            </div>
            <div class="btbi-dates">
                <input type="date" id="btbi-from" aria-label="<?php esc_attr_e( 'From date', 'btbi' ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
                <span aria-hidden="true">–</span>
                <input type="date" id="btbi-to" aria-label="<?php esc_attr_e( 'To date', 'btbi' ); ?>" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
            </div>
        </div>
        <div class="btbi-alert" id="btbi-alert" role="alert" hidden></div>
        <?php
    }

    /** Channel filter listing every channel a website visit can have. */
    public static function channel_select() {
        ?>
        <select id="btbi-channel-filter" aria-label="<?php esc_attr_e( 'Filter by channel', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All Channels', 'btbi' ); ?></option>
            <?php foreach ( array_diff( BTBI_Bookings::manual_channels(), array( 'staff_phone' ) ) as $sub ) : ?>
                <option value="<?php echo esc_attr( $sub ); ?>"><?php echo esc_html( BTBI_Source::channel_sub_label( $sub ) ); ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    public static function tile( $id, $label, $lead = false, $note = '' ) {
        ?>
        <div class="btbi-kpi<?php echo $lead ? ' btbi-kpi--lead' : ''; ?>">
            <span class="btbi-kpi__label"><?php echo esc_html( $label ); ?></span>
            <span class="btbi-kpi__value" id="<?php echo esc_attr( $id ); ?>">—</span>
            <?php if ( $note ) : ?><span class="btbi-kpi__sub"><?php echo esc_html( $note ); ?></span><?php endif; ?>
        </div>
        <?php
    }

    /** Card with a chart, its legend and the "Show as table" switch. */
    public static function chart_card( $id, $title, $note = '', $class = '' ) {
        ?>
        <section class="btbi-card <?php echo esc_attr( $class ); ?>">
            <div class="btbi-card__head">
                <div><h2><?php echo esc_html( $title ); ?></h2><?php if ( $note ) : ?><p><?php echo esc_html( $note ); ?></p><?php endif; ?></div>
                <button type="button" class="btbi-link btbi-as-table" aria-pressed="false"><?php esc_html_e( 'Show as table', 'btbi' ); ?></button>
            </div>
            <div class="btbi-legend" data-legend="<?php echo esc_attr( $id ); ?>"></div>
            <div class="btbi-chart"><canvas id="<?php echo esc_attr( $id ); ?>" role="img" aria-label="<?php echo esc_attr( $title ); ?>"></canvas></div>
        </section>
        <?php
    }

    /** @param array $cols Label => true when the column holds numbers. */
    public static function table_open( $id, $cols ) {
        echo '<div class="btbi-scroll"><table class="btbi-table" id="' . esc_attr( $id ) . '"><thead><tr>';
        foreach ( $cols as $label => $numeric ) {
            echo '<th scope="col"' . ( $numeric ? ' class="num"' : '' ) . '>' . esc_html( $label ) . '</th>';
        }
        echo '</tr></thead><tbody></tbody></table></div>';
    }

    public static function pager() {
        echo '<nav class="btbi-pagination" id="btbi-pagination" aria-label="' . esc_attr__( 'Pagination', 'btbi' ) . '"></nav>';
    }

    // Screen renderers — load templates
    public static function render_overview()  { self::load_template( 'overview' ); }
    public static function render_abandoned() { self::load_template( 'abandoned' ); }
    public static function render_recovered() { self::load_template( 'recovered' ); }
    public static function render_lost()      { self::load_template( 'lost-leads' ); }
    public static function render_search()    { self::load_template( 'google-search' ); }
    public static function render_direct()    { self::load_template( 'direct-leads' ); }
    public static function render_bookings()  { self::load_template( 'all-bookings' ); }
    public static function render_logs()      { self::load_template( 'logs' ); }
    public static function render_report()    { self::load_template( 'report' ); }
    public static function render_settings()  { self::load_template( 'settings' ); }

    private static function load_template( $name ) {
        $file = BTBI_DIR . "templates/{$name}.php";
        if ( file_exists( $file ) ) {
            include $file;
        }
    }

    // REST endpoints for admin data
    public static function register_rest_routes() {
        $admin_args = array(
            'permission_callback' => function () {
                return current_user_can( 'btbi_view_stats' );
            },
        );

        register_rest_route( 'btbi/v1', '/logs', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_logs' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/recent-events', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_recent_events' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/overview-quick', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_overview_quick' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/overview', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_overview' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/trend', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_trend' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/funnel', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_funnel' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/channels', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_channels' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/heard', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_heard' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/heatmap', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_heatmap' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/landing-pages', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_landing_pages' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/stats/conversion', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_conversion' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/export/csv', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_export_csv' ),
        ) ) );

        // Lead screens
        register_rest_route( 'btbi/v1', '/leads/abandoned', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_abandoned' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/abandoned-kpis', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_abandoned_kpis' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/recovered', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_recovered' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/recovered-kpis', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_recovered_kpis' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/lost', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_lost' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/lost-kpis', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_lost_kpis' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/search', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_search_leads' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/search-kpis', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_search_kpis' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/search-pages', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_search_pages' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/search-queries', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_search_queries' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/search-trend', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_search_trend' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/direct', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_direct_leads' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/direct-kpis', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_direct_kpis' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/direct-breakdown', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_direct_breakdown' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/bookings', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_all_bookings' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/bookings-kpis', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_bookings_kpis' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/leads/trend/(?P<screen>abandoned|recovered|lost|direct|bookings)', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_lead_trend' ),
        ) ) );
        register_rest_route( 'btbi/v1', '/export/bookings', array_merge( $admin_args, array(
            'methods'  => 'GET',
            'callback' => array( __CLASS__, 'rest_export_bookings' ),
        ) ) );

        register_rest_route( 'btbi/v1', '/bookings/(?P<id>\d+)/attribute', array(
            'methods'             => 'POST',
            'callback'            => array( __CLASS__, 'rest_attribute_booking' ),
            'permission_callback' => function () {
                return current_user_can( 'btbi_manage' );
            },
            'args'                => array(
                'channel_sub' => array( 'required' => true, 'type' => 'string' ),
            ),
        ) );
    }

    public static function rest_attribute_booking( $request ) {
        $ok = BTBI_Bookings::set_manual( (int) $request['id'], sanitize_key( $request['channel_sub'] ) );
        if ( ! $ok ) {
            return new WP_Error( 'btbi_bad_channel', __( 'Unknown channel.', 'btbi' ), array( 'status' => 400 ) );
        }
        BTBI_Logger::info( 'system', "Booking #{$request['id']} manually attributed to {$request['channel_sub']}." );
        return new WP_REST_Response( array( 'ok' => true ), 200 );
    }

    private static function bookings_filters( $request ) {
        return array(
            'channel' => $request->get_param( 'channel' ),
            'search'  => $request->get_param( 'search' ),
        );
    }

    public static function rest_lead_trend( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::trend( $request['screen'], $from, $to, self::bookings_filters( $request ) ), 200 );
    }

    public static function rest_export_bookings( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        $full = current_user_can( 'btbi_manage' );

        $rows = BTBI_Leads::bookings_for_export( $from, $to, self::bookings_filters( $request ) );

        BTBI_Logger::info( 'system', sprintf( 'Bookings exported (%d rows, %s to %s, %s).', count( $rows ), $from, $to, $full ? 'full details' : 'masked' ) );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=bookings-' . $from . '-to-' . $to . '.csv' );

        $out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        fputcsv( $out, array( 'Booked', 'Appointment', 'Customer', 'Email', 'Phone', 'Service', 'Category', 'Practitioner', 'Value (EUR)', 'Channel', 'Attribution', 'Booked via', 'Heard about us', 'Landing page' ) );
        foreach ( $rows as $r ) {
            $c = BTBI_Bookings::customer_fields( $r, $full );
            fputcsv( $out, array_map( array( __CLASS__, 'csv_safe' ), array(
                $r->booked_at, $r->appointment_at, $c['customer_name'], $c['customer_email'], $c['customer_phone'],
                $r->service, $r->service_category, $r->practitioner, number_format( $r->value_cents / 100, 2, '.', '' ),
                BTBI_Source::channel_sub_label( $r->channel_sub ), $r->attribution_method, $r->source,
                $r->heard_about_us, $r->landing_path,
            ) ) );
        }
        fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        exit;
    }

    // Stops spreadsheet apps from running imported text as a formula.
    private static function csv_safe( $value ) {
        $value = (string) $value;
        return ( $value !== '' && strpbrk( $value[0], '=+-@' ) !== false ) ? "'" . $value : $value;
    }

    public static function rest_logs( $request ) {
        $result = BTBI_Logger::query( array(
            'type'     => $request->get_param( 'type' ),
            'severity' => $request->get_param( 'severity' ),
            'from'     => $request->get_param( 'from' ),
            'to'       => $request->get_param( 'to' ),
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) );
        return new WP_REST_Response( $result, 200 );
    }

    public static function rest_overview_quick( $request ) {
        global $wpdb;
        $table = btbi_table( 'sessions' );
        $row = $wpdb->get_row(
            "SELECT COUNT(*) as visits,
                    SUM(appt_clicks) as appt_clicks,
                    SUM(popup_opens) as popup_opens,
                    SUM(widget_interactions) as widget_interactions
             FROM {$table}" // phpcs:ignore WordPress.DB.PreparedSQL
        );
        return new WP_REST_Response( array(
            'visits'              => (int) ( $row->visits ?? 0 ),
            'appt_clicks'         => (int) ( $row->appt_clicks ?? 0 ),
            'popup_opens'         => (int) ( $row->popup_opens ?? 0 ),
            'widget_interactions' => (int) ( $row->widget_interactions ?? 0 ),
        ), 200 );
    }

    // Last 30 days including today, in the site's time zone (visits are stored in it).
    private static function default_from() {
        return gmdate( 'Y-m-d', strtotime( wp_date( 'Y-m-d' ) . ' -29 days' ) );
    }

    private static function parse_dates( $request ) {
        $from = $request->get_param( 'from' );
        $to   = $request->get_param( 'to' );
        if ( ! $from ) {
            $from = self::default_from();
        }
        if ( ! $to ) {
            $to = wp_date( 'Y-m-d' );
        }
        $valid = function ( $d ) {
            $dt = DateTime::createFromFormat( '!Y-m-d', (string) $d );
            return $dt && $dt->format( 'Y-m-d' ) === $d;
        };
        if ( ! $valid( $from ) ) {
            $from = self::default_from();
        }
        if ( ! $valid( $to ) ) {
            $to = wp_date( 'Y-m-d' );
        }
        if ( $from > $to ) {
            list( $from, $to ) = array( $to, $from );
        }
        return array( $from, $to );
    }

    private static function group_param( $request ) {
        $group = $request->get_param( 'group' );
        return in_array( $group, array( 'day', 'week', 'month' ), true ) ? $group : 'day';
    }

    public static function rest_overview( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        if ( $request->get_param( 'compare' ) === '1' ) {
            $data = BTBI_Stats::cached( 'kpis_compared', array( $from, $to ), array( 'BTBI_Stats', 'kpis_compared' ) );
        } else {
            $data = array( 'current' => BTBI_Stats::cached( 'kpis', array( $from, $to ), array( 'BTBI_Stats', 'kpis' ) ) );
        }
        return new WP_REST_Response( $data, 200 );
    }

    public static function rest_trend( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        $args = array( $from, $to, self::group_param( $request ) );
        $data = BTBI_Stats::cached( 'trend', $args, array( 'BTBI_Stats', 'trend' ) );
        if ( $request->get_param( 'compare' ) === '1' ) {
            $data['previous'] = BTBI_Stats::cached( 'previous_trend', $args, array( 'BTBI_Stats', 'previous_trend' ) );
        }
        return new WP_REST_Response( $data, 200 );
    }

    public static function rest_funnel( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Stats::cached( 'funnel', array( $from, $to ), array( 'BTBI_Stats', 'funnel' ) ), 200 );
    }

    public static function rest_channels( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Stats::cached( 'channels', array( $from, $to ), array( 'BTBI_Stats', 'channels' ) ), 200 );
    }

    public static function rest_heard( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Stats::cached( 'heard', array( $from, $to ), array( 'BTBI_Stats', 'heard_about_us' ) ), 200 );
    }

    public static function rest_heatmap( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Stats::cached( 'heatmap', array( $from, $to ), array( 'BTBI_Stats', 'heatmap' ) ), 200 );
    }

    public static function rest_landing_pages( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Stats::cached( 'landing', array( $from, $to ), array( 'BTBI_Stats', 'landing_pages' ) ), 200 );
    }

    public static function rest_conversion( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Stats::cached( 'conversion', array( $from, $to, self::group_param( $request ) ), array( 'BTBI_Stats', 'conversion_trend' ) ), 200 );
    }

    public static function rest_export_csv( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        $rows = BTBI_Stats::csv_daily( $from, $to );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=booking-insights-' . $from . '-to-' . $to . '.csv' );

        $out = fopen( 'php://output', 'w' );
        foreach ( $rows as $row ) {
            fputcsv( $out, $row );
        }
        fclose( $out );
        exit;
    }

    // --- Lead screen REST callbacks ---

    public static function rest_abandoned( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::abandoned( $from, $to, array(
            'channel'  => $request->get_param( 'channel' ),
            'status'   => $request->get_param( 'status' ),
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) ), 200 );
    }

    public static function rest_abandoned_kpis( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::abandoned_kpis( $from, $to, $request->get_param( 'channel' ) ), 200 );
    }

    public static function rest_recovered( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::recovered( $from, $to, array(
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) ), 200 );
    }

    public static function rest_recovered_kpis( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::recovered_kpis( $from, $to ), 200 );
    }

    public static function rest_lost( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::lost( $from, $to, array(
            'channel'  => $request->get_param( 'channel' ),
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) ), 200 );
    }

    public static function rest_lost_kpis( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::lost_kpis( $from, $to, $request->get_param( 'channel' ) ), 200 );
    }

    public static function rest_search_leads( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::search_leads( $from, $to, array(
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) ), 200 );
    }

    public static function rest_search_kpis( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::search_kpis( $from, $to ), 200 );
    }

    public static function rest_search_pages( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::search_landing_pages( $from, $to ), 200 );
    }

    public static function rest_search_queries( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::search_queries( $from, $to ), 200 );
    }

    public static function rest_search_trend( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::search_trend( $from, $to ), 200 );
    }

    public static function rest_direct_leads( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::direct_leads( $from, $to, array(
            'channel'  => $request->get_param( 'channel' ),
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) ), 200 );
    }

    public static function rest_direct_kpis( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::direct_kpis( $from, $to, $request->get_param( 'channel' ) ), 200 );
    }

    public static function rest_direct_breakdown( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::direct_subchannel_breakdown( $from, $to ), 200 );
    }

    public static function rest_all_bookings( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::all_bookings( $from, $to, array(
            'channel'  => $request->get_param( 'channel' ),
            'search'   => $request->get_param( 'search' ),
            'page'     => $request->get_param( 'page' ),
            'per_page' => $request->get_param( 'per_page' ),
        ) ), 200 );
    }

    public static function rest_bookings_kpis( $request ) {
        list( $from, $to ) = self::parse_dates( $request );
        return new WP_REST_Response( BTBI_Leads::bookings_kpis( $from, $to, self::bookings_filters( $request ) ), 200 );
    }

    public static function rest_recent_events( $request ) {
        global $wpdb;
        $limit = min( 500, max( 10, intval( $request->get_param( 'limit' ) ?: 100 ) ) );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT e.created_at, LEFT(e.session_key, 8) as sid_short, e.type, e.path, e.label, e.value
             FROM " . btbi_table( 'events' ) . " e
             ORDER BY e.created_at DESC
             LIMIT %d",
            $limit
        ) );
        return new WP_REST_Response( $rows, 200 );
    }
}

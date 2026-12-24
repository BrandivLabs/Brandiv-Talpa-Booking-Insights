<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start( __( 'Abandoned Bookings', 'btbi' ), __( 'Visitors who started booking and did not finish.', 'btbi' ) );
$statuses = array(
    ''          => __( 'All', 'btbi' ),
    'intent'    => __( 'Started booking', 'btbi' ),
    'abandoned' => __( 'Abandoned', 'btbi' ),
    'recovered' => __( 'Recovered', 'btbi' ),
    'lost'      => __( 'Lost', 'btbi' ),
);
?>
    <div class="btbi-filters"><?php BTBI_Admin::channel_select(); ?></div>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php
        BTBI_Admin::tile( 'kpi-total', __( 'Total Abandoned', 'btbi' ), true, __( 'Includes those later recovered or lost', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-rate', __( 'Recovery Rate', 'btbi' ), false, __( 'Came back and booked', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-popup', __( 'Avg time in booking window', 'btbi' ), false, __( 'minutes:seconds', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-page', __( 'Top Abandoning Page', 'btbi' ) );
        ?>
    </div>

    <?php BTBI_Admin::chart_card( 'chart-screen', __( 'Unfinished bookings over time', 'btbi' ), __( 'By the day the visit started. Under 24 hours old counts as "started booking"; after 30 days it counts as lost.', 'btbi' ) ); ?>

    <section class="btbi-card">
        <div class="btbi-card__head">
            <div><h2><?php esc_html_e( 'Visits', 'btbi' ); ?></h2></div>
            <div class="btbi-seg btbi-seg--small" id="btbi-status-filter" role="group" aria-label="<?php esc_attr_e( 'Filter by status', 'btbi' ); ?>">
                <?php foreach ( $statuses as $key => $label ) : ?>
                    <button type="button" data-status="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo $key === '' ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?> <em></em></button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        BTBI_Admin::table_open( 'btbi-leads-table', array(
            __( 'Date', 'btbi' )             => false,
            __( 'Visitor', 'btbi' )          => false,
            __( 'Source / Channel', 'btbi' ) => false,
            __( 'Landing Page', 'btbi' )     => false,
            __( 'Pages', 'btbi' )            => true,
            __( 'Time in window', 'btbi' )   => true,
            __( 'Last Seen', 'btbi' )        => false,
            __( 'Status', 'btbi' )           => false,
        ) );
        BTBI_Admin::pager();
        ?>
    </section>
</div>

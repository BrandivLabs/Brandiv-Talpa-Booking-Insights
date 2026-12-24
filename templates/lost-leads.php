<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start( __( 'Lost Leads', 'btbi' ), __( 'Started booking and did not return within 30 days.', 'btbi' ) );
?>
    <div class="btbi-filters"><?php BTBI_Admin::channel_select(); ?></div>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php
        BTBI_Admin::tile( 'kpi-revenue', __( 'Estimated Lost Revenue', 'btbi' ), true, __( 'Lost leads × average booking value', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-count', __( 'Lost Leads', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-channel', __( 'Top Losing Channel', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-page', __( 'Top Losing Page', 'btbi' ) );
        ?>
    </div>

    <?php BTBI_Admin::chart_card( 'chart-screen', __( 'Lost leads over time', 'btbi' ), __( 'By the day they were counted as lost, 30 days after the visit.', 'btbi' ) ); ?>

    <section class="btbi-card">
        <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Lost visits', 'btbi' ); ?></h2><p><?php esc_html_e( 'A higher engagement score means the visitor was closer to booking.', 'btbi' ); ?></p></div></div>
        <?php
        BTBI_Admin::table_open( 'btbi-leads-table', array(
            __( 'Date', 'btbi' )             => false,
            __( 'Source / Channel', 'btbi' ) => false,
            __( 'Landing Page', 'btbi' )     => false,
            __( 'Pages', 'btbi' )            => true,
            __( 'Time in window', 'btbi' )   => true,
            __( 'Engagement', 'btbi' )       => true,
        ) );
        BTBI_Admin::pager();
        ?>
    </section>
</div>

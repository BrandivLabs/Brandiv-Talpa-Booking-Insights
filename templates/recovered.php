<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start( __( 'Recovered Bookings', 'btbi' ), __( 'Visitors who left without booking, then came back and booked.', 'btbi' ) );
?>
    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php
        BTBI_Admin::tile( 'kpi-revenue', __( 'Recovered Revenue', 'btbi' ), true );
        BTBI_Admin::tile( 'kpi-count', __( 'Recovered', 'btbi' ), false, __( 'visits', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-days', __( 'Avg Days to Recover', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-rate', __( 'Recovery Rate', 'btbi' ), false, __( 'of unfinished bookings started in this period', 'btbi' ) );
        ?>
    </div>

    <?php BTBI_Admin::chart_card( 'chart-screen', __( 'Recovered over time', 'btbi' ), __( 'By the day they booked.', 'btbi' ) ); ?>

    <section class="btbi-card">
        <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Recovered visits', 'btbi' ); ?></h2></div></div>
        <?php
        BTBI_Admin::table_open( 'btbi-leads-table', array(
            __( 'Original Visit', 'btbi' )     => false,
            __( 'Recovery Date', 'btbi' )      => false,
            __( 'Days to Recover', 'btbi' )    => true,
            __( 'Source (Original)', 'btbi' )  => false,
            __( 'Source (Return)', 'btbi' )    => false,
            __( 'Service', 'btbi' )            => false,
            __( 'Value', 'btbi' )              => true,
            __( 'Landing (Original)', 'btbi' ) => false,
        ) );
        BTBI_Admin::pager();
        ?>
    </section>
</div>

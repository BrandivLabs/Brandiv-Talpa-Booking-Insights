<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start( __( 'Direct Leads', 'btbi' ), __( 'Visitors who typed the address, used a bookmark or came back.', 'btbi' ) );
?>
    <div class="btbi-filters">
        <select id="btbi-channel-filter" aria-label="<?php esc_attr_e( 'Filter by channel', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All Direct', 'btbi' ); ?></option>
            <option value="direct"><?php esc_html_e( 'Direct', 'btbi' ); ?></option>
            <option value="direct_wom"><?php esc_html_e( 'Word of Mouth', 'btbi' ); ?></option>
            <option value="direct_returning"><?php esc_html_e( 'Returning Customer', 'btbi' ); ?></option>
        </select>
    </div>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php
        BTBI_Admin::tile( 'kpi-revenue', __( 'Direct Revenue', 'btbi' ), true );
        BTBI_Admin::tile( 'kpi-bookings', __( 'Direct Bookings', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-visits', __( 'Direct Visits', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-rate', __( 'Conversion Rate', 'btbi' ), false, __( 'direct bookings ÷ direct visits', 'btbi' ) );
        ?>
    </div>

    <div class="btbi-grid">
        <?php BTBI_Admin::chart_card( 'chart-screen', __( 'Direct visits over time', 'btbi' ), '', 'btbi-span-7' ); ?>
        <section class="btbi-card btbi-span-5" id="btbi-breakdown-card">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Sub-channel Breakdown', 'btbi' ); ?></h2></div></div>
            <?php
            BTBI_Admin::table_open( 'btbi-breakdown-table', array(
                __( 'Sub-channel', 'btbi' )     => false,
                __( 'Visits', 'btbi' )          => true,
                __( 'Appt Clicks', 'btbi' )     => true,
                __( 'Started booking', 'btbi' ) => true,
            ) );
            ?>
        </section>
    </div>

    <section class="btbi-card">
        <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Direct Sessions', 'btbi' ); ?></h2></div></div>
        <?php
        BTBI_Admin::table_open( 'btbi-leads-table', array(
            __( 'Date', 'btbi' )         => false,
            __( 'Sub-channel', 'btbi' )  => false,
            __( 'Landing Page', 'btbi' ) => false,
            __( 'Pages', 'btbi' )        => true,
            __( 'Appt Clicks', 'btbi' )  => true,
            __( 'Window opens', 'btbi' ) => true,
            __( 'Interactions', 'btbi' ) => true,
            __( 'Status', 'btbi' )       => false,
        ) );
        BTBI_Admin::pager();
        ?>
    </section>
</div>

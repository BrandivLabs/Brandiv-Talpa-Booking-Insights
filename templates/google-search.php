<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start( __( 'Google Search Leads', 'btbi' ), __( 'From a Google search to a booking.', 'btbi' ) );
?>
    <?php if ( ! BTBI_GSC::is_configured() ) : ?>
        <div class="btbi-notice">
            <?php esc_html_e( 'Search Console is not connected, so Google clicks, impressions and search queries are empty. Website visits and bookings from search below are still tracked.', 'btbi' ); ?>
            <?php if ( current_user_can( 'btbi_manage' ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=btbi-settings#btbi-gsc' ) ); ?>"><?php esc_html_e( 'Connect it in Settings.', 'btbi' ); ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php BTBI_Admin::tile( 'kpi-revenue', __( 'Search Revenue', 'btbi' ), true ); ?>
        <?php BTBI_Admin::tile( 'kpi-bookings', __( 'Search Bookings', 'btbi' ) ); ?>
        <div class="btbi-kpi">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Search Visits', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-visits">—</span>
            <span class="btbi-kpi__sub" id="kpi-gsc"></span>
        </div>
        <?php BTBI_Admin::tile( 'kpi-rate', __( 'Conversion Rate', 'btbi' ), false, __( 'search bookings ÷ search visits', 'btbi' ) ); ?>
    </div>

    <div class="btbi-grid">
        <?php
        BTBI_Admin::chart_card( 'chart-screen', __( 'Search traffic trend', 'btbi' ), __( 'Google data arrives 2–3 days late.', 'btbi' ), 'btbi-span-8' );
        BTBI_Admin::chart_card( 'chart-impressions', __( 'Impressions', 'btbi' ), __( 'How often the site appeared in Google results.', 'btbi' ), 'btbi-span-4' );
        ?>
        <section class="btbi-card btbi-span-12">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Top landing pages from search', 'btbi' ); ?></h2><p><?php esc_html_e( 'Google clicks → site visits from search → appointment clicks → bookings, per page.', 'btbi' ); ?></p></div></div>
            <?php
            BTBI_Admin::table_open( 'btbi-search-pages', array(
                __( 'Page', 'btbi' )          => false,
                __( 'Impressions', 'btbi' )   => true,
                __( 'Google clicks', 'btbi' ) => true,
                __( 'Visits', 'btbi' )        => true,
                __( 'Appt clicks', 'btbi' )   => true,
                __( 'Bookings', 'btbi' )      => true,
                __( 'Revenue', 'btbi' )       => true,
                __( 'Conv %', 'btbi' )        => true,
            ) );
            ?>
        </section>
        <section class="btbi-card btbi-span-12">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Top search queries', 'btbi' ); ?></h2><p><?php esc_html_e( 'From Search Console. Google hides rare queries for privacy, so these add up to less than total clicks.', 'btbi' ); ?></p></div></div>
            <?php
            BTBI_Admin::table_open( 'btbi-search-queries', array(
                __( 'Query', 'btbi' )        => false,
                __( 'Clicks', 'btbi' )       => true,
                __( 'Impressions', 'btbi' )  => true,
                __( 'CTR', 'btbi' )          => true,
                __( 'Avg position', 'btbi' ) => true,
            ) );
            ?>
        </section>
    </div>

    <section class="btbi-card">
        <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Search sessions', 'btbi' ); ?></h2></div></div>
        <?php
        BTBI_Admin::table_open( 'btbi-leads-table', array(
            __( 'Date', 'btbi' )         => false,
            __( 'Source', 'btbi' )       => false,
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

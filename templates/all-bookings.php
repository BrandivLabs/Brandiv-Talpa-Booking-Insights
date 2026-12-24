<?php
defined( 'ABSPATH' ) || exit;
$import = current_user_can( 'btbi_manage' )
    ? '<a class="btbi-btn btbi-btn--primary" href="' . esc_url( admin_url( 'admin.php?page=btbi-settings#btbi-bookings-import' ) ) . '">' . esc_html__( 'Import bookings', 'btbi' ) . '</a>'
    : '';
BTBI_Admin::page_start(
    __( 'All Bookings', 'btbi' ),
    __( 'Every booking imported from Doctena, with the channel that brought it.', 'btbi' ),
    true,
    '<button type="button" class="btbi-btn" id="btbi-export-bookings">' . esc_html__( 'Export CSV', 'btbi' ) . '</button>' . $import
);
?>
    <div class="btbi-filters">
        <input type="search" id="btbi-search" aria-label="<?php esc_attr_e( 'Search bookings', 'btbi' ); ?>" placeholder="<?php esc_attr_e( 'Search service, practitioner, page…', 'btbi' ); ?>">
        <select id="btbi-channel-filter" aria-label="<?php esc_attr_e( 'Filter by channel', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All Channels', 'btbi' ); ?></option>
            <option value="seo_maps"><?php esc_html_e( 'SEO & Maps', 'btbi' ); ?></option>
            <option value="direct"><?php esc_html_e( 'Direct', 'btbi' ); ?></option>
            <option value="staff_phone"><?php esc_html_e( 'Staff / Phone', 'btbi' ); ?></option>
            <option value="other"><?php esc_html_e( 'Other', 'btbi' ); ?></option>
        </select>
        <select id="btbi-per-page" aria-label="<?php esc_attr_e( 'Rows per page', 'btbi' ); ?>">
            <option value="25"><?php esc_html_e( '25 per page', 'btbi' ); ?></option>
            <option value="50"><?php esc_html_e( '50 per page', 'btbi' ); ?></option>
            <option value="100"><?php esc_html_e( '100 per page', 'btbi' ); ?></option>
        </select>
    </div>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php
        BTBI_Admin::tile( 'kpi-revenue', __( 'Revenue', 'btbi' ), true );
        BTBI_Admin::tile( 'kpi-total', __( 'Total Bookings', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-avg', __( 'Avg Booking Value', 'btbi' ) );
        BTBI_Admin::tile( 'kpi-service', __( 'Top Service', 'btbi' ) );
        ?>
    </div>

    <?php BTBI_Admin::chart_card( 'chart-screen', __( 'Bookings over time', 'btbi' ) ); ?>

    <section class="btbi-card">
        <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Bookings', 'btbi' ); ?></h2>
            <p><?php
            echo esc_html( current_user_can( 'btbi_manage' )
                ? __( 'Change a booking\'s channel with the dropdown if the automatic match is wrong. Bookings with no matching website visit are counted as Staff / Phone. Search covers service, practitioner, channel, "heard about us" and landing page (patient details are encrypted, so they are not searchable).', 'btbi' )
                : __( 'Full customer details are only visible to administrators.', 'btbi' ) );
            ?></p>
        </div></div>
        <?php
        BTBI_Admin::table_open( 'btbi-leads-table', array(
            __( 'Booked', 'btbi' )         => false,
            __( 'Customer', 'btbi' )       => false,
            __( 'Service', 'btbi' )        => false,
            __( 'Practitioner', 'btbi' )   => false,
            __( 'Value', 'btbi' )          => true,
            __( 'Channel', 'btbi' )        => false,
            __( 'Heard About Us', 'btbi' ) => false,
            __( 'Landing Page', 'btbi' )   => false,
        ) );
        BTBI_Admin::pager();
        ?>
    </section>
</div>

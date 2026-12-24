<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'All Bookings', 'btbi' ); ?></h1>
        <div class="btbi-controls">
            <select id="btbi-preset">
                <option value="7">Last 7 days</option>
                <option value="30" selected>Last 30 days</option>
                <option value="90">Last 90 days</option>
                <option value="custom">Custom</option>
            </select>
            <input type="date" id="btbi-from" class="btbi-date-input" value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '-30 days' ) ) ); ?>">
            <input type="date" id="btbi-to" class="btbi-date-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
        </div>
    </div>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <div class="btbi-kpi btbi-kpi--blue"><span class="btbi-kpi__label"><?php esc_html_e( 'Total Bookings', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-total">—</span></div>
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Revenue', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-revenue">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Avg Booking Value', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-avg">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Top Service', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-service" style="font-size:14px;">—</span></div>
    </div>

    <div class="btbi-filters">
        <input type="text" id="btbi-search" placeholder="<?php esc_attr_e( 'Search service, source...', 'btbi' ); ?>" style="width:200px;padding:4px 8px;">
        <select id="btbi-channel-filter">
            <option value=""><?php esc_html_e( 'All Channels', 'btbi' ); ?></option>
            <option value="seo_maps">SEO & Maps</option>
            <option value="direct">Direct</option>
            <option value="staff_phone">Staff / Phone</option>
            <option value="other">Other</option>
        </select>
        <select id="btbi-per-page">
            <option value="25">25 per page</option>
            <option value="50">50 per page</option>
            <option value="100">100 per page</option>
        </select>
        <button type="button" class="button" id="btbi-export-bookings"><?php esc_html_e( 'Export CSV', 'btbi' ); ?></button>
    </div>

    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Booked', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Customer', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Service', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Practitioner', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Value', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Channel', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Heard About Us', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <div class="btbi-pagination" id="btbi-pagination"></div>

    <?php if ( current_user_can( 'btbi_manage' ) ) : ?>
    <p class="btbi-note"><?php esc_html_e( 'Change a booking\'s channel with the dropdown if the automatic match is wrong. Bookings with no matching website visit are counted as Staff / Phone. Search covers service, practitioner, channel, "heard about us" and landing page (patient details are encrypted, so they are not searchable).', 'btbi' ); ?></p>
    <?php else : ?>
    <p class="btbi-note"><?php esc_html_e( 'Full customer details are only visible to administrators.', 'btbi' ); ?></p>
    <?php endif; ?>
</div>

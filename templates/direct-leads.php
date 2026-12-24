<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Direct Leads', 'btbi' ); ?></h1>
        <div class="btbi-controls">
            <select id="btbi-preset" aria-label="<?php esc_attr_e( 'Date range', 'btbi' ); ?>">
                <option value="7"><?php esc_html_e( 'Last 7 days', 'btbi' ); ?></option>
                <option value="30" selected><?php esc_html_e( 'Last 30 days', 'btbi' ); ?></option>
                <option value="90"><?php esc_html_e( 'Last 90 days', 'btbi' ); ?></option>
                <option value="custom"><?php esc_html_e( 'Custom', 'btbi' ); ?></option>
            </select>
            <input type="date" id="btbi-from" aria-label="<?php esc_attr_e( 'From date', 'btbi' ); ?>" class="btbi-date-input" value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '-30 days' ) ) ); ?>">
            <input type="date" id="btbi-to" aria-label="<?php esc_attr_e( 'To date', 'btbi' ); ?>" class="btbi-date-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
        </div>
    </div>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Direct Visits', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-visits">—</span></div>
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Direct Bookings', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-bookings">—</span></div>
        <div class="btbi-kpi btbi-kpi--blue"><span class="btbi-kpi__label"><?php esc_html_e( 'Direct Revenue', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-revenue">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Conversion Rate', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-rate">—</span></div>
    </div>

    <div class="btbi-card" id="btbi-breakdown-card" style="margin-bottom:20px;">
        <h3><?php esc_html_e( 'Sub-channel Breakdown', 'btbi' ); ?></h3>
        <table class="btbi-table widefat striped" id="btbi-breakdown-table">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e( 'Sub-channel', 'btbi' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Visits', 'btbi' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Appt Clicks', 'btbi' ); ?></th>
                    <th scope="col"><?php esc_html_e( 'Intents', 'btbi' ); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <div class="btbi-filters">
        <select id="btbi-channel-filter" aria-label="<?php esc_attr_e( 'Filter by channel', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All Direct', 'btbi' ); ?></option>
            <option value="direct"><?php esc_html_e( 'Direct', 'btbi' ); ?></option>
            <option value="direct_wom"><?php esc_html_e( 'Word of Mouth', 'btbi' ); ?></option>
            <option value="direct_returning"><?php esc_html_e( 'Returning Customer', 'btbi' ); ?></option>
        </select>
    </div>

    <h3><?php esc_html_e( 'Direct Sessions', 'btbi' ); ?></h3>
    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Sub-channel', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Pages', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Appt Clicks', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Popup Opens', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Interactions', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Intent', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Status', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <nav class="btbi-pagination" id="btbi-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'btbi' ); ?>"></nav>
</div>

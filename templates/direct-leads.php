<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Direct Leads', 'btbi' ); ?></h1>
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
                    <th><?php esc_html_e( 'Sub-channel', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Visits', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Appt Clicks', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Intents', 'btbi' ); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <div class="btbi-filters">
        <select id="btbi-channel-filter">
            <option value=""><?php esc_html_e( 'All Direct', 'btbi' ); ?></option>
            <option value="direct">Direct</option>
            <option value="direct_wom">Word of Mouth</option>
            <option value="direct_returning">Returning Customer</option>
        </select>
    </div>

    <h3><?php esc_html_e( 'Direct Sessions', 'btbi' ); ?></h3>
    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Sub-channel', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Pages', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Appt Clicks', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Popup Opens', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Interactions', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Intent', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Status', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <div class="btbi-pagination" id="btbi-pagination"></div>
</div>

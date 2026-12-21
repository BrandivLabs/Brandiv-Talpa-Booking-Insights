<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Google Search Leads', 'btbi' ); ?></h1>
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
        <div class="btbi-kpi btbi-kpi--blue"><span class="btbi-kpi__label"><?php esc_html_e( 'Search Visits', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-visits">—</span></div>
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Search Bookings', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-bookings">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Search Revenue', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-revenue">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Conversion Rate', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-rate">—</span></div>
    </div>

    <div class="btbi-card" style="margin-bottom:20px;">
        <h3><?php esc_html_e( 'Top Landing Pages (Organic)', 'btbi' ); ?></h3>
        <table class="btbi-table widefat striped" id="btbi-search-pages">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Page', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Visits', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Appt Clicks', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Intents', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Bookings', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Revenue', 'btbi' ); ?></th>
                    <th><?php esc_html_e( 'Conversion %', 'btbi' ); ?></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <h3><?php esc_html_e( 'Search Sessions', 'btbi' ); ?></h3>
    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Source', 'btbi' ); ?></th>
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

    <p class="btbi-note"><?php esc_html_e( 'Search Console query data will be available after connecting the GSC API in Phase 4.', 'btbi' ); ?></p>
</div>

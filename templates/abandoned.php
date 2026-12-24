<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Abandoned Bookings', 'btbi' ); ?></h1>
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
        <div class="btbi-kpi btbi-kpi--orange"><span class="btbi-kpi__label"><?php esc_html_e( 'Total Abandoned', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-total">—</span></div>
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Recovery Rate', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-rate">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Avg Time in Popup', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-popup">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Top Abandoning Page', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-page" style="font-size:14px;">—</span></div>
    </div>

    <div class="btbi-filters">
        <select id="btbi-channel-filter" aria-label="<?php esc_attr_e( 'Filter by channel', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All Channels', 'btbi' ); ?></option>
            <option value="seo_organic"><?php esc_html_e( 'SEO (Organic)', 'btbi' ); ?></option>
            <option value="maps"><?php esc_html_e( 'Maps', 'btbi' ); ?></option>
            <option value="direct"><?php esc_html_e( 'Direct', 'btbi' ); ?></option>
            <option value="social"><?php esc_html_e( 'Social', 'btbi' ); ?></option>
            <option value="paid_google"><?php esc_html_e( 'Google Ads', 'btbi' ); ?></option>
            <option value="referral"><?php esc_html_e( 'Referral', 'btbi' ); ?></option>
        </select>
        <select id="btbi-status-filter" aria-label="<?php esc_attr_e( 'Filter by status', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All Statuses', 'btbi' ); ?></option>
            <option value="abandoned"><?php esc_html_e( 'Abandoned', 'btbi' ); ?></option>
            <option value="recovered"><?php esc_html_e( 'Recovered', 'btbi' ); ?></option>
            <option value="lost"><?php esc_html_e( 'Lost', 'btbi' ); ?></option>
        </select>
    </div>

    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Visitor', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Source / Channel', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Pages', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Time in Popup', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Last Seen', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Status', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <nav class="btbi-pagination" id="btbi-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'btbi' ); ?>"></nav>
</div>

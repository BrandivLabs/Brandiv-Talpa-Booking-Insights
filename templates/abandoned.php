<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Abandoned Bookings', 'btbi' ); ?></h1>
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
        <div class="btbi-kpi btbi-kpi--orange"><span class="btbi-kpi__label"><?php esc_html_e( 'Total Abandoned', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-total">—</span></div>
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Recovery Rate', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-rate">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Avg Time in Popup', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-popup">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Top Abandoning Page', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-page" style="font-size:14px;">—</span></div>
    </div>

    <div class="btbi-filters">
        <select id="btbi-channel-filter">
            <option value=""><?php esc_html_e( 'All Channels', 'btbi' ); ?></option>
            <option value="seo_organic">SEO (Organic)</option>
            <option value="maps">Maps</option>
            <option value="direct">Direct</option>
            <option value="social">Social</option>
            <option value="paid_google">Google Ads</option>
            <option value="referral">Referral</option>
        </select>
        <select id="btbi-status-filter">
            <option value=""><?php esc_html_e( 'All Statuses', 'btbi' ); ?></option>
            <option value="abandoned"><?php esc_html_e( 'Abandoned', 'btbi' ); ?></option>
            <option value="recovered"><?php esc_html_e( 'Recovered', 'btbi' ); ?></option>
            <option value="lost"><?php esc_html_e( 'Lost', 'btbi' ); ?></option>
        </select>
    </div>

    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Visitor', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Source / Channel', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Pages', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Time in Popup', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Last Seen', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Status', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <div class="btbi-pagination" id="btbi-pagination"></div>
</div>

<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Recovered Bookings', 'btbi' ); ?></h1>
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
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Recovered', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-count">—</span></div>
        <div class="btbi-kpi btbi-kpi--blue"><span class="btbi-kpi__label"><?php esc_html_e( 'Recovered Revenue', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-revenue">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Avg Days to Recover', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-days">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Recovery Rate', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-rate">—</span></div>
    </div>

    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Original Visit', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Recovery Date', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Days to Recover', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Source (Original)', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Source (Return)', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Service', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Value', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Landing (Original)', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <div class="btbi-pagination" id="btbi-pagination"></div>
</div>

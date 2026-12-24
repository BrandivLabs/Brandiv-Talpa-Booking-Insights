<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Logs', 'btbi' ); ?></h1>

    <div class="btbi-tabs" id="btbi-log-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Log type', 'btbi' ); ?>">
        <button class="btbi-tab active" role="tab" aria-selected="true" data-type=""><?php esc_html_e( 'All', 'btbi' ); ?></button>
        <button class="btbi-tab" role="tab" aria-selected="false" data-type="tracking"><?php esc_html_e( 'Tracking', 'btbi' ); ?></button>
        <button class="btbi-tab" role="tab" aria-selected="false" data-type="import"><?php esc_html_e( 'Imports', 'btbi' ); ?></button>
        <button class="btbi-tab" role="tab" aria-selected="false" data-type="sync"><?php esc_html_e( 'Search Console', 'btbi' ); ?></button>
        <button class="btbi-tab" role="tab" aria-selected="false" data-type="system"><?php esc_html_e( 'System', 'btbi' ); ?></button>
    </div>

    <div class="btbi-filters">
        <select id="btbi-log-severity" aria-label="<?php esc_attr_e( 'Filter by severity', 'btbi' ); ?>">
            <option value=""><?php esc_html_e( 'All severities', 'btbi' ); ?></option>
            <option value="info"><?php esc_html_e( 'Info', 'btbi' ); ?></option>
            <option value="warning"><?php esc_html_e( 'Warning', 'btbi' ); ?></option>
            <option value="error"><?php esc_html_e( 'Error', 'btbi' ); ?></option>
        </select>
        <input type="date" id="btbi-log-from" aria-label="<?php esc_attr_e( 'From date', 'btbi' ); ?>" />
        <input type="date" id="btbi-log-to" aria-label="<?php esc_attr_e( 'To date', 'btbi' ); ?>" />
        <button class="button" id="btbi-log-filter"><?php esc_html_e( 'Filter', 'btbi' ); ?></button>
    </div>

    <table class="btbi-table widefat striped" id="btbi-logs-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e( 'Time', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Type', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Severity', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Message', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>

    <nav class="btbi-pagination" id="btbi-log-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'btbi' ); ?>"></nav>

    <h2><?php esc_html_e( 'Recent Tracking Events', 'btbi' ); ?></h2>
    <table class="btbi-table widefat striped" id="btbi-events-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e( 'Time', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Session', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Event', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Path', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Label', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Value', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

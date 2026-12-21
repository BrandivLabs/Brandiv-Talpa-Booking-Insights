<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Logs', 'btbi' ); ?></h1>

    <div class="btbi-tabs" id="btbi-log-tabs">
        <button class="btbi-tab active" data-type=""><?php esc_html_e( 'All', 'btbi' ); ?></button>
        <button class="btbi-tab" data-type="tracking"><?php esc_html_e( 'Tracking', 'btbi' ); ?></button>
        <button class="btbi-tab" data-type="import"><?php esc_html_e( 'Imports', 'btbi' ); ?></button>
        <button class="btbi-tab" data-type="sync"><?php esc_html_e( 'Search Console', 'btbi' ); ?></button>
        <button class="btbi-tab" data-type="system"><?php esc_html_e( 'System', 'btbi' ); ?></button>
    </div>

    <div class="btbi-filters">
        <select id="btbi-log-severity">
            <option value=""><?php esc_html_e( 'All severities', 'btbi' ); ?></option>
            <option value="info"><?php esc_html_e( 'Info', 'btbi' ); ?></option>
            <option value="warning"><?php esc_html_e( 'Warning', 'btbi' ); ?></option>
            <option value="error"><?php esc_html_e( 'Error', 'btbi' ); ?></option>
        </select>
        <input type="date" id="btbi-log-from" />
        <input type="date" id="btbi-log-to" />
        <button class="button" id="btbi-log-filter"><?php esc_html_e( 'Filter', 'btbi' ); ?></button>
    </div>

    <table class="btbi-table widefat striped" id="btbi-logs-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Time', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Type', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Severity', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Message', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>

    <div class="btbi-pagination" id="btbi-log-pagination"></div>

    <h2><?php esc_html_e( 'Recent Tracking Events', 'btbi' ); ?></h2>
    <table class="btbi-table widefat striped" id="btbi-events-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Time', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Session', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Event', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Path', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Label', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Value', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

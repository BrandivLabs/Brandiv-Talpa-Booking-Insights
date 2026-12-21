<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Abandoned Bookings', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Visitors who started booking but did not complete. Full screen coming in Phase 3.', 'btbi' ); ?></p>

    <?php
    global $wpdb;
    $table = btbi_table( 'sessions' );
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE lead_status = 'abandoned'" ); // phpcs:ignore
    $recent = $wpdb->get_results(
        "SELECT session_key, started_at, landing_path, source_name, channel_sub, popup_ms, last_seen
         FROM {$table} WHERE lead_status = 'abandoned' ORDER BY started_at DESC LIMIT 50" // phpcs:ignore
    );
    ?>

    <div class="btbi-kpi-row">
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Total Abandoned', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $count ); ?></span></div>
    </div>

    <table class="btbi-table widefat striped">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Session', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Source', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Time in Popup', 'btbi' ); ?></th>
                <th><?php esc_html_e( 'Last Seen', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $recent as $row ) : ?>
            <tr>
                <td><?php echo esc_html( $row->started_at ); ?></td>
                <td><code><?php echo esc_html( substr( $row->session_key, 0, 8 ) ); ?></code></td>
                <td><span class="btbi-badge btbi-badge--<?php echo esc_attr( $row->channel_sub ); ?>"><?php echo esc_html( BTBI_Source::channel_sub_label( $row->channel_sub ) ); ?></span></td>
                <td><?php echo esc_html( $row->landing_path ); ?></td>
                <td><?php echo esc_html( $row->popup_ms ? gmdate( 'i:s', (int) ( $row->popup_ms / 1000 ) ) : '—' ); ?></td>
                <td><?php echo esc_html( human_time_diff( strtotime( $row->last_seen ) ) . ' ago' ); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if ( empty( $recent ) ) : ?>
            <tr><td colspan="6"><?php esc_html_e( 'No abandoned bookings yet.', 'btbi' ); ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

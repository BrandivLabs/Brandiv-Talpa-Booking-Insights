<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Recovered Bookings', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Previously abandoned visitors who came back and booked. Full screen coming in Phase 3.', 'btbi' ); ?></p>

    <?php
    global $wpdb;
    $table = btbi_table( 'sessions' );
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE lead_status = 'recovered'" ); // phpcs:ignore
    ?>

    <div class="btbi-kpi-row">
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Recovered', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $count ); ?></span></div>
    </div>

    <p><?php esc_html_e( 'Detailed recovery tracking with revenue data will be available after Doctena import is configured (Phase 5).', 'btbi' ); ?></p>
</div>

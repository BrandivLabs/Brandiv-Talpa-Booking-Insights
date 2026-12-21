<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — All Bookings', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Confirmed bookings with channel attribution. Requires Doctena import (Phase 5).', 'btbi' ); ?></p>

    <?php
    global $wpdb;
    $table = btbi_table( 'bookings' );
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore
    ?>

    <div class="btbi-kpi-row">
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Total Bookings', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $count ); ?></span></div>
    </div>

    <?php if ( $count === 0 ) : ?>
        <div class="btbi-empty">
            <p><?php esc_html_e( 'No bookings imported yet. Go to Settings to import a Doctena CSV, or bookings will appear automatically once Doctena tracking is configured.', 'btbi' ); ?></p>
        </div>
    <?php endif; ?>
</div>

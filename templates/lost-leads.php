<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Lost Leads', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Abandoned visitors who never returned (30+ days). Full screen coming in Phase 3.', 'btbi' ); ?></p>

    <?php
    global $wpdb;
    $table    = btbi_table( 'sessions' );
    $count    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE lead_status = 'lost'" ); // phpcs:ignore
    $avg_val  = (int) BTBI_Settings::get( 'avg_booking_value', 8000 );
    $est_lost = $count * $avg_val / 100;
    ?>

    <div class="btbi-kpi-row">
        <div class="btbi-kpi btbi-kpi--red"><span class="btbi-kpi__label"><?php esc_html_e( 'Lost Leads', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $count ); ?></span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Estimated Lost Revenue', 'btbi' ); ?></span><span class="btbi-kpi__value">&euro;<?php echo esc_html( number_format( $est_lost, 0, ',', '.' ) ); ?></span></div>
    </div>

    <p><?php esc_html_e( 'Detailed lost lead analysis with engagement scores will be available in Phase 3.', 'btbi' ); ?></p>
</div>

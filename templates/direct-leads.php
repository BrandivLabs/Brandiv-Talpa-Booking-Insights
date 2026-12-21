<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Direct Leads', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Direct traffic: typed URL, word of mouth, returning customers. Full screen coming in Phase 3.', 'btbi' ); ?></p>

    <?php
    global $wpdb;
    $table = btbi_table( 'sessions' );
    $stats = $wpdb->get_row(
        "SELECT COUNT(*) as visits, SUM(appt_clicks) as clicks, SUM(widget_interactions) as interactions
         FROM {$table} WHERE channel_group = 'direct'" // phpcs:ignore
    );
    ?>

    <div class="btbi-kpi-row">
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Direct Visits', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $stats->visits ?? 0 ); ?></span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Appointment Clicks', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $stats->clicks ?? 0 ); ?></span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Started Booking', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $stats->interactions ?? 0 ); ?></span></div>
    </div>
</div>

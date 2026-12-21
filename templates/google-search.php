<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Google Search Leads', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Organic search traffic and conversions. Search Console data coming in Phase 4.', 'btbi' ); ?></p>

    <?php
    global $wpdb;
    $table = btbi_table( 'sessions' );
    $stats = $wpdb->get_row(
        "SELECT COUNT(*) as visits, SUM(appt_clicks) as clicks, SUM(widget_interactions) as interactions
         FROM {$table} WHERE source_type = 'organic'" // phpcs:ignore
    );
    ?>

    <div class="btbi-kpi-row">
        <div class="btbi-kpi btbi-kpi--blue"><span class="btbi-kpi__label"><?php esc_html_e( 'Search Visits', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $stats->visits ?? 0 ); ?></span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Appointment Clicks', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $stats->clicks ?? 0 ); ?></span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Started Booking', 'btbi' ); ?></span><span class="btbi-kpi__value"><?php echo esc_html( $stats->interactions ?? 0 ); ?></span></div>
    </div>

    <p><?php esc_html_e( 'Search Console queries and landing page analysis will be available after the API is connected in Phase 4.', 'btbi' ); ?></p>
</div>

<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Overview', 'btbi' ); ?></h1>
    <p class="description"><?php esc_html_e( 'Full dashboard coming in Phase 2. Tracking is active — check the Logs tab to see incoming events.', 'btbi' ); ?></p>

    <div class="btbi-kpi-row" id="btbi-overview-kpis">
        <div class="btbi-kpi btbi-kpi--blue">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Total Visits', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-visits">—</span>
        </div>
        <div class="btbi-kpi">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Appointment Clicks', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-clicks">—</span>
        </div>
        <div class="btbi-kpi">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Popup Opens', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-popups">—</span>
        </div>
        <div class="btbi-kpi">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Started Booking', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-interactions">—</span>
        </div>
    </div>

    <p class="btbi-note"><?php esc_html_e( 'These numbers update in real time from the tracking tables. Full charts, funnel and revenue breakdown will be built in Phase 2.', 'btbi' ); ?></p>
</div>

<script>
(function () {
    if (!window.btbiAdmin) return;
    var url = btbiAdmin.restUrl + 'stats/overview-quick';
    fetch(url, { headers: { 'X-WP-Nonce': btbiAdmin.nonce } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            document.getElementById('kpi-visits').textContent = d.visits || 0;
            document.getElementById('kpi-clicks').textContent = d.appt_clicks || 0;
            document.getElementById('kpi-popups').textContent = d.popup_opens || 0;
            document.getElementById('kpi-interactions').textContent = d.widget_interactions || 0;
        })
        .catch(function () { /* silent */ });
})();
</script>

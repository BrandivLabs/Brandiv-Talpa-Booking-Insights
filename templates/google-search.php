<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Google Search Leads', 'btbi' ); ?></h1>
        <div class="btbi-controls">
            <select id="btbi-preset" aria-label="<?php esc_attr_e( 'Date range', 'btbi' ); ?>">
                <option value="7"><?php esc_html_e( 'Last 7 days', 'btbi' ); ?></option>
                <option value="30" selected><?php esc_html_e( 'Last 30 days', 'btbi' ); ?></option>
                <option value="90"><?php esc_html_e( 'Last 90 days', 'btbi' ); ?></option>
                <option value="365"><?php esc_html_e( 'Last 12 months', 'btbi' ); ?></option>
                <option value="custom"><?php esc_html_e( 'Custom', 'btbi' ); ?></option>
            </select>
            <input type="date" id="btbi-from" aria-label="<?php esc_attr_e( 'From date', 'btbi' ); ?>" class="btbi-date-input" value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '-30 days' ) ) ); ?>">
            <input type="date" id="btbi-to" aria-label="<?php esc_attr_e( 'To date', 'btbi' ); ?>" class="btbi-date-input" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>">
        </div>
    </div>

    <?php if ( ! BTBI_GSC::is_configured() ) : ?>
        <div class="notice notice-info inline">
            <p>
                <?php esc_html_e( 'Search Console is not connected, so Google clicks, impressions and search queries are empty. Website visits and bookings from search below are still tracked.', 'btbi' ); ?>
                <?php if ( current_user_can( 'btbi_manage' ) ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=btbi-settings#btbi-gsc' ) ); ?>"><?php esc_html_e( 'Connect it in Settings.', 'btbi' ); ?></a>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <div class="btbi-kpi btbi-kpi--blue">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Search Visits', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-visits">—</span>
            <span class="btbi-kpi__sub" id="kpi-gsc"></span>
        </div>
        <div class="btbi-kpi btbi-kpi--green"><span class="btbi-kpi__label"><?php esc_html_e( 'Search Bookings', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-bookings">—</span></div>
        <div class="btbi-kpi"><span class="btbi-kpi__label"><?php esc_html_e( 'Search Revenue', 'btbi' ); ?></span><span class="btbi-kpi__value" id="kpi-revenue">—</span></div>
        <div class="btbi-kpi">
            <span class="btbi-kpi__label"><?php esc_html_e( 'Conversion Rate', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-rate">—</span>
            <span class="btbi-kpi__sub btbi-muted"><?php esc_html_e( 'search bookings ÷ search visits', 'btbi' ); ?></span>
        </div>
    </div>

    <div class="btbi-card" style="margin-bottom:20px;">
        <h3><?php esc_html_e( 'Search traffic trend', 'btbi' ); ?></h3>
        <p class="btbi-card__sub"><?php esc_html_e( 'Google clicks (Search Console) vs visits from search engines recorded on the site, and bookings from search. Google data arrives 2–3 days late.', 'btbi' ); ?></p>
        <canvas id="chart-search-trend" role="img" aria-label="<?php esc_attr_e( 'Search traffic trend chart', 'btbi' ); ?>" height="90"></canvas>
    </div>

    <div class="btbi-grid">
        <div class="btbi-card">
            <h3><?php esc_html_e( 'Top search queries', 'btbi' ); ?></h3>
            <p class="btbi-card__sub"><?php esc_html_e( 'From Search Console. Google hides rare queries for privacy, so these add up to less than total clicks.', 'btbi' ); ?></p>
            <table class="btbi-table widefat striped" id="btbi-search-queries">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e( 'Query', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Clicks', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Impressions', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'CTR', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Avg position', 'btbi' ); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>

        <div class="btbi-card">
            <h3><?php esc_html_e( 'Top landing pages from search', 'btbi' ); ?></h3>
            <p class="btbi-card__sub"><?php esc_html_e( 'Google clicks → site visits from search → appointment clicks → bookings, per page.', 'btbi' ); ?></p>
            <table class="btbi-table widefat striped" id="btbi-search-pages">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e( 'Page', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Impr.', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Google clicks', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Visits', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Appt clicks', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Bookings', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Revenue', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Conv %', 'btbi' ); ?></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <h3 style="margin-top:24px;"><?php esc_html_e( 'Search sessions', 'btbi' ); ?></h3>
    <table class="btbi-table widefat striped" id="btbi-leads-table">
        <thead>
            <tr>
                <th scope="col"><?php esc_html_e( 'Date', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Source', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Landing Page', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Pages', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Appt Clicks', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Popup Opens', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Interactions', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Intent', 'btbi' ); ?></th>
                <th scope="col"><?php esc_html_e( 'Status', 'btbi' ); ?></th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <nav class="btbi-pagination" id="btbi-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'btbi' ); ?>"></nav>
</div>

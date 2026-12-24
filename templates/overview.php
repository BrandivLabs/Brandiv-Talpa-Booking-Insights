<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap btbi-wrap">
    <div class="btbi-header">
        <h1><?php esc_html_e( 'Booking Insights', 'btbi' ); ?></h1>
        <div class="btbi-controls">
            <select id="btbi-preset" aria-label="<?php esc_attr_e( 'Date range', 'btbi' ); ?>">
                <option value="7"><?php esc_html_e( 'Last 7 days', 'btbi' ); ?></option>
                <option value="30" selected><?php esc_html_e( 'Last 30 days', 'btbi' ); ?></option>
                <option value="this_month"><?php esc_html_e( 'This month', 'btbi' ); ?></option>
                <option value="last_month"><?php esc_html_e( 'Last month', 'btbi' ); ?></option>
                <option value="90"><?php esc_html_e( 'Last 90 days', 'btbi' ); ?></option>
                <option value="this_year"><?php esc_html_e( 'This year', 'btbi' ); ?></option>
                <option value="custom"><?php esc_html_e( 'Custom', 'btbi' ); ?></option>
            </select>
            <input type="date" id="btbi-from" aria-label="<?php esc_attr_e( 'From date', 'btbi' ); ?>" class="btbi-date-input" />
            <input type="date" id="btbi-to" aria-label="<?php esc_attr_e( 'To date', 'btbi' ); ?>" class="btbi-date-input" />
            <select id="btbi-group" aria-label="<?php esc_attr_e( 'Group by', 'btbi' ); ?>">
                <option value="day"><?php esc_html_e( 'Day', 'btbi' ); ?></option>
                <option value="week"><?php esc_html_e( 'Week', 'btbi' ); ?></option>
                <option value="month"><?php esc_html_e( 'Month', 'btbi' ); ?></option>
            </select>
            <label class="btbi-toggle">
                <input type="checkbox" id="btbi-compare" />
                <?php esc_html_e( 'Compare', 'btbi' ); ?>
            </label>
            <button class="button" id="btbi-apply"><?php esc_html_e( 'Apply', 'btbi' ); ?></button>
            <button class="button" id="btbi-export-csv"><?php esc_html_e( 'Export CSV', 'btbi' ); ?></button>
        </div>
    </div>

    <!-- KPI Tiles -->
    <div class="btbi-kpi-row" id="btbi-kpis">
        <div class="btbi-kpi btbi-kpi--blue" data-group="seo_maps">
            <span class="btbi-kpi__label"><?php esc_html_e( 'SEO & MAPS', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-seo-rev">&euro;0</span>
            <span class="btbi-kpi__sub" id="kpi-seo-cnt">0 <?php esc_html_e( 'bookings', 'btbi' ); ?></span>
            <span class="btbi-kpi__change" id="kpi-seo-change"></span>
        </div>
        <div class="btbi-kpi" data-group="direct">
            <span class="btbi-kpi__dot btbi-dot--dark"></span>
            <span class="btbi-kpi__label"><?php esc_html_e( 'DIRECT', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-direct-rev">&euro;0</span>
            <span class="btbi-kpi__sub" id="kpi-direct-cnt">0 <?php esc_html_e( 'bookings', 'btbi' ); ?></span>
            <span class="btbi-kpi__change" id="kpi-direct-change"></span>
        </div>
        <div class="btbi-kpi" data-group="staff_phone">
            <span class="btbi-kpi__dot btbi-dot--orange"></span>
            <span class="btbi-kpi__label"><?php esc_html_e( 'STAFF / PHONE', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-staff-rev">&euro;0</span>
            <span class="btbi-kpi__sub" id="kpi-staff-cnt">0 <?php esc_html_e( 'bookings', 'btbi' ); ?></span>
            <span class="btbi-kpi__change" id="kpi-staff-change"></span>
        </div>
        <div class="btbi-kpi" data-group="other">
            <span class="btbi-kpi__dot btbi-dot--purple"></span>
            <span class="btbi-kpi__label"><?php esc_html_e( 'OTHER', 'btbi' ); ?></span>
            <span class="btbi-kpi__value" id="kpi-other-rev">&euro;0</span>
            <span class="btbi-kpi__sub" id="kpi-other-cnt">0 <?php esc_html_e( 'bookings', 'btbi' ); ?></span>
            <span class="btbi-kpi__change" id="kpi-other-change"></span>
        </div>
    </div>

    <!-- Summary row -->
    <div class="btbi-summary-row">
        <span id="summary-visits"></span>
        <span id="summary-clicks"></span>
        <span id="summary-popups"></span>
        <span id="summary-interactions"></span>
        <span id="summary-bookings"></span>
    </div>

    <!-- Charts grid -->
    <div class="btbi-grid">
        <div class="btbi-card btbi-card--wide">
            <h3><?php esc_html_e( 'Revenue trend', 'btbi' ); ?></h3>
            <canvas id="chart-revenue" role="img" aria-label="<?php esc_attr_e( 'Revenue trend chart', 'btbi' ); ?>" height="280"></canvas>
        </div>
        <div class="btbi-card btbi-card--wide">
            <h3><?php esc_html_e( 'Bookings trend', 'btbi' ); ?></h3>
            <canvas id="chart-bookings" role="img" aria-label="<?php esc_attr_e( 'Bookings trend chart', 'btbi' ); ?>" height="280"></canvas>
        </div>
        <div class="btbi-card">
            <h3><?php esc_html_e( 'Booking funnel', 'btbi' ); ?></h3>
            <canvas id="chart-funnel" role="img" aria-label="<?php esc_attr_e( 'Booking funnel chart', 'btbi' ); ?>" height="300"></canvas>
        </div>
        <div class="btbi-card">
            <h3><?php esc_html_e( 'Conversion rate', 'btbi' ); ?></h3>
            <canvas id="chart-conversion" role="img" aria-label="<?php esc_attr_e( 'Conversion rate chart', 'btbi' ); ?>" height="300"></canvas>
        </div>
        <div class="btbi-card">
            <h3><?php esc_html_e( 'Channels in detail', 'btbi' ); ?></h3>
            <p class="btbi-card__sub"><?php esc_html_e( 'Bookings and revenue by sub-channel.', 'btbi' ); ?></p>
            <canvas id="chart-channels" role="img" aria-label="<?php esc_attr_e( 'Channels chart', 'btbi' ); ?>" height="320"></canvas>
        </div>
        <div class="btbi-card">
            <h3><?php esc_html_e( 'What customers told us', 'btbi' ); ?></h3>
            <p class="btbi-card__sub"><?php esc_html_e( 'Answer to "How did you hear about us?" on the booking form.', 'btbi' ); ?></p>
            <canvas id="chart-heard" role="img" aria-label="<?php esc_attr_e( 'How patients heard about us chart', 'btbi' ); ?>" height="320"></canvas>
        </div>
        <div class="btbi-card btbi-card--wide">
            <h3><?php esc_html_e( 'Appointment clicks by day and hour', 'btbi' ); ?></h3>
            <div id="heatmap-container" class="btbi-heatmap"></div>
        </div>
        <div class="btbi-card btbi-card--wide">
            <h3><?php esc_html_e( 'Top landing pages', 'btbi' ); ?></h3>
            <table class="btbi-table widefat striped" id="table-landing">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e( 'Page', 'btbi' ); ?></th>
                        <th title="<?php esc_attr_e( 'Clicks from Google search results (Search Console)', 'btbi' ); ?>"><?php esc_html_e( 'Google clicks', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Visits', 'btbi' ); ?></th>
                        <th scope="col"><?php esc_html_e( 'Organic', 'btbi' ); ?></th>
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
</div>

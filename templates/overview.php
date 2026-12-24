<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start(
    __( 'Overview', 'btbi' ),
    __( 'Where your bookings come from, and where visitors drop out.', 'btbi' ),
    true,
    '<button type="button" class="btbi-btn" id="btbi-export-csv">' . esc_html__( 'Export CSV', 'btbi' ) . '</button>'
);
$tiles = array(
    'seo'    => array( 'seo_maps', __( 'SEO & Maps', 'btbi' ) ),
    'direct' => array( 'direct', __( 'Direct', 'btbi' ) ),
    'staff'  => array( 'staff_phone', __( 'Staff / Phone', 'btbi' ) ),
    'other'  => array( 'other', __( 'Other', 'btbi' ) ),
);
?>
    <div class="btbi-filters">
        <label><?php esc_html_e( 'Group by', 'btbi' ); ?>
            <select id="btbi-group">
                <option value="day"><?php esc_html_e( 'Day', 'btbi' ); ?></option>
                <option value="week"><?php esc_html_e( 'Week', 'btbi' ); ?></option>
                <option value="month"><?php esc_html_e( 'Month', 'btbi' ); ?></option>
            </select>
        </label>
        <label class="btbi-check"><input type="checkbox" id="btbi-compare" checked> <?php esc_html_e( 'Compare with the previous period', 'btbi' ); ?></label>
    </div>

    <section class="btbi-hero" aria-label="<?php esc_attr_e( 'Revenue', 'btbi' ); ?>">
        <div class="btbi-hero__figures">
            <span class="btbi-hero__label"><?php esc_html_e( 'Revenue', 'btbi' ); ?></span>
            <strong class="btbi-hero__value" id="hero-revenue">—</strong>
            <p class="btbi-hero__delta"><span class="btbi-delta" id="hero-revenue-delta"></span> <span id="hero-versus"></span></p>
            <dl>
                <div><dt><?php esc_html_e( 'Bookings', 'btbi' ); ?></dt><dd><b id="hero-bookings">—</b> <span class="btbi-delta" id="hero-bookings-delta"></span></dd></div>
                <div><dt><?php esc_html_e( 'Average value', 'btbi' ); ?></dt><dd><b id="hero-average">—</b></dd></div>
                <div><dt><?php esc_html_e( 'Visits', 'btbi' ); ?></dt><dd><b id="hero-visits">—</b> <span class="btbi-delta" id="hero-visits-delta"></span></dd></div>
            </dl>
        </div>
        <div class="btbi-hero__chart">
            <div class="btbi-legend" data-legend="chart-hero"></div>
            <div class="btbi-chart"><canvas id="chart-hero" role="img" aria-label="<?php esc_attr_e( 'Revenue trend chart', 'btbi' ); ?>"></canvas></div>
        </div>
    </section>

    <div class="btbi-kpi-row" id="btbi-kpis">
        <?php foreach ( $tiles as $k => $tile ) : ?>
            <div class="btbi-kpi btbi-kpi--channel btbi-kpi--<?php echo esc_attr( $tile[0] ); ?>">
                <span class="btbi-kpi__label"><i class="btbi-key"></i><?php echo esc_html( $tile[1] ); ?></span>
                <span class="btbi-kpi__line"><span class="btbi-kpi__value" id="kpi-<?php echo esc_attr( $k ); ?>-rev">—</span><span class="btbi-delta" id="kpi-<?php echo esc_attr( $k ); ?>-change"></span></span>
                <span class="btbi-kpi__share"><i id="kpi-<?php echo esc_attr( $k ); ?>-bar"></i></span>
                <span class="btbi-kpi__sub"><span id="kpi-<?php echo esc_attr( $k ); ?>-cnt"></span><span id="kpi-<?php echo esc_attr( $k ); ?>-share"></span></span>
            </div>
        <?php endforeach; ?>
    </div>

    <section class="btbi-card">
        <div class="btbi-card__head"><div>
            <h2><?php esc_html_e( 'Booking funnel', 'btbi' ); ?></h2>
            <p><?php esc_html_e( 'How many website visitors reach each step. Phone bookings are not included, because they do not pass through the website.', 'btbi' ); ?></p>
        </div></div>
        <ol class="btbi-funnel" id="btbi-funnel"></ol>
    </section>

    <div class="btbi-grid">
        <section class="btbi-card btbi-span-8">
            <div class="btbi-card__head">
                <div><h2><?php esc_html_e( 'Trend by channel', 'btbi' ); ?></h2></div>
                <div class="btbi-seg btbi-seg--small" id="btbi-metric" role="group" aria-label="<?php esc_attr_e( 'Measure', 'btbi' ); ?>">
                    <button type="button" data-metric="revenue" aria-pressed="true"><?php esc_html_e( 'Revenue', 'btbi' ); ?></button>
                    <button type="button" data-metric="bookings" aria-pressed="false"><?php esc_html_e( 'Bookings', 'btbi' ); ?></button>
                    <button type="button" data-metric="visits" aria-pressed="false"><?php esc_html_e( 'Visits', 'btbi' ); ?></button>
                </div>
                <button type="button" class="btbi-link btbi-as-table" aria-pressed="false"><?php esc_html_e( 'Show as table', 'btbi' ); ?></button>
            </div>
            <div class="btbi-legend" data-legend="chart-trend"></div>
            <div class="btbi-chart"><canvas id="chart-trend" role="img" aria-label="<?php esc_attr_e( 'Trend by channel', 'btbi' ); ?>"></canvas></div>
        </section>
        <section class="btbi-card btbi-span-4">
            <div class="btbi-card__head">
                <div><h2><?php esc_html_e( 'Conversion rate', 'btbi' ); ?></h2><p><?php esc_html_e( 'Website bookings ÷ visits', 'btbi' ); ?></p></div>
                <button type="button" class="btbi-link btbi-as-table" aria-pressed="false"><?php esc_html_e( 'Show as table', 'btbi' ); ?></button>
            </div>
            <strong class="btbi-figure" id="conversion-total">—</strong>
            <div class="btbi-chart btbi-chart--short"><canvas id="chart-conversion" role="img" aria-label="<?php esc_attr_e( 'Conversion rate chart', 'btbi' ); ?>"></canvas></div>
        </section>
        <section class="btbi-card btbi-span-7">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Channels in detail', 'btbi' ); ?></h2></div></div>
            <?php BTBI_Admin::table_open( 'table-channels', array( __( 'Channel', 'btbi' ) => false, __( 'Bookings', 'btbi' ) => false, __( 'Revenue', 'btbi' ) => true, __( 'Visits', 'btbi' ) => true ) ); ?>
        </section>
        <section class="btbi-card btbi-span-5">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'What customers told us', 'btbi' ); ?></h2><p><?php esc_html_e( 'Answer to "How did you hear about us?" on the booking form.', 'btbi' ); ?></p></div></div>
            <?php BTBI_Admin::table_open( 'table-heard', array( __( 'Answer', 'btbi' ) => false, __( 'Bookings', 'btbi' ) => false, __( 'Revenue', 'btbi' ) => true ) ); ?>
        </section>
        <section class="btbi-card btbi-span-12">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Appointment clicks by day and hour', 'btbi' ); ?></h2><p id="heatmap-peak"></p></div></div>
            <div id="heatmap-container" class="btbi-scroll"></div>
        </section>
        <section class="btbi-card btbi-span-12">
            <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Top landing pages', 'btbi' ); ?></h2><p><?php esc_html_e( 'The first page of each visit.', 'btbi' ); ?></p></div></div>
            <?php
            BTBI_Admin::table_open( 'table-landing', array(
                __( 'Page', 'btbi' )          => false,
                __( 'Visits', 'btbi' )        => false,
                __( 'Organic', 'btbi' )       => true,
                __( 'Google clicks', 'btbi' ) => true,
                __( 'Appt clicks', 'btbi' )   => true,
                __( 'Bookings', 'btbi' )      => true,
                __( 'Revenue', 'btbi' )       => true,
                __( 'Conv %', 'btbi' )        => true,
            ) );
            ?>
        </section>
    </div>
</div>

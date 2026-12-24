<?php
defined( 'ABSPATH' ) || exit;
BTBI_Admin::page_start( __( 'Logs', 'btbi' ), __( 'What the plugin has done, and any problems it met.', 'btbi' ) );
$types = array(
    ''         => __( 'All', 'btbi' ),
    'tracking' => __( 'Tracking', 'btbi' ),
    'import'   => __( 'Imports', 'btbi' ),
    'sync'     => __( 'Search Console', 'btbi' ),
    'system'   => __( 'System', 'btbi' ),
);
?>
    <section class="btbi-card">
        <div class="btbi-card__head">
            <div><h2><?php esc_html_e( 'Activity', 'btbi' ); ?></h2></div>
            <div class="btbi-seg btbi-seg--small" id="btbi-log-tabs" role="group" aria-label="<?php esc_attr_e( 'Log type', 'btbi' ); ?>">
                <?php foreach ( $types as $key => $label ) : ?>
                    <button type="button" data-type="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo $key === '' ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
                <?php endforeach; ?>
            </div>
            <select id="btbi-log-severity" aria-label="<?php esc_attr_e( 'Filter by severity', 'btbi' ); ?>">
                <option value=""><?php esc_html_e( 'All severities', 'btbi' ); ?></option>
                <option value="info"><?php esc_html_e( 'Info', 'btbi' ); ?></option>
                <option value="warning"><?php esc_html_e( 'Warning', 'btbi' ); ?></option>
                <option value="error"><?php esc_html_e( 'Error', 'btbi' ); ?></option>
            </select>
        </div>
        <?php
        BTBI_Admin::table_open( 'btbi-logs-table', array( __( 'Time', 'btbi' ) => false, __( 'Type', 'btbi' ) => false, __( 'Severity', 'btbi' ) => false, __( 'Message', 'btbi' ) => false ) );
        BTBI_Admin::pager();
        ?>
    </section>

    <section class="btbi-card">
        <div class="btbi-card__head"><div><h2><?php esc_html_e( 'Recent Tracking Events', 'btbi' ); ?></h2><p><?php esc_html_e( 'The latest 100 events, whatever the date range.', 'btbi' ); ?></p></div></div>
        <?php
        BTBI_Admin::table_open( 'btbi-events-table', array(
            __( 'Time', 'btbi' )    => false,
            __( 'Session', 'btbi' ) => false,
            __( 'Event', 'btbi' )   => false,
            __( 'Path', 'btbi' )    => false,
            __( 'Label', 'btbi' )   => false,
            __( 'Value', 'btbi' )   => true,
        ) );
        ?>
    </section>
</div>

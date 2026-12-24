<?php
defined( 'ABSPATH' ) || exit;
$month  = BTBI_Report::sanitize_month( sanitize_text_field( wp_unslash( $_GET['month'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
$notice = get_transient( 'btbi_report_notice_' . get_current_user_id() );
if ( $notice ) {
    delete_transient( 'btbi_report_notice_' . get_current_user_id() );
}
$first = strtotime( wp_date( 'Y-m-01' ) );
BTBI_Admin::page_start( __( 'Monthly Report', 'btbi' ), __( 'A one-page summary to print, save as PDF or email. It never contains patient details.', 'btbi' ), false );
?>
    <div class="btbi-filters btbi-no-print">
        <form method="get" class="btbi-controls">
            <input type="hidden" name="page" value="btbi-report" />
            <label for="btbi-report-month" class="screen-reader-text"><?php esc_html_e( 'Month', 'btbi' ); ?></label>
            <select id="btbi-report-month" name="month" onchange="this.form.submit()">
                <?php for ( $i = 0; $i < 18; $i++ ) :
                    $ts  = strtotime( "-{$i} month", $first );
                    $val = gmdate( 'Y-m', $ts );
                    ?>
                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $month, $val ); ?>>
                        <?php echo esc_html( wp_date( 'F Y', $ts + 12 * HOUR_IN_SECONDS ) . ( $i === 0 ? ' — ' . __( 'so far', 'btbi' ) : '' ) ); ?>
                    </option>
                <?php endfor; ?>
            </select>
            <button type="button" class="btbi-btn btbi-btn--primary" onclick="window.print()"><?php esc_html_e( 'Print / Save as PDF', 'btbi' ); ?></button>
        </form>
    </div>

    <?php if ( $notice ) : ?>
        <div class="notice notice-<?php echo $notice['type'] === 'error' ? 'error' : 'success'; ?> inline btbi-no-print"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
    <?php endif; ?>

    <?php if ( current_user_can( 'btbi_manage' ) ) : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="btbi-inline-form btbi-no-print">
            <input type="hidden" name="action" value="btbi_send_report" />
            <input type="hidden" name="month" value="<?php echo esc_attr( $month ); ?>" />
            <?php wp_nonce_field( 'btbi_send_report' ); ?>
            <button type="submit" name="to_me" value="1" class="btbi-btn"><?php esc_html_e( 'Email this report to me', 'btbi' ); ?></button>
            <?php if ( BTBI_Report::recipients() ) : ?>
                <button type="submit" class="btbi-btn"><?php esc_html_e( 'Email to report recipients', 'btbi' ); ?></button>
            <?php endif; ?>
            <span class="description">
                <?php
                echo esc_html( BTBI_Settings::get( 'report_enabled', '0' ) === '1'
                    ? sprintf(
                        /* translators: %s: recipient emails */
                        __( 'Sent automatically on the 1st of each month to: %s', 'btbi' ),
                        implode( ', ', BTBI_Report::recipients() ) ?: __( '(no recipients set)', 'btbi' )
                    )
                    : __( 'Automatic monthly email is off — turn it on in Settings.', 'btbi' ) );
                ?>
            </span>
        </form>
    <?php endif; ?>

    <div class="btbi-report-sheet">
        <?php echo BTBI_Report::render( BTBI_Report::data( $month ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts in BTBI_Report::render ?>
    </div>
</div>

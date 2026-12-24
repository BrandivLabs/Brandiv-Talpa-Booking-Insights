<?php
defined( 'ABSPATH' ) || exit;
$settings  = BTBI_Settings::get_all();
$gsc_email = BTBI_GSC::client_email();
BTBI_Admin::page_start( __( 'Settings', 'btbi' ), __( 'Import bookings, connect Google and control how visits are tracked.', 'btbi' ), false );
$sections = array(
    'btbi-bookings-import' => __( 'Doctena bookings import', 'btbi' ),
    'btbi-service-prices'  => __( 'Service prices', 'btbi' ),
    'btbi-gsc'             => __( 'Search Console sync', 'btbi' ),
    'btbi-set-tracking'    => __( 'Tracking', 'btbi' ),
    'btbi-set-revenue'     => __( 'Revenue', 'btbi' ),
    'btbi-set-gsc'         => __( 'Search Console connection', 'btbi' ),
    'btbi-set-report'      => __( 'Monthly email report', 'btbi' ),
    'btbi-set-data'        => __( 'Data', 'btbi' ),
);
?>
    <?php settings_errors( 'btbi_settings' ); ?>

    <div class="btbi-settings">
    <nav class="btbi-toc" aria-label="<?php esc_attr_e( 'Settings sections', 'btbi' ); ?>">
        <?php foreach ( $sections as $id => $label ) : ?>
            <a href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="btbi-settings__body">
    <?php
    $result    = BTBI_Import::pop_result();
    $prices    = BTBI_Bookings::prices();
    $unpriced  = BTBI_Bookings::unpriced_services();
    $method_labels = array(
        'auto_time' => __( 'matched to a website visit', 'btbi' ),
        'offline'   => __( 'booked by phone or in person', 'btbi' ),
        'unmatched' => __( 'no matching visit (counted as Staff / Phone)', 'btbi' ),
    );
    ?>

    <?php
    $gsc        = BTBI_GSC::status();
    $gsc_notice = BTBI_GSC::pop_notice();
    $bf         = $gsc['backfill'];
    ?>

    <section class="btbi-card" id="btbi-bookings-import">
    <h2><?php esc_html_e( 'Doctena bookings import', 'btbi' ); ?></h2>

    <?php if ( $result ) : ?>
        <div class="notice <?php echo empty( $result['error'] ) ? 'notice-success' : 'notice-error'; ?> inline btbi-import-result">
            <?php if ( ! empty( $result['error'] ) ) : ?>
                <p><strong><?php echo esc_html( $result['error'] ); ?></strong></p>
                <?php if ( ! empty( $result['headers'] ) ) : ?>
                    <p><?php esc_html_e( 'Columns found in your file:', 'btbi' ); ?> <code><?php echo esc_html( implode( ' | ', $result['headers'] ) ); ?></code></p>
                <?php endif; ?>
            <?php elseif ( isset( $result['stats'] ) ) : ?>
                <p><strong><?php echo esc_html( sprintf(
                    /* translators: 1: file name, 2: imported count */
                    __( '%1$s: %2$d bookings imported.', 'btbi' ),
                    $result['file'],
                    $result['stats']['imported']
                ) ); ?></strong>
                <?php echo esc_html( sprintf(
                    /* translators: 1: duplicates, 2: cancelled, 3: invalid */
                    __( 'Skipped: %1$d already imported, %2$d cancelled, %3$d unreadable.', 'btbi' ),
                    $result['stats']['duplicates'],
                    $result['stats']['cancelled'],
                    $result['stats']['invalid']
                ) ); ?></p>
                <?php if ( ! empty( $result['attribution'] ) ) : ?>
                    <ul class="btbi-list">
                        <?php foreach ( $result['attribution'] as $method => $n ) : ?>
                            <li><?php echo esc_html( $n . ' ' . ( $method_labels[ $method ] ?? $method ) ); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php foreach ( $result['warnings'] as $w ) : ?>
                    <p class="btbi-warning"><?php echo esc_html( $w ); ?></p>
                <?php endforeach; ?>
                <?php foreach ( $result['errors'] as $e ) : ?>
                    <p class="description"><?php echo esc_html( $e ); ?></p>
                <?php endforeach; ?>
                <p class="description"><?php esc_html_e( 'Columns recognised:', 'btbi' ); ?> <code><?php echo esc_html( implode( ', ', $result['columns'] ) ); ?></code></p>
            <?php elseif ( isset( $result['reattributed'] ) ) : ?>
                <p><strong><?php esc_html_e( 'Attribution re-run:', 'btbi' ); ?></strong>
                <?php
                $parts = array();
                foreach ( $result['reattributed'] as $method => $n ) {
                    $parts[] = $n . ' ' . ( $method_labels[ $method ] ?? $method );
                }
                echo esc_html( implode( ', ', $parts ) );
                ?></p>
            <?php elseif ( isset( $result['prices'] ) ) : ?>
                <p><strong><?php echo esc_html( sprintf(
                    /* translators: 1: services saved, 2: bookings updated */
                    __( 'Saved %1$d service prices. Updated %2$d bookings that had no value.', 'btbi' ),
                    $result['prices']['saved'],
                    $result['prices']['applied']
                ) ); ?></strong></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p><?php esc_html_e( 'Export your appointments from Doctena Pro as CSV (or save the Excel export as CSV) and upload it here. Bookings already imported are skipped, so you can re-upload overlapping date ranges safely. Cancelled appointments are skipped.', 'btbi' ); ?></p>
    <p class="description"><?php esc_html_e( 'Recognised columns (English, French or German headers): appointment date and time, booking created date, patient name (or first + last name), email, phone, service / reason, category, practitioner, price, online/offline, "How did you hear about us", status, appointment ID. Only the date column is required.', 'btbi' ); ?></p>
    <p class="description"><?php esc_html_e( 'Patient name, email and phone are encrypted in the database and are only visible to administrators.', 'btbi' ); ?></p>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="btbi-inline-form">
        <input type="hidden" name="action" value="btbi_import_bookings" />
        <?php wp_nonce_field( 'btbi_import_bookings' ); ?>
        <input type="file" name="btbi_bookings_file" accept=".csv,.txt,text/csv" required />
        <?php submit_button( __( 'Import bookings', 'btbi' ), 'primary', 'submit', false ); ?>
    </form>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="btbi-inline-form">
        <input type="hidden" name="action" value="btbi_reattribute" />
        <?php wp_nonce_field( 'btbi_reattribute' ); ?>
        <?php submit_button( __( 'Re-run channel attribution', 'btbi' ), 'secondary', 'submit', false ); ?>
        <span class="description"><?php esc_html_e( 'Re-matches all bookings to website visits. Bookings you set by hand are kept.', 'btbi' ); ?></span>
    </form>

    </section>

    <section class="btbi-card" id="btbi-service-prices">
    <h2><?php esc_html_e( 'Service prices', 'btbi' ); ?></h2>
    <p><?php esc_html_e( 'Used as the booking value when the Doctena export has no price. The service name must match the export exactly.', 'btbi' ); ?></p>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="btbi_save_prices" />
        <?php wp_nonce_field( 'btbi_save_prices' ); ?>
        <table class="btbi-table btbi-prices-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Service', 'btbi' ); ?></th>
                    <th style="width:160px;"><?php esc_html_e( 'Price (EUR)', 'btbi' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $prices as $p ) : ?>
                    <tr>
                        <td><input type="text" name="btbi_price_name[]" value="<?php echo esc_attr( $p->service_name ); ?>" class="regular-text" /></td>
                        <td><input type="text" inputmode="decimal" name="btbi_price_value[]" value="<?php echo esc_attr( number_format( $p->default_value_cents / 100, 2, ',', '' ) ); ?>" /></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ( $unpriced as $service ) : ?>
                    <tr class="btbi-unpriced">
                        <td><input type="text" name="btbi_price_name[]" value="<?php echo esc_attr( $service ); ?>" class="regular-text" /> <span class="description"><?php esc_html_e( 'from imports, no price yet', 'btbi' ); ?></span></td>
                        <td><input type="text" inputmode="decimal" name="btbi_price_value[]" value="" placeholder="0,00" /></td>
                    </tr>
                <?php endforeach; ?>
                <?php for ( $i = 0; $i < 3; $i++ ) : ?>
                    <tr>
                        <td><input type="text" name="btbi_price_name[]" value="" class="regular-text" placeholder="<?php esc_attr_e( 'New service name', 'btbi' ); ?>" /></td>
                        <td><input type="text" inputmode="decimal" name="btbi_price_value[]" value="" placeholder="0,00" /></td>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>
        <p class="description"><?php esc_html_e( 'To remove a service, clear its name. Rows without a price are not saved.', 'btbi' ); ?></p>
        <p>
            <label>
                <input type="checkbox" name="btbi_apply_prices" value="1" checked />
                <?php esc_html_e( 'Also fill in these prices on imported bookings that have no value yet', 'btbi' ); ?>
            </label>
        </p>
        <?php submit_button( __( 'Save service prices', 'btbi' ), 'secondary' ); ?>
    </form>
    </section>

    <section class="btbi-card" id="btbi-gsc">
    <h2><?php esc_html_e( 'Search Console sync', 'btbi' ); ?></h2>

    <?php if ( $gsc_notice ) : ?>
        <div class="notice notice-<?php echo $gsc_notice['type'] === 'error' ? 'error' : 'success'; ?> inline btbi-import-result"><p><?php echo esc_html( $gsc_notice['text'] ); ?></p></div>
    <?php endif; ?>

    <?php if ( ! $gsc['client_email'] || ! $gsc['property'] ) : ?>
        <p><?php esc_html_e( 'Not connected. Upload a service account key and enter the property under "Search Console connection" below, save, then click "Sync now" to test the connection.', 'btbi' ); ?></p>
        <ol class="btbi-steps">
            <li><?php esc_html_e( 'Google Cloud Console: create a project and enable the "Google Search Console API".', 'btbi' ); ?></li>
            <li><?php esc_html_e( 'IAM & Admin → Service Accounts: create one, then Keys → Add key → JSON. Upload that file under "Search Console connection" below.', 'btbi' ); ?></li>
            <li><?php esc_html_e( 'Search Console → Settings → Users and permissions: add the service account email with "Restricted" access.', 'btbi' ); ?></li>
        </ol>
    <?php else : ?>
        <table class="btbi-table btbi-status-table">
            <tbody>
                <tr><th><?php esc_html_e( 'Service account', 'btbi' ); ?></th><td><code><?php echo esc_html( $gsc['client_email'] ); ?></code> <span class="description"><?php esc_html_e( '(must be added as a user in Search Console)', 'btbi' ); ?></span></td></tr>
                <tr><th><?php esc_html_e( 'Property', 'btbi' ); ?></th><td><code><?php echo esc_html( $gsc['property'] ); ?></code></td></tr>
                <tr><th><?php esc_html_e( 'Data stored', 'btbi' ); ?></th><td>
                    <?php if ( $gsc['rows_total'] ) : ?>
                        <?php echo esc_html( sprintf(
                            /* translators: 1: rows, 2: first day, 3: last day */
                            __( '%1$s rows, %2$s to %3$s', 'btbi' ),
                            number_format_i18n( $gsc['rows_total'] ),
                            $gsc['first_day'],
                            $gsc['last_day']
                        ) ); ?>
                    <?php else : ?>
                        <?php esc_html_e( 'None yet', 'btbi' ); ?>
                    <?php endif; ?>
                </td></tr>
                <tr><th><?php esc_html_e( 'Last sync', 'btbi' ); ?></th><td><?php echo esc_html( $gsc['last_sync'] ? $gsc['last_sync'] . ( $gsc['last_range'] ? ' (' . $gsc['last_range'] . ')' : '' ) : __( 'Never', 'btbi' ) ); ?></td></tr>
                <tr><th><?php esc_html_e( 'Next automatic sync', 'btbi' ); ?></th><td><?php echo esc_html( $gsc['next_sync'] ? wp_date( 'Y-m-d H:i', $gsc['next_sync'] ) . ' — ' . __( 'last 5 days, daily', 'btbi' ) : __( 'Not scheduled', 'btbi' ) ); ?></td></tr>
                <?php if ( $gsc['last_error'] ) : ?>
                    <tr><th><?php esc_html_e( 'Last error', 'btbi' ); ?></th><td class="btbi-error-text"><?php echo esc_html( $gsc['last_error'] ); ?></td></tr>
                <?php endif; ?>
                <?php if ( is_array( $bf ) ) : ?>
                    <tr><th><?php esc_html_e( 'Backfill', 'btbi' ); ?></th><td>
                        <?php
                        if ( $bf['state'] === 'running' ) {
                            /* translators: 1: months done, 2: total months, 3: date reached */
                            echo esc_html( sprintf( __( 'Running: %1$d of %2$d months done (back to %3$s). Refresh to update.', 'btbi' ), $bf['done'], $bf['total'], $bf['next_end'] ) );
                        } elseif ( $bf['state'] === 'done' ) {
                            /* translators: 1: rows, 2: start date */
                            echo esc_html( sprintf( __( 'Finished: %1$s rows back to %2$s.', 'btbi' ), number_format_i18n( $bf['rows'] ), $bf['stop'] ) );
                        } else {
                            echo '<span class="btbi-error-text">' . esc_html( __( 'Stopped with an error: ', 'btbi' ) . $bf['error'] ) . '</span>';
                        }
                        ?>
                    </td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="btbi-inline-form">
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="btbi_gsc_sync_now" />
                <?php wp_nonce_field( 'btbi_gsc_sync_now' ); ?>
                <?php submit_button( __( 'Sync now (last 5 days)', 'btbi' ), 'primary', 'submit', false ); ?>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="btbi_gsc_backfill" />
                <?php wp_nonce_field( 'btbi_gsc_backfill' ); ?>
                <?php submit_button( __( 'Backfill last 16 months', 'btbi' ), 'secondary', 'submit', false, is_array( $bf ) && $bf['state'] === 'running' ? array( 'disabled' => 'disabled' ) : null ); ?>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Remove the Search Console key? Synced data is kept.', 'btbi' ) ); ?>');">
                <input type="hidden" name="action" value="btbi_gsc_remove_key" />
                <?php wp_nonce_field( 'btbi_gsc_remove_key' ); ?>
                <?php submit_button( __( 'Remove key', 'btbi' ), 'delete', 'submit', false ); ?>
            </form>
        </div>
        <p class="description"><?php esc_html_e( 'Google publishes Search Console data with a 2–3 day delay, so the most recent days are always empty.', 'btbi' ); ?></p>
    <?php endif; ?>

    </section>


    <form method="post" action="options.php" enctype="multipart/form-data">
        <?php settings_fields( 'btbi_settings' ); ?>

        <section class="btbi-card" id="btbi-set-tracking">
        <h2><?php esc_html_e( 'Tracking', 'btbi' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><?php esc_html_e( 'Consent mode', 'btbi' ); ?></th>
                <td>
                    <select name="btbi_settings[consent_mode]">
                        <option value="consent" <?php selected( $settings['consent_mode'], 'consent' ); ?>>
                            <?php esc_html_e( 'Consent required (GDPR default)', 'btbi' ); ?>
                        </option>
                        <option value="always" <?php selected( $settings['consent_mode'], 'always' ); ?>>
                            <?php esc_html_e( 'Always track (sessionStorage, no cookies)', 'btbi' ); ?>
                        </option>
                    </select>
                    <p class="description"><?php esc_html_e( 'With "consent", journeys are only linked when the visitor accepts analytics cookies. Without consent, each page is counted anonymously.', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Button text regex', 'btbi' ); ?></th>
                <td>
                    <input type="text" name="btbi_settings[button_regex]" value="<?php echo esc_attr( $settings['button_regex'] ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Regex to match appointment button text (case-insensitive). Multilingual site: include all languages.', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Button CSS selector', 'btbi' ); ?></th>
                <td>
                    <input type="text" name="btbi_settings[button_selector]" value="<?php echo esc_attr( $settings['button_selector'] ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Additional CSS selector to match appointment buttons (optional).', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Booking window selector', 'btbi' ); ?></th>
                <td>
                    <input type="text" name="btbi_settings[modal_selector]" value="<?php echo esc_attr( $settings['modal_selector'] ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'CSS selector of the site\'s own booking window that holds the Doctena calendar (TalpaDent: #dc-modal). Elementor popups are tracked automatically.', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Booking hosts', 'btbi' ); ?></th>
                <td>
                    <input type="text" name="btbi_settings[booking_hosts]" value="<?php echo esc_attr( $settings['booking_hosts'] ); ?>" class="regular-text" />
                    <p class="description"><?php esc_html_e( 'Comma-separated hostnames for booking widget detection (e.g. doctena.com,doctena.lu).', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Exclude logged-in admins', 'btbi' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="btbi_settings[exclude_admins]" value="1" <?php checked( $settings['exclude_admins'], '1' ); ?> />
                        <?php esc_html_e( 'Do not track visits from editors and administrators.', 'btbi' ); ?>
                    </label>
                </td>
            </tr>
        </table>

        </section>

        <section class="btbi-card" id="btbi-set-revenue">
        <h2><?php esc_html_e( 'Revenue', 'btbi' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><?php esc_html_e( 'Default booking value (cents)', 'btbi' ); ?></th>
                <td>
                    <input type="number" name="btbi_settings[default_value]" value="<?php echo esc_attr( $settings['default_value'] ); ?>" min="0" />
                    <p class="description"><?php esc_html_e( 'Default value in cents when Doctena import has no price. 0 = no value.', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Average booking value (cents)', 'btbi' ); ?></th>
                <td>
                    <input type="number" name="btbi_settings[avg_booking_value]" value="<?php echo esc_attr( $settings['avg_booking_value'] ); ?>" min="0" />
                    <p class="description"><?php esc_html_e( 'Used for "estimated lost revenue" calculation on Lost Leads screen. In cents (e.g. 8000 = €80).', 'btbi' ); ?></p>
                </td>
            </tr>
        </table>

        </section>

        <section class="btbi-card" id="btbi-set-gsc">
        <h2><?php esc_html_e( 'Search Console connection', 'btbi' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><?php esc_html_e( 'Service account key', 'btbi' ); ?></th>
                <td>
                    <?php if ( $gsc_email ) : ?>
                        <p><strong><?php esc_html_e( 'Key uploaded for:', 'btbi' ); ?></strong> <code><?php echo esc_html( $gsc_email ); ?></code></p>
                        <p class="description"><?php esc_html_e( 'Upload a new JSON file to replace it. The key is stored encrypted and is never shown again.', 'btbi' ); ?></p>
                    <?php else : ?>
                        <p class="description"><?php esc_html_e( 'Upload the JSON key of a Google Cloud service account that has the Search Console API enabled.', 'btbi' ); ?></p>
                    <?php endif; ?>
                    <input type="file" name="btbi_gsc_key_file" accept=".json,application/json" />
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Property', 'btbi' ); ?></th>
                <td>
                    <input type="text" name="btbi_settings[gsc_property]" value="<?php echo esc_attr( $settings['gsc_property'] ); ?>" class="regular-text" placeholder="sc-domain:talpadent.lu" />
                    <p class="description"><?php esc_html_e( 'Exactly as in Search Console: a domain property (sc-domain:talpadent.lu, or just talpadent.lu) or a URL-prefix property (https://talpadent.lu/).', 'btbi' ); ?></p>
                </td>
            </tr>
        </table>

        </section>

        <section class="btbi-card" id="btbi-set-report">
        <h2><?php esc_html_e( 'Monthly email report', 'btbi' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Send automatically', 'btbi' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="btbi_settings[report_enabled]" value="1" <?php checked( $settings['report_enabled'], '1' ); ?> />
                        <?php esc_html_e( 'Email last month\'s report on the 1st of each month.', 'btbi' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'The report contains totals only, never patient details. Preview it under Booking Insights → Monthly Report.', 'btbi' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="btbi-report-recipients"><?php esc_html_e( 'Recipients', 'btbi' ); ?></label></th>
                <td>
                    <input type="text" id="btbi-report-recipients" name="btbi_settings[report_recipients]" value="<?php echo esc_attr( $settings['report_recipients'] ); ?>" class="large-text" placeholder="office@example.com, manager@example.com" />
                    <p class="description"><?php esc_html_e( 'Separate several addresses with commas. Uses the site\'s normal WordPress email (WP Mail SMTP if configured).', 'btbi' ); ?></p>
                </td>
            </tr>
        </table>

        </section>

        <section class="btbi-card" id="btbi-set-data">
        <h2><?php esc_html_e( 'Data', 'btbi' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><?php esc_html_e( 'Data retention (months)', 'btbi' ); ?></th>
                <td><input type="number" name="btbi_settings[retention_months]" value="<?php echo esc_attr( $settings['retention_months'] ); ?>" min="1" max="120" /></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Log retention (days)', 'btbi' ); ?></th>
                <td><input type="number" name="btbi_settings[log_retention_days]" value="<?php echo esc_attr( $settings['log_retention_days'] ); ?>" min="7" max="365" /></td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Delete data on uninstall', 'btbi' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="btbi_settings[delete_on_uninstall]" value="1" <?php checked( $settings['delete_on_uninstall'], '1' ); ?> />
                        <?php esc_html_e( 'Remove all tables and options when the plugin is deleted. Cannot be undone.', 'btbi' ); ?>
                    </label>
                </td>
            </tr>
        </table>

        </section>
        <div class="btbi-save"><?php submit_button( __( 'Save settings', 'btbi' ), 'primary', 'submit', false ); ?></div>
    </form>
    </div>
    </div>
</div>

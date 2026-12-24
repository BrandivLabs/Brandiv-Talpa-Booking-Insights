<?php
defined( 'ABSPATH' ) || exit;
$settings = BTBI_Settings::get_all();
$gsc_data = $settings['gsc_key_json'] ? json_decode( $settings['gsc_key_json'], true ) : null;
?>
<div class="wrap btbi-wrap">
    <h1><?php esc_html_e( 'Booking Insights — Settings', 'btbi' ); ?></h1>

    <form method="post" action="options.php" enctype="multipart/form-data">
        <?php settings_fields( 'btbi_settings' ); ?>

        <h2><?php esc_html_e( 'Tracking', 'btbi' ); ?></h2>
        <table class="form-table">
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

        <h2><?php esc_html_e( 'Revenue', 'btbi' ); ?></h2>
        <table class="form-table">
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

        <h2><?php esc_html_e( 'Google Search Console', 'btbi' ); ?></h2>
        <table class="form-table">
            <tr>
                <th><?php esc_html_e( 'Service account key', 'btbi' ); ?></th>
                <td>
                    <?php if ( $gsc_data && isset( $gsc_data['client_email'] ) ) : ?>
                        <p><strong><?php esc_html_e( 'Connected:', 'btbi' ); ?></strong> <code><?php echo esc_html( $gsc_data['client_email'] ); ?></code></p>
                        <p class="description"><?php esc_html_e( 'Upload a new JSON file to replace the existing key.', 'btbi' ); ?></p>
                    <?php endif; ?>
                    <input type="file" name="btbi_gsc_key_file" accept=".json" />
                </td>
            </tr>
            <tr>
                <th><?php esc_html_e( 'Property', 'btbi' ); ?></th>
                <td>
                    <input type="text" name="btbi_settings[gsc_property]" value="<?php echo esc_attr( $settings['gsc_property'] ); ?>" class="regular-text" placeholder="sc-domain:talpadent.lu" />
                    <p class="description"><?php esc_html_e( 'Domain property (sc-domain:example.com) or URL prefix (https://example.com/).', 'btbi' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Data', 'btbi' ); ?></h2>
        <table class="form-table">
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

        <?php submit_button(); ?>
    </form>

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

    <hr />
    <h2 id="btbi-bookings-import"><?php esc_html_e( 'Doctena bookings import', 'btbi' ); ?></h2>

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

    <hr />
    <h2 id="btbi-service-prices"><?php esc_html_e( 'Service prices', 'btbi' ); ?></h2>
    <p><?php esc_html_e( 'Used as the booking value when the Doctena export has no price. The service name must match the export exactly.', 'btbi' ); ?></p>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="btbi_save_prices" />
        <?php wp_nonce_field( 'btbi_save_prices' ); ?>
        <table class="widefat striped btbi-prices-table">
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
</div>

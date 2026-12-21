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
</div>

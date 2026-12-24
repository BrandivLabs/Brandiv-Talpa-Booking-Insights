<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Import {

    const MAX_BYTES = 10 * MB_IN_BYTES;
    const MAX_ROWS  = 20000;

    private static $aliases = array(
        'external_id'      => array( 'id', 'appointment id', 'booking id', 'rdv id', 'id rdv', 'termin id', 'reference', 'référence', 'ref' ),
        'booked_at'        => array( 'created', 'created at', 'created on', 'booked at', 'booked on', 'booking date', 'date of booking', 'date de création', 'date de creation', 'date de réservation', 'date de reservation', 'erstellt', 'erstellt am', 'buchungsdatum' ),
        'appointment_at'   => array( 'appointment', 'appointment date', 'date', 'date rdv', 'date du rendez-vous', 'rendez-vous', 'start', 'start date', 'start time', 'date/time', 'termin', 'termindatum', 'datum' ),
        'appointment_time' => array( 'time', 'hour', 'heure', 'uhrzeit' ),
        'customer_name'    => array( 'patient', 'patient name', 'name', 'full name', 'nom', 'nom du patient', 'patient/in', 'patientenname' ),
        'first_name'       => array( 'first name', 'firstname', 'given name', 'prénom', 'prenom', 'vorname' ),
        'last_name'        => array( 'last name', 'lastname', 'surname', 'family name', 'nom de famille', 'nachname' ),
        'customer_email'   => array( 'email', 'e-mail', 'mail', 'email address', 'courriel', 'adresse email', 'patient email' ),
        'customer_phone'   => array( 'phone', 'phone number', 'telephone', 'téléphone', 'mobile', 'gsm', 'portable', 'telefon', 'telefonnummer', 'handy' ),
        'service'          => array( 'service', 'reason', 'visit reason', 'reason for visit', 'appointment type', 'type', 'treatment', 'motif', 'motif de consultation', 'motif de la visite', 'prestation', 'behandlung', 'grund', 'besuchsgrund' ),
        'service_category' => array( 'category', 'sub-type', 'subtype', 'catégorie', 'categorie', 'kategorie' ),
        'practitioner'     => array( 'practitioner', 'doctor', 'dentist', 'provider', 'resource', 'agenda', 'calendar', 'praticien', 'médecin', 'medecin', 'dentiste', 'arzt', 'zahnarzt', 'behandler' ),
        'value'            => array( 'value', 'price', 'amount', 'fee', 'revenue', 'prix', 'montant', 'tarif', 'preis', 'betrag' ),
        'channel'          => array( 'online/offline', 'booking channel', 'channel', 'booked via', 'booked by', 'source', 'canal', 'origine', 'réservé via', 'kanal', 'gebucht über' ),
        'heard_about_us'   => array( 'how did you hear about us', 'how did you hear about us?', 'heard about us', 'referral source', 'comment nous avez-vous connu', 'comment avez-vous connu le cabinet', 'wie haben sie uns gefunden' ),
        'status'           => array( 'status', 'statut', 'state', 'état', 'etat' ),
    );

    private static $cancel_words = array( 'cancel', 'annul', 'storn', 'no-show', 'no show', 'absent', 'deleted', 'supprim' );

    public static function init() {
        add_action( 'admin_post_btbi_import_bookings', array( __CLASS__, 'handle_upload' ) );
        add_action( 'admin_post_btbi_reattribute', array( __CLASS__, 'handle_reattribute' ) );
        add_action( 'admin_post_btbi_save_prices', array( __CLASS__, 'handle_save_prices' ) );
    }

    public static function handle_upload() {
        self::guard( 'btbi_import_bookings' );

        $file = $_FILES['btbi_bookings_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        if ( ! $file || ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK || ! is_uploaded_file( $file['tmp_name'] ) ) {
            self::finish( array( 'error' => __( 'No file was uploaded, or the upload failed.', 'btbi' ) ) );
        }
        if ( $file['size'] > self::MAX_BYTES ) {
            self::finish( array( 'error' => __( 'The file is larger than 10 MB.', 'btbi' ) ) );
        }
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, array( 'csv', 'txt' ), true ) ) {
            self::finish( array( 'error' => __( 'Please upload a .csv file. Export from Excel with "Save as CSV".', 'btbi' ) ) );
        }

        // Read straight from PHP's temp upload so patient data never lands in wp-content/uploads.
        $result = self::import_file( $file['tmp_name'], sanitize_file_name( $file['name'] ) );
        self::finish( $result );
    }

    public static function handle_reattribute() {
        self::guard( 'btbi_reattribute' );
        $counts = BTBI_Bookings::attribute_all();
        BTBI_Logger::info( 'import', 'Attribution re-run.', $counts );
        self::finish( array( 'reattributed' => $counts ) );
    }

    public static function handle_save_prices() {
        self::guard( 'btbi_save_prices' );

        $names  = (array) wp_unslash( $_POST['btbi_price_name'] ?? array() );  // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $values = (array) wp_unslash( $_POST['btbi_price_value'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $rows   = array();
        foreach ( $names as $i => $name ) {
            $name = sanitize_text_field( $name );
            if ( $name === '' ) {
                continue;
            }
            $cents = self::parse_money( (string) ( $values[ $i ] ?? '' ) );
            if ( $cents !== null ) {
                $rows[ mb_substr( $name, 0, 190 ) ] = $cents;
            }
        }

        $res = BTBI_Bookings::save_prices( $rows, ! empty( $_POST['btbi_apply_prices'] ) );
        BTBI_Logger::info( 'system', "Service prices saved: {$res['saved']} services, applied to {$res['applied']} bookings." );
        self::finish( array( 'prices' => $res ) );
    }

    private static function guard( $action ) {
        if ( ! current_user_can( 'btbi_manage' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'btbi' ), 403 );
        }
        check_admin_referer( $action );
    }

    private static function finish( $result ) {
        set_transient( 'btbi_import_result_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( 'admin.php?page=btbi-settings#btbi-bookings-import' ) );
        exit;
    }

    public static function pop_result() {
        $key    = 'btbi_import_result_' . get_current_user_id();
        $result = get_transient( $key );
        if ( $result !== false ) {
            delete_transient( $key );
        }
        return $result;
    }

    /** @return array Import summary (counts, warnings, row errors). Never contains patient data. */
    public static function import_file( $path, $filename ) {
        global $wpdb;

        $content = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        if ( $content === false || trim( $content ) === '' ) {
            return array( 'error' => __( 'The file is empty.', 'btbi' ) );
        }
        $content = self::to_utf8( $content );

        $rows = self::parse_csv( $content );
        if ( count( $rows ) < 2 ) {
            return array( 'error' => __( 'The file has no data rows.', 'btbi' ) );
        }

        $headers = array_shift( $rows );
        $map     = self::map_headers( $headers );

        if ( ! isset( $map['appointment_at'] ) && ! isset( $map['booked_at'] ) ) {
            return array(
                'error'   => __( 'Could not find a date column. Expected a header such as "Date", "Appointment date" or "Date du rendez-vous".', 'btbi' ),
                'headers' => array_values( array_filter( array_map( 'sanitize_text_field', $headers ) ) ),
            );
        }

        $warnings = array();
        if ( ! isset( $map['booked_at'] ) ) {
            $warnings[] = __( 'No "booking created" date column found. Bookings were saved, but they cannot be matched to website visits, so they show as Staff / Phone. Ask Doctena for an export that includes when each appointment was booked.', 'btbi' );
        }
        if ( ! isset( $map['value'] ) ) {
            $warnings[] = __( 'No price column found. Values come from the service price list below, or the default booking value.', 'btbi' );
        }

        $batch   = gmdate( 'YmdHis' ) . '-' . substr( md5( $filename . wp_rand() ), 0, 6 );
        $default = (int) BTBI_Settings::get( 'default_value', 0 );
        $bt      = btbi_table( 'bookings' );
        $now     = current_time( 'mysql' );

        $stats  = array( 'imported' => 0, 'duplicates' => 0, 'cancelled' => 0, 'invalid' => 0 );
        $errors = array();

        foreach ( array_slice( $rows, 0, self::MAX_ROWS ) as $i => $cells ) {
            $line = $i + 2;
            if ( count( array_filter( $cells, 'strlen' ) ) === 0 ) {
                continue;
            }
            $get = function ( $field ) use ( $map, $cells ) {
                return isset( $map[ $field ] ) ? trim( (string) ( $cells[ $map[ $field ] ] ?? '' ) ) : '';
            };

            $status = mb_strtolower( $get( 'status' ) );
            if ( $status !== '' && self::contains_any( $status, self::$cancel_words ) ) {
                $stats['cancelled']++;
                continue;
            }

            $appt   = self::parse_datetime( $get( 'appointment_at' ), $get( 'appointment_time' ) );
            $booked = self::parse_datetime( $get( 'booked_at' ) );
            if ( ! $appt && ! $booked ) {
                $stats['invalid']++;
                if ( count( $errors ) < 20 ) {
                    /* translators: %d: line number in the CSV file */
                    $errors[] = sprintf( __( 'Line %d: date not recognised.', 'btbi' ), $line );
                }
                continue;
            }

            $name = $get( 'customer_name' );
            if ( $name === '' ) {
                $name = trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) );
            }
            $email   = sanitize_email( $get( 'customer_email' ) );
            $phone   = preg_replace( '/[^\d+\s().\-]/', '', $get( 'customer_phone' ) );
            $service = mb_substr( sanitize_text_field( $get( 'service' ) ), 0, 190 );
            $prac    = mb_substr( sanitize_text_field( $get( 'practitioner' ) ), 0, 100 );

            $ext_raw     = $get( 'external_id' );
            $external_id = $ext_raw !== ''
                ? 'doctena:' . mb_substr( sanitize_text_field( $ext_raw ), 0, 90 )
                : 'h:' . BTBI_Crypto::hash( mb_strtolower( $name ) . '|' . mb_strtolower( $email ) . '|' . ( $appt ?: $booked ) . '|' . $service . '|' . $prac );

            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$bt} WHERE external_id = %s", $external_id ) ); // phpcs:ignore
            if ( $exists ) {
                $stats['duplicates']++;
                continue;
            }

            $value = self::parse_money( $get( 'value' ) );
            if ( ! $value ) {
                $value = BTBI_Bookings::price_for_service( $service ) ?: $default;
            }

            $wpdb->insert( $bt, array(
                'external_id'      => $external_id,
                'booked_at'        => $booked ?: $appt,
                'booked_at_exact'  => $booked ? 1 : 0,
                'appointment_at'   => $appt ?: null,
                'customer_name'    => BTBI_Crypto::encrypt( mb_substr( sanitize_text_field( $name ), 0, 120 ) ),
                'customer_email'   => BTBI_Crypto::encrypt( mb_substr( $email, 0, 150 ) ),
                'customer_phone'   => BTBI_Crypto::encrypt( mb_substr( trim( $phone ), 0, 40 ) ),
                'service'          => $service,
                'service_category' => mb_substr( sanitize_text_field( $get( 'service_category' ) ), 0, 100 ),
                'practitioner'     => $prac,
                'value_cents'      => (int) $value,
                'currency'         => 'EUR',
                'heard_about_us'   => mb_substr( sanitize_text_field( $get( 'heard_about_us' ) ), 0, 100 ),
                'source'           => self::classify_source( $get( 'channel' ) ),
                'import_batch'     => $batch,
                'created_at'       => $now,
            ) );

            if ( $wpdb->insert_id ) {
                $stats['imported']++;
            } else {
                $stats['invalid']++;
                if ( count( $errors ) < 20 ) {
                    /* translators: %d: line number in the CSV file */
                    $errors[] = sprintf( __( 'Line %d: could not be saved.', 'btbi' ), $line );
                }
            }
        }

        if ( count( $rows ) > self::MAX_ROWS ) {
            /* translators: %d: maximum rows */
            $warnings[] = sprintf( __( 'Only the first %d rows were read. Split the file and import the rest separately.', 'btbi' ), self::MAX_ROWS );
        }

        $attribution = $stats['imported'] > 0 ? BTBI_Bookings::attribute_all( $batch ) : array();
        BTBI_Stats::bump_cache();

        BTBI_Logger::info( 'import', sprintf(
            'Doctena import "%s": %d imported, %d duplicates, %d cancelled, %d invalid.',
            $filename, $stats['imported'], $stats['duplicates'], $stats['cancelled'], $stats['invalid']
        ), array( 'batch' => $batch, 'attribution' => $attribution, 'columns' => array_keys( $map ) ) );

        if ( $errors ) {
            BTBI_Logger::warning( 'import', 'Import row errors: ' . implode( ' ', $errors ), array( 'batch' => $batch ) );
        }

        return array(
            'file'        => $filename,
            'batch'       => $batch,
            'stats'       => $stats,
            'attribution' => $attribution,
            'columns'     => array_keys( $map ),
            'warnings'    => $warnings,
            'errors'      => $errors,
        );
    }

    private static function to_utf8( $content ) {
        if ( strncmp( $content, "\xEF\xBB\xBF", 3 ) === 0 ) {
            $content = substr( $content, 3 );
        }
        if ( ! mb_check_encoding( $content, 'UTF-8' ) ) {
            $content = mb_convert_encoding( $content, 'UTF-8', 'Windows-1252' );
        }
        return $content;
    }

    private static function parse_csv( $content ) {
        $first = strtok( $content, "\n" );
        $delim = ',';
        $best  = 0;
        foreach ( array( ';', ',', "\t" ) as $d ) {
            $n = substr_count( $first, $d );
            if ( $n > $best ) {
                $best  = $n;
                $delim = $d;
            }
        }

        $fh = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        fwrite( $fh, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        rewind( $fh );
        $rows = array();
        while ( ( $cells = fgetcsv( $fh, 0, $delim, '"', '' ) ) !== false ) {
            $rows[] = $cells;
            if ( count( $rows ) > self::MAX_ROWS + 1 ) {
                break;
            }
        }
        fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
        return $rows;
    }

    private static function normalise( $header ) {
        $h = mb_strtolower( trim( (string) $header ) );
        $h = preg_replace( '/\s+/u', ' ', $h );
        return trim( $h, " :*" );
    }

    /** @return array field => column index */
    public static function map_headers( $headers ) {
        $map = array();
        foreach ( $headers as $idx => $raw ) {
            $h = self::normalise( $raw );
            if ( $h === '' ) {
                continue;
            }
            foreach ( self::$aliases as $field => $aliases ) {
                if ( isset( $map[ $field ] ) ) {
                    continue;
                }
                if ( in_array( $h, $aliases, true ) || in_array( rtrim( $h, '?' ), $aliases, true ) ) {
                    $map[ $field ] = $idx;
                    continue 2;
                }
            }
            // Free-text form questions vary in wording; catch the common ones.
            if ( ! isset( $map['heard_about_us'] ) && self::contains_any( $h, array( 'hear about', 'heard', 'connu', 'gefunden', 'erfahren' ) ) ) {
                $map['heard_about_us'] = $idx;
            }
        }
        return $map;
    }

    private static function contains_any( $haystack, $needles ) {
        foreach ( $needles as $n ) {
            if ( strpos( $haystack, $n ) !== false ) {
                return true;
            }
        }
        return false;
    }

    public static function classify_source( $value ) {
        $v = mb_strtolower( trim( $value ) );
        if ( $v === '' ) {
            return 'import';
        }
        if ( self::contains_any( $v, array( 'online', 'web', 'internet', 'doctena', 'widget', 'en ligne' ) ) ) {
            return 'online';
        }
        if ( self::contains_any( $v, array( 'phone', 'téléphone', 'telephone', 'telefon', 'tel', 'call', 'appel', 'staff', 'secr', 'offline', 'hors ligne' ) ) ) {
            return 'phone';
        }
        if ( self::contains_any( $v, array( 'walk', 'sur place', 'vor ort', 'cabinet', 'praxis', 'reception', 'réception', 'desk' ) ) ) {
            return 'walkin';
        }
        return 'import';
    }

    /** Dates are read day-first (Luxembourg format); returns 'Y-m-d H:i:s' or ''. */
    public static function parse_datetime( $date, $time = '' ) {
        $date = trim( (string) $date );
        if ( $date === '' ) {
            return '';
        }
        $str = trim( $date . ' ' . trim( (string) $time ) );
        $str = preg_replace( '/\s+/', ' ', str_replace( array( 'T', 'h' ), array( ' ', ':' ), $str ) );

        $formats = array(
            'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d',
            'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y',
            'd.m.Y H:i:s', 'd.m.Y H:i', 'd.m.Y',
            'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y',
            'd/m/y H:i', 'd/m/y', 'd.m.y H:i', 'd.m.y',
        );
        foreach ( $formats as $f ) {
            $dt   = DateTime::createFromFormat( '!' . $f, $str );
            $errs = DateTime::getLastErrors();
            $ok   = $errs === false || ( $errs['warning_count'] === 0 && $errs['error_count'] === 0 );
            if ( $dt && $ok ) {
                $y = (int) $dt->format( 'Y' );
                if ( $y >= 2000 && $y <= 2100 ) {
                    return $dt->format( 'Y-m-d H:i:s' );
                }
            }
        }
        return '';
    }

    /** "€80,00", "1.234,56", "1,234.56", "80" → cents. Null when unparseable. */
    public static function parse_money( $raw ) {
        $s = preg_replace( '/[^\d,.\-]/', '', (string) $raw );
        if ( $s === '' || $s === '-' ) {
            return null;
        }
        $last_comma = strrpos( $s, ',' );
        $last_dot   = strrpos( $s, '.' );

        if ( $last_comma !== false && $last_dot !== false ) {
            $dec = $last_comma > $last_dot ? ',' : '.';
            $s   = str_replace( $dec === ',' ? '.' : ',', '', $s );
            $s   = str_replace( ',', '.', $s );
        } elseif ( $last_comma !== false ) {
            $s = preg_match( '/,\d{1,2}$/', $s ) ? str_replace( ',', '.', str_replace( '.', '', $s ) ) : str_replace( ',', '', $s );
        } elseif ( $last_dot !== false && preg_match( '/^-?\d{1,3}(\.\d{3})+$/', $s ) ) {
            $s = str_replace( '.', '', $s );
        }

        if ( ! is_numeric( $s ) ) {
            return null;
        }
        return max( 0, (int) round( (float) $s * 100 ) );
    }
}

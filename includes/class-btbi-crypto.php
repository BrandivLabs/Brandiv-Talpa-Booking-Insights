<?php
defined( 'ABSPATH' ) || exit;

// Key derives from the AUTH salt: changing that salt makes stored patient details unreadable.
class BTBI_Crypto {

    const PREFIX = 'v1:';
    const CIPHER = 'aes-256-gcm';

    private static function key() {
        return hash( 'sha256', wp_salt( 'auth' ) . '|btbi-pii', true );
    }

    public static function encrypt( $plain ) {
        $plain = (string) $plain;
        if ( $plain === '' ) {
            return '';
        }
        $iv  = random_bytes( 12 );
        $tag = '';
        $ct  = openssl_encrypt( $plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag );
        if ( $ct === false ) {
            return '';
        }
        return self::PREFIX . base64_encode( $iv . $tag . $ct );
    }

    public static function decrypt( $stored ) {
        $stored = (string) $stored;
        if ( $stored === '' || strpos( $stored, self::PREFIX ) !== 0 ) {
            return '';
        }
        $raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true );
        if ( $raw === false || strlen( $raw ) < 29 ) {
            return '';
        }
        $plain = openssl_decrypt( substr( $raw, 28 ), self::CIPHER, self::key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
        return $plain === false ? '' : $plain;
    }

    /** Keyed hash for deduplication without storing PII in clear. */
    public static function hash( $value ) {
        return substr( hash_hmac( 'sha256', (string) $value, self::key() ), 0, 40 );
    }

    public static function initials( $name ) {
        $parts = preg_split( '/[\s\-]+/u', trim( (string) $name ), -1, PREG_SPLIT_NO_EMPTY );
        $out   = '';
        foreach ( array_slice( $parts, 0, 3 ) as $p ) {
            $out .= mb_strtoupper( mb_substr( $p, 0, 1 ) ) . '.';
        }
        return $out;
    }

    public static function mask_phone( $phone ) {
        $digits = preg_replace( '/\D/', '', (string) $phone );
        if ( strlen( $digits ) < 4 ) {
            return '';
        }
        return '•••• ' . substr( $digits, -4 );
    }
}

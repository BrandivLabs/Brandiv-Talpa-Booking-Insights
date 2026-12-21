<?php
defined( 'ABSPATH' ) || exit;

class BTBI_Source {

    private static $search_engines = array(
        'google'     => 'Google',
        'bing'       => 'Bing',
        'yahoo'      => 'Yahoo',
        'duckduckgo' => 'DuckDuckGo',
        'ecosia'     => 'Ecosia',
        'qwant'      => 'Qwant',
        'yandex'     => 'Yandex',
        'baidu'      => 'Baidu',
        'brave'      => 'Brave',
        'startpage'  => 'Startpage',
    );

    private static $google_non_search = array(
        'mail.google',
        'docs.google',
        'drive.google',
        'accounts.google',
        'calendar.google',
        'meet.google',
    );

    private static $ai_hosts = array(
        'chatgpt.com'    => 'ChatGPT',
        'chat.openai.com' => 'ChatGPT',
        'openai.com'     => 'OpenAI',
        'perplexity.ai'  => 'Perplexity',
        'gemini.google.com' => 'Gemini',
        'copilot.microsoft.com' => 'Copilot',
        'claude.ai'      => 'Claude',
    );

    private static $social_hosts = array(
        'facebook.com'   => 'Facebook',
        'fb.com'         => 'Facebook',
        'instagram.com'  => 'Instagram',
        'twitter.com'    => 'Twitter',
        'x.com'          => 'Twitter',
        't.co'           => 'Twitter',
        'linkedin.com'   => 'LinkedIn',
        'tiktok.com'     => 'TikTok',
        'pinterest.com'  => 'Pinterest',
        'reddit.com'     => 'Reddit',
        'youtube.com'    => 'YouTube',
        'threads.net'    => 'Threads',
        'snapchat.com'   => 'Snapchat',
    );

    /**
     * Classify a visit's traffic source.
     *
     * @param array $ctx {
     *     @type string $ref        Referrer host (lowercase).
     *     @type string $utm_source
     *     @type string $utm_medium
     *     @type bool   $gclid
     *     @type bool   $msclkid
     *     @type bool   $fbclid
     * }
     * @return array {source_type, source_name, channel_group, channel_sub}
     */
    public static function classify( $ctx ) {
        $ref        = strtolower( trim( $ctx['ref'] ?? '' ) );
        $utm_source = strtolower( trim( $ctx['utm_source'] ?? '' ) );
        $utm_medium = strtolower( trim( $ctx['utm_medium'] ?? '' ) );
        $gclid      = ! empty( $ctx['gclid'] );
        $msclkid    = ! empty( $ctx['msclkid'] );
        $fbclid     = ! empty( $ctx['fbclid'] );

        // 1. Google Ads click ID
        if ( $gclid ) {
            return self::result( 'paid', 'Google Ads', 'other', 'paid_google' );
        }

        // 2. Microsoft Ads click ID
        if ( $msclkid ) {
            return self::result( 'paid', 'Microsoft Ads', 'other', 'paid_microsoft' );
        }

        // 3. UTM medium = paid variants
        if ( in_array( $utm_medium, array( 'cpc', 'ppc', 'paid', 'display' ), true ) ) {
            $name = $utm_source ? ucfirst( $utm_source ) : 'Paid';
            return self::result( 'paid', $name, 'other', 'paid_' . self::slug( $utm_source ?: 'other' ) );
        }

        // 4. UTM medium = email
        if ( in_array( $utm_medium, array( 'email', 'newsletter' ), true ) ) {
            $name = $utm_source ? ucfirst( $utm_source ) : 'Email';
            return self::result( 'email', $name, 'other', 'email' );
        }

        // 5. UTM medium = social or fbclid
        if ( $utm_medium === 'social' || $fbclid ) {
            $name = $utm_source ? ucfirst( $utm_source ) : 'Social';
            return self::result( 'social', $name, 'other', 'social' );
        }

        // 6. UTM medium = organic
        if ( $utm_medium === 'organic' ) {
            $name = $utm_source ? ucfirst( $utm_source ) : 'Search';
            return self::result( 'organic', $name, 'seo_maps', 'seo_organic' );
        }

        // 7. Google Business Profile UTM
        if ( in_array( $utm_source, array( 'gmb', 'gbp', 'google_business', 'google_my_business' ), true ) ) {
            return self::result( 'maps', 'Google Business Profile', 'seo_maps', 'maps' );
        }

        // 8. No referrer or own site → direct
        $own_host = wp_parse_url( home_url(), PHP_URL_HOST );
        if ( $ref === '' || $ref === $own_host ) {
            return self::result( 'direct', 'Direct', 'direct', 'direct' );
        }

        // 9. Google Maps referrer
        if ( self::host_matches( $ref, 'maps.google' ) ) {
            return self::result( 'maps', 'Google Maps', 'seo_maps', 'maps' );
        }

        // 10. Search engines (exclude non-search Google properties)
        foreach ( self::$google_non_search as $skip ) {
            if ( self::host_matches( $ref, $skip ) ) {
                return self::result( 'referral', ucfirst( explode( '.', $ref )[0] ) . ' (Google)', 'other', 'referral' );
            }
        }
        foreach ( self::$search_engines as $host_part => $name ) {
            if ( self::host_matches( $ref, $host_part ) ) {
                return self::result( 'organic', $name, 'seo_maps', 'seo_organic' );
            }
        }

        // 11. AI hosts
        foreach ( self::$ai_hosts as $host => $name ) {
            if ( self::host_matches( $ref, $host ) ) {
                return self::result( 'ai', $name, 'other', 'ai' );
            }
        }

        // 12. Social hosts
        foreach ( self::$social_hosts as $host => $name ) {
            if ( self::host_matches( $ref, $host ) ) {
                return self::result( 'social', $name, 'other', 'social' );
            }
        }

        // 13. Everything else → referral
        return self::result( 'referral', $ref, 'other', 'referral' );
    }

    private static function result( $type, $name, $group, $sub ) {
        return array(
            'source_type'   => $type,
            'source_name'   => $name,
            'channel_group' => $group,
            'channel_sub'   => $sub,
        );
    }

    private static function host_matches( $host, $pattern ) {
        return $host === $pattern
            || str_ends_with( $host, '.' . $pattern )
            || str_contains( $host, $pattern . '.' );
    }

    private static function slug( $str ) {
        return preg_replace( '/[^a-z0-9_]/', '_', strtolower( $str ) );
    }

    public static function channel_group_label( $group ) {
        $map = array(
            'seo_maps'    => __( 'SEO & Maps', 'btbi' ),
            'direct'      => __( 'Direct', 'btbi' ),
            'staff_phone' => __( 'Staff / Phone', 'btbi' ),
            'other'       => __( 'Other', 'btbi' ),
        );
        return $map[ $group ] ?? $group;
    }

    public static function channel_sub_label( $sub ) {
        $map = array(
            'seo_organic'     => __( 'SEO (Organic Search)', 'btbi' ),
            'maps'            => __( 'Maps', 'btbi' ),
            'direct'          => __( 'Direct', 'btbi' ),
            'direct_wom'      => __( 'Direct - word of mouth', 'btbi' ),
            'direct_returning' => __( 'Direct - returning customer', 'btbi' ),
            'staff_phone'     => __( 'Staff / phone booking', 'btbi' ),
            'paid_google'     => __( 'Google Ads', 'btbi' ),
            'paid_microsoft'  => __( 'Microsoft Ads', 'btbi' ),
            'social'          => __( 'Social', 'btbi' ),
            'email'           => __( 'Email', 'btbi' ),
            'ai'              => __( 'AI', 'btbi' ),
            'referral'        => __( 'Referral', 'btbi' ),
        );
        return $map[ $sub ] ?? $sub;
    }
}

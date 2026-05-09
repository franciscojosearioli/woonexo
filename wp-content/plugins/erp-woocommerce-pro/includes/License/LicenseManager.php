<?php
declare(strict_types=1);

namespace ERPWooPro\License;

final class LicenseManager {

    private static ?self $instance = null;

    /** Remote validation endpoint */
    private const API_ENDPOINT = 'http://127.0.0.1:8000/api/license/validate';

    /** HMAC secret shared with your license server */
    private const HMAC_SECRET  = '54109d22252e343d58469bce34058f78c63611c7982289692910c06f7cc1aa30';

    /** How often to re-validate (seconds) */
    private const CACHE_TTL    = 43200; // 12 hours

    private const OPTION_KEY   = 'erp_wc_pro_license_data';
    private const LAST_CHECK   = 'erp_wc_pro_last_check';
    private const LICENSE_KEY  = 'erp_wc_pro_license_key';

    private ?array $license_data = null;
    private bool   $valid        = false;

    private function __construct() {
        $this->load();
    }

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // ---------------------------------------------------------------
    // Public API
    // ---------------------------------------------------------------

    public function is_valid(): bool {
        return $this->valid;
    }

    public function has( string $feature ): bool {
        if ( ! $this->valid ) return false;
        $features = $this->license_data['features'] ?? [];
        return in_array( $feature, $features, true );
    }

    public function get_plan(): string {
        return $this->license_data['plan'] ?? '';
    }

    public function get_expires_at(): string {
        return $this->license_data['expires_at'] ?? '';
    }

    public function get_status(): string {
        return $this->license_data['status'] ?? 'unknown';
    }

    public function get_key(): string {
        return (string) get_option( self::LICENSE_KEY, '' );
    }

    /**
     * Save a new key and immediately validate it.
     */
    public function activate( string $key ): array {
        $key = sanitize_text_field( $key );
        update_option( self::LICENSE_KEY, $key );
        return $this->validate_remote( $key, force: true );
    }

    /**
     * Deactivate / remove license.
     */
    public function deactivate(): void {
        delete_option( self::LICENSE_KEY );
        delete_option( self::OPTION_KEY );
        delete_option( self::LAST_CHECK );
        $this->valid        = false;
        $this->license_data = null;
    }

    // ---------------------------------------------------------------
    // Internal
    // ---------------------------------------------------------------

    private function load(): void {
        $key = $this->get_key();
        if ( empty( $key ) ) {
            $this->valid = false;
            return;
        }

        $last_check = (int) get_option( self::LAST_CHECK, 0 );
        $now        = time();

        // Use cached data if fresh
        if ( ( $now - $last_check ) < self::CACHE_TTL ) {
            $cached = get_option( self::OPTION_KEY, null );
            if ( $cached && $this->verify_cached( $cached, $key ) ) {
                $this->license_data = $cached;
                $this->valid        = ( $cached['status'] ?? '' ) === 'active';
                return;
            }
        }

        // Need fresh validation
        $result = $this->validate_remote( $key );
        if ( isset( $result['error'] ) ) {
            // API unreachable → BLOCK (no fallback)
            $this->valid = false;
        }
    }

    /**
     * Perform remote HTTPS validation.
     *
     * @param string $key    License key
     * @param bool   $force  Ignore cache TTL
     */
    public function validate_remote( string $key, bool $force = false ): array {
        if ( empty( $key ) ) {
            $this->valid = false;
            return [ 'error' => 'no_key' ];
        }

        $payload = [
            'license_key'    => $key,
            'domain'         => wp_parse_url( home_url(), PHP_URL_HOST ),
            'site_url'       => home_url(),
            'plugin_version' => ERP_WC_PRO_VERSION,
            'wp_version'     => get_bloginfo( 'version' ),
            'wc_version'     => defined( 'WC_VERSION' ) ? WC_VERSION : '',
            'php_version'    => PHP_VERSION,
            'server_ip'      => sanitize_text_field( $_SERVER['SERVER_ADDR'] ?? '' ),
            'timestamp'      => time(),
        ];

        $response = wp_remote_post( self::API_ENDPOINT, [
            'timeout'     => 15,
            'sslverify'   => true,
            'body'        => $payload,
            'headers'     => [
                'X-ERP-Domain' => $payload['domain'],
            ],
        ] );

        // API unreachable or error → hard block
        if ( is_wp_error( $response ) ) {
            $this->valid = false;
            update_option( self::OPTION_KEY, [] );
            return [ 'error' => 'api_unreachable', 'message' => $response->get_error_message() ];
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code !== 200 ) {
            $this->valid = false;
            return [ 'error' => 'api_http_error', 'code' => $code ];
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( ! is_array( $data ) ) {
            $this->valid = false;
            return [ 'error' => 'invalid_response' ];
        }

        // Cryptographic verification
        if ( ! $this->verify_signature( $data, $payload ) ) {
            $this->valid = false;
            return [ 'error' => 'signature_invalid' ];
        }

        // Domain verification
        if ( ! $this->verify_domain( $data, $payload ) ) {
            $this->valid = false;
            return [ 'error' => 'domain_mismatch' ];
        }

        // Timestamp verification (prevent replay attacks, ±5 min)
        if ( ! $this->verify_timestamp( $data ) ) {
            $this->valid = false;
            return [ 'error' => 'timestamp_invalid' ];
        }

        // Persist
        $data['_key_hash'] = $this->hash_key( $key );
        update_option( self::OPTION_KEY, $data );
        update_option( self::LAST_CHECK, time() );

        $this->license_data = $data;
        $this->valid        = ( $data['status'] ?? '' ) === 'active';

        return $data;
    }

    // ---------------------------------------------------------------
    // Cryptographic helpers
    // ---------------------------------------------------------------

    /**
     * Verify HMAC-SHA256 signature from API.
     * API must include "signature" field = HMAC of JSON body (minus signature itself).
     */
    private function verify_signature( array $data, array $payload ): bool {
        $signature = $data['signature'] ?? '';
        if ( empty( $signature ) ) return false;

        $check = $data;
        unset( $check['signature'] );

        // Sort for deterministic encoding
        ksort( $check );
        $expected = hash_hmac( 'sha256', json_encode( $check ), self::HMAC_SECRET );

        return hash_equals( $expected, $signature );
    }

    private function verify_domain( array $data, array $payload ): bool {
        $licensed_domain = $data['domain'] ?? '';
        if ( empty( $licensed_domain ) ) return false;
        return $licensed_domain === $payload['domain'];
    }

    private function verify_timestamp( array $data ): bool {
        $ts = (int) ( $data['server_timestamp'] ?? 0 );
        if ( $ts === 0 ) return false;
        return abs( time() - $ts ) < 300; // 5 minutes tolerance
    }

    private function verify_checksum( array $data ): bool {
        $checksum = $data['checksum'] ?? '';
        if ( empty( $checksum ) ) return false;

        $check = $data;
        unset( $check['checksum'], $check['signature'] );
        ksort( $check );

        $expected = hash( 'sha256', json_encode( $check ) . self::HMAC_SECRET );
        return hash_equals( $expected, $checksum );
    }

    /**
     * Verify locally-cached license hasn't been tampered with.
     */
    private function verify_cached( array $cached, string $key ): bool {
        $stored_hash = $cached['_key_hash'] ?? '';
        if ( empty( $stored_hash ) ) return false;
        return hash_equals( $this->hash_key( $key ), $stored_hash );
    }

    private function hash_key( string $key ): string {
        return hash_hmac( 'sha256', $key, self::HMAC_SECRET . home_url() );
    }

    /**
     * Re-validate before any critical action.
     */
    public function check_before_action( string $action = '' ): bool {
        $key = $this->get_key();
        if ( empty( $key ) ) return false;

        // Force fresh check for critical actions
        $result = $this->validate_remote( $key, force: true );
        return $this->valid;
    }
}

<?php
declare(strict_types=1);

namespace ERPWooPro\Security;

/**
 * Verifies that core plugin files haven't been tampered with.
 *
 * HOW TO USE:
 * 1. After finalizing your plugin, run: php bin/generate-checksums.php
 * 2. That script writes the hashes into checksums.json
 * 3. On every request this class verifies those hashes.
 *
 * If any file differs → block the plugin.
 */
class IntegrityChecker {

    private const CHECKSUMS_FILE = ERP_WC_PRO_DIR . 'checksums.json';

    public function verify(): bool {
        if ( ! file_exists( self::CHECKSUMS_FILE ) ) {
            // First run or dev mode: skip (you should generate checksums before deploy)
            return true;
        }

        $raw = file_get_contents( self::CHECKSUMS_FILE );
        if ( $raw === false ) return false;

        $checksums = json_decode( $raw, true );
        if ( ! is_array( $checksums ) || empty( $checksums ) ) return false;

        foreach ( $checksums as $relative_path => $expected_hash ) {
            $full_path = ERP_WC_PRO_DIR . $relative_path;

            if ( ! file_exists( $full_path ) ) {
                $this->log_violation( 'missing_file', $relative_path );
                return false;
            }

            $actual_hash = hash_file( 'sha256', $full_path );
            if ( ! hash_equals( $expected_hash, $actual_hash ) ) {
                $this->log_violation( 'hash_mismatch', $relative_path );
                return false;
            }
        }

        return true;
    }

    private function log_violation( string $type, string $file ): void {
        error_log( sprintf(
            '[ERP WooCommerce PRO] Integrity violation [%s]: %s — ERP blocked.',
            $type,
            $file
        ) );

        // Also clear license cache to force re-check
        delete_option( 'erp_wc_pro_license_data' );
        delete_option( 'erp_wc_pro_last_check' );
    }
}

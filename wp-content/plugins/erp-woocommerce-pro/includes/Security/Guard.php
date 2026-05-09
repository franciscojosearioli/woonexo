<?php
declare(strict_types=1);

namespace ERPWooPro\Security;

use ERPWooPro\License\LicenseManager;

class Guard {

    /**
     * Verify nonce + capability + license in one call.
     * Dies on failure.
     */
    public static function check_ajax( string $nonce_action, string $capability = 'manage_woocommerce' ): void {
        // Nonce
        if ( ! check_ajax_referer( $nonce_action, '_nonce', false ) ) {
            wp_send_json_error( [ 'message' => __( 'Seguridad: nonce inválido.', 'erp-wc-pro' ) ], 403 );
        }

        // Capability
        if ( ! current_user_can( $capability ) ) {
            wp_send_json_error( [ 'message' => __( 'No tenés permisos para esta acción.', 'erp-wc-pro' ) ], 403 );
        }

        // License
        if ( ! LicenseManager::instance()->is_valid() ) {
            wp_send_json_error( [ 'message' => __( 'Licencia requerida para usar ERP WooCommerce PRO.', 'erp-wc-pro' ) ], 403 );
        }
    }

    /**
     * Verify nonce + capability + license + specific feature flag.
     */
    public static function check_ajax_feature( string $nonce_action, string $feature, string $capability = 'manage_woocommerce' ): void {
        self::check_ajax( $nonce_action, $capability );

        if ( ! LicenseManager::instance()->has( $feature ) ) {
            wp_send_json_error( [
                'message' => sprintf(
                    __( 'La función "%s" no está disponible en tu plan actual.', 'erp-wc-pro' ),
                    $feature
                ),
            ], 403 );
        }
    }

    /**
     * Sanitize and validate incoming data array.
     */
    public static function sanitize_input( array $data, array $rules ): array {
        $clean = [];
        foreach ( $rules as $key => $type ) {
            $value = $data[ $key ] ?? null;
            $clean[ $key ] = match ( $type ) {
                'int'      => absint( $value ),
                'float'    => (float) sanitize_text_field( (string) $value ),
                'text'     => sanitize_text_field( (string) $value ),
                'textarea' => sanitize_textarea_field( (string) $value ),
                'email'    => sanitize_email( (string) $value ),
                'url'      => esc_url_raw( (string) $value ),
                'bool'     => (bool) $value,
                default    => sanitize_text_field( (string) $value ),
            };
        }
        return $clean;
    }
}

<?php
declare(strict_types=1);

namespace ERPWooPro\Modules;

use ERPWooPro\License\LicenseManager;

abstract class AbstractModule {

    protected LicenseManager $license;

    public function __construct( LicenseManager $license ) {
        $this->license = $license;
    }

    abstract public function boot(): void;

    /**
     * Verify license is valid before performing action.
     * Also does a fresh remote re-check.
     */
    protected function guard( string $feature = '' ): bool {
        if ( ! $this->license->is_valid() ) return false;
        if ( ! empty( $feature ) && ! $this->license->has( $feature ) ) return false;
        return true;
    }

    /**
     * Register an AJAX handler with built-in license guard.
     */
    protected function register_ajax( string $action, callable $callback, string $feature = '' ): void {
        add_action( 'wp_ajax_' . $action, function () use ( $callback, $action, $feature ): void {
            if ( ! $this->license->is_valid() ) {
                wp_send_json_error( [ 'message' => __( 'Licencia requerida.', 'erp-wc-pro' ) ], 403 );
            }
            if ( ! empty( $feature ) && ! $this->license->has( $feature ) ) {
                wp_send_json_error( [ 'message' => __( 'Función no disponible en tu plan.', 'erp-wc-pro' ) ], 403 );
            }
            $callback();
        } );
    }
}

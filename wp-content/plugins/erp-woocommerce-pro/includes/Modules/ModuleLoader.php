<?php
declare(strict_types=1);

namespace ERPWooPro\Modules;

use ERPWooPro\License\LicenseManager;

class ModuleLoader {

    /** Map of feature flag => module class */
    private const MODULE_MAP = [
        'dashboard'        => \ERPWooPro\Modules\Dashboard\DashboardModule::class,
        'orders'           => \ERPWooPro\Modules\Orders\OrdersModule::class,
        'products'         => \ERPWooPro\Modules\Products\ProductsModule::class,
        'inventory'        => \ERPWooPro\Modules\Inventory\InventoryModule::class,
        'afip'             => \ERPWooPro\Modules\AFIP\AFIPModule::class,
        'correo_argentino' => \ERPWooPro\Modules\CorreoArgentino\CorreoArgentinoModule::class,
        'finance'          => \ERPWooPro\Modules\Finance\FinanceModule::class,
    ];

    private LicenseManager $license;

    public function __construct( LicenseManager $license ) {
        $this->license = $license;
    }

    public function load_all(): void {
        if ( ! $this->license->is_valid() ) return;

        foreach ( self::MODULE_MAP as $feature => $class ) {
            if ( $this->license->has( $feature ) ) {
                $this->load_module( $class );
            }
        }
    }

    public function load_module( string $class ): void {
        if ( class_exists( $class ) ) {
            $module = new $class( $this->license );
            if ( $module instanceof AbstractModule ) {
                $module->boot();
            }
        }
    }

    /**
     * Returns modules available for this license (for UI rendering).
     */
    public function get_available_features(): array {
        return array_filter(
            array_keys( self::MODULE_MAP ),
            fn( $f ) => $this->license->has( $f )
        );
    }

    /**
     * Returns all modules (for showing locked badges on unavailable ones).
     */
    public function get_all_features(): array {
        return array_keys( self::MODULE_MAP );
    }
}

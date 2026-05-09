<?php
declare(strict_types=1);

namespace ERPWooPro;

use ERPWooPro\License\LicenseManager;
use ERPWooPro\Admin\AdminMenu;
use ERPWooPro\Admin\SetupWizard;
use ERPWooPro\Admin\Assets;
use ERPWooPro\DB\Installer;

final class Core {

    private static ?self $instance = null;
    private LicenseManager $license;

    private function __construct() {}

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function boot(): void {
        $this->license = LicenseManager::instance();

        // Always register DB tables and ensure plugin tables exist
        Installer::register_tables();
        Installer::ensure_installed();

        // Admin boot
        if ( is_admin() ) {
            $this->boot_admin();
        }

        // Front hooks only if license valid
        if ( $this->license->is_valid() ) {
            $this->boot_modules();
            $this->boot_woocommerce_hooks();
        } else {
            $this->block_ajax();
        }
    }

    private function boot_admin(): void {
        // Assets always load for license screen
        ( new Assets() )->register();

        if ( ! $this->license->is_valid() ) {
            // Show license required screen only
            ( new AdminMenu() )->register_locked();
            add_action( 'admin_notices', [ $this, 'license_required_notice' ] );
            return;
        }

        ( new AdminMenu() )->register();

        // Setup wizard if needed
        if ( get_option( 'erp_wc_pro_setup_pending', true ) ) {
            ( new SetupWizard( $this->license ) )->boot();
        }
    }

    private function boot_modules(): void {
        $loader = new Modules\ModuleLoader( $this->license );
        $loader->load_all();
    }

    private function boot_woocommerce_hooks(): void {
        // Validate license on WC order creation
        add_action( 'woocommerce_new_order', function ( int $order_id ): void {
            if ( ! LicenseManager::instance()->is_valid() ) {
                wp_die( esc_html__( 'ERP bloqueado: licencia inválida.', 'erp-wc-pro' ) );
            }
        } );
    }

    private function block_ajax(): void {
        add_action( 'wp_ajax_erp_wc_', function (): void {
            wp_send_json_error( [ 'message' => 'Licencia requerida.' ], 403 );
        } );

        // Block all ERP AJAX actions
        $blocked_actions = [
            'erp_get_orders', 'erp_get_products', 'erp_get_inventory',
            'erp_adjust_inventory', 'erp_get_variations_inventory', 'erp_adjust_variation_stock',
            'erp_create_invoice', 'erp_generate_shipment', 'erp_afip_cae',
            'erp_correo_label', 'erp_finance_report',
        ];

        foreach ( $blocked_actions as $action ) {
            add_action( 'wp_ajax_' . $action, function (): void {
                wp_send_json_error( [ 'message' => __( 'Licencia requerida para usar ERP WooCommerce PRO.', 'erp-wc-pro' ) ], 403 );
            } );
        }
    }

    public function license_required_notice(): void {
        $screen = get_current_screen();
        if ( $screen && strpos( $screen->id, 'erp-wc-pro' ) !== false ) {
            return; // Already shown in menu page
        }
    }

    public function get_license(): LicenseManager {
        return $this->license;
    }
}

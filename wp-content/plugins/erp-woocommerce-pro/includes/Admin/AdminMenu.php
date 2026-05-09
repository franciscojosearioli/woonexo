<?php
declare(strict_types=1);

namespace ERPWooPro\Admin;

use ERPWooPro\License\LicensePage;
use ERPWooPro\License\LicenseManager;

class AdminMenu {

    public function register(): void {
        add_action( 'admin_menu', [ $this, 'add_menus' ] );
    }

    public function register_locked(): void {
        add_action( 'admin_menu', [ $this, 'add_locked_menu' ] );
    }

    /**
     * 🔒 MENÚ BLOQUEADO
     */
    public function add_locked_menu(): void {

        add_menu_page(
            __( 'ERP WooCommerce PRO', 'erp-wc-pro' ),
            __( 'ERP PRO 🔒', 'erp-wc-pro' ),
            'manage_options',
            'erp-wc-pro',
            [ $this, 'render_locked' ],
            'dashicons-store',
            56
        );

        // Dashboard (bloqueado)
        add_submenu_page(
            'erp-wc-pro',
            __( 'Dashboard', 'erp-wc-pro' ),
            __( 'Dashboard', 'erp-wc-pro' ),
            'manage_options',
            'erp-wc-pro',
            [ $this, 'render_locked' ]
        );

        // ✅ SOLO UNA VEZ licencia
        add_submenu_page(
            'erp-wc-pro',
            __( 'Licencia', 'erp-wc-pro' ),
            __( 'Licencia', 'erp-wc-pro' ),
            'manage_options',
            'erp-wc-pro-license',
            [ $this, 'render_license' ]
        );
    }

    /**
     * 🔓 MENÚ COMPLETO
     */
    public function add_menus(): void {

        $lm = LicenseManager::instance();

        add_menu_page(
            __( 'ERP WooCommerce PRO', 'erp-wc-pro' ),
            __( 'ERP PRO', 'erp-wc-pro' ),
            'manage_woocommerce',
            'erp-wc-pro',
            [ $this, 'render_dashboard' ],
            'dashicons-store',
            56
        );

        // Dashboard
        add_submenu_page(
            'erp-wc-pro',
            __( 'Dashboard', 'erp-wc-pro' ),
            __( 'Dashboard', 'erp-wc-pro' ),
            'manage_woocommerce',
            'erp-wc-pro',
            [ $this, 'render_dashboard' ]
        );

        // Módulos
        if ( $lm->has( 'orders' ) ) {
            add_submenu_page( 'erp-wc-pro', 'Pedidos', 'Pedidos', 'manage_woocommerce', 'erp-orders', [ $this, 'render_module_page' ] );
        }

        if ( $lm->has( 'products' ) ) {
            add_submenu_page( 'erp-wc-pro', 'Productos', 'Productos', 'manage_woocommerce', 'erp-products', [ $this, 'render_module_page' ] );
        }

        if ( $lm->has( 'inventory' ) ) {
            add_submenu_page( 'erp-wc-pro', 'Inventario', 'Inventario', 'manage_woocommerce', 'erp-inventory', [ $this, 'render_module_page' ] );
        }

        if ( $lm->has( 'afip' ) ) {
            add_submenu_page( 'erp-wc-pro', 'AFIP', 'AFIP', 'manage_woocommerce', 'erp-afip', [ $this, 'render_module_page' ] );
        }

        if ( $lm->has( 'correo_argentino' ) ) {
            add_submenu_page( 'erp-wc-pro', 'Correo Arg.', 'Correo Arg.', 'manage_woocommerce', 'erp-correo', [ $this, 'render_module_page' ] );
        }

        if ( $lm->has( 'finance' ) ) {
            add_submenu_page( 'erp-wc-pro', 'Finanzas', 'Finanzas', 'manage_woocommerce', 'erp-finance', [ $this, 'render_module_page' ] );
        }

        // ✅ Licencia SIEMPRE visible (una sola vez)
        add_submenu_page(
            'erp-wc-pro',
            __( 'Licencia', 'erp-wc-pro' ),
            __( 'Licencia', 'erp-wc-pro' ),
            'manage_woocommerce',
            'erp-wc-pro-license',
            [ $this, 'render_license' ]
        );
    }

    /**
     * 🔒 Pantalla bloqueada
     */
    public function render_locked(): void {
        ?>
        <div class="wrap erp-locked-screen">
            <div class="erp-locked-card">
                <div class="erp-locked-icon">🔒</div>
                <h1><?php esc_html_e( 'Licencia requerida', 'erp-wc-pro' ); ?></h1>
                <p><?php esc_html_e( 'Activá tu licencia para usar el ERP.', 'erp-wc-pro' ); ?></p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=erp-wc-pro-license' ) ); ?>" class="button button-primary">
                    <?php esc_html_e( 'Activar Licencia', 'erp-wc-pro' ); ?>
                </a>
            </div>
        </div>
        <?php
    }

    /**
     * 📄 Render licencia
     */
    public function render_license(): void {
        ( new LicensePage() )->render();
    }

    public function render_dashboard(): void {
        include ERP_WC_PRO_DIR . 'templates/dashboard.php';
    }

    public function render_module_page(): void {
        $page   = sanitize_text_field( $_GET['page'] ?? '' );
        $module = str_replace( 'erp-', '', $page );
        $file   = ERP_WC_PRO_DIR . "templates/{$module}.php";

        if ( file_exists( $file ) ) {
            include $file;
        } else {
            echo '<div class="wrap"><p>' . esc_html__( 'Módulo no encontrado.', 'erp-wc-pro' ) . '</p></div>';
        }
    }
}
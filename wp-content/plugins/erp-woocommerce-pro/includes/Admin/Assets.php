<?php
declare(strict_types=1);

namespace ERPWooPro\Admin;

use ERPWooPro\License\LicenseManager;

class Assets {

    public function register(): void {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
    }

    public function enqueue( string $hook ): void {
        // Only on ERP pages
        if ( strpos( $hook, 'erp' ) === false && strpos( $hook, 'toplevel_page_erp' ) === false ) {
            if ( $hook !== 'toplevel_page_erp-wc-pro' ) return;
        }

        // Tailwind CDN (play.tailwindcss for dev; use purged build for prod)
        wp_enqueue_script(
            'tailwindcss',
            'https://cdn.tailwindcss.com',
            [],
            null,
            false
        );

        // Material Icons
        wp_enqueue_style(
            'material-icons',
            'https://fonts.googleapis.com/icon?family=Material+Icons',
            [],
            null
        );

        // ERP Main CSS
        wp_enqueue_style(
            'erp-wc-pro-admin',
            ERP_WC_PRO_URL . 'assets/css/erp-admin.css',
            [ 'material-icons' ],
            ERP_WC_PRO_VERSION
        );

        // ERP Main JS
        wp_enqueue_script(
            'erp-wc-pro-admin',
            ERP_WC_PRO_URL . 'assets/js/erp-admin.js',
            [ 'jquery', 'wp-i18n' ],
            ERP_WC_PRO_VERSION,
            true
        );

        $lm = LicenseManager::instance();

        wp_localize_script( 'erp-wc-pro-admin', 'erpWcPro', [
            'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
            'nonce'      => wp_create_nonce( 'erp_wc_pro_nonce' ),
            'licValid'   => $lm->is_valid(),
            'features'   => array_keys( array_filter( [
                'dashboard'        => $lm->has( 'dashboard' ),
                'orders'           => $lm->has( 'orders' ),
                'products'         => $lm->has( 'products' ),
                'inventory'        => $lm->has( 'inventory' ),
                'afip'             => $lm->has( 'afip' ),
                'correo_argentino' => $lm->has( 'correo_argentino' ),
                'finance'          => $lm->has( 'finance' ),
            ] ) ),
            'siteUrl'    => home_url(),
            'i18n' => [
                'loading'       => __( 'Cargando...', 'erp-wc-pro' ),
                'error'         => __( 'Error. Intentá de nuevo.', 'erp-wc-pro' ),
                'confirm_del'   => __( '¿Confirmar eliminación?', 'erp-wc-pro' ),
                'license_req'   => __( 'Licencia requerida.', 'erp-wc-pro' ),
            ],
        ] );
    }
}

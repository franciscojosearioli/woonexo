<?php
/**
 * Plugin Name: ERP WooCommerce PRO SaaS
 * Plugin URI:  https://TU-SERVIDOR.com
 * Description: ERP completo para WooCommerce con licencia SaaS obligatoria.
 * Version:     1.0.0
 * Author:      Tu Empresa
 * Text Domain: erp-wc-pro
 * Requires PHP: 8.0
 * Requires at least: 6.0
 * WC requires at least: 8.0
 * WC tested up to: 9.x
 */

declare(strict_types=1);

namespace ERPWooPro;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Constants
define( 'ERP_WC_PRO_VERSION',  '1.0.0' );
define( 'ERP_WC_PRO_FILE',     __FILE__ );
define( 'ERP_WC_PRO_DIR',      plugin_dir_path( __FILE__ ) );
define( 'ERP_WC_PRO_URL',      plugin_dir_url( __FILE__ ) );
define( 'ERP_WC_PRO_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader
spl_autoload_register( function ( string $class ): void {
    $prefix = 'ERPWooPro\\';
    if ( strpos( $class, $prefix ) !== 0 ) return;

    $relative = str_replace( $prefix, '', $class );
    $relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
    $file     = ERP_WC_PRO_DIR . 'includes/' . $relative . '.php';

    if ( file_exists( $file ) ) {
        require_once $file;
    }
} );

// Boot after plugins loaded
add_action( 'plugins_loaded', function (): void {
    // Verify WooCommerce active
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function (): void {
            echo '<div class="notice notice-error"><p><strong>ERP WooCommerce PRO</strong>: WooCommerce debe estar activo.</p></div>';
        } );
        return;
    }

    // Declare HPOS compatibility
    add_action( 'before_woocommerce_init', function (): void {
        if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', ERP_WC_PRO_FILE, true );
        }
    } );

    // Security: verify file integrity before anything
    $integrity = new Security\IntegrityChecker();
    if ( ! $integrity->verify() ) {
        add_action( 'admin_notices', function (): void {
            echo '<div class="notice notice-error"><p><strong>ERP WooCommerce PRO</strong>: Integridad del plugin comprometida. ERP bloqueado.</p></div>';
        } );
        return;
    }

    // Boot core
    Core::instance()->boot();
}, 20 );

// Activation / Deactivation hooks
register_activation_hook( __FILE__, [ DB\Installer::class, 'install' ] );
register_deactivation_hook( __FILE__, [ DB\Installer::class, 'deactivate' ] );

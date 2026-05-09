<?php
/**
 * ERP WooCommerce PRO — Uninstall
 * Runs when user deletes the plugin from WordPress admin.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Remove all plugin options
$options = [
    'erp_wc_pro_license_data',
    'erp_wc_pro_last_check',
    'erp_wc_pro_license_key',
    'erp_wc_pro_db_version',
    'erp_wc_pro_setup_pending',
    'erp_afip_cuit',
    'erp_afip_cert_path',
    'erp_afip_key_path',
    'erp_afip_environment',
    'erp_correo_user',
    'erp_correo_pass',
    'erp_correo_client_id',
];

foreach ( $options as $opt ) {
    delete_option( $opt );
}

// Drop custom tables
$tables = [
    $wpdb->prefix . 'erp_licenses',
    $wpdb->prefix . 'erp_orders',
    $wpdb->prefix . 'erp_products',
    $wpdb->prefix . 'erp_inventory',
    $wpdb->prefix . 'erp_invoices',
    $wpdb->prefix . 'erp_shipments',
];

foreach ( $tables as $table ) {
    $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL
}

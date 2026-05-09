<?php
declare(strict_types=1);

namespace ERPWooPro\DB;

class Installer {

    public static function install(): void {
        self::create_tables();
        update_option( 'erp_wc_pro_db_version', '1.0.0' );
        update_option( 'erp_wc_pro_setup_pending', true );
    }

    public static function ensure_installed(): void {
        global $wpdb;

        if ( get_option( 'erp_wc_pro_db_version', false ) === false ) {
            self::create_tables();
            update_option( 'erp_wc_pro_db_version', '1.0.0' );
            update_option( 'erp_wc_pro_setup_pending', true );
            return;
        }

        $required_tables = [
            $wpdb->prefix . 'erp_licenses',
            $wpdb->prefix . 'erp_orders',
            $wpdb->prefix . 'erp_products',
            $wpdb->prefix . 'erp_inventory',
            $wpdb->prefix . 'erp_invoices',
            $wpdb->prefix . 'erp_shipments',
        ];

        foreach ( $required_tables as $table ) {
            if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
                self::create_tables();
                break;
            }
        }
    }

    public static function deactivate(): void {
        // Don't drop tables on deactivation - only on uninstall
        delete_option( 'erp_wc_pro_setup_pending' );
    }

    public static function register_tables(): void {
        global $wpdb;
        $wpdb->erp_licenses  = $wpdb->prefix . 'erp_licenses';
        $wpdb->erp_orders     = $wpdb->prefix . 'erp_orders';
        $wpdb->erp_products   = $wpdb->prefix . 'erp_products';
        $wpdb->erp_inventory  = $wpdb->prefix . 'erp_inventory';
        $wpdb->erp_invoices   = $wpdb->prefix . 'erp_invoices';
        $wpdb->erp_shipments  = $wpdb->prefix . 'erp_shipments';
    }

    private static function create_tables(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // License log table
        dbDelta( "
            CREATE TABLE {$wpdb->prefix}erp_licenses (
                id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                license_key  VARCHAR(255)    NOT NULL,
                status       VARCHAR(50)     NOT NULL DEFAULT 'unknown',
                plan         VARCHAR(100)    NOT NULL DEFAULT '',
                expires_at   DATETIME        NULL,
                domain       VARCHAR(255)    NOT NULL DEFAULT '',
                features     LONGTEXT        NULL,
                last_check   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY  (id),
                UNIQUE KEY   license_key (license_key),
                KEY          status (status)
            ) $charset;
        " );

        // ERP extended orders
        dbDelta( "
            CREATE TABLE {$wpdb->prefix}erp_orders (
                id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                wc_order_id    BIGINT UNSIGNED NOT NULL,
                erp_status     VARCHAR(50)     NOT NULL DEFAULT 'pending',
                invoice_id     BIGINT UNSIGNED NULL,
                shipment_id    BIGINT UNSIGNED NULL,
                notes          TEXT            NULL,
                created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY    (id),
                UNIQUE KEY     wc_order_id (wc_order_id),
                KEY            erp_status (erp_status)
            ) $charset;
        " );

        // ERP products extended
        dbDelta( "
            CREATE TABLE {$wpdb->prefix}erp_products (
                id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                wc_prod_id  BIGINT UNSIGNED NOT NULL,
                sku         VARCHAR(100)    NOT NULL DEFAULT '',
                cost_price  DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                supplier    VARCHAR(255)    NOT NULL DEFAULT '',
                barcode     VARCHAR(100)    NOT NULL DEFAULT '',
                notes       TEXT            NULL,
                created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY  wc_prod_id (wc_prod_id)
            ) $charset;
        " );

        // Inventory movements
        dbDelta( "
            CREATE TABLE {$wpdb->prefix}erp_inventory (
                id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id   BIGINT UNSIGNED NOT NULL,
                movement     ENUM('in','out','adjustment') NOT NULL,
                qty          INT             NOT NULL DEFAULT 0,
                stock_before INT             NOT NULL DEFAULT 0,
                stock_after  INT             NOT NULL DEFAULT 0,
                reference    VARCHAR(255)    NOT NULL DEFAULT '',
                reason       TEXT            NULL,
                user_id      BIGINT UNSIGNED NOT NULL DEFAULT 0,
                created_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY  (id),
                KEY          product_id (product_id),
                KEY          movement (movement),
                KEY          created_at (created_at)
            ) $charset;
        " );

        // Invoices (AFIP / generic)
        dbDelta( "
            CREATE TABLE {$wpdb->prefix}erp_invoices (
                id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                wc_order_id     BIGINT UNSIGNED NOT NULL,
                type            VARCHAR(20)     NOT NULL DEFAULT 'A',
                cae             VARCHAR(50)     NOT NULL DEFAULT '',
                cae_expiry      DATE            NULL,
                total           DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
                tax             DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
                status          VARCHAR(50)     NOT NULL DEFAULT 'pending',
                pdf_path        TEXT            NULL,
                xml_path        TEXT            NULL,
                afip_response   LONGTEXT        NULL,
                created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY     (id),
                KEY             wc_order_id (wc_order_id),
                KEY             status (status),
                KEY             type (type)
            ) $charset;
        " );

        // Shipments
        dbDelta( "
            CREATE TABLE {$wpdb->prefix}erp_shipments (
                id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                wc_order_id      BIGINT UNSIGNED NOT NULL,
                carrier          VARCHAR(100)    NOT NULL DEFAULT 'correo_argentino',
                tracking_code    VARCHAR(100)    NOT NULL DEFAULT '',
                tracking_url     TEXT            NULL,
                status           VARCHAR(50)     NOT NULL DEFAULT 'pending',
                label_path       TEXT            NULL,
                carrier_response LONGTEXT        NULL,
                shipped_at       DATETIME        NULL,
                created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY      (id),
                KEY              wc_order_id (wc_order_id),
                KEY              tracking_code (tracking_code),
                KEY              status (status)
            ) $charset;
        " );
    }
}

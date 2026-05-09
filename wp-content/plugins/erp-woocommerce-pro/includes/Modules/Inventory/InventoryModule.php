<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\Inventory;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class InventoryModule extends AbstractModule {

    public function boot(): void {
        if ( ! $this->guard( 'inventory' ) ) return;

        // Auto-log inventory when WC order completes
        add_action( 'woocommerce_order_status_completed', [ $this, 'log_order_inventory' ] );

        $this->register_ajax( 'erp_get_inventory',    [ $this, 'ajax_get_inventory' ],    'inventory' );
        $this->register_ajax( 'erp_adjust_inventory', [ $this, 'ajax_adjust_inventory' ], 'inventory' );
        $this->register_ajax( 'erp_get_variations_inventory', [ $this, 'ajax_get_variations_inventory' ], 'inventory' );
        $this->register_ajax( 'erp_adjust_variation_stock', [ $this, 'ajax_adjust_variation_stock' ], 'inventory' );
    }

    public function log_order_inventory( int $order_id ): void {
        if ( ! $this->license->check_before_action( 'inventory' ) ) return;

        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product || ! $product->managing_stock() ) continue;

            $before = $product->get_stock_quantity() + $item->get_quantity();
            $after  = $product->get_stock_quantity();

            global $wpdb;
            $wpdb->insert(
                $wpdb->prefix . 'erp_inventory',
                [
                    'product_id'   => $product->get_id(),
                    'movement'     => 'out',
                    'qty'          => $item->get_quantity(),
                    'stock_before' => (int) $before,
                    'stock_after'  => (int) $after,
                    'reference'    => 'order_' . $order_id,
                    'reason'       => sprintf( __( 'Venta - Pedido #%d', 'erp-wc-pro' ), $order_id ),
                    'user_id'      => get_current_user_id(),
                ],
                [ '%d', '%s', '%d', '%d', '%d', '%s', '%s', '%d' ]
            );
        }
    }

    public function ajax_get_inventory(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'inventory' );

        $product_id = absint( $_POST['product_id'] ?? 0 );
        global $wpdb;

        $where = $product_id ? $wpdb->prepare( 'WHERE i.product_id = %d', $product_id ) : '';

        $rows = $wpdb->get_results( "
            SELECT i.*, p.post_title as product_name
            FROM {$wpdb->prefix}erp_inventory i
            LEFT JOIN {$wpdb->posts} p ON p.ID = i.product_id
            {$where}
            ORDER BY i.created_at DESC
            LIMIT 100
        ", ARRAY_A );

        wp_send_json_success( [ 'movements' => $rows ] );
    }

    public function ajax_adjust_inventory(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'inventory' );

        $input = Guard::sanitize_input( $_POST, [
            'product_id' => 'int',
            'qty'        => 'int',
            'reason'     => 'textarea',
        ] );

        if ( ! $input['product_id'] || ! $input['qty'] ) {
            wp_send_json_error( [ 'message' => 'product_id y qty son requeridos.' ] );
        }

        $product = wc_get_product( $input['product_id'] );
        if ( ! $product ) wp_send_json_error( [ 'message' => 'Producto no encontrado.' ] );

        $before = (int) $product->get_stock_quantity();
        $after  = $before + $input['qty'];

        wc_update_product_stock( $product, $after, 'set' );

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'erp_inventory',
            [
                'product_id'   => $input['product_id'],
                'movement'     => 'adjustment',
                'qty'          => abs( $input['qty'] ),
                'stock_before' => $before,
                'stock_after'  => $after,
                'reference'    => 'manual_' . get_current_user_id(),
                'reason'       => $input['reason'] ?: __( 'Ajuste manual desde ERP', 'erp-wc-pro' ),
                'user_id'      => get_current_user_id(),
            ],
            [ '%d', '%s', '%d', '%d', '%d', '%s', '%s', '%d' ]
        );

        wp_send_json_success( [ 'new_stock' => $after ] );
    }

    public function ajax_get_variations_inventory(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'inventory' );

        $parent_product_id = absint( $_POST['parent_product_id'] ?? 0 );
        if ( ! $parent_product_id ) {
            wp_send_json_error( [ 'message' => 'parent_product_id es requerido.' ] );
        }

        $product = wc_get_product( $parent_product_id );
        if ( ! $product || ! $product->is_type( 'variable' ) ) {
            wp_send_json_error( [ 'message' => 'Producto no encontrado o no es variable.' ] );
        }

        $variations = $product->get_available_variations();
        $inventory_data = [];

        global $wpdb;

        foreach ( $variations as $variation ) {
            $variation_id = $variation['variation_id'];
            $variation_product = wc_get_product( $variation_id );

            // Get recent inventory movements for this variation
            $movements = $wpdb->get_results( $wpdb->prepare( "
                SELECT * FROM {$wpdb->prefix}erp_inventory
                WHERE product_id = %d
                ORDER BY created_at DESC
                LIMIT 10
            ", $variation_id ), ARRAY_A );

            $inventory_data[] = [
                'variation_id' => $variation_id,
                'attributes'   => $variation['attributes'],
                'sku'          => $variation_product->get_sku(),
                'stock'        => $variation_product->get_stock_quantity(),
                'price'        => $variation_product->get_price(),
                'movements'    => $movements,
            ];
        }

        wp_send_json_success( [ 'variations' => $inventory_data ] );
    }

    public function ajax_adjust_variation_stock(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'inventory' );

        $input = Guard::sanitize_input( $_POST, [
            'variation_id' => 'int',
            'qty'          => 'int',
            'reason'       => 'textarea',
        ] );

        if ( ! $input['variation_id'] || ! $input['qty'] ) {
            wp_send_json_error( [ 'message' => 'variation_id y qty son requeridos.' ] );
        }

        $variation = wc_get_product( $input['variation_id'] );
        if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
            wp_send_json_error( [ 'message' => 'Variación no encontrada.' ] );
        }

        $before = (int) $variation->get_stock_quantity();
        $after  = $before + $input['qty'];

        wc_update_product_stock( $variation, $after, 'set' );

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'erp_inventory',
            [
                'product_id'   => $input['variation_id'],
                'movement'     => 'adjustment',
                'qty'          => abs( $input['qty'] ),
                'stock_before' => $before,
                'stock_after'  => $after,
                'reference'    => 'manual_variation_' . get_current_user_id(),
                'reason'       => $input['reason'] ?: __( 'Ajuste manual de variación desde ERP', 'erp-wc-pro' ),
                'user_id'      => get_current_user_id(),
            ],
            [ '%d', '%s', '%d', '%d', '%d', '%s', '%s', '%d' ]
        );

        wp_send_json_success( [ 'new_stock' => $after ] );
    }
}

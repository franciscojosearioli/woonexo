<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\Products;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class ProductsModule extends AbstractModule {

    public function boot(): void {
        if ( ! $this->guard( 'products' ) ) return;
        $this->register_ajax( 'erp_get_products',    [ $this, 'ajax_get_products' ],    'products' );
        $this->register_ajax( 'erp_update_product',  [ $this, 'ajax_update_product' ],  'products' );
    }

    public function ajax_get_products(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'products' );

        $page   = absint( $_POST['paged'] ?? 1 );
        $search = sanitize_text_field( $_POST['search'] ?? '' );

        $args = [
            'limit'    => 20,
            'page'     => $page,
            'return'   => 'ids',
            'paginate' => true,
        ];
        if ( $search ) $args['s'] = $search;

        $result   = wc_get_products( $args );
        $products = [];

        foreach ( $result->products as $id ) {
            $p = wc_get_product( $id );
            if ( ! $p ) continue;

            global $wpdb;
            $erp = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_products WHERE wc_prod_id = %d", $id ),
                ARRAY_A
            );

            $products[] = [
                'id'          => $p->get_id(),
                'name'        => $p->get_name(),
                'sku'         => $p->get_sku(),
                'price'       => $p->get_price(),
                'stock'       => $p->get_stock_quantity(),
                'status'      => $p->get_status(),
                'cost_price'  => $erp['cost_price'] ?? 0,
                'supplier'    => $erp['supplier'] ?? '',
            ];
        }

        wp_send_json_success( [
            'products'    => $products,
            'total'       => $result->total,
            'total_pages' => $result->max_num_pages,
        ] );
    }

    public function ajax_update_product(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'products' );

        $input = Guard::sanitize_input( $_POST, [
            'product_id'  => 'int',
            'cost_price'  => 'float',
            'supplier'    => 'text',
            'barcode'     => 'text',
        ] );

        if ( ! $input['product_id'] ) wp_send_json_error( [ 'message' => 'product_id requerido.' ] );

        global $wpdb;
        $table = $wpdb->prefix . 'erp_products';
        $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE wc_prod_id = %d", $input['product_id'] ) );

        $data   = [ 'cost_price' => $input['cost_price'], 'supplier' => $input['supplier'], 'barcode' => $input['barcode'] ];
        $format = [ '%f', '%s', '%s' ];

        if ( $exists ) {
            $wpdb->update( $table, $data, [ 'wc_prod_id' => $input['product_id'] ], $format, [ '%d' ] );
        } else {
            $data['wc_prod_id'] = $input['product_id'];
            $wpdb->insert( $table, $data, array_merge( [ '%d' ], $format ) );
        }

        wp_send_json_success( [ 'updated' => true ] );
    }
}

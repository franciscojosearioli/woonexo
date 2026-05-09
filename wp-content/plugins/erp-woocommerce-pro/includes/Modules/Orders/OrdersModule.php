<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\Orders;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class OrdersModule extends AbstractModule {

    public function boot(): void {
        if ( ! $this->guard( 'orders' ) ) return;
        $this->register_ajax( 'erp_get_orders',      [ $this, 'ajax_get_orders' ],      'orders' );
        $this->register_ajax( 'erp_update_order_status', [ $this, 'ajax_update_status' ], 'orders' );
    }

    public function ajax_get_orders(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'orders' );

        $page     = absint( $_POST['paged'] ?? 1 );
        $per_page = absint( $_POST['per_page'] ?? 20 );
        $status   = sanitize_text_field( $_POST['status'] ?? 'any' );
        $search   = sanitize_text_field( $_POST['search'] ?? '' );

        $args = [
            'limit'    => $per_page,
            'page'     => $page,
            'status'   => $status,
            'return'   => 'ids',
            'paginate' => true,
        ];

        if ( ! empty( $search ) ) {
            $args['s'] = $search;
        }

        $result = wc_get_orders( $args );
        $orders = [];

        foreach ( $result->orders as $order_id ) {
            $order    = wc_get_order( $order_id );
            $orders[] = [
                'id'         => $order->get_id(),
                'number'     => $order->get_order_number(),
                'status'     => $order->get_status(),
                'total'      => $order->get_formatted_order_total(),
                'customer'   => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                'email'      => $order->get_billing_email(),
                'date'       => $order->get_date_created()?->date_i18n( get_option( 'date_format' ) ),
                'items_count' => $order->get_item_count(),
            ];
        }

        wp_send_json_success( [
            'orders'     => $orders,
            'total'      => $result->total,
            'total_pages' => $result->max_num_pages,
            'page'       => $page,
        ] );
    }

    public function ajax_update_status(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'orders' );

        $order_id = absint( $_POST['order_id'] ?? 0 );
        $status   = sanitize_text_field( $_POST['status'] ?? '' );

        if ( ! $order_id || empty( $status ) ) {
            wp_send_json_error( [ 'message' => 'Parámetros inválidos.' ] );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) wp_send_json_error( [ 'message' => 'Pedido no encontrado.' ] );

        $order->update_status( $status, __( 'Actualizado desde ERP WooCommerce PRO', 'erp-wc-pro' ) );
        wp_send_json_success( [ 'new_status' => $order->get_status() ] );
    }
}

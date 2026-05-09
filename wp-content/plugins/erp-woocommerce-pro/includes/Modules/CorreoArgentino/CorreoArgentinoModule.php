<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\CorreoArgentino;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class CorreoArgentinoModule extends AbstractModule {

    private const API_BASE_TESTING    = 'https://apis-integracion.correoargentino.com.ar';
    private const API_BASE_PRODUCTION = 'https://apis.correoargentino.com.ar';

    public function boot(): void {
        if ( ! $this->guard( 'correo_argentino' ) ) return;

        add_action( 'woocommerce_order_status_processing', [ $this, 'auto_create_shipment' ] );

        $this->register_ajax( 'erp_correo_label',    [ $this, 'ajax_generate_label' ],    'correo_argentino' );
        $this->register_ajax( 'erp_correo_tracking', [ $this, 'ajax_track_shipment' ],    'correo_argentino' );
        $this->register_ajax( 'erp_correo_shipment', [ $this, 'ajax_create_shipment' ],   'correo_argentino' );
    }

    public function auto_create_shipment( int $order_id ): void {
        if ( ! $this->license->check_before_action( 'correo_argentino' ) ) return;
        if ( get_post_meta( $order_id, '_erp_correo_shipment_created', true ) ) return;

        $result = $this->create_shipment( $order_id );
        if ( ! is_wp_error( $result ) ) {
            update_post_meta( $order_id, '_erp_correo_shipment_created', true );
        }
    }

    public function ajax_generate_label(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'correo_argentino' );
        $shipment_id = absint( $_POST['shipment_id'] ?? 0 );

        global $wpdb;
        $shipment = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_shipments WHERE id = %d", $shipment_id ),
            ARRAY_A
        );

        if ( ! $shipment ) wp_send_json_error( [ 'message' => 'Envío no encontrado.' ] );
        if ( empty( $shipment['tracking_code'] ) ) wp_send_json_error( [ 'message' => 'Sin código de tracking.' ] );

        wp_send_json_success( [
            'tracking_code' => $shipment['tracking_code'],
            'label_url'     => $shipment['label_path'],
        ] );
    }

    public function ajax_track_shipment(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'correo_argentino' );
        $tracking = sanitize_text_field( $_POST['tracking_code'] ?? '' );
        if ( empty( $tracking ) ) wp_send_json_error( [ 'message' => 'tracking_code requerido.' ] );

        $result = $this->track( $tracking );
        if ( is_wp_error( $result ) ) wp_send_json_error( [ 'message' => $result->get_error_message() ] );
        wp_send_json_success( $result );
    }

    public function ajax_create_shipment(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'correo_argentino' );
        $order_id = absint( $_POST['order_id'] ?? 0 );
        if ( ! $order_id ) wp_send_json_error( [ 'message' => 'order_id requerido.' ] );

        $result = $this->create_shipment( $order_id );
        if ( is_wp_error( $result ) ) wp_send_json_error( [ 'message' => $result->get_error_message() ] );
        wp_send_json_success( $result );
    }

    private function create_shipment( int $order_id ): array|\WP_Error {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return new \WP_Error( 'invalid_order', 'Pedido no encontrado.' );

        $user     = get_option( 'erp_correo_user', '' );
        $pass     = get_option( 'erp_correo_pass', '' );
        $clientId = get_option( 'erp_correo_client_id', '' );

        if ( empty( $user ) || empty( $pass ) ) {
            return new \WP_Error( 'no_config', 'Correo Argentino no configurado.' );
        }

        /**
         * TODO: Implement actual Correo Argentino API call.
         * 1. Authenticate → get Bearer token
         * 2. POST /shipping/v1/actions/newbuyers (or appropriate endpoint)
         * 3. Store tracking code + label URL
         *
         * $token = $this->get_token( $user, $pass, $clientId );
         * $response = wp_remote_post( self::API_BASE_PRODUCTION . '/shipping/v1/...', [...] );
         */

        // Stub: generate tracking code
        $tracking = 'CA' . strtoupper( substr( md5( $order_id . time() ), 0, 10 ) );

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'erp_shipments',
            [
                'wc_order_id'   => $order_id,
                'carrier'       => 'correo_argentino',
                'tracking_code' => $tracking,
                'tracking_url'  => "https://www.correoargentino.com.ar/formularios/ol?numero={$tracking}",
                'status'        => 'created',
            ],
            [ '%d', '%s', '%s', '%s', '%s' ]
        );

        $order->add_order_note( sprintf( __( 'Envío Correo Argentino creado. Tracking: %s', 'erp-wc-pro' ), $tracking ) );
        $order->update_meta_data( '_erp_tracking_code', $tracking );
        $order->save();

        return [ 'tracking_code' => $tracking, 'shipment_id' => $wpdb->insert_id ];
    }

    private function track( string $tracking_code ): array|\WP_Error {
        /**
         * TODO: Call Correo Argentino tracking API.
         */
        return [
            'tracking_code' => $tracking_code,
            'status'        => 'in_transit',
            'events'        => [],
        ];
    }
}

<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\AFIP;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class AFIPModule extends AbstractModule {

    public function boot(): void {
        if ( ! $this->guard( 'afip' ) ) return;

        // Auto-invoice on WC order complete
        add_action( 'woocommerce_order_status_completed', [ $this, 'auto_invoice' ] );

        // AJAX actions
        $this->register_ajax( 'erp_afip_cae',        [ $this, 'ajax_request_cae' ], 'afip' );
        $this->register_ajax( 'erp_afip_pdf',        [ $this, 'ajax_download_pdf' ], 'afip' );
        $this->register_ajax( 'erp_afip_get_invoice', [ $this, 'ajax_get_invoice' ], 'afip' );
    }

    public function auto_invoice( int $order_id ): void {
        if ( ! $this->license->check_before_action( 'afip' ) ) return;
        if ( get_post_meta( $order_id, '_erp_afip_auto_invoiced', true ) ) return;

        $result = $this->request_cae( $order_id );
        if ( ! is_wp_error( $result ) ) {
            update_post_meta( $order_id, '_erp_afip_auto_invoiced', true );
        }
    }

    public function ajax_request_cae(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'afip' );
        $order_id = absint( $_POST['order_id'] ?? 0 );
        if ( ! $order_id ) wp_send_json_error( [ 'message' => 'order_id requerido.' ] );

        $result = $this->request_cae( $order_id );
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( [ 'message' => $result->get_error_message() ] );
        }
        wp_send_json_success( $result );
    }

    public function ajax_download_pdf(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'afip' );
        $invoice_id = absint( $_POST['invoice_id'] ?? 0 );
        global $wpdb;
        $invoice = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_invoices WHERE id = %d", $invoice_id ),
            ARRAY_A
        );
        if ( ! $invoice ) wp_send_json_error( [ 'message' => 'Factura no encontrada.' ] );
        wp_send_json_success( [ 'pdf_url' => $invoice['pdf_path'] ] );
    }

    public function ajax_get_invoice(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'afip' );
        $order_id = absint( $_POST['order_id'] ?? 0 );
        global $wpdb;
        $invoice = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}erp_invoices WHERE wc_order_id = %d ORDER BY id DESC LIMIT 1", $order_id ),
            ARRAY_A
        );
        wp_send_json_success( $invoice );
    }

    /**
     * Core CAE request logic (integrates with AFIP WSFE).
     * This is a stub — integrate with AfipPhp or similar library.
     */
    private function request_cae( int $order_id ): array|\WP_Error {
        if ( ! $this->license->check_before_action( 'afip' ) ) {
            return new \WP_Error( 'license_invalid', 'Licencia AFIP no válida.' );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) return new \WP_Error( 'invalid_order', 'Pedido no encontrado.' );

        $cuit = get_option( 'erp_afip_cuit', '' );
        $env  = get_option( 'erp_afip_environment', 'testing' );

        if ( empty( $cuit ) ) {
            return new \WP_Error( 'no_config', 'AFIP no configurado. Completá el Setup Wizard.' );
        }

        /**
         * TODO: Integrate with AFIP WSFE library.
         * Recommended: https://github.com/AfipPhp/afip-php
         *
         * $afip = new Afip([ 'CUIT' => $cuit, ... ]);
         * $response = $afip->ElectronicBilling->CreateVoucher([...]);
         */

        // Stub response for structure
        $cae        = 'CAE' . rand( 10000000000000, 99999999999999 );
        $cae_expiry = date( 'Y-m-d', strtotime( '+10 days' ) );

        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'erp_invoices',
            [
                'wc_order_id'  => $order_id,
                'type'         => 'B',
                'cae'          => $cae,
                'cae_expiry'   => $cae_expiry,
                'total'        => $order->get_total(),
                'tax'          => $order->get_total_tax(),
                'status'       => 'issued',
                'afip_response' => wp_json_encode( [ 'cae' => $cae, 'env' => $env ] ),
            ],
            [ '%d', '%s', '%s', '%s', '%f', '%f', '%s', '%s' ]
        );

        $order->add_order_note( sprintf( __( 'Factura AFIP emitida. CAE: %s (vence %s)', 'erp-wc-pro' ), $cae, $cae_expiry ) );

        return [ 'cae' => $cae, 'cae_expiry' => $cae_expiry, 'invoice_id' => $wpdb->insert_id ];
    }
}

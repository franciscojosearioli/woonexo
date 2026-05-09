<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\Dashboard;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class DashboardModule extends AbstractModule {

    public function boot(): void {
        if ( ! $this->guard( 'dashboard' ) ) return;
        $this->register_ajax( 'erp_dashboard_stats', [ $this, 'ajax_stats' ], 'dashboard' );
    }

    public function ajax_stats(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'dashboard' );

        $period = sanitize_text_field( $_POST['period'] ?? '30days' );
        $from   = match( $period ) {
            '7days'  => date( 'Y-m-d', strtotime( '-7 days' ) ),
            '30days' => date( 'Y-m-d', strtotime( '-30 days' ) ),
            '90days' => date( 'Y-m-d', strtotime( '-90 days' ) ),
            default  => date( 'Y-m-d', strtotime( '-30 days' ) ),
        };

        $orders = wc_get_orders( [
            'limit'      => -1,
            'date_after' => $from,
            'status'     => [ 'wc-completed', 'wc-processing' ],
            'return'     => 'ids',
        ] );

        $total_revenue = 0;
        $total_items   = 0;

        foreach ( $orders as $id ) {
            $o = wc_get_order( $id );
            if ( $o ) {
                $total_revenue += (float) $o->get_total();
                $total_items   += $o->get_item_count();
            }
        }

        global $wpdb;

        $pending_shipments = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}erp_shipments WHERE status = 'pending'"
        );

        $pending_invoices = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}erp_invoices WHERE status = 'pending'"
        );

        wp_send_json_success( [
            'total_orders'      => count( $orders ),
            'total_revenue'     => number_format( $total_revenue, 2 ),
            'total_items'       => $total_items,
            'pending_shipments' => $pending_shipments,
            'pending_invoices'  => $pending_invoices,
            'period'            => $period,
        ] );
    }
}

<?php
declare(strict_types=1);

namespace ERPWooPro\Modules\Finance;

use ERPWooPro\Modules\AbstractModule;
use ERPWooPro\Security\Guard;

class FinanceModule extends AbstractModule {

    public function boot(): void {
        if ( ! $this->guard( 'finance' ) ) return;
        $this->register_ajax( 'erp_finance_report',   [ $this, 'ajax_report' ],   'finance' );
        $this->register_ajax( 'erp_finance_summary',  [ $this, 'ajax_summary' ],  'finance' );
    }

    public function ajax_report(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'finance' );

        $from = sanitize_text_field( $_POST['from'] ?? date( 'Y-m-01' ) );
        $to   = sanitize_text_field( $_POST['to']   ?? date( 'Y-m-d' ) );

        // Validate dates
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) $from = date( 'Y-m-01' );
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) )   $to   = date( 'Y-m-d' );

        global $wpdb;

        // Revenue from WC orders
        $revenue = (float) $wpdb->get_var( $wpdb->prepare( "
            SELECT COALESCE(SUM(meta_value), 0)
            FROM {$wpdb->postmeta} pm
            JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = '_order_total'
              AND p.post_type = 'shop_order'
              AND p.post_status IN ('wc-completed','wc-processing')
              AND DATE(p.post_date) BETWEEN %s AND %s
        ", $from, $to ) );

        // Tax collected
        $tax = (float) $wpdb->get_var( $wpdb->prepare( "
            SELECT COALESCE(SUM(meta_value), 0)
            FROM {$wpdb->postmeta} pm
            JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = '_order_tax'
              AND p.post_type = 'shop_order'
              AND p.post_status IN ('wc-completed','wc-processing')
              AND DATE(p.post_date) BETWEEN %s AND %s
        ", $from, $to ) );

        // Invoices issued
        $invoices_issued = (int) $wpdb->get_var( $wpdb->prepare( "
            SELECT COUNT(*) FROM {$wpdb->prefix}erp_invoices
            WHERE status = 'issued'
              AND DATE(created_at) BETWEEN %s AND %s
        ", $from, $to ) );

        // Daily revenue breakdown
        $daily = $wpdb->get_results( $wpdb->prepare( "
            SELECT DATE(p.post_date) as day,
                   COUNT(*) as orders,
                   SUM(pm.meta_value) as revenue
            FROM {$wpdb->postmeta} pm
            JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = '_order_total'
              AND p.post_type = 'shop_order'
              AND p.post_status IN ('wc-completed','wc-processing')
              AND DATE(p.post_date) BETWEEN %s AND %s
            GROUP BY DATE(p.post_date)
            ORDER BY day ASC
        ", $from, $to ), ARRAY_A );

        wp_send_json_success( [
            'from'            => $from,
            'to'              => $to,
            'revenue'         => number_format( $revenue, 2 ),
            'tax'             => number_format( $tax, 2 ),
            'net'             => number_format( $revenue - $tax, 2 ),
            'invoices_issued' => $invoices_issued,
            'daily'           => $daily,
        ] );
    }

    public function ajax_summary(): void {
        Guard::check_ajax_feature( 'erp_wc_pro_nonce', 'finance' );

        global $wpdb;

        $this_month_start = date( 'Y-m-01' );
        $last_month_start = date( 'Y-m-01', strtotime( '-1 month' ) );
        $last_month_end   = date( 'Y-m-t', strtotime( '-1 month' ) );

        $get_revenue = function ( string $from, string $to ) use ( $wpdb ): float {
            return (float) $wpdb->get_var( $wpdb->prepare( "
                SELECT COALESCE(SUM(pm.meta_value), 0)
                FROM {$wpdb->postmeta} pm
                JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                WHERE pm.meta_key = '_order_total'
                  AND p.post_type = 'shop_order'
                  AND p.post_status IN ('wc-completed','wc-processing')
                  AND DATE(p.post_date) BETWEEN %s AND %s
            ", $from, $to ) );
        };

        $this_month = $get_revenue( $this_month_start, date( 'Y-m-d' ) );
        $last_month = $get_revenue( $last_month_start, $last_month_end );
        $change_pct = $last_month > 0 ? round( ( ( $this_month - $last_month ) / $last_month ) * 100, 1 ) : 0;

        wp_send_json_success( [
            'this_month'  => number_format( $this_month, 2 ),
            'last_month'  => number_format( $last_month, 2 ),
            'change_pct'  => $change_pct,
            'trend'       => $change_pct >= 0 ? 'up' : 'down',
        ] );
    }
}

<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;

use ERPWooPro\License\LicenseManager;
$lm = LicenseManager::instance();

if ( ! $lm->has( 'afip' ) ) {
    echo '<div class="wrap"><div class="erp-card" style="max-width:500px;margin:40px auto;text-align:center;padding:40px">
        <span class="material-icons" style="font-size:48px;color:#BDBDBD">lock</span>
        <h2>' . esc_html__( 'Módulo AFIP', 'erp-wc-pro' ) . '</h2>
        <p>' . esc_html__( 'Este módulo no está disponible en tu plan actual.', 'erp-wc-pro' ) . '</p>
        <span class="erp-badge erp-badge-premium">⭐ Disponible en plan superior</span>
    </div></div>';
    return;
}

global $wpdb;
$invoices = $wpdb->get_results(
    "SELECT i.*, p.post_title as order_label
     FROM {$wpdb->prefix}erp_invoices i
     LEFT JOIN {$wpdb->posts} p ON p.ID = i.wc_order_id
     ORDER BY i.created_at DESC LIMIT 50",
    ARRAY_A
);

// Recent orders without invoice
$invoiced_order_ids = array_column( $invoices, 'wc_order_id' );
$pending_orders = wc_get_orders( [
    'limit'   => 20,
    'status'  => [ 'wc-completed', 'wc-processing' ],
    'exclude' => $invoiced_order_ids,
    'return'  => 'ids',
] );
?>
<div class="wrap erp-page" id="erp-afip">
  <div class="erp-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="erp-main">
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">receipt_long</span>
          <?php esc_html_e( 'Facturación AFIP', 'erp-wc-pro' ); ?>
        </h1>
        <div class="erp-topbar__actions">
          <span class="erp-badge erp-badge-info">
            <?php echo esc_html( strtoupper( get_option( 'erp_afip_environment', 'testing' ) ) ); ?>
          </span>
        </div>
      </div>

      <!-- Pending orders -->
      <?php if ( ! empty( $pending_orders ) ) : ?>
      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Pedidos sin facturar', 'erp-wc-pro' ); ?></h2>
          <span class="erp-badge erp-badge-warning"><?php echo count( $pending_orders ); ?></span>
        </div>
        <table class="erp-table">
          <thead>
            <tr>
              <th><?php esc_html_e( 'Pedido', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Total', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Estado', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Acción', 'erp-wc-pro' ); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ( $pending_orders as $order_id ) :
              $order = wc_get_order( $order_id );
              if ( ! $order ) continue;
            ?>
            <tr>
              <td><strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong></td>
              <td><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></td>
              <td><span class="erp-badge erp-badge-info"><?php echo esc_html( $order->get_status() ); ?></span></td>
              <td>
                <button class="erp-btn erp-btn-primary erp-btn-sm erp-afip-cae-btn"
                  data-order-id="<?php echo esc_attr( $order->get_id() ); ?>">
                  <span class="material-icons" style="font-size:14px">receipt</span>
                  <?php esc_html_e( 'Generar CAE', 'erp-wc-pro' ); ?>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <!-- Issued invoices -->
      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Facturas emitidas', 'erp-wc-pro' ); ?></h2>
        </div>
        <?php if ( empty( $invoices ) ) : ?>
          <p style="color:var(--erp-text-muted);text-align:center;padding:20px"><?php esc_html_e( 'No hay facturas emitidas todavía.', 'erp-wc-pro' ); ?></p>
        <?php else : ?>
        <table class="erp-table">
          <thead>
            <tr>
              <th><?php esc_html_e( 'Pedido', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Tipo', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'CAE', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Vencimiento', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Total', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Estado', 'erp-wc-pro' ); ?></th>
              <th><?php esc_html_e( 'Fecha', 'erp-wc-pro' ); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ( $invoices as $inv ) : ?>
            <tr>
              <td><a href="<?php echo esc_url( admin_url( 'post.php?post=' . $inv['wc_order_id'] . '&action=edit' ) ); ?>">#<?php echo esc_html( $inv['wc_order_id'] ); ?></a></td>
              <td><span class="erp-badge erp-badge-info">Fact. <?php echo esc_html( $inv['type'] ); ?></span></td>
              <td><code style="font-size:11px"><?php echo esc_html( $inv['cae'] ); ?></code></td>
              <td><?php echo esc_html( $inv['cae_expiry'] ?: '—' ); ?></td>
              <td>$<?php echo esc_html( number_format( (float) $inv['total'], 2 ) ); ?></td>
              <td><span class="erp-badge <?php echo $inv['status'] === 'issued' ? 'erp-badge-success' : 'erp-badge-warning'; ?>"><?php echo esc_html( $inv['status'] ); ?></span></td>
              <td><?php echo esc_html( $inv['created_at'] ); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

    </main>
  </div>
</div>

<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;

use ERPWooPro\License\LicenseManager;
$lm = LicenseManager::instance();

if ( ! $lm->has( 'correo_argentino' ) ) {
    echo '<div class="wrap"><div class="erp-card" style="max-width:500px;margin:40px auto;text-align:center;padding:40px">
        <span class="material-icons" style="font-size:48px;color:#BDBDBD">lock</span>
        <h2>' . esc_html__( 'Módulo Correo Argentino', 'erp-wc-pro' ) . '</h2>
        <p>' . esc_html__( 'Disponible en plan superior.', 'erp-wc-pro' ) . '</p>
        <span class="erp-badge erp-badge-premium">⭐ Disponible en plan superior</span>
    </div></div>';
    return;
}

global $wpdb;
$shipments = $wpdb->get_results(
    "SELECT s.*, p.post_title as order_label
     FROM {$wpdb->prefix}erp_shipments s
     LEFT JOIN {$wpdb->posts} p ON p.ID = s.wc_order_id
     ORDER BY s.created_at DESC LIMIT 50",
    ARRAY_A
);
?>
<div class="wrap erp-page" id="erp-correo">
  <div class="erp-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="erp-main">
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">local_shipping</span>
          <?php esc_html_e( 'Correo Argentino', 'erp-wc-pro' ); ?>
        </h1>
      </div>

      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Envíos', 'erp-wc-pro' ); ?></h2>
        </div>
        <?php if ( empty( $shipments ) ) : ?>
          <p style="color:var(--erp-text-muted);text-align:center;padding:20px"><?php esc_html_e( 'No hay envíos registrados.', 'erp-wc-pro' ); ?></p>
        <?php else : ?>
        <div style="overflow-x:auto">
          <table class="erp-table">
            <thead>
              <tr>
                <th><?php esc_html_e( 'Pedido', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Tracking', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Estado', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Fecha', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Acciones', 'erp-wc-pro' ); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ( $shipments as $s ) :
                $status_map = [
                  'created'    => 'erp-badge-info',
                  'in_transit' => 'erp-badge-warning',
                  'delivered'  => 'erp-badge-success',
                  'pending'    => 'erp-badge-muted',
                ];
                $badge_cls = $status_map[ $s['status'] ] ?? 'erp-badge-muted';
              ?>
              <tr>
                <td><a href="<?php echo esc_url( admin_url( 'post.php?post=' . $s['wc_order_id'] . '&action=edit' ) ); ?>">#<?php echo esc_html( $s['wc_order_id'] ); ?></a></td>
                <td class="erp-tracking-cell">
                  <?php if ( $s['tracking_code'] ) : ?>
                    <a href="<?php echo esc_url( $s['tracking_url'] ?? '#' ); ?>" target="_blank">
                      <code><?php echo esc_html( $s['tracking_code'] ); ?></code>
                    </a>
                  <?php else : ?>
                    <span style="color:#9E9E9E">—</span>
                  <?php endif; ?>
                </td>
                <td><span class="erp-badge <?php echo esc_attr( $badge_cls ); ?>"><?php echo esc_html( $s['status'] ); ?></span></td>
                <td><?php echo esc_html( $s['created_at'] ); ?></td>
                <td>
                  <div style="display:flex;gap:4px">
                    <?php if ( $s['tracking_code'] ) : ?>
                      <button class="erp-btn erp-btn-secondary erp-btn-sm erp-correo-track-btn"
                        data-tracking="<?php echo esc_attr( $s['tracking_code'] ); ?>">
                        <span class="material-icons" style="font-size:14px">location_on</span>
                        <?php esc_html_e( 'Tracking', 'erp-wc-pro' ); ?>
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

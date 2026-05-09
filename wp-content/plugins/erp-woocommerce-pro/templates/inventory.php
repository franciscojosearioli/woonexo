<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap erp-page" id="erp-inventory">
  <div class="erp-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="erp-main">
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">warehouse</span>
          <?php esc_html_e( 'Inventario', 'erp-wc-pro' ); ?>
        </h1>
      </div>

      <!-- Adjustment form -->
      <div class="erp-card" style="max-width:500px">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Ajuste manual de stock', 'erp-wc-pro' ); ?></h2>
        </div>
        <form id="erp-adjust-form">
          <div class="erp-form-row">
            <label><?php esc_html_e( 'Producto (ID)', 'erp-wc-pro' ); ?></label>
            <input type="number" id="adj-product-id" class="erp-input" placeholder="123" min="1" required>
          </div>
          <div class="erp-form-row">
            <label><?php esc_html_e( 'Cantidad (negativo = salida)', 'erp-wc-pro' ); ?></label>
            <input type="number" id="adj-qty" class="erp-input" placeholder="10" required>
          </div>
          <div class="erp-form-row">
            <label><?php esc_html_e( 'Razón', 'erp-wc-pro' ); ?></label>
            <input type="text" id="adj-reason" class="erp-input" placeholder="<?php esc_attr_e( 'Recepción mercadería...', 'erp-wc-pro' ); ?>">
          </div>
          <button type="submit" class="erp-btn erp-btn-primary">
            <span class="material-icons" style="font-size:16px">save</span>
            <?php esc_html_e( 'Aplicar ajuste', 'erp-wc-pro' ); ?>
          </button>
        </form>
      </div>

      <!-- Movement log -->
      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Movimientos de inventario', 'erp-wc-pro' ); ?></h2>
        </div>
        <div class="erp-inventory-wrap" style="position:relative;overflow-x:auto">
          <table class="erp-table">
            <thead>
              <tr>
                <th><?php esc_html_e( 'Producto', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Tipo', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Cantidad', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Stock', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Razón', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Fecha', 'erp-wc-pro' ); ?></th>
              </tr>
            </thead>
            <tbody id="erp-inventory-tbody">
              <tr><td colspan="6" style="text-align:center;padding:30px">
                <div class="erp-loader" style="margin:0 auto"></div>
              </td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

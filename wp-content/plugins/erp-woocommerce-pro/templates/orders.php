<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="wrap erp-page" id="erp-orders">
  <div class="erp-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="erp-main">
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">shopping_cart</span>
          <?php esc_html_e( 'Pedidos', 'erp-wc-pro' ); ?>
        </h1>
      </div>

      <div class="erp-card">
        <!-- Filters -->
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
          <input type="text" id="erp-orders-search" class="erp-input" style="max-width:240px" placeholder="<?php esc_attr_e( 'Buscar pedido...', 'erp-wc-pro' ); ?>">
          <select id="erp-orders-status-filter" class="erp-input" style="width:auto">
            <option value="any"><?php esc_html_e( 'Todos los estados', 'erp-wc-pro' ); ?></option>
            <option value="pending"><?php esc_html_e( 'Pendiente', 'erp-wc-pro' ); ?></option>
            <option value="processing"><?php esc_html_e( 'Procesando', 'erp-wc-pro' ); ?></option>
            <option value="completed"><?php esc_html_e( 'Completado', 'erp-wc-pro' ); ?></option>
            <option value="cancelled"><?php esc_html_e( 'Cancelado', 'erp-wc-pro' ); ?></option>
          </select>
          <button id="erp-orders-search-btn" class="erp-btn erp-btn-primary">
            <span class="material-icons" style="font-size:16px">search</span>
            <?php esc_html_e( 'Buscar', 'erp-wc-pro' ); ?>
          </button>
        </div>

        <!-- Table -->
        <div class="erp-orders-table-wrap" style="position:relative;overflow-x:auto">
          <table class="erp-table">
            <thead>
              <tr>
                <th><?php esc_html_e( 'Pedido', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Cliente', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Fecha', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Estado', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Ítems', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Total', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Acciones', 'erp-wc-pro' ); ?></th>
              </tr>
            </thead>
            <tbody id="erp-orders-tbody">
              <tr><td colspan="7" style="text-align:center;padding:30px;color:#9E9E9E">
                <div class="erp-loader" style="margin:0 auto"></div>
              </td></tr>
            </tbody>
          </table>
        </div>

        <div class="erp-pagination"></div>
      </div>
    </main>
  </div>
</div>

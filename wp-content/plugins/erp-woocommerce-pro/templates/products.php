<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;

$search = sanitize_text_field( $_GET['s'] ?? '' );
$args   = [
    'limit'    => 50,
    'status'   => 'publish',
    'return'   => 'objects',
];
if ( $search ) {
    $args['s'] = $search;
}

$products = wc_get_products( $args );
?>
<div class="wrap erp-page" id="erp-products">
  <div class="erp-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="erp-main">
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">inventory_2</span>
          <?php esc_html_e( 'Productos', 'erp-wc-pro' ); ?>
        </h1>
      </div>

      <div class="erp-card" style="margin-bottom:24px">
        <form method="get" class="erp-search-form" style="display:flex;gap:12px;flex-wrap:wrap">
          <input type="hidden" name="page" value="erp-products">
          <input type="search" name="s" class="erp-input" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Buscar productos...', 'erp-wc-pro' ); ?>" style="flex:1;min-width:220px">
          <button type="submit" class="erp-btn erp-btn-primary"><?php esc_html_e( 'Buscar', 'erp-wc-pro' ); ?></button>
        </form>
      </div>

      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Listado de productos', 'erp-wc-pro' ); ?></h2>
        </div>
        <div style="overflow-x:auto">
          <table class="erp-table">
            <thead>
              <tr>
                <th><?php esc_html_e( 'ID', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Nombre', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'SKU', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Stock', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Precio', 'erp-wc-pro' ); ?></th>
                <th><?php esc_html_e( 'Tipo', 'erp-wc-pro' ); ?></th>
              </tr>
            </thead>
            <tbody>
              <?php if ( empty( $products ) ) : ?>
                <tr>
                  <td colspan="6" style="text-align:center;color:#9E9E9E;padding:30px"><?php esc_html_e( 'No se encontraron productos.', 'erp-wc-pro' ); ?></td>
                </tr>
              <?php else : ?>
                <?php foreach ( $products as $product ) : ?>
                  <tr>
                    <td><?php echo esc_html( $product->get_id() ); ?></td>
                    <td><?php echo esc_html( $product->get_name() ); ?></td>
                    <td><?php echo esc_html( $product->get_sku() ?: '—' ); ?></td>
                    <td><?php echo esc_html( $product->managing_stock() ? (string) $product->get_stock_quantity() : '—' ); ?></td>
                    <td><?php echo esc_html( wc_price( $product->get_price() ) ); ?></td>
                    <td><?php echo esc_html( wc_get_product_type( $product ) ); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>
</div>

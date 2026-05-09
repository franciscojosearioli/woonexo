<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;
use ERPWooPro\License\LicenseManager;

$lm      = LicenseManager::instance();
$current = sanitize_text_field( $_GET['page'] ?? 'erp-wc-pro' );

$nav_items = [
  [ 'page' => 'erp-wc-pro',    'icon' => 'dashboard',       'label' => 'Dashboard',          'feature' => 'dashboard' ],
  [ 'page' => 'erp-orders',    'icon' => 'shopping_cart',   'label' => 'Pedidos',             'feature' => 'orders' ],
  [ 'page' => 'erp-products',  'icon' => 'inventory_2',     'label' => 'Productos',           'feature' => 'products' ],
  [ 'page' => 'erp-inventory', 'icon' => 'warehouse',       'label' => 'Inventario',          'feature' => 'inventory' ],
  [ 'page' => 'erp-afip',      'icon' => 'receipt_long',    'label' => 'AFIP',                'feature' => 'afip' ],
  [ 'page' => 'erp-correo',    'icon' => 'local_shipping',  'label' => 'Correo Arg.',         'feature' => 'correo_argentino' ],
  [ 'page' => 'erp-finance',   'icon' => 'bar_chart',       'label' => 'Finanzas',            'feature' => 'finance' ],
  [ 'page' => 'erp-wc-pro-license', 'icon' => 'vpn_key',   'label' => 'Licencia',            'feature' => '' ],
];
?>
<aside class="erp-sidebar">
  <div class="erp-sidebar__logo">
    <h2>ERP WooPro</h2>
    <span><?php echo esc_html( strtoupper( $lm->get_plan() ) ?: 'ACTIVO' ); ?></span>
  </div>

  <nav class="erp-sidebar__nav">
    <?php foreach ( $nav_items as $item ) :
      $has     = empty( $item['feature'] ) || $lm->has( $item['feature'] );
      $active  = $current === $item['page'];
      $url     = admin_url( 'admin.php?page=' . $item['page'] );
    ?>
      <a href="<?php echo esc_url( $url ); ?>"
         class="erp-nav-item <?php echo $active ? 'active' : ''; ?>"
         data-page="<?php echo esc_attr( $item['page'] ); ?>"
         <?php if ( ! $has ) echo 'title="' . esc_attr__( 'Disponible en plan superior', 'erp-wc-pro' ) . '"'; ?>>
        <span class="material-icons"><?php echo esc_html( $item['icon'] ); ?></span>
        <span><?php echo esc_html( $item['label'] ); ?></span>
        <?php if ( ! $has && ! empty( $item['feature'] ) ) : ?>
          <span class="erp-nav-item__badge erp-nav-item__badge--premium">PRO</span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div style="padding:12px 16px;border-top:1px solid rgba(255,255,255,.1)">
    <div style="font-size:11px;color:rgba(255,255,255,.4);margin-bottom:4px">ERP WooCommerce PRO</div>
    <div style="font-size:11px;color:rgba(255,255,255,.3)">v<?php echo esc_html( ERP_WC_PRO_VERSION ); ?></div>
  </div>
</aside>

<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;
use ERPWooPro\License\LicenseManager;
use ERPWooPro\Modules\ModuleLoader;

$lm     = LicenseManager::instance();
$loader = new ModuleLoader( $lm );
$all    = $loader->get_all_features();
$avail  = $loader->get_available_features();
?>
<div class="wrap erp-page" id="erp-dashboard">
  <div class="erp-layout">

    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <main class="erp-main">
      <!-- Top bar -->
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">dashboard</span>
          <?php esc_html_e( 'Dashboard', 'erp-wc-pro' ); ?>
        </h1>
        <div class="erp-topbar__actions">
          <select id="erp-period-selector" class="erp-input" style="width:auto">
            <option value="7days"><?php esc_html_e( 'Últimos 7 días', 'erp-wc-pro' ); ?></option>
            <option value="30days" selected><?php esc_html_e( 'Últimos 30 días', 'erp-wc-pro' ); ?></option>
            <option value="90days"><?php esc_html_e( 'Últimos 90 días', 'erp-wc-pro' ); ?></option>
          </select>
        </div>
      </div>

      <!-- License info bar -->
      <div class="erp-card" style="background:linear-gradient(135deg,#1A237E,#283593);color:#fff;padding:14px 20px;margin-bottom:20px">
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
          <span class="material-icons">verified</span>
          <div>
            <strong><?php esc_html_e( 'Licencia activa', 'erp-wc-pro' ); ?></strong>
            <span style="opacity:.7;margin-left:8px"><?php echo esc_html( strtoupper( $lm->get_plan() ) ); ?></span>
          </div>
          <div style="margin-left:auto;opacity:.7;font-size:12px">
            <?php printf( esc_html__( 'Vence: %s', 'erp-wc-pro' ), esc_html( $lm->get_expires_at() ) ); ?>
          </div>
        </div>
      </div>

      <!-- Stats grid -->
      <div class="erp-stats-grid">
        <div class="erp-stat-card erp-stat-card--green">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Pedidos', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="total_orders">—</div>
          <span class="material-icons erp-stat-card__icon">shopping_cart</span>
        </div>
        <div class="erp-stat-card">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Ingresos', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="total_revenue">—</div>
          <span class="material-icons erp-stat-card__icon">attach_money</span>
        </div>
        <div class="erp-stat-card erp-stat-card--orange">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Envíos pendientes', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="pending_shipments">—</div>
          <span class="material-icons erp-stat-card__icon">local_shipping</span>
        </div>
        <div class="erp-stat-card erp-stat-card--teal">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Facturas pendientes', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="pending_invoices">—</div>
          <span class="material-icons erp-stat-card__icon">receipt</span>
        </div>
      </div>

      <!-- Modules availability -->
      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title">
            <span class="material-icons" style="font-size:18px">extension</span>
            <?php esc_html_e( 'Módulos', 'erp-wc-pro' ); ?>
          </h2>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px">
          <?php
          $module_meta = [
            'dashboard'        => [ 'icon' => 'dashboard',       'label' => 'Dashboard' ],
            'orders'           => [ 'icon' => 'shopping_cart',   'label' => 'Pedidos' ],
            'products'         => [ 'icon' => 'inventory_2',     'label' => 'Productos' ],
            'inventory'        => [ 'icon' => 'warehouse',       'label' => 'Inventario' ],
            'afip'             => [ 'icon' => 'receipt_long',    'label' => 'AFIP Facturación' ],
            'correo_argentino' => [ 'icon' => 'local_shipping',  'label' => 'Correo Argentino' ],
            'finance'          => [ 'icon' => 'bar_chart',       'label' => 'Finanzas' ],
          ];
          foreach ( $all as $feature ) :
            $has  = $lm->has( $feature );
            $meta = $module_meta[ $feature ] ?? [ 'icon' => 'extension', 'label' => ucfirst( $feature ) ];
          ?>
          <div style="background:<?php echo $has ? '#F0FDF4' : '#FAFAFA'; ?>;border:1px solid <?php echo $has ? '#BBF7D0' : '#E0E0E0'; ?>;border-radius:8px;padding:16px;display:flex;flex-direction:column;align-items:flex-start;gap:8px">
            <span class="material-icons" style="color:<?php echo $has ? 'var(--erp-success)' : '#BDBDBD'; ?>;font-size:24px"><?php echo esc_html( $meta['icon'] ); ?></span>
            <span style="font-size:13px;font-weight:600;color:<?php echo $has ? 'var(--erp-text)' : '#9E9E9E'; ?>"><?php echo esc_html( $meta['label'] ); ?></span>
            <?php if ( $has ) : ?>
              <span class="erp-badge erp-badge-success">✓ Activo</span>
            <?php else : ?>
              <span class="erp-badge erp-badge-premium">⭐ Plan superior</span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </main>
  </div>
</div>

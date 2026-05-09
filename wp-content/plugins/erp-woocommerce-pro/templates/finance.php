<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit;

use ERPWooPro\License\LicenseManager;
$lm = LicenseManager::instance();

if ( ! $lm->has( 'finance' ) ) {
    echo '<div class="wrap"><div class="erp-card" style="max-width:500px;margin:40px auto;text-align:center;padding:40px">
        <span class="material-icons" style="font-size:48px;color:#BDBDBD">lock</span>
        <h2>' . esc_html__( 'Módulo Finanzas', 'erp-wc-pro' ) . '</h2>
        <span class="erp-badge erp-badge-premium">⭐ Disponible en plan superior</span>
    </div></div>';
    return;
}
?>
<div class="wrap erp-page" id="erp-finance">
  <div class="erp-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="erp-main">
      <div class="erp-topbar">
        <h1 class="erp-topbar__title">
          <span class="material-icons" style="vertical-align:middle;margin-right:6px;color:var(--erp-primary)">bar_chart</span>
          <?php esc_html_e( 'Finanzas', 'erp-wc-pro' ); ?>
        </h1>
      </div>

      <!-- Monthly summary -->
      <div class="erp-stats-grid" style="grid-template-columns:repeat(3,1fr)">
        <div class="erp-stat-card erp-stat-card--green">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Este mes', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="this_month">—</div>
          <span class="material-icons erp-stat-card__icon">trending_up</span>
        </div>
        <div class="erp-stat-card">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Mes anterior', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="last_month">—</div>
          <span class="material-icons erp-stat-card__icon">calendar_today</span>
        </div>
        <div class="erp-stat-card erp-stat-card--teal">
          <div class="erp-stat-card__label"><?php esc_html_e( 'Variación', 'erp-wc-pro' ); ?></div>
          <div class="erp-stat-card__value" data-stat="change_pct">—</div>
          <span class="material-icons erp-stat-card__icon">percent</span>
        </div>
      </div>

      <!-- Date filter -->
      <div class="erp-card">
        <div class="erp-card__header">
          <h2 class="erp-card__title"><?php esc_html_e( 'Reporte por período', 'erp-wc-pro' ); ?></h2>
        </div>
        <form id="erp-finance-filter" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
          <div class="erp-form-row" style="margin:0">
            <label><?php esc_html_e( 'Desde', 'erp-wc-pro' ); ?></label>
            <input type="date" id="fin-from" class="erp-input" value="<?php echo esc_attr( date( 'Y-m-01' ) ); ?>">
          </div>
          <div class="erp-form-row" style="margin:0">
            <label><?php esc_html_e( 'Hasta', 'erp-wc-pro' ); ?></label>
            <input type="date" id="fin-to" class="erp-input" value="<?php echo esc_attr( date( 'Y-m-d' ) ); ?>">
          </div>
          <div style="align-self:flex-end">
            <button type="submit" class="erp-btn erp-btn-primary">
              <span class="material-icons" style="font-size:16px">search</span>
              <?php esc_html_e( 'Generar reporte', 'erp-wc-pro' ); ?>
            </button>
          </div>
        </form>

        <div class="erp-finance-report" style="position:relative">
          <div class="erp-stats-grid" style="grid-template-columns:repeat(4,1fr)">
            <div class="erp-stat-card erp-stat-card--green">
              <div class="erp-stat-card__label"><?php esc_html_e( 'Ingresos brutos', 'erp-wc-pro' ); ?></div>
              <div class="erp-stat-card__value" data-stat="report_revenue">—</div>
            </div>
            <div class="erp-stat-card erp-stat-card--orange">
              <div class="erp-stat-card__label"><?php esc_html_e( 'Impuestos', 'erp-wc-pro' ); ?></div>
              <div class="erp-stat-card__value" data-stat="report_tax">—</div>
            </div>
            <div class="erp-stat-card">
              <div class="erp-stat-card__label"><?php esc_html_e( 'Neto', 'erp-wc-pro' ); ?></div>
              <div class="erp-stat-card__value" data-stat="report_net">—</div>
            </div>
            <div class="erp-stat-card erp-stat-card--teal">
              <div class="erp-stat-card__label"><?php esc_html_e( 'Facturas', 'erp-wc-pro' ); ?></div>
              <div class="erp-stat-card__value" data-stat="report_invoices">—</div>
            </div>
          </div>
        </div>
      </div>

    </main>
  </div>
</div>

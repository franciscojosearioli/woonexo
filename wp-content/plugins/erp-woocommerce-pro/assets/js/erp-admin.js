/**
 * ERP WooCommerce PRO — Admin JS
 * Handles: AJAX calls, UI interactions, modals, notifications, tabs
 */
(function ($) {
  'use strict';

  const ERP = window.erpWcPro || {};

  /* ============================================================
     UTILITIES
  ============================================================ */
  const Utils = {
    /**
     * Central AJAX caller — always attaches nonce + guards license.
     */
    ajax(action, data = {}, opts = {}) {
      if (!ERP.licValid && !opts.allowLocked) {
        Toast.error(ERP.i18n.license_req);
        return Promise.reject(new Error('license_invalid'));
      }
      return new Promise((resolve, reject) => {
        $.ajax({
          url: ERP.ajaxUrl,
          method: 'POST',
          data: { action, _nonce: ERP.nonce, ...data },
          beforeSend() {
            if (opts.loader) $(opts.loader).addClass('erp-loading');
          },
          success(res) {
            if (opts.loader) $(opts.loader).removeClass('erp-loading');
            if (res.success) resolve(res.data);
            else {
              Toast.error(res.data?.message || ERP.i18n.error);
              reject(res.data);
            }
          },
          error(xhr) {
            if (opts.loader) $(opts.loader).removeClass('erp-loading');
            if (xhr.status === 403) Toast.error(ERP.i18n.license_req);
            else Toast.error(ERP.i18n.error);
            reject(xhr);
          },
        });
      });
    },

    formatCurrency(value) {
      return new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(value);
    },

    formatDate(dateStr) {
      if (!dateStr) return '—';
      return new Date(dateStr).toLocaleDateString('es-AR');
    },

    debounce(fn, wait = 300) {
      let t;
      return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), wait); };
    },
  };

  /* ============================================================
     TOAST NOTIFICATIONS
  ============================================================ */
  const Toast = {
    _container: null,

    _getContainer() {
      if (!this._container) {
        this._container = $('<div class="erp-toast-container"></div>').appendTo('body');
      }
      return this._container;
    },

    show(msg, type = 'default', duration = 4000) {
      const icons = { success: 'check_circle', error: 'error', warning: 'warning', default: 'info' };
      const $toast = $(`
        <div class="erp-toast erp-toast--${type}">
          <span class="material-icons" style="font-size:18px">${icons[type] || 'info'}</span>
          <span>${msg}</span>
        </div>
      `).appendTo(this._getContainer());

      setTimeout(() => $toast.fadeOut(200, () => $toast.remove()), duration);
    },

    success: (msg) => Toast.show(msg, 'success'),
    error:   (msg) => Toast.show(msg, 'error'),
    warning: (msg) => Toast.show(msg, 'warning'),
  };

  /* ============================================================
     MODAL SYSTEM
  ============================================================ */
  const Modal = {
    open($modal) {
      $modal.closest('.erp-modal-overlay').addClass('open');
      $('body').addClass('erp-modal-open');
    },

    close($modal) {
      $modal.closest('.erp-modal-overlay').removeClass('open');
      $('body').removeClass('erp-modal-open');
    },

    confirm(msg, onConfirm) {
      const $overlay = $(`
        <div class="erp-modal-overlay">
          <div class="erp-modal" style="max-width:420px">
            <div class="erp-modal__header">
              <h3 class="erp-modal__title">Confirmar acción</h3>
            </div>
            <div class="erp-modal__body"><p>${msg}</p></div>
            <div class="erp-modal__footer">
              <button class="erp-btn erp-btn-secondary erp-modal-cancel">Cancelar</button>
              <button class="erp-btn erp-btn-danger erp-modal-confirm">Confirmar</button>
            </div>
          </div>
        </div>
      `).appendTo('body').addClass('open');

      $overlay.on('click', '.erp-modal-cancel, .erp-modal-overlay', function (e) {
        if (e.target === this || $(this).hasClass('erp-modal-cancel')) {
          $overlay.removeClass('open');
          setTimeout(() => $overlay.remove(), 200);
        }
      });
      $overlay.on('click', '.erp-modal-confirm', () => {
        $overlay.removeClass('open');
        setTimeout(() => $overlay.remove(), 200);
        onConfirm();
      });
    },
  };

  /* ============================================================
     TABS
  ============================================================ */
  const Tabs = {
    init($container) {
      $container.on('click', '.erp-tab', function () {
        const target = $(this).data('target');
        $container.find('.erp-tab').removeClass('active');
        $(this).addClass('active');
        $container.find('.erp-tab-panel').hide();
        $container.find('#' + target).show();
      });
      $container.find('.erp-tab:first').trigger('click');
    },
  };

  /* ============================================================
     LOADER helper
  ============================================================ */
  const Loader = {
    show($el) {
      if (!$el.find('.erp-loader-overlay').length) {
        $el.css('position', 'relative').append('<div class="erp-loader-overlay"><div class="erp-loader"></div></div>');
      }
    },
    hide($el) {
      $el.find('.erp-loader-overlay').remove();
    },
  };

  /* ============================================================
     DASHBOARD
  ============================================================ */
  const Dashboard = {
    $el: null,

    init() {
      this.$el = $('#erp-dashboard');
      if (!this.$el.length) return;
      this.loadStats();
      this.$el.on('change', '#erp-period-selector', () => this.loadStats());
    },

    loadStats() {
      const period = $('#erp-period-selector').val() || '30days';
      Loader.show(this.$el.find('.erp-stats-grid'));

      Utils.ajax('erp_dashboard_stats', { period })
        .then(data => {
          this.$el.find('[data-stat="total_orders"]').text(data.total_orders);
          this.$el.find('[data-stat="total_revenue"]').text('$' + data.total_revenue);
          this.$el.find('[data-stat="total_items"]').text(data.total_items);
          this.$el.find('[data-stat="pending_shipments"]').text(data.pending_shipments);
          this.$el.find('[data-stat="pending_invoices"]').text(data.pending_invoices);
          Loader.hide(this.$el.find('.erp-stats-grid'));
        })
        .catch(() => Loader.hide(this.$el.find('.erp-stats-grid')));
    },
  };

  /* ============================================================
     ORDERS
  ============================================================ */
  const Orders = {
    page: 1,
    $el: null,

    init() {
      this.$el = $('#erp-orders');
      if (!this.$el.length) return;

      this.loadOrders();

      this.$el.on('click', '.erp-order-status-btn', (e) => {
        const $btn     = $(e.currentTarget);
        const orderId  = $btn.data('order-id');
        const newStatus = $btn.data('status');
        this.updateStatus(orderId, newStatus);
      });

      this.$el.on('click', '#erp-orders-search-btn', () => { this.page = 1; this.loadOrders(); });

      this.$el.on('click', '.erp-page-btn', (e) => {
        const p = parseInt($(e.currentTarget).data('page'), 10);
        if (!isNaN(p)) { this.page = p; this.loadOrders(); }
      });

      const searchDebounced = Utils.debounce(() => { this.page = 1; this.loadOrders(); }, 400);
      this.$el.on('input', '#erp-orders-search', searchDebounced);
    },

    loadOrders() {
      const $table = this.$el.find('.erp-orders-table-wrap');
      Loader.show($table);

      Utils.ajax('erp_get_orders', {
        paged:    this.page,
        per_page: 20,
        status:   this.$el.find('#erp-orders-status-filter').val() || 'any',
        search:   this.$el.find('#erp-orders-search').val() || '',
      }).then(data => {
        Loader.hide($table);
        this.renderTable(data.orders);
        this.renderPagination(data.total_pages, data.page);
      }).catch(() => Loader.hide($table));
    },

    renderTable(orders) {
      const $tbody = this.$el.find('#erp-orders-tbody');
      if (!orders || !orders.length) {
        $tbody.html('<tr><td colspan="7" style="text-align:center;color:#9E9E9E;padding:30px">Sin pedidos encontrados.</td></tr>');
        return;
      }

      $tbody.html(orders.map(o => `
        <tr>
          <td><strong>#${o.number}</strong></td>
          <td>${o.customer}<br><small style="color:#9E9E9E">${o.email}</small></td>
          <td>${o.date}</td>
          <td><span class="erp-badge erp-badge-info">${o.status}</span></td>
          <td>${o.items_count} ítem(s)</td>
          <td><strong>${o.total}</strong></td>
          <td>
            <div style="display:flex;gap:4px">
              <button class="erp-btn erp-btn-secondary erp-btn-sm erp-order-status-btn"
                data-order-id="${o.id}" data-status="completed">
                <span class="material-icons" style="font-size:14px">check</span>
              </button>
              <a href="post.php?post=${o.id}&action=edit" class="erp-btn erp-btn-secondary erp-btn-sm">
                <span class="material-icons" style="font-size:14px">open_in_new</span>
              </a>
            </div>
          </td>
        </tr>
      `).join(''));
    },

    renderPagination(totalPages, currentPage) {
      const $pag = this.$el.find('.erp-pagination');
      if (totalPages <= 1) { $pag.empty(); return; }

      let html = `<button class="erp-page-btn" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''}>‹</button>`;
      for (let i = 1; i <= totalPages; i++) {
        if (i === 1 || i === totalPages || Math.abs(i - currentPage) <= 2) {
          html += `<button class="erp-page-btn ${i === currentPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
        } else if (Math.abs(i - currentPage) === 3) {
          html += `<span style="padding:0 4px;color:#9E9E9E">…</span>`;
        }
      }
      html += `<button class="erp-page-btn" data-page="${currentPage + 1}" ${currentPage >= totalPages ? 'disabled' : ''}>›</button>`;
      $pag.html(html);
    },

    updateStatus(orderId, status) {
      Modal.confirm(`¿Cambiar estado del pedido #${orderId} a "${status}"?`, () => {
        Utils.ajax('erp_update_order_status', { order_id: orderId, status })
          .then(() => { Toast.success('Estado actualizado.'); this.loadOrders(); });
      });
    },
  };

  /* ============================================================
     INVENTORY
  ============================================================ */
  const Inventory = {
    $el: null,

    init() {
      this.$el = $('#erp-inventory');
      if (!this.$el.length) return;

      this.loadMovements();

      this.$el.on('submit', '#erp-adjust-form', (e) => {
        e.preventDefault();
        this.submitAdjustment();
      });
    },

    loadMovements() {
      Loader.show(this.$el.find('.erp-inventory-wrap'));
      Utils.ajax('erp_get_inventory', {}).then(data => {
        Loader.hide(this.$el.find('.erp-inventory-wrap'));
        const $tbody = this.$el.find('#erp-inventory-tbody');
        if (!data.movements || !data.movements.length) {
          $tbody.html('<tr><td colspan="6" style="text-align:center;color:#9E9E9E;padding:30px">Sin movimientos.</td></tr>');
          return;
        }
        $tbody.html(data.movements.map(m => {
          const typeMap = { in: ['erp-badge-success', '↑ Entrada'], out: ['erp-badge-danger', '↓ Salida'], adjustment: ['erp-badge-info', '⇅ Ajuste'] };
          const [cls, label] = typeMap[m.movement] || ['erp-badge-muted', m.movement];
          return `
            <tr>
              <td>${m.product_name || m.product_id}</td>
              <td><span class="erp-badge ${cls}">${label}</span></td>
              <td>${m.qty}</td>
              <td>${m.stock_before} → ${m.stock_after}</td>
              <td>${m.reason || '—'}</td>
              <td>${m.created_at}</td>
            </tr>
          `;
        }).join(''));
      });
    },

    submitAdjustment() {
      const data = {
        product_id: this.$el.find('#adj-product-id').val(),
        qty:        this.$el.find('#adj-qty').val(),
        reason:     this.$el.find('#adj-reason').val(),
      };
      Utils.ajax('erp_adjust_inventory', data)
        .then(() => { Toast.success('Inventario ajustado.'); this.loadMovements(); });
    },
  };

  /* ============================================================
     AFIP
  ============================================================ */
  const AFIP = {
    $el: null,

    init() {
      this.$el = $('#erp-afip');
      if (!this.$el.length) return;

      this.$el.on('click', '.erp-afip-cae-btn', (e) => {
        const orderId = $(e.currentTarget).data('order-id');
        this.requestCAE(orderId, $(e.currentTarget));
      });
    },

    requestCAE(orderId, $btn) {
      Modal.confirm(`¿Generar factura AFIP para pedido #${orderId}?`, () => {
        const orig = $btn.html();
        $btn.html('<div class="erp-loader" style="width:14px;height:14px"></div>').prop('disabled', true);
        Utils.ajax('erp_afip_cae', { order_id: orderId })
          .then(data => {
            Toast.success(`CAE generado: ${data.cae}`);
            $btn.html(orig).prop('disabled', false);
          })
          .catch(() => $btn.html(orig).prop('disabled', false));
      });
    },
  };

  /* ============================================================
     CORREO ARGENTINO
  ============================================================ */
  const Correo = {
    $el: null,

    init() {
      this.$el = $('#erp-correo');
      if (!this.$el.length) return;

      this.$el.on('click', '.erp-correo-create-btn', (e) => {
        const orderId = $(e.currentTarget).data('order-id');
        this.createShipment(orderId, $(e.currentTarget));
      });

      this.$el.on('click', '.erp-correo-track-btn', (e) => {
        const code = $(e.currentTarget).data('tracking');
        this.trackShipment(code);
      });
    },

    createShipment(orderId, $btn) {
      Modal.confirm(`¿Crear envío Correo Argentino para pedido #${orderId}?`, () => {
        const orig = $btn.html();
        $btn.html('<div class="erp-loader" style="width:14px;height:14px"></div>').prop('disabled', true);
        Utils.ajax('erp_correo_shipment', { order_id: orderId })
          .then(data => {
            Toast.success(`Envío creado. Tracking: ${data.tracking_code}`);
            $btn.closest('tr').find('.erp-tracking-cell').text(data.tracking_code);
            $btn.html(orig).prop('disabled', false);
          })
          .catch(() => $btn.html(orig).prop('disabled', false));
      });
    },

    trackShipment(code) {
      Utils.ajax('erp_correo_tracking', { tracking_code: code })
        .then(data => {
          Modal.confirm(`Tracking ${data.tracking_code}: ${data.status}`, () => {});
        });
    },
  };

  /* ============================================================
     FINANCE
  ============================================================ */
  const Finance = {
    $el: null,

    init() {
      this.$el = $('#erp-finance');
      if (!this.$el.length) return;
      this.loadSummary();
      this.$el.on('submit', '#erp-finance-filter', (e) => {
        e.preventDefault();
        this.loadReport();
      });
    },

    loadSummary() {
      Utils.ajax('erp_finance_summary', {}).then(data => {
        this.$el.find('[data-stat="this_month"]').text('$' + data.this_month);
        this.$el.find('[data-stat="last_month"]').text('$' + data.last_month);
        const trendEl = this.$el.find('[data-stat="change_pct"]');
        trendEl.text((data.change_pct > 0 ? '+' : '') + data.change_pct + '%');
        trendEl.css('color', data.trend === 'up' ? 'var(--erp-success)' : 'var(--erp-danger)');
      });
    },

    loadReport() {
      const from = this.$el.find('#fin-from').val();
      const to   = this.$el.find('#fin-to').val();
      const $wrap = this.$el.find('.erp-finance-report');
      Loader.show($wrap);
      Utils.ajax('erp_finance_report', { from, to }).then(data => {
        Loader.hide($wrap);
        this.$el.find('[data-stat="report_revenue"]').text('$' + data.revenue);
        this.$el.find('[data-stat="report_tax"]').text('$' + data.tax);
        this.$el.find('[data-stat="report_net"]').text('$' + data.net);
        this.$el.find('[data-stat="report_invoices"]').text(data.invoices_issued);
      }).catch(() => Loader.hide($wrap));
    },
  };

  /* ============================================================
     GLOBAL EVENT BINDINGS
  ============================================================ */
  function bindGlobalEvents() {
    // Close modal on overlay click
    $(document).on('click', '.erp-modal-overlay', function (e) {
      if (e.target === this) Modal.close($(this).find('.erp-modal'));
    });

    // Close modal on X button
    $(document).on('click', '.erp-modal-close', function () {
      Modal.close($(this).closest('.erp-modal'));
    });

    // Nav active state
    const page = new URLSearchParams(window.location.search).get('page') || '';
    $(`.erp-nav-item[data-page="${page}"]`).addClass('active');
  }

  /* ============================================================
     INIT
  ============================================================ */
  $(function () {
    if (typeof erpWcPro === 'undefined') return;

    bindGlobalEvents();
    Tabs.init($('.erp-tabs-container'));
    Dashboard.init();
    Orders.init();
    Inventory.init();
    AFIP.init();
    Correo.init();
    Finance.init();

    // Make Toast globally available
    window.ERPToast = Toast;
  });

})(jQuery);

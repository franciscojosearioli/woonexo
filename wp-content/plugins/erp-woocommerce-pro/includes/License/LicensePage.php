<?php
declare(strict_types=1);

namespace ERPWooPro\License;

use ERPWooPro\License\LicenseManager;

class LicensePage {

    public function register(): void {
        add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
        add_action( 'admin_post_erp_activate_license',   [ $this, 'handle_activate' ] );
        add_action( 'admin_post_erp_deactivate_license', [ $this, 'handle_deactivate' ] );
    }

    public function add_menu_page(): void {
        add_submenu_page(
            'erp-wc-pro',
            __( 'Licencia', 'erp-wc-pro' ),
            __( 'Licencia', 'erp-wc-pro' ),
            'manage_options',
            'erp-wc-pro-license',
            [ $this, 'render' ]
        );
    }

    public function handle_activate(): void {
        check_admin_referer( 'erp_activate_license' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $key    = sanitize_text_field( $_POST['erp_license_key'] ?? '' );
        $result = LicenseManager::instance()->activate( $key );

        $status = isset( $result['error'] ) ? 'error' : ( ( $result['status'] ?? '' ) === 'active' ? 'activated' : 'invalid' );
        wp_redirect( add_query_arg( 'erp_license_status', $status, admin_url( 'admin.php?page=erp-wc-pro-license' ) ) );
        exit;
    }

    public function handle_deactivate(): void {
        check_admin_referer( 'erp_deactivate_license' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        LicenseManager::instance()->deactivate();
        wp_redirect( admin_url( 'admin.php?page=erp-wc-pro-license' ) );
        exit;
    }

    public function render(): void {
        $lm      = LicenseManager::instance();
        $key     = $lm->get_key();
        $valid   = $lm->is_valid();
        $status  = $lm->get_status();
        $plan    = $lm->get_plan();
        $expires = $lm->get_expires_at();
        $now = time();
        $expires_ts = $expires ? strtotime($expires) : null;
        $is_expired   = $expires_ts && $expires_ts < $now;
        $is_expiring  = $expires_ts && $expires_ts > $now && ($expires_ts - $now) < (7 * DAY_IN_SECONDS);
        ?>
        <div class="wrap erp-license-page">
            <h1><?php esc_html_e( 'Licencia ERP WooCommerce PRO', 'erp-wc-pro' ); ?></h1>

            <?php $this->render_notices(); ?>

                <div class="erp-card">
                    <?php if ( $valid && ! $is_expired ) : ?>

                        <div class="erp-license-status active">

                            <?php if ( $is_expiring ) : ?>
                                <span class="erp-badge erp-badge-warning">
                                    ⚠ <?php esc_html_e( 'Licencia por vencer', 'erp-wc-pro' ); ?>
                                </span>
                            <?php else : ?>
                                <span class="erp-badge erp-badge-success">
                                    ✓ <?php esc_html_e( 'Licencia Activa', 'erp-wc-pro' ); ?>
                                </span>
                            <?php endif; ?>

                            <table class="erp-license-info">
                                <tr>
                                    <th>Clave</th>
                                    <td><code><?php echo esc_html( substr( $key, 0, 8 ) . '****-****-****' ); ?></code></td>
                                </tr>
                                <tr>
                                    <th>Plan</th>
                                    <td><?php echo esc_html( strtoupper( $plan ) ); ?></td>
                                </tr>
                                <tr>
                                    <th>Vence</th>
                                    <td><?php echo esc_html( $expires ); ?></td>
                                </tr>
                            </table>

                            <?php if ( $is_expiring ) : ?>
                                <a href="https://tu-sitio.com/renovar"
                                class="button button-primary">
                                <?php esc_html_e( 'Renovar ahora', 'erp-wc-pro' ); ?>
                                </a>
                            <?php endif; ?>

                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <input type="hidden" name="action" value="erp_deactivate_license">
                                <?php wp_nonce_field( 'erp_deactivate_license' ); ?>
                                <button type="submit" class="button button-secondary">
                                    <?php esc_html_e( 'Desactivar Licencia', 'erp-wc-pro' ); ?>
                                </button>
                            </form>

                        </div>

                    <?php elseif ( $valid && $is_expired ) : ?>

                        <div class="erp-license-status expired">
                            <span class="erp-badge erp-badge-danger">
                                ✗ <?php esc_html_e( 'Licencia vencida', 'erp-wc-pro' ); ?>
                            </span>

                            <p><?php esc_html_e( 'Tu licencia expiró. Renová para seguir usando todas las funcionalidades.', 'erp-wc-pro' ); ?></p>

                            <a href="https://tu-sitio.com/renovar"
                            class="button button-primary">
                            <?php esc_html_e( 'Renovar Licencia', 'erp-wc-pro' ); ?>
                            </a>
                        </div>

                    <?php else : ?>

                        <div class="erp-license-status locked">
                            <h2>🔒 <?php esc_html_e( 'Licencia requerida', 'erp-wc-pro' ); ?></h2>

                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <input type="hidden" name="action" value="erp_activate_license">
                                <?php wp_nonce_field( 'erp_activate_license' ); ?>

                                <input type="text"
                                    name="erp_license_key"
                                    placeholder="XXXX-XXXX-XXXX-XXXX"
                                    required>

                                <?php submit_button( __( 'Activar Licencia', 'erp-wc-pro' ) ); ?>
                            </form>
                        </div>

                    <?php endif; ?>
                </div>
        </div>
        <?php
    }

    private function render_notices(): void {
        $status = sanitize_text_field( $_GET['erp_license_status'] ?? '' );
        if ( empty( $status ) ) return;

        $messages = [
            'activated' => [ 'success', __( '✓ Licencia activada correctamente.', 'erp-wc-pro' ) ],
            'invalid'   => [ 'error',   __( '✗ Licencia inválida, expirada o suspendida.', 'erp-wc-pro' ) ],
            'error'     => [ 'error',   __( '✗ Error al conectar con el servidor de licencias. Verificá tu conexión.', 'erp-wc-pro' ) ],
        ];

        if ( isset( $messages[ $status ] ) ) {
            [ $type, $msg ] = $messages[ $status ];
            printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $msg ) );
        }
    }
}

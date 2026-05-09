<?php
declare(strict_types=1);

namespace ERPWooPro\Admin;

use ERPWooPro\License\LicenseManager;

class SetupWizard {

    private LicenseManager $license;

    public function __construct( LicenseManager $license ) {
        $this->license = $license;
    }

    public function boot(): void {
        add_action( 'admin_menu', [ $this, 'add_wizard_page' ] );
        add_action( 'admin_init', [ $this, 'maybe_redirect' ] );
        add_action( 'admin_post_erp_wizard_save', [ $this, 'handle_save' ] );
        add_action( 'admin_post_erp_wizard_complete', [ $this, 'handle_complete' ] );
    }

    public function add_wizard_page(): void {
        add_dashboard_page( '', '', 'manage_options', 'erp-setup-wizard', [ $this, 'render' ] );
    }

    public function maybe_redirect(): void {
        if (
            get_option( 'erp_wc_pro_setup_pending' )
            && ! isset( $_GET['page'] )
            && ! wp_doing_ajax()
            && current_user_can( 'manage_options' )
        ) {
            wp_redirect( admin_url( 'index.php?page=erp-setup-wizard' ) );
            exit;
        }
    }

    public function handle_save(): void {
        check_admin_referer( 'erp_wizard_save' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );

        $step = sanitize_text_field( $_POST['erp_wizard_step'] ?? '' );

        if ( $step === 'afip' && $this->license->has( 'afip' ) ) {
            update_option( 'erp_afip_cuit',        sanitize_text_field( $_POST['afip_cuit'] ?? '' ) );
            update_option( 'erp_afip_cert_path',   sanitize_text_field( $_POST['afip_cert'] ?? '' ) );
            update_option( 'erp_afip_key_path',    sanitize_text_field( $_POST['afip_key'] ?? '' ) );
            update_option( 'erp_afip_environment', sanitize_text_field( $_POST['afip_env'] ?? 'testing' ) );
        }

        if ( $step === 'correo' && $this->license->has( 'correo_argentino' ) ) {
            update_option( 'erp_correo_user',      sanitize_text_field( $_POST['correo_user'] ?? '' ) );
            update_option( 'erp_correo_pass',      sanitize_text_field( $_POST['correo_pass'] ?? '' ) );
            update_option( 'erp_correo_client_id', sanitize_text_field( $_POST['correo_client'] ?? '' ) );
        }

        $next = sanitize_text_field( $_POST['erp_wizard_next'] ?? 'welcome' );
        wp_redirect( admin_url( 'index.php?page=erp-setup-wizard&step=' . $next ) );
        exit;
    }

    public function handle_complete(): void {
        check_admin_referer( 'erp_wizard_complete' );
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Unauthorized' );
        update_option( 'erp_wc_pro_setup_pending', false );
        wp_redirect( admin_url( 'admin.php?page=erp-wc-pro' ) );
        exit;
    }

    public function render(): void {
        $step  = sanitize_text_field( $_GET['step'] ?? 'welcome' );
        $steps = $this->get_steps();

        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo( 'charset' ); ?>">
            <meta name="viewport" content="width=device-width,initial-scale=1">
            <title><?php esc_html_e( 'ERP WooCommerce PRO — Setup', 'erp-wc-pro' ); ?></title>
            <script src="https://cdn.tailwindcss.com"></script>
            <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
            <?php do_action( 'admin_print_styles' ); ?>
        </head>
        <body class="bg-gray-50">
        <div class="min-h-screen flex flex-col items-center justify-center p-6">

            <!-- Progress bar -->
            <div class="w-full max-w-2xl mb-8">
                <div class="flex items-center justify-between">
                    <?php foreach ( $steps as $i => $s ) :
                        $active   = $s['key'] === $step;
                        $done     = array_search( $step, array_column( $steps, 'key' ), true ) > $i;
                        $color    = $done ? 'bg-green-500' : ( $active ? 'bg-blue-600' : 'bg-gray-300' );
                        $text_col = $done ? 'text-green-600' : ( $active ? 'text-blue-600' : 'text-gray-400' );
                    ?>
                    <div class="flex flex-col items-center">
                        <div class="w-8 h-8 rounded-full <?php echo esc_attr( $color ); ?> flex items-center justify-center text-white text-sm font-bold">
                            <?php echo $done ? '✓' : ( $i + 1 ); ?>
                        </div>
                        <span class="text-xs mt-1 <?php echo esc_attr( $text_col ); ?>"><?php echo esc_html( $s['label'] ); ?></span>
                    </div>
                    <?php if ( $i < count( $steps ) - 1 ) : ?>
                        <div class="flex-1 h-0.5 <?php echo $done ? 'bg-green-400' : 'bg-gray-200'; ?> mx-2 mb-4"></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Step content -->
            <div class="bg-white rounded-2xl shadow-lg w-full max-w-2xl p-8">
                <?php $this->render_step( $step, $steps ); ?>
            </div>
        </div>
        </body>
        </html>
        <?php
    }

    private function render_step( string $step, array $steps ): void {
        $current_idx = array_search( $step, array_column( $steps, 'key' ), true );
        $next_step   = $steps[ $current_idx + 1 ]['key'] ?? 'complete';

        switch ( $step ) {
            case 'welcome':
                ?>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">👋 <?php esc_html_e( 'Bienvenido a ERP WooCommerce PRO', 'erp-wc-pro' ); ?></h1>
                <p class="text-gray-500 mb-6"><?php esc_html_e( 'Configuremos el ERP para tu tienda en pocos pasos.', 'erp-wc-pro' ); ?></p>
                <p class="text-sm text-blue-700 bg-blue-50 rounded-lg px-4 py-3 mb-6">
                    <?php printf( esc_html__( 'Plan activo: %s', 'erp-wc-pro' ), '<strong>' . esc_html( strtoupper( $this->license->get_plan() ) ) . '</strong>' ); ?>
                </p>
                <a href="<?php echo esc_url( admin_url( 'index.php?page=erp-setup-wizard&step=' . $next_step ) ); ?>"
                   class="inline-block bg-blue-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-blue-700">
                    <?php esc_html_e( 'Comenzar configuración →', 'erp-wc-pro' ); ?>
                </a>
                <?php
                break;

            case 'afip':
                ?>
                <h2 class="text-xl font-bold text-gray-800 mb-4">🧾 <?php esc_html_e( 'Configurar AFIP', 'erp-wc-pro' ); ?></h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="erp_wizard_save">
                    <input type="hidden" name="erp_wizard_step" value="afip">
                    <input type="hidden" name="erp_wizard_next" value="<?php echo esc_attr( $next_step ); ?>">
                    <?php wp_nonce_field( 'erp_wizard_save' ); ?>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'CUIT', 'erp-wc-pro' ); ?></label>
                            <input type="text" name="afip_cuit" value="<?php echo esc_attr( get_option( 'erp_afip_cuit', '' ) ); ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" placeholder="20-12345678-9">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'Certificado (.crt)', 'erp-wc-pro' ); ?></label>
                            <input type="text" name="afip_cert" value="<?php echo esc_attr( get_option( 'erp_afip_cert_path', '' ) ); ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="/ruta/al/cert.crt">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'Clave privada (.key)', 'erp-wc-pro' ); ?></label>
                            <input type="text" name="afip_key" value="<?php echo esc_attr( get_option( 'erp_afip_key_path', '' ) ); ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="/ruta/al/private.key">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'Entorno', 'erp-wc-pro' ); ?></label>
                            <select name="afip_env" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                                <option value="testing" <?php selected( get_option( 'erp_afip_environment', 'testing' ), 'testing' ); ?>><?php esc_html_e( 'Testing (homologación)', 'erp-wc-pro' ); ?></option>
                                <option value="production" <?php selected( get_option( 'erp_afip_environment' ), 'production' ); ?>><?php esc_html_e( 'Producción', 'erp-wc-pro' ); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="flex gap-3 mt-6">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700"><?php esc_html_e( 'Guardar y continuar →', 'erp-wc-pro' ); ?></button>
                        <a href="<?php echo esc_url( admin_url( 'index.php?page=erp-setup-wizard&step=' . $next_step ) ); ?>" class="text-gray-500 px-4 py-2 hover:underline"><?php esc_html_e( 'Saltar', 'erp-wc-pro' ); ?></a>
                    </div>
                </form>
                <?php
                break;

            case 'correo':
                ?>
                <h2 class="text-xl font-bold text-gray-800 mb-4">📦 <?php esc_html_e( 'Configurar Correo Argentino', 'erp-wc-pro' ); ?></h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="erp_wizard_save">
                    <input type="hidden" name="erp_wizard_step" value="correo">
                    <input type="hidden" name="erp_wizard_next" value="<?php echo esc_attr( $next_step ); ?>">
                    <?php wp_nonce_field( 'erp_wizard_save' ); ?>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'Usuario', 'erp-wc-pro' ); ?></label>
                            <input type="text" name="correo_user" value="<?php echo esc_attr( get_option( 'erp_correo_user', '' ) ); ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'Contraseña', 'erp-wc-pro' ); ?></label>
                            <input type="password" name="correo_pass" value="<?php echo esc_attr( get_option( 'erp_correo_pass', '' ) ); ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?php esc_html_e( 'Client ID', 'erp-wc-pro' ); ?></label>
                            <input type="text" name="correo_client" value="<?php echo esc_attr( get_option( 'erp_correo_client_id', '' ) ); ?>"
                                class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div class="flex gap-3 mt-6">
                        <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700"><?php esc_html_e( 'Guardar y continuar →', 'erp-wc-pro' ); ?></button>
                        <a href="<?php echo esc_url( admin_url( 'index.php?page=erp-setup-wizard&step=' . $next_step ) ); ?>" class="text-gray-500 px-4 py-2 hover:underline"><?php esc_html_e( 'Saltar', 'erp-wc-pro' ); ?></a>
                    </div>
                </form>
                <?php
                break;

            case 'complete':
                ?>
                <div class="text-center py-8">
                    <div class="text-6xl mb-4">🎉</div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-2"><?php esc_html_e( '¡Configuración completada!', 'erp-wc-pro' ); ?></h2>
                    <p class="text-gray-500 mb-8"><?php esc_html_e( 'Tu ERP WooCommerce PRO está listo para usar.', 'erp-wc-pro' ); ?></p>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="erp_wizard_complete">
                        <?php wp_nonce_field( 'erp_wizard_complete' ); ?>
                        <button type="submit" class="bg-green-600 text-white px-8 py-3 rounded-lg font-medium hover:bg-green-700">
                            <?php esc_html_e( 'Ir al Dashboard del ERP →', 'erp-wc-pro' ); ?>
                        </button>
                    </form>
                </div>
                <?php
                break;
        }
    }

    /**
     * Build steps array dynamically based on license features.
     */
    private function get_steps(): array {
        $steps = [
            [ 'key' => 'welcome', 'label' => __( 'Bienvenida', 'erp-wc-pro' ) ],
        ];

        if ( $this->license->has( 'afip' ) ) {
            $steps[] = [ 'key' => 'afip', 'label' => __( 'AFIP', 'erp-wc-pro' ) ];
        }

        if ( $this->license->has( 'correo_argentino' ) ) {
            $steps[] = [ 'key' => 'correo', 'label' => __( 'Correo', 'erp-wc-pro' ) ];
        }

        $steps[] = [ 'key' => 'complete', 'label' => __( 'Listo', 'erp-wc-pro' ) ];

        return $steps;
    }
}

# ERP WooCommerce PRO SaaS

Plugin ERP completo para WooCommerce con **licencia SaaS obligatoria**, validación remota anti-nulled, y módulos premium opcionales.

---

## Estructura

```
erp-woocommerce-pro/
├── erp-woocommerce-pro.php          # Entry point, autoloader, hooks
├── uninstall.php                    # Limpieza al desinstalar
├── checksums.json                   # Generado con bin/generate-checksums.php
├── bin/
│   └── generate-checksums.php       # Script de integridad
├── assets/
│   ├── css/erp-admin.css            # Material Design + Tailwind tokens
│   └── js/erp-admin.js              # UI, AJAX, modales, notificaciones
├── includes/
│   ├── Core.php                     # Bootstrap principal
│   ├── License/
│   │   ├── LicenseManager.php       # Validación remota HMAC + anti-bypass
│   │   └── LicensePage.php          # UI activación de licencia
│   ├── Security/
│   │   ├── Guard.php                # Nonce + capability + license check
│   │   └── IntegrityChecker.php     # Verificación de archivos SHA256
│   ├── Modules/
│   │   ├── AbstractModule.php
│   │   ├── ModuleLoader.php         # Carga módulos según features de licencia
│   │   ├── Dashboard/
│   │   ├── Orders/
│   │   ├── Products/
│   │   ├── Inventory/
│   │   ├── AFIP/                    # Facturación AFIP CAE
│   │   ├── CorreoArgentino/         # Envíos + tracking
│   │   └── Finance/                 # Reportes financieros
│   ├── Admin/
│   │   ├── AdminMenu.php            # Menús dinámicos por licencia
│   │   ├── Assets.php               # CSS/JS registration
│   │   └── SetupWizard.php          # Wizard dinámico por plan
│   └── DB/
│       └── Installer.php            # Tablas: licenses, orders, products, inventory, invoices, shipments
└── templates/
    ├── partials/sidebar.php
    ├── dashboard.php
    ├── orders.php
    ├── inventory.php
    ├── afip.php
    ├── correo.php
    └── finance.php
```

---

## Setup inicial

### 1. Configurar el servidor de licencias

Editá `includes/License/LicenseManager.php`:

```php
private const API_ENDPOINT = 'https://TU-SERVIDOR.com/api/licencia';
private const HMAC_SECRET  = 'TU_SECRETO_HMAC_256_BITS';
```

### 2. Formato de respuesta esperada del servidor

```json
{
  "status": "active",
  "plan": "full",
  "expires_at": "2026-12-31",
  "domain": "tutienda.com",
  "server_timestamp": 1712345678,
  "features": ["dashboard", "orders", "products", "inventory", "afip", "correo_argentino", "finance"],
  "signature": "HMAC-SHA256 del resto del JSON con tu secreto",
  "checksum": "SHA256 del JSON + secreto"
}
```

La `signature` se calcula así en tu servidor:
```php
ksort($response); // sin 'signature' en el array
$signature = hash_hmac('sha256', json_encode($response), HMAC_SECRET);
```

### 3. Generar checksums de integridad

Después de finalizar el código del plugin, ejecutar:
```bash
php bin/generate-checksums.php
```
Esto genera `checksums.json`. Hacerlo **antes de distribuir**.

### 4. Instalar en WordPress

- Subir carpeta a `wp-content/plugins/`
- Activar desde Panel → Plugins
- El wizard de setup se abre automáticamente
- Ir a **ERP PRO → Licencia** e ingresar clave

---

## Seguridad implementada

| Mecanismo | Descripción |
|-----------|-------------|
| **Validación remota obligatoria** | Sin respuesta del servidor → bloqueo total |
| **HMAC SHA256** | Cada respuesta del servidor se verifica criptográficamente |
| **Verificación de dominio** | La licencia solo funciona en el dominio autorizado |
| **Anti-replay** | Timestamp en respuesta validado (±5 min) |
| **Integridad de archivos** | SHA256 de cada archivo PHP/JS/CSS al cargar |
| **No fallback permisivo** | Si la API falla, el plugin se bloquea (nunca permite offline) |
| **Cache con hash** | El cache local incluye HMAC del license_key + site_url |
| **Re-validación continua** | Cada 12hs + en cada acción crítica |
| **Nonce WordPress** | Todas las acciones AJAX verifican nonce |
| **Capability checks** | `current_user_can()` en cada endpoint |
| **SQL preparado** | `$wpdb->prepare()` en todas las consultas |
| **Sanitización** | Todos los inputs pasan por `sanitize_*` |

---

## Módulos por plan (ejemplo)

| Módulo        | Plan Básico | Plan Pro | Plan Full |
|---------------|:-----------:|:--------:|:---------:|
| Dashboard     | ✓           | ✓        | ✓         |
| Pedidos       | ✓           | ✓        | ✓         |
| Productos     | ✗           | ✓        | ✓         |
| Inventario    | ✗           | ✓        | ✓         |
| AFIP          | ✗           | ✗        | ✓         |
| Correo Arg.   | ✗           | ✗        | ✓         |
| Finanzas      | ✗           | ✓        | ✓         |

Los módulos no incluidos muestran badge **"⭐ Disponible en plan superior"**.

---

## Integrar AFIP

En `includes/Modules/AFIP/AFIPModule.php`, método `request_cae()`:

```php
// Instalar: composer require afip-php/afip-php
$afip = new Afip([
    'CUIT'        => get_option('erp_afip_cuit'),
    'cert'        => get_option('erp_afip_cert_path'),
    'privateKey'  => get_option('erp_afip_key_path'),
    'production'  => get_option('erp_afip_environment') === 'production',
]);
$response = $afip->ElectronicBilling->CreateVoucher([...]);
```

## Integrar Correo Argentino

En `includes/Modules/CorreoArgentino/CorreoArgentinoModule.php`, método `create_shipment()`:

```php
// 1. Obtener token OAuth
// 2. POST al endpoint de creación de envío
// 3. Guardar tracking_code en la tabla erp_shipments
```

---

## Requisitos

- PHP 8.0+
- WordPress 6.0+
- WooCommerce 8.0+
- SSL activo (validación remota requiere HTTPS)

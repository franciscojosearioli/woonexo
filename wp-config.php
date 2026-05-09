<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'woonexo' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         '_NdMh&WN}0 %fTS74_5zFnf.}aG[1mqg+p:N<MoWVe0EC}:AKJ:+=)^kQpdss{1p' );
define( 'SECURE_AUTH_KEY',  'GE?cP-L.,=s!*/_vepq:He#wAoVW~il@g`~z]Hs%]v@HGE}SGTPFAv|VsaqB1#0Z' );
define( 'LOGGED_IN_KEY',    '*?d*i61/]?nDi Bh4]Pl~/hH`B<>vCumg_<4c5U:!RP.!=v:x?6m7Qj`h<Rt6~!z' );
define( 'NONCE_KEY',        '6*m}PW]l>qJ$B:UVFu20Oui8oPT>| a#U=pBeDwsbao;NG>!_ shO0X>`J@2h7x]' );
define( 'AUTH_SALT',        '}%J.d=9ud0<k$M4%5yJCn m$BY%$4WVh*QRj0M`SJVF5_2jxnt]x5n),3e0{C,f#' );
define( 'SECURE_AUTH_SALT', 'WloZ,CM0!0@Xr#FtTC9U?apt41879_bQuoeR{aQj,yooGf5c$}U*;-Du{O`mne+b' );
define( 'LOGGED_IN_SALT',   '2NTYAO5QtbZ !ARn6YawI$J/jce{dCt,y*^$3R3gEw4xn^J/`X4Xuty*W-_USG9X' );
define( 'NONCE_SALT',       'm/^UCBEaU>Lrc-mxj;8k(qREp~^Hl-Pyjx$W{R&q5A5 If8$*?_3f8T4?gb|cz1|' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', true );


/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';

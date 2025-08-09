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
define( 'DB_NAME', 'wordpress' );

/** Database username */
define( 'DB_USER', 'wpuser' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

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
define( 'AUTH_KEY',         'oUa3P0fz^vmIr=<dOi$Ho&;jBX5&T&.`yw 6T71jF&Q+67}v-cD^d*.lY&x-l><I' );
define( 'SECURE_AUTH_KEY',  'l>[GsRCVWtUJ.h)YyDOD?kJUJ7sod,Z/AG5XcW3+.JLsR4=]hc{A0TUeG8+cb$GW' );
define( 'LOGGED_IN_KEY',    ',STOyR0;zKkRaJ-Y?*W^f9Q/pbA_Xe6o vX!uK:w]kJ@k4M-3(lgx&&.rL~WX/nz' );
define( 'NONCE_KEY',        'o[ZZ??AEQej6#gN!@_E8[#M89PF*P,_,Hmf|#Pt9+e!Tgz51S*e,x[>{B/,hm$W^' );
define( 'AUTH_SALT',        'zC_;5~>Oy;2%5Iy{;l?eqpdLl)&NI]5nvof:Vqt3qyq8twwYS?kpPHBSj(G1!reU' );
define( 'SECURE_AUTH_SALT', 'SwTH6J3z7L*8PG+BecdX:%Bk]oJ[4 zh$_N]UTs;GmFGWGMK>VKaKUr-k l#O6%z' );
define( 'LOGGED_IN_SALT',   'Q}&<GL_LxRCAq?Hnep)c=Pu(O2^Ur+}-dTC,d8O+02fo;TBS#h!AwN;zbqW$sHX|' );
define( 'NONCE_SALT',       'K$/f(GhT5VXn]ZZ^0YdQo95ncAGlrV^6]o,>22HU2#72SI4Y>,jH(kd.;!:&N> T' );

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
define( 'WP_DEBUG', false );

/* Add any custom values between this line and the "stop editing" line. */



/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';

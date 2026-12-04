<?php
/**
 * Plugin Name:       AQUA MECH RO Plant Manager
 * Description:       Sales billing (POS), stock, customers & udhaar, RO plant installations, purchases, expenses, reports and backup for an RO plant shop.
 * Version:           1.1.0
 * Author:            AQUA MECH
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Text Domain:       amro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AMRO_VERSION', '1.1.0' );
define( 'AMRO_FILE', __FILE__ );
define( 'AMRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMRO_URL', plugin_dir_url( __FILE__ ) );

require_once AMRO_DIR . 'includes/class-amro-install.php';
require_once AMRO_DIR . 'includes/functions.php';
require_once AMRO_DIR . 'includes/reports.php';
require_once AMRO_DIR . 'includes/public.php';
require_once AMRO_DIR . 'includes/class-amro-admin.php';
require_once AMRO_DIR . 'includes/class-amro-actions.php';

register_activation_hook( __FILE__, array( 'AMRO_Install', 'activate' ) );
add_action( 'plugins_loaded', array( 'AMRO_Install', 'maybe_upgrade' ) );

if ( is_admin() ) {
	new AMRO_Admin();
	new AMRO_Actions();
}

/**
 * Send shop staff straight to their screen after login.
 */
add_filter(
	'login_redirect',
	function ( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User ) {
			if ( in_array( 'amro_cashier', (array) $user->roles, true ) ) {
				return admin_url( 'admin.php?page=amro-pos' );
			}
			if ( in_array( 'amro_technician', (array) $user->roles, true ) ) {
				return admin_url( 'admin.php?page=amro-installations' );
			}
		}
		return $redirect_to;
	},
	10,
	3
);

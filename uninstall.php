<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Shop data (sales, customers, stock…) is kept on purpose so nothing is lost by accident.
 * Only the custom user roles and capabilities are removed.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

remove_role( 'amro_manager' );
remove_role( 'amro_cashier' );
remove_role( 'amro_technician' );

$admin = get_role( 'administrator' );
if ( $admin ) {
	foreach ( array( 'amro_installations', 'amro_pos', 'amro_products', 'amro_customers', 'amro_purchases', 'amro_expenses', 'amro_reports', 'amro_settings' ) as $cap ) {
		$admin->remove_cap( $cap );
	}
}

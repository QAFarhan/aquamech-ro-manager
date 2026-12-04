<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMRO_Admin {

	private $pages = array(
		'amro'               => array( 'Dashboard', 'amro_installations', 'dashboard' ),
		'amro-pos'           => array( 'POS / Sales Billing', 'amro_pos', 'pos' ),
		'amro-sales'         => array( 'Sales History', 'amro_pos', 'sales' ),
		'amro-products'      => array( 'Products & Stock', 'amro_products', 'products' ),
		'amro-customers'     => array( 'Customers', 'amro_customers', 'customers' ),
		'amro-installations' => array( 'RO Installations', 'amro_installations', 'installations' ),
		'amro-purchases'     => array( 'Purchases & Suppliers', 'amro_purchases', 'purchases' ),
		'amro-expenses'      => array( 'Expenses', 'amro_expenses', 'expenses' ),
		'amro-enquiries'     => array( 'Website Enquiries', 'amro_customers', 'enquiries' ),
		'amro-reports'       => array( 'Reports', 'amro_reports', 'reports' ),
		'amro-settings'      => array( 'Backup & Settings', 'amro_settings', 'settings' ),
	);

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	public function menu() {
		$name = amro_settings()['shop_name'];
		add_menu_page( $name, $name ? $name : 'RO Manager', 'amro_installations', 'amro', array( $this, 'render' ), 'dashicons-filter', 3 );
		$new = function_exists( 'amro_new_enquiries_count' ) ? amro_new_enquiries_count() : 0;
		foreach ( $this->pages as $slug => $p ) {
			$label = $p[0];
			if ( 'amro-enquiries' === $slug && $new ) {
				$label .= ' <span class="awaiting-mod">' . (int) $new . '</span>';
			}
			add_submenu_page( 'amro', $p[0] . ' – ' . $name, $label, $p[1], $slug, array( $this, 'render' ) );
		}
	}

	private function current_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
		return isset( $this->pages[ $page ] ) ? $page : '';
	}

	public function body_class( $classes ) {
		return $this->current_page() ? $classes . ' amro-screen ' : $classes;
	}

	public function render() {
		$page = $this->current_page();
		if ( ! $page ) {
			return;
		}
		amro_require( $this->pages[ $page ][1] );
		echo '<div class="wrap amro"><hr class="wp-header-end" style="display:none">';
		amro_render_flash();
		include AMRO_DIR . 'admin/views/' . $this->pages[ $page ][2] . '.php';
		echo '</div>';
	}

	public function assets() {
		$page = $this->current_page();
		if ( ! $page ) {
			return;
		}
		wp_enqueue_style( 'amro-admin', AMRO_URL . 'assets/admin.css', array(), AMRO_VERSION );
		wp_enqueue_script( 'amro-admin', AMRO_URL . 'assets/admin.js', array( 'jquery' ), AMRO_VERSION, true );
		wp_localize_script(
			'amro-admin',
			'AMRO',
			array(
				'currency' => amro_settings()['currency'],
			)
		);
		if ( 'amro-settings' === $page ) {
			wp_enqueue_media();
		}
	}
}

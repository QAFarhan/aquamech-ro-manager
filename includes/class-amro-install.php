<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AMRO_Install {

	const DB_VERSION = '1.1';

	public static function activate() {
		self::create_tables();
		self::roles();
		if ( false === get_option( 'amro_settings' ) ) {
			add_option( 'amro_settings', array() );
		}
		if ( false === get_option( 'amro_invoice_seq' ) ) {
			add_option( 'amro_invoice_seq', 1000, '', false );
		}
		update_option( 'amro_db_version', self::DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'amro_db_version' ) !== self::DB_VERSION ) {
			self::activate();
		}
	}

	/** Every table the plugin owns (without prefix). Order matters for backup/restore. */
	public static function table_names() {
		return array( 'products', 'customers', 'sales', 'sale_items', 'customer_payments', 'installations', 'service_logs', 'suppliers', 'purchases', 'purchase_items', 'supplier_payments', 'expenses', 'enquiries' );
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$p = $wpdb->prefix . 'amro_';

		$sql = array();

		$sql[] = "CREATE TABLE {$p}products (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(50) NOT NULL DEFAULT '',
  name varchar(191) NOT NULL DEFAULT '',
  category varchar(100) NOT NULL DEFAULT '',
  purchase_price decimal(12,2) NOT NULL DEFAULT 0,
  sale_price decimal(12,2) NOT NULL DEFAULT 0,
  stock int(11) NOT NULL DEFAULT 0,
  min_stock int(11) NOT NULL DEFAULT 0,
  is_service tinyint(1) NOT NULL DEFAULT 0,
  web_type varchar(20) NOT NULL DEFAULT '',
  description text,
  specs text,
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY category (category)
) $c;";

		$sql[] = "CREATE TABLE {$p}customers (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(191) NOT NULL DEFAULT '',
  phone varchar(50) NOT NULL DEFAULT '',
  address varchar(255) NOT NULL DEFAULT '',
  opening_balance decimal(12,2) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY phone (phone)
) $c;";

		$sql[] = "CREATE TABLE {$p}sales (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  invoice_no varchar(50) NOT NULL DEFAULT '',
  customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
  sale_date datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  subtotal decimal(12,2) NOT NULL DEFAULT 0,
  discount decimal(12,2) NOT NULL DEFAULT 0,
  total decimal(12,2) NOT NULL DEFAULT 0,
  paid decimal(12,2) NOT NULL DEFAULT 0,
  cost_total decimal(12,2) NOT NULL DEFAULT 0,
  payment_type varchar(20) NOT NULL DEFAULT 'cash',
  note varchar(255) NOT NULL DEFAULT '',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY customer_id (customer_id),
  KEY sale_date (sale_date)
) $c;";

		$sql[] = "CREATE TABLE {$p}sale_items (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  sale_id bigint(20) unsigned NOT NULL DEFAULT 0,
  product_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(191) NOT NULL DEFAULT '',
  qty int(11) NOT NULL DEFAULT 0,
  price decimal(12,2) NOT NULL DEFAULT 0,
  cost decimal(12,2) NOT NULL DEFAULT 0,
  line_total decimal(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY sale_id (sale_id),
  KEY product_id (product_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}customer_payments (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
  sale_id bigint(20) unsigned NOT NULL DEFAULT 0,
  amount decimal(12,2) NOT NULL DEFAULT 0,
  pay_date date NOT NULL DEFAULT '1970-01-01',
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY customer_id (customer_id),
  KEY sale_id (sale_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}installations (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
  product_id bigint(20) unsigned NOT NULL DEFAULT 0,
  model varchar(191) NOT NULL DEFAULT '',
  address varchar(255) NOT NULL DEFAULT '',
  install_date date NOT NULL DEFAULT '1970-01-01',
  warranty_months int(11) NOT NULL DEFAULT 12,
  service_months int(11) NOT NULL DEFAULT 3,
  next_service date DEFAULT NULL,
  charges decimal(12,2) NOT NULL DEFAULT 0,
  technician varchar(100) NOT NULL DEFAULT '',
  notes text,
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY customer_id (customer_id),
  KEY next_service (next_service)
) $c;";

		$sql[] = "CREATE TABLE {$p}service_logs (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  installation_id bigint(20) unsigned NOT NULL DEFAULT 0,
  service_date date NOT NULL DEFAULT '1970-01-01',
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY installation_id (installation_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}suppliers (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(191) NOT NULL DEFAULT '',
  phone varchar(50) NOT NULL DEFAULT '',
  city varchar(100) NOT NULL DEFAULT '',
  opening_balance decimal(12,2) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id)
) $c;";

		$sql[] = "CREATE TABLE {$p}purchases (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  supplier_id bigint(20) unsigned NOT NULL DEFAULT 0,
  bill_no varchar(50) NOT NULL DEFAULT '',
  purchase_date date NOT NULL DEFAULT '1970-01-01',
  total decimal(12,2) NOT NULL DEFAULT 0,
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY supplier_id (supplier_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}purchase_items (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  purchase_id bigint(20) unsigned NOT NULL DEFAULT 0,
  product_id bigint(20) unsigned NOT NULL DEFAULT 0,
  qty int(11) NOT NULL DEFAULT 0,
  price decimal(12,2) NOT NULL DEFAULT 0,
  line_total decimal(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY purchase_id (purchase_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}supplier_payments (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  supplier_id bigint(20) unsigned NOT NULL DEFAULT 0,
  purchase_id bigint(20) unsigned NOT NULL DEFAULT 0,
  amount decimal(12,2) NOT NULL DEFAULT 0,
  pay_date date NOT NULL DEFAULT '1970-01-01',
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY supplier_id (supplier_id)
) $c;";

		$sql[] = "CREATE TABLE {$p}expenses (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category varchar(100) NOT NULL DEFAULT '',
  amount decimal(12,2) NOT NULL DEFAULT 0,
  expense_date date NOT NULL DEFAULT '1970-01-01',
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY expense_date (expense_date)
) $c;";

		$sql[] = "CREATE TABLE {$p}enquiries (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  type varchar(20) NOT NULL DEFAULT 'contact',
  name varchar(191) NOT NULL DEFAULT '',
  phone varchar(50) NOT NULL DEFAULT '',
  address varchar(255) NOT NULL DEFAULT '',
  item varchar(191) NOT NULL DEFAULT '',
  pref_date date DEFAULT NULL,
  pref_time varchar(50) NOT NULL DEFAULT '',
  message text,
  status varchar(20) NOT NULL DEFAULT 'new',
  created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
  PRIMARY KEY  (id),
  KEY status (status)
) $c;";

		foreach ( $sql as $q ) {
			dbDelta( $q );
		}

		// Older installs: guess how each product shows on the website from its category.
		$t = $p . 'products';
		$wpdb->query( "UPDATE $t SET web_type = 'service' WHERE web_type = '' AND is_service = 1" ); // phpcs:ignore
		$wpdb->query( "UPDATE $t SET web_type = IF(name LIKE '%commercial%', 'commercial', 'domestic') WHERE web_type = '' AND category LIKE '%plant%'" ); // phpcs:ignore
		$wpdb->query( "UPDATE $t SET web_type = 'filter' WHERE web_type = '' AND category LIKE '%filter%'" ); // phpcs:ignore
		$wpdb->query( "UPDATE $t SET web_type = 'part' WHERE web_type = '' AND category LIKE '%part%'" ); // phpcs:ignore
	}

	public static function caps() {
		return array( 'amro_installations', 'amro_pos', 'amro_products', 'amro_customers', 'amro_purchases', 'amro_expenses', 'amro_reports', 'amro_settings' );
	}

	public static function roles() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::caps() as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		$manager = array( 'read' => true );
		foreach ( self::caps() as $cap ) {
			$manager[ $cap ] = true;
		}

		remove_role( 'amro_manager' );
		remove_role( 'amro_cashier' );
		remove_role( 'amro_technician' );

		add_role( 'amro_manager', 'RO Shop Manager', $manager );
		add_role(
			'amro_cashier',
			'RO Shop Cashier',
			array(
				'read'               => true,
				'amro_installations' => true,
				'amro_pos'           => true,
				'amro_customers'     => true,
			)
		);
		add_role(
			'amro_technician',
			'RO Technician',
			array(
				'read'               => true,
				'amro_installations' => true,
			)
		);
	}
}

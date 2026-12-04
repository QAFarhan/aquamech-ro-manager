<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Full table name. */
function amro_t( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'amro_' . $name;
}

function amro_settings() {
	$defaults = array(
		'shop_name'          => 'AQUA MECH',
		'tagline'            => 'RO Plants · Filters · Service',
		'phone'              => '',
		'address'            => '',
		'logo'               => '',
		'currency'           => 'Rs',
		'invoice_prefix'     => 'INV-',
		'paper'              => '80mm',
		'footer'             => 'Thank you for your business!',
		'product_categories' => "RO Plants\nFilters\nSpare Parts\nServices",
		'expense_categories' => "Shop Rent\nElectricity Bill\nTransport\nStaff Salary\nOther",
		'reminder_days'      => 7,
		'whatsapp'           => '',
		'email'              => '',
		'hours'              => '',
		'areas'              => '',
		'map_url'            => '',
		'warranty_years'     => '1',
		'install_home'       => '',
		'install_reinstall'  => '',
		'service_single'     => '',
		'service_yearly'     => '',
		'about_story'        => '',
	);
	$saved = get_option( 'amro_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/** Split a textarea into clean, non-empty lines. */
function amro_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ), 'strlen' ) );
}

/** Pakistani number grouping: 1,23,45,678 (decimals only when needed). */
function amro_num( $n ) {
	$n   = round( (float) $n, 2 );
	$neg = $n < 0;
	list( $int, $dec ) = explode( '.', number_format( abs( $n ), 2, '.', '' ) );
	$last3 = substr( $int, -3 );
	$rest  = substr( $int, 0, -3 );
	$out   = ( '' !== $rest && false !== $rest ) ? preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', $rest ) . ',' . $last3 : $last3;
	if ( '00' !== $dec ) {
		$out .= '.' . $dec;
	}
	return ( $neg ? '-' : '' ) . $out;
}

function amro_money( $n ) {
	$s = amro_settings();
	return $s['currency'] . ' ' . amro_num( $n );
}

function amro_date( $d, $format = 'j M Y' ) {
	if ( empty( $d ) || 0 === strpos( (string) $d, '1970' ) ) {
		return '—';
	}
	$ts = strtotime( $d );
	return $ts ? date_i18n( $format, $ts ) : '—';
}

function amro_today() {
	return current_time( 'Y-m-d' );
}

function amro_add_months( $date, $months ) {
	$d = date_create( $date );
	if ( ! $d ) {
		return null;
	}
	$d->modify( '+' . (int) $months . ' months' );
	return $d->format( 'Y-m-d' );
}

function amro_url( $page, $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
}

/** Link to an admin-post action, with nonce. Returns a raw URL (escape on output). */
function amro_action_url( $action, $args = array() ) {
	$args = array_merge( array( 'action' => $action ), $args );
	$args['_wpnonce'] = wp_create_nonce( $action );
	return add_query_arg( $args, admin_url( 'admin-post.php' ) );
}

function amro_form_open( $action, $extra = '' ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" ' . $extra . '>'; // phpcs:ignore
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	wp_nonce_field( $action );
}

/* ---------- Request helpers ---------- */

function amro_in( $key, $default = '' ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	return isset( $_REQUEST[ $key ] ) ? wp_unslash( $_REQUEST[ $key ] ) : $default;
}
function amro_in_text( $key, $default = '' ) {
	$v = amro_in( $key, $default );
	return is_string( $v ) ? sanitize_text_field( $v ) : $default;
}
function amro_in_textarea( $key ) {
	$v = amro_in( $key, '' );
	return is_string( $v ) ? sanitize_textarea_field( $v ) : '';
}
function amro_in_int( $key, $default = 0 ) {
	$v = amro_in( $key, $default );
	return is_scalar( $v ) ? (int) $v : $default;
}
function amro_in_money( $key, $default = 0 ) {
	$v = amro_in( $key, $default );
	if ( ! is_scalar( $v ) ) {
		return (float) $default;
	}
	$v = str_replace( array( ',', ' ' ), '', (string) $v );
	return is_numeric( $v ) ? round( (float) $v, 2 ) : (float) $default;
}
function amro_valid_date( $v, $default = null ) {
	$v = is_string( $v ) ? trim( $v ) : '';
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) {
		list( $y, $m, $d ) = array_map( 'intval', explode( '-', $v ) );
		if ( checkdate( $m, $d, $y ) ) {
			return $v;
		}
	}
	return null === $default ? amro_today() : $default;
}
function amro_in_date( $key, $default = null ) {
	return amro_valid_date( amro_in( $key, '' ), $default );
}

/* ---------- Flash messages ---------- */

function amro_flash( $message, $type = 'success' ) {
	set_transient( 'amro_flash_' . get_current_user_id(), array( 'm' => $message, 't' => $type ), 120 );
}

function amro_render_flash() {
	$key = 'amro_flash_' . get_current_user_id();
	$f   = get_transient( $key );
	if ( $f ) {
		delete_transient( $key );
		$cls = 'error' === $f['t'] ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $cls ) . ' is-dismissible amro-notice"><p>' . wp_kses_post( $f['m'] ) . '</p></div>';
	}
}

function amro_redirect( $page, $args = array() ) {
	wp_safe_redirect( amro_url( $page, $args ) );
	exit;
}

/** Redirect back to the referring screen, or a fallback page. */
function amro_back( $fallback = 'amro' ) {
	$ref = wp_get_referer();
	wp_safe_redirect( $ref ? $ref : amro_url( $fallback ) );
	exit;
}

function amro_require( $cap ) {
	if ( ! current_user_can( $cap ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'amro' ), 403 );
	}
}

/* ---------- Business helpers ---------- */

function amro_next_invoice_no() {
	global $wpdb;
	// Atomic increment so two counters never get the same number.
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s", 'amro_invoice_seq' ) );
	wp_cache_delete( 'amro_invoice_seq', 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'amro_invoice_seq' ) );
	if ( $n <= 0 ) {
		$n = 1001;
		update_option( 'amro_invoice_seq', $n, false );
	}
	return amro_settings()['invoice_prefix'] . $n;
}

/** SQL expression giving a customer's balance; alias c = customers. */
function amro_customer_balance_sql() {
	$s = amro_t( 'sales' );
	$p = amro_t( 'customer_payments' );
	return "(c.opening_balance + COALESCE((SELECT SUM(total) FROM $s WHERE customer_id = c.id),0) - COALESCE((SELECT SUM(amount) FROM $p WHERE customer_id = c.id),0))";
}

function amro_customer_balance( $id ) {
	global $wpdb;
	$c   = amro_t( 'customers' );
	$sql = 'SELECT ' . amro_customer_balance_sql() . " FROM $c c WHERE c.id = %d";
	return (float) $wpdb->get_var( $wpdb->prepare( $sql, $id ) ); // phpcs:ignore
}

/** SQL expression giving what we owe a supplier; alias s = suppliers. */
function amro_supplier_balance_sql() {
	$pu = amro_t( 'purchases' );
	$sp = amro_t( 'supplier_payments' );
	return "(s.opening_balance + COALESCE((SELECT SUM(total) FROM $pu WHERE supplier_id = s.id),0) - COALESCE((SELECT SUM(amount) FROM $sp WHERE supplier_id = s.id),0))";
}

function amro_get_customers() {
	global $wpdb;
	$c = amro_t( 'customers' );
	return $wpdb->get_results( "SELECT c.*, " . amro_customer_balance_sql() . " AS balance FROM $c c ORDER BY c.name ASC" ); // phpcs:ignore
}

function amro_get_products( $only_stock_items = false ) {
	global $wpdb;
	$t     = amro_t( 'products' );
	$where = $only_stock_items ? 'WHERE is_service = 0' : '';
	return $wpdb->get_results( "SELECT * FROM $t $where ORDER BY category ASC, name ASC" ); // phpcs:ignore
}

/** Warranty status for an installation row. */
function amro_warranty_status( $install_date, $months ) {
	$end   = amro_add_months( $install_date, $months );
	$today = amro_today();
	if ( ! $end || $end < $today ) {
		return array( 'expired', 'Expired', $end );
	}
	if ( $end <= amro_add_months( $today, 1 ) ) {
		return array( 'soon', 'Expiring', $end );
	}
	return array( 'active', 'Active', $end );
}

/* ---------- Small UI helpers ---------- */

function amro_badge( $text, $kind = 'grey' ) {
	return '<span class="amro-badge amro-badge-' . esc_attr( $kind ) . '">' . esc_html( $text ) . '</span>';
}

function amro_options( $items, $selected = '' ) {
	$out = '';
	foreach ( $items as $value => $label ) {
		$out .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $selected, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return $out;
}

function amro_page_head( $title, $actions = '', $sub = '' ) {
	echo '<div class="amro-head"><div><h1>' . esc_html( $title ) . '</h1>';
	if ( $sub ) {
		echo '<p class="amro-sub">' . esc_html( $sub ) . '</p>';
	}
	echo '</div>';
	if ( $actions ) {
		echo '<div class="amro-actions amro-noprint">' . $actions . '</div>'; // phpcs:ignore -- built from escaped parts.
	}
	echo '</div>';
}

function amro_btn( $label, $url, $kind = 'primary', $attrs = '' ) {
	return '<a class="amro-btn amro-btn-' . esc_attr( $kind ) . '" href="' . esc_url( $url ) . '" ' . $attrs . '>' . esc_html( $label ) . '</a>';
}

/** How a product appears on the website. */
function amro_web_types() {
	return array(
		''           => 'Hidden from website',
		'domestic'   => 'RO plant – domestic (home)',
		'commercial' => 'RO plant – commercial',
		'filter'     => 'Filter',
		'part'       => 'Spare part',
		'service'    => 'Service (not listed)',
	);
}

function amro_enquiry_types() {
	return array(
		'booking'  => 'Installation booking',
		'service'  => 'Service request',
		'callback' => 'Call back / site visit',
		'contact'  => 'Contact message',
		'product'  => 'Product enquiry',
	);
}

function amro_new_enquiries_count() {
	global $wpdb;
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . amro_t( 'enquiries' ) . " WHERE status = 'new'" ); // phpcs:ignore
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every form post and action link goes through admin-post.php and lands here.
 */
class AMRO_Actions {

	public function __construct() {
		$actions = array(
			'save_product', 'delete_product',
			'save_customer', 'delete_customer', 'receive_payment', 'delete_payment',
			'save_sale', 'delete_sale', 'invoice',
			'save_installation', 'mark_serviced', 'delete_installation',
			'save_supplier', 'save_purchase', 'delete_purchase', 'pay_supplier',
			'save_expense', 'delete_expense',
			'save_settings', 'backup_download', 'backup_restore',
			'export_report', 'enquiry_status', 'delete_enquiry',
		);
		foreach ( $actions as $a ) {
			add_action( 'admin_post_amro_' . $a, array( $this, $a ) );
		}
	}

	private function verify( $action, $cap ) {
		amro_require( $cap );
		check_admin_referer( 'amro_' . $action );
	}

	private function fail( $msg, $page = null, $args = array() ) {
		amro_flash( $msg, 'error' );
		if ( $page ) {
			amro_redirect( $page, $args );
		}
		amro_back();
	}

	/* ===================== Products ===================== */

	public function save_product() {
		global $wpdb;
		$this->verify( 'save_product', 'amro_products' );
		$id   = amro_in_int( 'id' );
		$data = array(
			'code'           => amro_in_text( 'code' ),
			'name'           => amro_in_text( 'name' ),
			'category'       => amro_in_text( 'category' ),
			'purchase_price' => max( 0, amro_in_money( 'purchase_price' ) ),
			'sale_price'     => max( 0, amro_in_money( 'sale_price' ) ),
			'stock'          => amro_in_int( 'stock' ),
			'min_stock'      => max( 0, amro_in_int( 'min_stock' ) ),
			'is_service'     => amro_in_int( 'is_service' ) ? 1 : 0,
			'web_type'       => array_key_exists( amro_in_text( 'web_type' ), amro_web_types() ) ? amro_in_text( 'web_type' ) : '',
			'description'    => amro_in_textarea( 'description' ),
			'specs'          => amro_in_textarea( 'specs' ),
		);
		if ( '' === $data['name'] ) {
			$this->fail( 'Product name is required.' );
		}
		if ( $data['is_service'] ) {
			$data['stock'] = 0;
		}
		if ( $id ) {
			$wpdb->update( amro_t( 'products' ), $data, array( 'id' => $id ) );
			amro_flash( 'Product updated.' );
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$wpdb->insert( amro_t( 'products' ), $data );
			amro_flash( 'Product added.' );
		}
		amro_redirect( 'amro-products' );
	}

	public function delete_product() {
		global $wpdb;
		$this->verify( 'delete_product', 'amro_products' );
		$wpdb->delete( amro_t( 'products' ), array( 'id' => amro_in_int( 'id' ) ) );
		amro_flash( 'Product deleted. Old invoices keep the product name.' );
		amro_redirect( 'amro-products' );
	}

	/* ===================== Customers ===================== */

	public function save_customer() {
		global $wpdb;
		$this->verify( 'save_customer', 'amro_customers' );
		$id   = amro_in_int( 'id' );
		$data = array(
			'name'    => amro_in_text( 'name' ),
			'phone'   => amro_in_text( 'phone' ),
			'address' => amro_in_text( 'address' ),
		);
		if ( current_user_can( 'amro_settings' ) || ! $id ) {
			$data['opening_balance'] = amro_in_money( 'opening_balance' );
		}
		if ( '' === $data['name'] ) {
			$this->fail( 'Customer name is required.' );
		}
		if ( $id ) {
			$wpdb->update( amro_t( 'customers' ), $data, array( 'id' => $id ) );
			amro_flash( 'Customer updated.' );
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$wpdb->insert( amro_t( 'customers' ), $data );
			$id = (int) $wpdb->insert_id;
			amro_flash( 'Customer added.' );
		}
		amro_redirect( 'amro-customers', array( 'view' => $id ) );
	}

	public function delete_customer() {
		global $wpdb;
		$this->verify( 'delete_customer', 'amro_settings' );
		$id   = amro_in_int( 'id' );
		$used = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . amro_t( 'sales' ) . ' WHERE customer_id = %d', $id ) );
		if ( $used ) {
			$this->fail( 'This customer has invoices, so they cannot be deleted.', 'amro-customers', array( 'view' => $id ) );
		}
		$wpdb->delete( amro_t( 'customer_payments' ), array( 'customer_id' => $id ) );
		$wpdb->delete( amro_t( 'customers' ), array( 'id' => $id ) );
		amro_flash( 'Customer deleted.' );
		amro_redirect( 'amro-customers' );
	}

	public function receive_payment() {
		global $wpdb;
		$this->verify( 'receive_payment', 'amro_customers' );
		$cid    = amro_in_int( 'customer_id' );
		$amount = amro_in_money( 'amount' );
		if ( ! $cid || $amount <= 0 ) {
			$this->fail( 'Enter an amount greater than zero.' );
		}
		$wpdb->insert(
			amro_t( 'customer_payments' ),
			array(
				'customer_id' => $cid,
				'sale_id'     => 0,
				'amount'      => $amount,
				'pay_date'    => amro_in_date( 'pay_date' ),
				'note'        => amro_in_text( 'note', '' ) ? amro_in_text( 'note' ) : 'Payment received',
				'created_at'  => current_time( 'mysql' ),
			)
		);
		amro_flash( 'Payment of ' . esc_html( amro_money( $amount ) ) . ' received.' );
		amro_redirect( 'amro-customers', array( 'view' => $cid ) );
	}

	public function delete_payment() {
		global $wpdb;
		$this->verify( 'delete_payment', 'amro_settings' );
		$id  = amro_in_int( 'id' );
		$cid = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT customer_id FROM ' . amro_t( 'customer_payments' ) . ' WHERE id = %d', $id ) );
		$wpdb->delete( amro_t( 'customer_payments' ), array( 'id' => $id ) );
		amro_flash( 'Payment removed.' );
		amro_redirect( 'amro-customers', array( 'view' => $cid ) );
	}

	/* ===================== POS / Sales ===================== */

	public function save_sale() {
		global $wpdb;
		$this->verify( 'save_sale', 'amro_pos' );

		$items = json_decode( (string) amro_in( 'items', '' ), true );
		if ( ! is_array( $items ) || ! $items ) {
			$this->fail( 'The cart is empty.', 'amro-pos' );
		}

		// Customer: existing, walk-in (0) or new.
		$cust = amro_in( 'customer_id', '0' );
		$cid  = 0;
		if ( 'new' === $cust ) {
			$name = amro_in_text( 'new_name' );
			if ( '' === $name ) {
				$this->fail( 'Enter the new customer\'s name.', 'amro-pos' );
			}
			$wpdb->insert(
				amro_t( 'customers' ),
				array(
					'name'       => $name,
					'phone'      => amro_in_text( 'new_phone' ),
					'address'    => amro_in_text( 'new_address' ),
					'created_at' => current_time( 'mysql' ),
				)
			);
			$cid = (int) $wpdb->insert_id;
		} else {
			$cid = absint( $cust );
		}

		// Load products and validate each line against the database.
		$ids = array_filter( array_map( 'absint', wp_list_pluck( $items, 'id' ) ) );
		if ( ! $ids ) {
			$this->fail( 'The cart is empty.', 'amro-pos' );
		}
		$in       = implode( ',', array_map( 'intval', $ids ) );
		$products = array();
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . amro_t( 'products' ) . " WHERE id IN ($in)" ) as $p ) { // phpcs:ignore
			$products[ (int) $p->id ] = $p;
		}

		$lines    = array();
		$subtotal = 0;
		$cost     = 0;
		$need     = array();
		foreach ( $items as $it ) {
			$pid = absint( $it['id'] ?? 0 );
			$qty = (int) ( $it['qty'] ?? 0 );
			if ( ! $pid || $qty <= 0 || ! isset( $products[ $pid ] ) ) {
				continue;
			}
			$p     = $products[ $pid ];
			$price = isset( $it['price'] ) && is_numeric( $it['price'] ) ? max( 0, round( (float) $it['price'], 2 ) ) : (float) $p->sale_price;
			if ( ! $p->is_service ) {
				$need[ $pid ] = ( $need[ $pid ] ?? 0 ) + $qty;
				if ( $need[ $pid ] > (int) $p->stock ) {
					$this->fail( sprintf( 'Not enough stock for %s (available: %d).', esc_html( $p->name ), (int) $p->stock ), 'amro-pos' );
				}
			}
			$line      = round( $price * $qty, 2 );
			$subtotal += $line;
			$cost     += (float) $p->purchase_price * $qty;
			$lines[]   = array(
				'product_id' => $pid,
				'name'       => $p->name,
				'qty'        => $qty,
				'price'      => $price,
				'cost'       => (float) $p->purchase_price,
				'line_total' => $line,
				'is_service' => (int) $p->is_service,
			);
		}
		if ( ! $lines ) {
			$this->fail( 'The cart is empty.', 'amro-pos' );
		}

		$discount = min( max( 0, amro_in_money( 'discount' ) ), $subtotal );
		$total    = round( $subtotal - $discount, 2 );
		$received = max( 0, amro_in_money( 'paid' ) );

		if ( ! $cid && $received < $total ) {
			$this->fail( 'Walk-in sales must be paid in full. Choose or add a customer to give credit (udhaar).', 'amro-pos' );
		}
		$paid_on_invoice = min( $received, $total );
		$type            = $paid_on_invoice >= $total ? 'cash' : ( $paid_on_invoice <= 0 ? 'credit' : 'partial' );

		$date = amro_in_date( 'sale_date' );
		$time = ( amro_today() === $date ) ? current_time( 'H:i:s' ) : '12:00:00';

		$wpdb->query( 'START TRANSACTION' );
		$ok = $wpdb->insert(
			amro_t( 'sales' ),
			array(
				'invoice_no'   => amro_next_invoice_no(),
				'customer_id'  => $cid,
				'sale_date'    => $date . ' ' . $time,
				'subtotal'     => $subtotal,
				'discount'     => $discount,
				'total'        => $total,
				'paid'         => $paid_on_invoice,
				'cost_total'   => round( $cost, 2 ),
				'payment_type' => $type,
				'note'         => amro_in_text( 'note' ),
				'user_id'      => get_current_user_id(),
				'created_at'   => current_time( 'mysql' ),
			)
		);
		$sale_id = (int) $wpdb->insert_id;
		if ( ! $ok || ! $sale_id ) {
			$wpdb->query( 'ROLLBACK' );
			$this->fail( 'Could not save the sale. Please try again.', 'amro-pos' );
		}
		foreach ( $lines as $l ) {
			$is_service = $l['is_service'];
			unset( $l['is_service'] );
			$l['sale_id'] = $sale_id;
			$wpdb->insert( amro_t( 'sale_items' ), $l );
			if ( ! $is_service ) {
				$wpdb->query( $wpdb->prepare( 'UPDATE ' . amro_t( 'products' ) . ' SET stock = stock - %d WHERE id = %d', $l['qty'], $l['product_id'] ) ); // phpcs:ignore
			}
		}
		if ( $cid && $received > 0 ) {
			$wpdb->insert(
				amro_t( 'customer_payments' ),
				array(
					'customer_id' => $cid,
					'sale_id'     => $sale_id,
					'amount'      => $received,
					'pay_date'    => $date,
					'note'        => $received > $total ? 'Paid at counter (incl. old balance)' : 'Paid at counter',
					'created_at'  => current_time( 'mysql' ),
				)
			);
		}
		$wpdb->query( 'COMMIT' );

		if ( 'print' === amro_in_text( 'after' ) ) {
			wp_safe_redirect( add_query_arg( array( 'action' => 'amro_invoice', 'id' => $sale_id, 'autoprint' => 1 ), admin_url( 'admin-post.php' ) ) );
			exit;
		}
		$inv = $wpdb->get_var( $wpdb->prepare( 'SELECT invoice_no FROM ' . amro_t( 'sales' ) . ' WHERE id = %d', $sale_id ) );
		$url = add_query_arg( array( 'action' => 'amro_invoice', 'id' => $sale_id ), admin_url( 'admin-post.php' ) );
		amro_flash( 'Sale ' . esc_html( $inv ) . ' saved. <a href="' . esc_url( $url ) . '" target="_blank">Print invoice</a>' );
		amro_redirect( 'amro-pos' );
	}

	public function delete_sale() {
		global $wpdb;
		$this->verify( 'delete_sale', 'amro_settings' );
		$id = amro_in_int( 'id' );
		$wpdb->query( 'START TRANSACTION' );
		$items = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'sale_items' ) . ' WHERE sale_id = %d', $id ) );
		foreach ( $items as $it ) {
			// Put stock back (services have no stock to restore).
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . amro_t( 'products' ) . ' SET stock = stock + %d WHERE id = %d AND is_service = 0', $it->qty, $it->product_id ) ); // phpcs:ignore
		}
		$wpdb->delete( amro_t( 'sale_items' ), array( 'sale_id' => $id ) );
		$wpdb->delete( amro_t( 'customer_payments' ), array( 'sale_id' => $id ) );
		$wpdb->delete( amro_t( 'sales' ), array( 'id' => $id ) );
		$wpdb->query( 'COMMIT' );
		amro_flash( 'Invoice deleted and stock restored.' );
		amro_redirect( 'amro-sales' );
	}

	/** Standalone printable invoice (80mm thermal or A4). */
	public function invoice() {
		global $wpdb;
		amro_require( 'amro_pos' );
		$id   = amro_in_int( 'id' );
		$sale = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'sales' ) . ' WHERE id = %d', $id ) );
		if ( ! $sale ) {
			wp_die( 'Invoice not found.' );
		}
		$items    = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'sale_items' ) . ' WHERE sale_id = %d', $id ) );
		$customer = $sale->customer_id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'customers' ) . ' WHERE id = %d', $sale->customer_id ) ) : null;
		$received = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(amount),0) FROM ' . amro_t( 'customer_payments' ) . ' WHERE sale_id = %d', $id ) );
		if ( ! $customer ) {
			$received = (float) $sale->paid;
		}
		$balance  = $customer ? amro_customer_balance( $customer->id ) : 0;
		$settings = amro_settings();
		$paper    = amro_in_text( 'paper', $settings['paper'] );
		$paper    = in_array( $paper, array( '80mm', 'a4' ), true ) ? $paper : '80mm';
		include AMRO_DIR . 'admin/views/invoice-print.php';
		exit;
	}

	/* ===================== Installations ===================== */

	public function save_installation() {
		global $wpdb;
		$this->verify( 'save_installation', 'amro_installations' );
		$id   = amro_in_int( 'id' );
		$data = array(
			'customer_id'     => amro_in_int( 'customer_id' ),
			'product_id'      => amro_in_int( 'product_id' ),
			'model'           => amro_in_text( 'model' ),
			'address'         => amro_in_text( 'address' ),
			'install_date'    => amro_in_date( 'install_date' ),
			'warranty_months' => max( 0, amro_in_int( 'warranty_months', 12 ) ),
			'service_months'  => max( 0, amro_in_int( 'service_months', 3 ) ),
			'charges'         => max( 0, amro_in_money( 'charges' ) ),
			'technician'      => amro_in_text( 'technician' ),
			'notes'           => amro_in_textarea( 'notes' ),
		);
		if ( ! $data['customer_id'] ) {
			$this->fail( 'Select a customer.' );
		}
		if ( $data['product_id'] && '' === $data['model'] ) {
			$data['model'] = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . amro_t( 'products' ) . ' WHERE id = %d', $data['product_id'] ) );
		}
		if ( '' === $data['model'] ) {
			$this->fail( 'Select or type the RO plant model.' );
		}
		$next = amro_in_date( 'next_service', '' );
		if ( ! $next ) {
			$next = $data['service_months'] ? amro_add_months( $data['install_date'], $data['service_months'] ) : null;
		}
		$data['next_service'] = $next;

		if ( $id ) {
			$wpdb->update( amro_t( 'installations' ), $data, array( 'id' => $id ) );
			amro_flash( 'Installation updated.' );
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$wpdb->insert( amro_t( 'installations' ), $data );
			amro_flash( 'Installation saved. Next service: ' . esc_html( amro_date( $next ) ) . '.' );
		}
		amro_redirect( 'amro-installations' );
	}

	public function mark_serviced() {
		global $wpdb;
		$this->verify( 'mark_serviced', 'amro_installations' );
		$id   = amro_in_int( 'id' );
		$inst = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'installations' ) . ' WHERE id = %d', $id ) );
		if ( ! $inst ) {
			$this->fail( 'Installation not found.' );
		}
		$today = amro_today();
		$next  = $inst->service_months ? amro_add_months( $today, $inst->service_months ) : null;
		$wpdb->update( amro_t( 'installations' ), array( 'next_service' => $next ), array( 'id' => $id ) );
		$wpdb->insert(
			amro_t( 'service_logs' ),
			array(
				'installation_id' => $id,
				'service_date'    => $today,
				'note'            => amro_in_text( 'note', '' ) ? amro_in_text( 'note' ) : 'Service done',
				'created_at'      => current_time( 'mysql' ),
			)
		);
		amro_flash( 'Marked as serviced. Next service: ' . esc_html( amro_date( $next ) ) . '.' );
		amro_back( 'amro-installations' );
	}

	public function delete_installation() {
		global $wpdb;
		$this->verify( 'delete_installation', 'amro_settings' );
		$id = amro_in_int( 'id' );
		$wpdb->delete( amro_t( 'service_logs' ), array( 'installation_id' => $id ) );
		$wpdb->delete( amro_t( 'installations' ), array( 'id' => $id ) );
		amro_flash( 'Installation deleted.' );
		amro_redirect( 'amro-installations' );
	}

	/* ===================== Purchases & suppliers ===================== */

	public function save_supplier() {
		global $wpdb;
		$this->verify( 'save_supplier', 'amro_purchases' );
		$id   = amro_in_int( 'id' );
		$data = array(
			'name'            => amro_in_text( 'name' ),
			'phone'           => amro_in_text( 'phone' ),
			'city'            => amro_in_text( 'city' ),
			'opening_balance' => amro_in_money( 'opening_balance' ),
		);
		if ( '' === $data['name'] ) {
			$this->fail( 'Supplier name is required.' );
		}
		if ( $id ) {
			$wpdb->update( amro_t( 'suppliers' ), $data, array( 'id' => $id ) );
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$wpdb->insert( amro_t( 'suppliers' ), $data );
		}
		amro_flash( 'Supplier saved.' );
		amro_redirect( 'amro-purchases' );
	}

	public function save_purchase() {
		global $wpdb;
		$this->verify( 'save_purchase', 'amro_purchases' );
		$sid = amro_in_int( 'supplier_id' );
		if ( ! $sid ) {
			$this->fail( 'Select a supplier.' );
		}
		$pids   = (array) amro_in( 'product_id', array() );
		$qtys   = (array) amro_in( 'qty', array() );
		$prices = (array) amro_in( 'price', array() );
		$lines  = array();
		$total  = 0;
		foreach ( $pids as $i => $pid ) {
			$pid   = absint( $pid );
			$qty   = isset( $qtys[ $i ] ) ? (int) $qtys[ $i ] : 0;
			$price = isset( $prices[ $i ] ) ? (float) str_replace( ',', '', $prices[ $i ] ) : 0;
			if ( ! $pid || $qty <= 0 || $price < 0 ) {
				continue;
			}
			$line    = round( $qty * $price, 2 );
			$total  += $line;
			$lines[] = array( 'product_id' => $pid, 'qty' => $qty, 'price' => round( $price, 2 ), 'line_total' => $line );
		}
		if ( ! $lines ) {
			$this->fail( 'Add at least one product with quantity.' );
		}
		$date = amro_in_date( 'purchase_date' );
		$paid = min( max( 0, amro_in_money( 'paid' ) ), $total );

		$wpdb->query( 'START TRANSACTION' );
		$wpdb->insert(
			amro_t( 'purchases' ),
			array(
				'supplier_id'   => $sid,
				'bill_no'       => amro_in_text( 'bill_no' ),
				'purchase_date' => $date,
				'total'         => $total,
				'note'          => amro_in_text( 'note' ),
				'created_at'    => current_time( 'mysql' ),
			)
		);
		$purchase_id = (int) $wpdb->insert_id;
		foreach ( $lines as $l ) {
			$l['purchase_id'] = $purchase_id;
			$wpdb->insert( amro_t( 'purchase_items' ), $l );
			// Add stock and remember the latest purchase price (used for profit).
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . amro_t( 'products' ) . ' SET stock = stock + %d, purchase_price = %f WHERE id = %d AND is_service = 0', $l['qty'], $l['price'], $l['product_id'] ) ); // phpcs:ignore
		}
		if ( $paid > 0 ) {
			$wpdb->insert(
				amro_t( 'supplier_payments' ),
				array(
					'supplier_id' => $sid,
					'purchase_id' => $purchase_id,
					'amount'      => $paid,
					'pay_date'    => $date,
					'note'        => 'Paid with purchase',
					'created_at'  => current_time( 'mysql' ),
				)
			);
		}
		$wpdb->query( 'COMMIT' );
		amro_flash( 'Purchase saved and stock updated (' . esc_html( amro_money( $total ) ) . ').' );
		amro_redirect( 'amro-purchases' );
	}

	public function delete_purchase() {
		global $wpdb;
		$this->verify( 'delete_purchase', 'amro_settings' );
		$id = amro_in_int( 'id' );
		$wpdb->query( 'START TRANSACTION' );
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'purchase_items' ) . ' WHERE purchase_id = %d', $id ) ) as $it ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . amro_t( 'products' ) . ' SET stock = stock - %d WHERE id = %d AND is_service = 0', $it->qty, $it->product_id ) ); // phpcs:ignore
		}
		$wpdb->delete( amro_t( 'purchase_items' ), array( 'purchase_id' => $id ) );
		$wpdb->delete( amro_t( 'supplier_payments' ), array( 'purchase_id' => $id ) );
		$wpdb->delete( amro_t( 'purchases' ), array( 'id' => $id ) );
		$wpdb->query( 'COMMIT' );
		amro_flash( 'Purchase deleted and stock reduced.' );
		amro_redirect( 'amro-purchases' );
	}

	public function pay_supplier() {
		global $wpdb;
		$this->verify( 'pay_supplier', 'amro_purchases' );
		$sid    = amro_in_int( 'supplier_id' );
		$amount = amro_in_money( 'amount' );
		if ( ! $sid || $amount <= 0 ) {
			$this->fail( 'Enter an amount greater than zero.' );
		}
		$wpdb->insert(
			amro_t( 'supplier_payments' ),
			array(
				'supplier_id' => $sid,
				'purchase_id' => 0,
				'amount'      => $amount,
				'pay_date'    => amro_in_date( 'pay_date' ),
				'note'        => amro_in_text( 'note', '' ) ? amro_in_text( 'note' ) : 'Payment made',
				'created_at'  => current_time( 'mysql' ),
			)
		);
		amro_flash( 'Payment of ' . esc_html( amro_money( $amount ) ) . ' recorded.' );
		amro_redirect( 'amro-purchases', array( 'supplier' => $sid ) );
	}

	/* ===================== Expenses ===================== */

	public function save_expense() {
		global $wpdb;
		$this->verify( 'save_expense', 'amro_expenses' );
		$amount = amro_in_money( 'amount' );
		if ( $amount <= 0 ) {
			$this->fail( 'Enter an amount greater than zero.' );
		}
		$date = amro_in_date( 'expense_date' );
		$wpdb->insert(
			amro_t( 'expenses' ),
			array(
				'category'     => amro_in_text( 'category', 'Other' ),
				'amount'       => $amount,
				'expense_date' => $date,
				'note'         => amro_in_text( 'note' ),
				'created_at'   => current_time( 'mysql' ),
			)
		);
		amro_flash( 'Expense saved.' );
		amro_redirect( 'amro-expenses', array( 'month' => substr( $date, 0, 7 ) ) );
	}

	public function delete_expense() {
		global $wpdb;
		$this->verify( 'delete_expense', 'amro_expenses' );
		$wpdb->delete( amro_t( 'expenses' ), array( 'id' => amro_in_int( 'id' ) ) );
		amro_flash( 'Expense deleted.' );
		amro_back( 'amro-expenses' );
	}

	/* ===================== Settings & backup ===================== */

	public function save_settings() {
		$this->verify( 'save_settings', 'amro_settings' );
		$s = amro_settings();
		foreach ( array( 'shop_name', 'tagline', 'phone', 'address', 'currency', 'invoice_prefix', 'footer' ) as $k ) {
			$s[ $k ] = amro_in_text( $k );
		}
		$s['logo']               = esc_url_raw( (string) amro_in( 'logo', '' ) );
		$s['paper']              = 'a4' === amro_in_text( 'paper' ) ? 'a4' : '80mm';
		$s['product_categories'] = amro_in_textarea( 'product_categories' );
		$s['expense_categories'] = amro_in_textarea( 'expense_categories' );
		$s['reminder_days']      = max( 1, min( 60, amro_in_int( 'reminder_days', 7 ) ) );
		foreach ( array( 'whatsapp', 'hours', 'areas', 'warranty_years', 'install_home', 'install_reinstall', 'service_single', 'service_yearly' ) as $k ) {
			$s[ $k ] = amro_in_text( $k );
		}
		$s['email']       = sanitize_email( (string) amro_in( 'email', '' ) );
		$s['map_url']     = esc_url_raw( (string) amro_in( 'map_url', '' ) );
		$s['about_story'] = amro_in_textarea( 'about_story' );
		if ( '' === $s['currency'] ) {
			$s['currency'] = 'Rs';
		}
		update_option( 'amro_settings', $s );
		amro_flash( 'Settings saved.' );
		amro_redirect( 'amro-settings' );
	}

	public function backup_download() {
		global $wpdb;
		$this->verify( 'backup_download', 'amro_settings' );
		$data = array(
			'plugin'      => 'aquamech-ro-manager',
			'version'     => AMRO_VERSION,
			'created'     => current_time( 'mysql' ),
			'settings'    => amro_settings(),
			'invoice_seq' => (int) get_option( 'amro_invoice_seq', 1000 ),
			'tables'      => array(),
		);
		foreach ( AMRO_Install::table_names() as $t ) {
			$data['tables'][ $t ] = $wpdb->get_results( 'SELECT * FROM ' . amro_t( $t ), ARRAY_A ); // phpcs:ignore
		}
		update_option( 'amro_last_backup', current_time( 'mysql' ), false );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ro-shop-backup-' . current_time( 'Y-m-d-His' ) . '.json"' );
		echo wp_json_encode( $data );
		exit;
	}

	public function backup_restore() {
		global $wpdb;
		$this->verify( 'backup_restore', 'amro_settings' );
		if ( ! amro_in_int( 'confirm' ) ) {
			$this->fail( 'Tick the confirmation box to restore.', 'amro-settings' );
		}
		if ( empty( $_FILES['backup']['tmp_name'] ) || ! is_uploaded_file( $_FILES['backup']['tmp_name'] ) ) { // phpcs:ignore
			$this->fail( 'Choose a backup file first.', 'amro-settings' );
		}
		$json = json_decode( (string) file_get_contents( $_FILES['backup']['tmp_name'] ), true ); // phpcs:ignore
		if ( ! is_array( $json ) || ( $json['plugin'] ?? '' ) !== 'aquamech-ro-manager' || ! isset( $json['tables'] ) || ! is_array( $json['tables'] ) ) {
			$this->fail( 'This is not a valid backup file from this software.', 'amro-settings' );
		}
		$wpdb->query( 'START TRANSACTION' );
		foreach ( AMRO_Install::table_names() as $t ) {
			$table = amro_t( $t );
			$cols  = $wpdb->get_col( "SHOW COLUMNS FROM $table" ); // phpcs:ignore
			$wpdb->query( "DELETE FROM $table" ); // phpcs:ignore
			foreach ( (array) ( $json['tables'][ $t ] ?? array() ) as $row ) {
				if ( is_array( $row ) ) {
					$wpdb->insert( $table, array_intersect_key( $row, array_flip( $cols ) ) );
				}
			}
		}
		$wpdb->query( 'COMMIT' );
		if ( isset( $json['settings'] ) && is_array( $json['settings'] ) ) {
			update_option( 'amro_settings', array_map( 'sanitize_textarea_field', array_filter( $json['settings'], 'is_scalar' ) ) );
		}
		if ( ! empty( $json['invoice_seq'] ) ) {
			update_option( 'amro_invoice_seq', (int) $json['invoice_seq'], false );
		}
		amro_flash( 'Backup restored from ' . esc_html( $json['created'] ?? 'file' ) . '.' );
		amro_redirect( 'amro-settings' );
	}

	/* ===================== Website enquiries ===================== */

	public function enquiry_status() {
		global $wpdb;
		$this->verify( 'enquiry_status', 'amro_customers' );
		$status = 'done' === amro_in_text( 'status' ) ? 'done' : 'new';
		$wpdb->update( amro_t( 'enquiries' ), array( 'status' => $status ), array( 'id' => amro_in_int( 'id' ) ) );
		amro_flash( 'done' === $status ? 'Marked as handled.' : 'Marked as new.' );
		amro_back( 'amro-enquiries' );
	}

	public function delete_enquiry() {
		global $wpdb;
		$this->verify( 'delete_enquiry', 'amro_settings' );
		$wpdb->delete( amro_t( 'enquiries' ), array( 'id' => amro_in_int( 'id' ) ) );
		amro_flash( 'Enquiry deleted.' );
		amro_back( 'amro-enquiries' );
	}

	/* ===================== Reports export ===================== */

	public function export_report() {
		$this->verify( 'export_report', 'amro_reports' );
		$type = amro_in_text( 'report', 'sales' );
		$from = amro_in_date( 'from', amro_add_months( amro_today(), -1 ) );
		$to   = amro_in_date( 'to' );
		$r    = amro_report( $type, $from, $to );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $type . '-report-' . $from . '-to-' . $to ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM so Excel reads Urdu/UTF-8 correctly.
		fputcsv( $out, array( $r['title'] ) );
		fputcsv( $out, $r['cols'] );
		foreach ( $r['rows'] as $row ) {
			fputcsv( $out, array_map( array( $this, 'csv_cell' ), $row ) );
		}
		if ( ! empty( $r['total'] ) ) {
			fputcsv( $out, array_map( array( $this, 'csv_cell' ), $r['total'] ) );
		}
		fclose( $out );
		exit;
	}

	private function csv_cell( $v ) {
		$v = is_array( $v ) ? ( $v['csv'] ?? '' ) : $v;
		$v = (string) $v;
		// Stop spreadsheet formula injection.
		return preg_match( '/^[=+\-@]/', $v ) && ! is_numeric( $v ) ? "'" . $v : $v;
	}
}

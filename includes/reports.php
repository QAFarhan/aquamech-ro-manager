<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function amro_report_types() {
	return array(
		'sales'       => 'Daily Sales',
		'products'    => 'Product-wise Sales',
		'stock'       => 'Stock Report',
		'profit'      => 'Profit Summary',
		'outstanding' => 'Customer Outstanding',
		'payable'     => 'Supplier Payable',
		'expenses'    => 'Expenses',
	);
}

/**
 * Build a report. Rows hold raw values; `types` says how to show each column
 * (text | int | money | date). The same data feeds the screen and the CSV export.
 */
function amro_report( $type, $from, $to ) {
	global $wpdb;
	$S  = amro_t( 'sales' );
	$SI = amro_t( 'sale_items' );
	$P  = amro_t( 'products' );
	$E  = amro_t( 'expenses' );
	$C  = amro_t( 'customers' );
	$CP = amro_t( 'customer_payments' );
	$PU = amro_t( 'purchases' );
	$PI = amro_t( 'purchase_items' );

	$types = amro_report_types();
	if ( ! isset( $types[ $type ] ) ) {
		$type = 'sales';
	}
	$range = amro_date( $from ) . ' – ' . amro_date( $to );
	$f     = $from . ' 00:00:00';
	$t     = $to . ' 23:59:59';
	$r     = array( 'title' => $types[ $type ] . ' · ' . $range, 'cols' => array(), 'types' => array(), 'rows' => array(), 'total' => array() );

	switch ( $type ) {
		case 'sales':
			$r['cols']  = array( 'Date', 'Invoices', 'Discount', 'Received at sale', 'Credit (udhaar)', 'Total Sales' );
			$r['types'] = array( 'date', 'int', 'money', 'money', 'money', 'money' );
			$rows       = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(sale_date) d, COUNT(*) n, SUM(discount) disc, SUM(paid) paid, SUM(total) total FROM $S WHERE sale_date BETWEEN %s AND %s GROUP BY DATE(sale_date) ORDER BY d DESC", $f, $t ) ); // phpcs:ignore
			$sum        = array( 0, 0, 0, 0, 0 );
			foreach ( $rows as $x ) {
				$credit      = (float) $x->total - (float) $x->paid;
				$r['rows'][] = array( $x->d, (int) $x->n, (float) $x->disc, (float) $x->paid, $credit, (float) $x->total );
				$sum[0]     += $x->n;
				$sum[1]     += $x->disc;
				$sum[2]     += $x->paid;
				$sum[3]     += $credit;
				$sum[4]     += $x->total;
			}
			$r['total'] = array_merge( array( 'Total' ), $sum );
			break;

		case 'products':
			$r['cols']  = array( 'Product', 'Qty Sold', 'Sales', 'Cost', 'Profit' );
			$r['types'] = array( 'text', 'int', 'money', 'money', 'money' );
			$rows       = $wpdb->get_results( $wpdb->prepare( "SELECT i.name, SUM(i.qty) q, SUM(i.line_total) sales, SUM(i.cost * i.qty) cost FROM $SI i JOIN $S s ON s.id = i.sale_id WHERE s.sale_date BETWEEN %s AND %s GROUP BY i.product_id, i.name ORDER BY sales DESC", $f, $t ) ); // phpcs:ignore
			$sum        = array( 0, 0, 0, 0 );
			foreach ( $rows as $x ) {
				$profit      = (float) $x->sales - (float) $x->cost;
				$r['rows'][] = array( $x->name, (int) $x->q, (float) $x->sales, (float) $x->cost, $profit );
				$sum[0]     += $x->q;
				$sum[1]     += $x->sales;
				$sum[2]     += $x->cost;
				$sum[3]     += $profit;
			}
			$r['total'] = array_merge( array( 'Total' ), $sum );
			break;

		case 'stock':
			$r['title'] = 'Stock Report · as of ' . amro_date( amro_today() ) . ' (in/out for ' . $range . ')';
			$r['cols']  = array( 'Code', 'Product', 'Category', 'Purchased', 'Sold', 'Current Stock', 'Min. Stock', 'Stock Value (cost)' );
			$r['types'] = array( 'text', 'text', 'text', 'int', 'int', 'int', 'int', 'money' );
			$rows       = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT p.*,
					COALESCE((SELECT SUM(pi.qty) FROM $PI pi JOIN $PU pu ON pu.id = pi.purchase_id WHERE pi.product_id = p.id AND pu.purchase_date BETWEEN %s AND %s),0) bought,
					COALESCE((SELECT SUM(si.qty) FROM $SI si JOIN $S s ON s.id = si.sale_id WHERE si.product_id = p.id AND s.sale_date BETWEEN %s AND %s),0) sold
					FROM $P p WHERE p.is_service = 0 ORDER BY p.category, p.name",
					$from,
					$to,
					$f,
					$t
				)
			); // phpcs:ignore
			$value      = 0;
			foreach ( $rows as $x ) {
				$v           = max( 0, (int) $x->stock ) * (float) $x->purchase_price;
				$value      += $v;
				$r['rows'][] = array( $x->code, $x->name, $x->category, (int) $x->bought, (int) $x->sold, (int) $x->stock, (int) $x->min_stock, $v );
			}
			$r['total'] = array( 'Total', '', '', '', '', '', '', $value );
			break;

		case 'profit':
			$r['cols']  = array( 'Item', 'Amount' );
			$r['types'] = array( 'text', 'money' );
			$s          = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(subtotal),0) sub, COALESCE(SUM(discount),0) disc, COALESCE(SUM(total),0) total, COALESCE(SUM(cost_total),0) cost FROM $S WHERE sale_date BETWEEN %s AND %s", $f, $t ) ); // phpcs:ignore
			$exp        = $wpdb->get_results( $wpdb->prepare( "SELECT category, SUM(amount) amt FROM $E WHERE expense_date BETWEEN %s AND %s GROUP BY category ORDER BY amt DESC", $from, $to ) ); // phpcs:ignore
			$gross      = (float) $s->total - (float) $s->cost;
			$exp_total  = 0;
			$r['rows'][] = array( 'Sales before discount (' . (int) $s->n . ' invoices)', (float) $s->sub );
			$r['rows'][] = array( 'Discounts given', -1 * (float) $s->disc );
			$r['rows'][] = array( 'Net sales', (float) $s->total );
			$r['rows'][] = array( 'Cost of goods sold', -1 * (float) $s->cost );
			$r['rows'][] = array( 'Gross profit', $gross );
			foreach ( $exp as $e ) {
				$exp_total  += (float) $e->amt;
				$r['rows'][] = array( 'Expense: ' . $e->category, -1 * (float) $e->amt );
			}
			$r['rows'][] = array( 'Total expenses', -1 * $exp_total );
			$r['total']  = array( 'Net profit', $gross - $exp_total );
			$r['summary'] = array(
				'sales'    => (float) $s->total,
				'gross'    => $gross,
				'expenses' => $exp_total,
				'net'      => $gross - $exp_total,
			);
			break;

		case 'outstanding':
			$r['title'] = 'Customer Outstanding (udhaar) · as of ' . amro_date( amro_today() );
			$r['cols']  = array( 'Customer', 'Phone', 'Last Payment', 'Balance' );
			$r['types'] = array( 'text', 'text', 'date', 'money' );
			$bal        = amro_customer_balance_sql();
			$rows       = $wpdb->get_results( "SELECT * FROM (SELECT c.name, c.phone, (SELECT MAX(pay_date) FROM $CP WHERE customer_id = c.id) last_pay, $bal AS balance FROM $C c) x WHERE balance > 0.009 ORDER BY balance DESC" ); // phpcs:ignore
			$sum        = 0;
			foreach ( $rows as $x ) {
				$sum        += (float) $x->balance;
				$r['rows'][] = array( $x->name, $x->phone, $x->last_pay, (float) $x->balance );
			}
			$r['total'] = array( 'Total', '', '', $sum );
			break;

		case 'payable':
			$r['title'] = 'Supplier Payable · as of ' . amro_date( amro_today() );
			$r['cols']  = array( 'Supplier', 'Phone', 'City', 'Payable' );
			$r['types'] = array( 'text', 'text', 'text', 'money' );
			$bal        = amro_supplier_balance_sql();
			$rows       = $wpdb->get_results( 'SELECT * FROM (SELECT s.name, s.phone, s.city, ' . $bal . ' AS balance FROM ' . amro_t( 'suppliers' ) . ' s) x WHERE balance > 0.009 ORDER BY balance DESC' ); // phpcs:ignore
			$sum        = 0;
			foreach ( $rows as $x ) {
				$sum        += (float) $x->balance;
				$r['rows'][] = array( $x->name, $x->phone, $x->city, (float) $x->balance );
			}
			$r['total'] = array( 'Total', '', '', $sum );
			break;

		case 'expenses':
			$r['cols']  = array( 'Date', 'Category', 'Note', 'Amount' );
			$r['types'] = array( 'date', 'text', 'text', 'money' );
			$rows       = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $E WHERE expense_date BETWEEN %s AND %s ORDER BY expense_date DESC, id DESC", $from, $to ) ); // phpcs:ignore
			$sum        = 0;
			foreach ( $rows as $x ) {
				$sum        += (float) $x->amount;
				$r['rows'][] = array( $x->expense_date, $x->category, $x->note, (float) $x->amount );
			}
			$r['total'] = array( 'Total', '', '', $sum );
			break;
	}
	return $r;
}

/** Format one report cell for screen display. */
function amro_report_cell( $value, $type ) {
	if ( '' === $value || null === $value ) {
		return '';
	}
	switch ( $type ) {
		case 'money':
			return is_numeric( $value ) ? amro_money( $value ) : $value;
		case 'int':
			return is_numeric( $value ) ? amro_num( $value ) : $value;
		case 'date':
			return preg_match( '/^\d{4}-/', (string) $value ) ? amro_date( $value ) : $value;
	}
	return $value;
}

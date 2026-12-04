<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$S  = amro_t( 'sales' );
$C  = amro_t( 'customers' );
$SI = amro_t( 'sale_items' );

$from = amro_in_date( 'from', gmdate( 'Y-m-01', strtotime( amro_today() ) ) );
$to   = amro_in_date( 'to' );
$q    = amro_in_text( 'q' );

$where = $wpdb->prepare( 's.sale_date BETWEEN %s AND %s', $from . ' 00:00:00', $to . ' 23:59:59' );
if ( '' !== $q ) {
	$like   = '%' . $wpdb->esc_like( $q ) . '%';
	$where .= $wpdb->prepare( ' AND (s.invoice_no LIKE %s OR c.name LIKE %s OR c.phone LIKE %s)', $like, $like, $like );
}
$rows  = $wpdb->get_results( "SELECT s.*, c.name cname, (SELECT GROUP_CONCAT(CONCAT(qty, '× ', name) SEPARATOR ', ') FROM $SI WHERE sale_id = s.id) items FROM $S s LEFT JOIN $C c ON c.id = s.customer_id WHERE $where ORDER BY s.sale_date DESC, s.id DESC LIMIT 500" ); // phpcs:ignore
$total = array_sum( wp_list_pluck( $rows, 'total' ) );
$paid  = array_sum( wp_list_pluck( $rows, 'paid' ) );
$kinds = array( 'cash' => 'green', 'credit' => 'yellow', 'partial' => 'blue' );

amro_page_head( 'Sales History', amro_btn( '+ New Sale', amro_url( 'amro-pos' ) ) );
?>
<form class="amro-card amro-filters" method="get">
	<input type="hidden" name="page" value="amro-sales">
	<div><label for="f-from">From</label><input id="f-from" type="date" name="from" class="amro-input" value="<?php echo esc_attr( $from ); ?>"></div>
	<div><label for="f-to">To</label><input id="f-to" type="date" name="to" class="amro-input" value="<?php echo esc_attr( $to ); ?>"></div>
	<div class="amro-grow1"><label for="f-q">Search</label><input id="f-q" type="search" name="q" class="amro-input" value="<?php echo esc_attr( $q ); ?>" placeholder="Invoice no, customer name or phone"></div>
	<button class="amro-btn amro-btn-dark" type="submit">Apply</button>
</form>

<div class="amro-kpis">
	<div class="amro-kpi"><span>Invoices</span><strong><?php echo esc_html( count( $rows ) ); ?></strong></div>
	<div class="amro-kpi"><span>Total Sales</span><strong><?php echo esc_html( amro_money( $total ) ); ?></strong></div>
	<div class="amro-kpi"><span>Received at sale</span><strong><?php echo esc_html( amro_money( $paid ) ); ?></strong></div>
	<div class="amro-kpi"><span>Given on credit</span><strong class="amro-warn"><?php echo esc_html( amro_money( $total - $paid ) ); ?></strong></div>
</div>

<section class="amro-card">
	<div class="amro-scroll">
		<table class="amro-table">
			<thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Items</th><th class="num">Total</th><th class="num">Paid</th><th>Type</th><th class="amro-noprint">Actions</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="8" class="amro-empty">No sales in this period.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<?php $inv = add_query_arg( array( 'action' => 'amro_invoice', 'id' => $r->id ), admin_url( 'admin-post.php' ) ); ?>
				<tr>
					<td><strong><?php echo esc_html( $r->invoice_no ); ?></strong></td>
					<td class="amro-muted"><?php echo esc_html( amro_date( $r->sale_date, 'j M Y, g:i A' ) ); ?></td>
					<td><?php echo $r->customer_id ? '<a href="' . esc_url( amro_url( 'amro-customers', array( 'view' => $r->customer_id ) ) ) . '">' . esc_html( $r->cname ) . '</a>' : 'Walk-in'; ?></td>
					<td class="amro-muted amro-clip"><?php echo esc_html( $r->items ); ?></td>
					<td class="num"><strong><?php echo esc_html( amro_money( $r->total ) ); ?></strong></td>
					<td class="num"><?php echo esc_html( amro_money( $r->paid ) ); ?></td>
					<td><?php echo amro_badge( ucfirst( $r->payment_type ), $kinds[ $r->payment_type ] ?? 'grey' ); // phpcs:ignore ?></td>
					<td class="amro-noprint amro-nowrap">
						<a href="<?php echo esc_url( $inv ); ?>" target="_blank">Print</a>
						<?php if ( current_user_can( 'amro_settings' ) ) : ?>
							· <a class="amro-del" data-confirm="Delete invoice <?php echo esc_attr( $r->invoice_no ); ?>? Stock will be returned and its payments removed." href="<?php echo esc_url( amro_action_url( 'amro_delete_sale', array( 'id' => $r->id ) ) ); ?>">Delete</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$S  = amro_t( 'sales' );
$SI = amro_t( 'sale_items' );
$E  = amro_t( 'expenses' );
$P  = amro_t( 'products' );
$I  = amro_t( 'installations' );
$C  = amro_t( 'customers' );

$today     = amro_today();
$yesterday = gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) );
$can_sales = current_user_can( 'amro_pos' );
$can_money = current_user_can( 'amro_reports' );
$days      = (int) amro_settings()['reminder_days'];
$until     = gmdate( 'Y-m-d', strtotime( $today . " +$days days" ) );

$actions = '';
if ( $can_sales ) {
	$actions .= amro_btn( '+ New Sale', amro_url( 'amro-pos' ) );
}
$actions .= amro_btn( '+ New Installation', amro_url( 'amro-installations' ), 'secondary' );
amro_page_head( 'Dashboard', $actions, date_i18n( 'l, j F Y', current_time( 'timestamp' ) ) );

if ( $can_sales ) :
	$t_sales  = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) n, COALESCE(SUM(total),0) total FROM $S WHERE sale_date BETWEEN %s AND %s", $today . ' 00:00:00', $today . ' 23:59:59' ) ); // phpcs:ignore
	$y_sales  = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $S WHERE sale_date BETWEEN %s AND %s", $yesterday . ' 00:00:00', $yesterday . ' 23:59:59' ) ); // phpcs:ignore
	$t_exp    = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $E WHERE expense_date = %s", $today ) ); // phpcs:ignore
	$stock    = $wpdb->get_row( "SELECT COALESCE(SUM(CASE WHEN stock > 0 THEN stock * purchase_price ELSE 0 END),0) value, SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END) low FROM $P WHERE is_service = 0" ); // phpcs:ignore
	$udhaar   = $wpdb->get_row( 'SELECT COALESCE(SUM(balance),0) total, COUNT(*) n FROM (SELECT ' . amro_customer_balance_sql() . " AS balance FROM $C c) x WHERE balance > 0.009" ); // phpcs:ignore

	if ( $y_sales > 0 ) {
		$chg  = ( ( (float) $t_sales->total - $y_sales ) / $y_sales ) * 100;
		$note = ( $chg >= 0 ? '▲ ' : '▼ ' ) . abs( round( $chg ) ) . '% vs yesterday';
		$cls  = $chg >= 0 ? 'up' : 'down';
	} else {
		$note = (int) $t_sales->n . ' invoices today';
		$cls  = '';
	}
	?>
	<div class="amro-kpis">
		<div class="amro-kpi"><span>Today's Sales</span><strong><?php echo esc_html( amro_money( $t_sales->total ) ); ?></strong><em class="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $note ); ?></em></div>
		<?php if ( current_user_can( 'amro_expenses' ) ) : ?>
		<div class="amro-kpi"><span>Today's Expenses</span><strong><?php echo esc_html( amro_money( $t_exp ) ); ?></strong><em><a href="<?php echo esc_url( amro_url( 'amro-expenses' ) ); ?>">View expenses</a></em></div>
		<?php endif; ?>
		<?php if ( $can_money ) : ?>
		<div class="amro-kpi"><span>Stock Value (cost)</span><strong><?php echo esc_html( amro_money( $stock->value ) ); ?></strong><em class="<?php echo $stock->low ? 'down' : ''; ?>"><?php echo esc_html( sprintf( _n( '%d item low on stock', '%d items low on stock', (int) $stock->low, 'amro' ), (int) $stock->low ) ); ?></em></div>
		<?php endif; ?>
		<?php $new_enq = amro_new_enquiries_count(); ?>
		<div class="amro-kpi"><span>Website Enquiries</span><strong class="<?php echo $new_enq ? 'amro-warn' : ''; ?>"><?php echo esc_html( $new_enq . ' new' ); ?></strong><em><a href="<?php echo esc_url( amro_url( 'amro-enquiries' ) ); ?>">View enquiries</a></em></div>
		<div class="amro-kpi"><span>Udhaar Outstanding</span><strong><?php echo esc_html( amro_money( $udhaar->total ) ); ?></strong><em class="warn"><?php echo esc_html( sprintf( _n( '%d customer', '%d customers', (int) $udhaar->n, 'amro' ), (int) $udhaar->n ) ); ?></em></div>
	</div>

	<?php
	$year   = (int) current_time( 'Y' );
	$months = array_fill( 1, 12, 0 );
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT MONTH(sale_date) m, SUM(total) t FROM $S WHERE sale_date BETWEEN %s AND %s GROUP BY MONTH(sale_date)", $year . '-01-01 00:00:00', $year . '-12-31 23:59:59' ) ) as $m ) { // phpcs:ignore
		$months[ (int) $m->m ] = (float) $m->t;
	}
	$max = max( 1, max( $months ) );
	$cur = (int) current_time( 'n' );
	$low = $wpdb->get_results( "SELECT * FROM $P WHERE is_service = 0 AND stock <= min_stock ORDER BY stock ASC LIMIT 6" ); // phpcs:ignore
	?>
	<div class="amro-row">
		<section class="amro-card amro-grow2">
			<div class="amro-card-head"><h2>Monthly Sales Overview</h2><span class="amro-muted"><?php echo esc_html( $year ); ?> · in thousands</span></div>
			<div class="amro-bars" role="img" aria-label="Monthly sales bar chart">
				<?php foreach ( $months as $m => $v ) : ?>
					<div class="amro-bar<?php echo $m === $cur ? ' is-current' : ''; ?>">
						<span class="amro-bar-val"><?php echo $v ? esc_html( amro_num( round( $v / 1000 ) ) ) : ''; ?></span>
						<div class="amro-bar-fill" style="height: <?php echo esc_attr( max( 1, round( $v / $max * 100 ) ) ); ?>%"></div>
						<span class="amro-bar-label"><?php echo esc_html( date_i18n( 'M', mktime( 0, 0, 0, $m, 1 ) ) ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<section class="amro-card amro-grow1">
			<div class="amro-card-head"><h2>Low Stock Alert</h2></div>
			<?php if ( ! $low ) : ?>
				<p class="amro-empty">All items are above their minimum stock.</p>
			<?php endif; ?>
			<?php foreach ( $low as $p ) : ?>
				<div class="amro-listrow"><span><?php echo esc_html( $p->name ); ?></span><?php echo amro_badge( (int) $p->stock . ' left', 'red' ); // phpcs:ignore ?></div>
			<?php endforeach; ?>
			<?php if ( current_user_can( 'amro_purchases' ) ) : ?>
				<p><a class="amro-link" href="<?php echo esc_url( amro_url( 'amro-purchases' ) ); ?>">Create purchase entry →</a></p>
			<?php endif; ?>
		</section>
	</div>
<?php endif; ?>

<div class="amro-row">
	<?php if ( $can_sales ) : ?>
		<?php
		$recent = $wpdb->get_results( "SELECT s.*, c.name cname, (SELECT GROUP_CONCAT(CONCAT(qty, '× ', name) SEPARATOR ', ') FROM $SI WHERE sale_id = s.id) items FROM $S s LEFT JOIN $C c ON c.id = s.customer_id ORDER BY s.id DESC LIMIT 6" ); // phpcs:ignore
		$kinds  = array( 'cash' => 'green', 'credit' => 'yellow', 'partial' => 'blue' );
		?>
		<section class="amro-card amro-grow2">
			<div class="amro-card-head"><h2>Recent Sales</h2><a class="amro-link" href="<?php echo esc_url( amro_url( 'amro-sales' ) ); ?>">All sales →</a></div>
			<div class="amro-scroll">
				<table class="amro-table">
					<thead><tr><th>Invoice</th><th>Customer</th><th>Items</th><th class="num">Amount</th><th>Payment</th></tr></thead>
					<tbody>
					<?php if ( ! $recent ) : ?>
						<tr><td colspan="5" class="amro-empty">No sales yet. <a href="<?php echo esc_url( amro_url( 'amro-pos' ) ); ?>">Make the first sale</a>.</td></tr>
					<?php endif; ?>
					<?php foreach ( $recent as $r ) : ?>
						<tr>
							<td><a target="_blank" href="<?php echo esc_url( add_query_arg( array( 'action' => 'amro_invoice', 'id' => $r->id ), admin_url( 'admin-post.php' ) ) ); ?>"><strong><?php echo esc_html( $r->invoice_no ); ?></strong></a></td>
							<td><?php echo esc_html( $r->cname ? $r->cname : 'Walk-in' ); ?></td>
							<td class="amro-muted amro-clip"><?php echo esc_html( $r->items ); ?></td>
							<td class="num"><strong><?php echo esc_html( amro_money( $r->total ) ); ?></strong></td>
							<td><?php echo amro_badge( ucfirst( $r->payment_type ), $kinds[ $r->payment_type ] ?? 'grey' ); // phpcs:ignore ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	<?php endif; ?>

	<?php
	$due = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT i.*, c.name cname, c.phone FROM $I i LEFT JOIN $C c ON c.id = i.customer_id
			WHERE (i.next_service IS NOT NULL AND i.next_service <= %s)
			   OR (DATE_ADD(i.install_date, INTERVAL i.warranty_months MONTH) BETWEEN %s AND %s)
			ORDER BY COALESCE(i.next_service, i.install_date) ASC LIMIT 8",
			$until,
			$today,
			$until
		)
	); // phpcs:ignore
	?>
	<section class="amro-card amro-grow1">
		<div class="amro-card-head"><h2>Service &amp; Warranty Due</h2><a class="amro-link" href="<?php echo esc_url( amro_url( 'amro-installations', array( 'tab' => 'due' ) ) ); ?>">All →</a></div>
		<?php if ( ! $due ) : ?>
			<p class="amro-empty">Nothing due in the next <?php echo esc_html( $days ); ?> days.</p>
		<?php endif; ?>
		<?php
		foreach ( $due as $d ) :
			$w     = amro_warranty_status( $d->install_date, $d->warranty_months );
			$is_sv = $d->next_service && $d->next_service <= $until;
			$when  = $is_sv ? $d->next_service : $w[2];
			$label = $when < $today ? 'Overdue' : ( $when === $today ? 'Today' : amro_date( $when, 'j M' ) );
			?>
			<div class="amro-listrow amro-listrow-stack">
				<div class="amro-listrow"><strong><?php echo esc_html( $d->cname ); ?></strong><span class="<?php echo $when <= $today ? 'amro-red' : 'amro-warn'; ?>"><?php echo esc_html( $label ); ?></span></div>
				<span class="amro-muted"><?php echo esc_html( ( $is_sv ? 'Filter service' : 'Warranty expires' ) . ' · ' . $d->model . ( $d->phone ? ' · ' . $d->phone : '' ) ); ?></span>
			</div>
		<?php endforeach; ?>
	</section>
</div>

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$C    = amro_t( 'customers' );
$S    = amro_t( 'sales' );
$CP   = amro_t( 'customer_payments' );
$I    = amro_t( 'installations' );
$edit = amro_in_text( 'edit' );
$view = amro_in_int( 'view' );

/* ---------- Add / edit ---------- */
if ( '' !== $edit ) :
	$c = 'new' === $edit ? null : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $C WHERE id = %d", (int) $edit ) ); // phpcs:ignore
	amro_page_head( $c ? 'Edit Customer' : 'Add Customer', amro_btn( '← Back', $c ? amro_url( 'amro-customers', array( 'view' => $c->id ) ) : amro_url( 'amro-customers' ), 'secondary' ) );
	?>
	<section class="amro-card amro-narrow">
		<?php amro_form_open( 'amro_save_customer' ); ?>
			<input type="hidden" name="id" value="<?php echo esc_attr( $c ? $c->id : 0 ); ?>">
			<div class="amro-grid2">
				<div><label for="c-name">Name *</label><input id="c-name" name="name" required class="amro-input" value="<?php echo esc_attr( $c ? $c->name : '' ); ?>"></div>
				<div><label for="c-phone">Phone</label><input id="c-phone" name="phone" class="amro-input" value="<?php echo esc_attr( $c ? $c->phone : '' ); ?>" placeholder="03xx-xxxxxxx"></div>
				<div class="amro-span2"><label for="c-addr">Address</label><input id="c-addr" name="address" class="amro-input" value="<?php echo esc_attr( $c ? $c->address : '' ); ?>"></div>
				<?php if ( ! $c || current_user_can( 'amro_settings' ) ) : ?>
					<div><label for="c-open">Old balance (udhaar before this software)</label><input id="c-open" name="opening_balance" inputmode="decimal" class="amro-input" value="<?php echo esc_attr( $c ? (float) $c->opening_balance : 0 ); ?>"></div>
				<?php endif; ?>
			</div>
			<div class="amro-formbar">
				<button class="amro-btn amro-btn-primary" type="submit">Save Customer</button>
				<?php if ( $c && current_user_can( 'amro_settings' ) ) : ?>
					<a class="amro-del" data-confirm="Delete this customer?" href="<?php echo esc_url( amro_action_url( 'amro_delete_customer', array( 'id' => $c->id ) ) ); ?>">Delete customer</a>
				<?php endif; ?>
			</div>
		</form>
	</section>
	<?php
	return;
endif;

/* ---------- List (left) ---------- */
$q     = amro_in_text( 'q' );
$where = '1=1';
if ( '' !== $q ) {
	$like  = '%' . $wpdb->esc_like( $q ) . '%';
	$where = $wpdb->prepare( '(c.name LIKE %s OR c.phone LIKE %s OR c.address LIKE %s)', $like, $like, $like );
}
$only_due = amro_in_int( 'due' );
$list     = $wpdb->get_results( 'SELECT * FROM (SELECT c.*, ' . amro_customer_balance_sql() . " AS balance FROM $C c WHERE $where) x " . ( $only_due ? 'WHERE balance > 0.009 ' : '' ) . 'ORDER BY ' . ( $only_due ? 'balance DESC' : 'name ASC' ) . ' LIMIT 500' ); // phpcs:ignore
if ( ! $view && $list ) {
	$view = (int) $list[0]->id;
}

amro_page_head( 'Customers', amro_btn( '+ Add Customer', amro_url( 'amro-customers', array( 'edit' => 'new' ) ) ) );
?>
<div class="amro-row amro-align-start">
	<section class="amro-card amro-grow1 amro-custlist">
		<form method="get" class="amro-filters-plain">
			<input type="hidden" name="page" value="amro-customers">
			<label class="screen-reader-text" for="c-q">Search customers</label>
			<input id="c-q" type="search" name="q" class="amro-input amro-grow1" value="<?php echo esc_attr( $q ); ?>" placeholder="Search name or phone…">
		</form>
		<div class="amro-chips amro-chips-sm">
			<a class="amro-chip <?php echo $only_due ? '' : 'is-on'; ?>" href="<?php echo esc_url( amro_url( 'amro-customers', array( 'q' => $q ) ) ); ?>">All</a>
			<a class="amro-chip <?php echo $only_due ? 'is-on' : ''; ?>" href="<?php echo esc_url( amro_url( 'amro-customers', array( 'q' => $q, 'due' => 1 ) ) ); ?>">With udhaar</a>
		</div>
		<?php if ( ! $list ) : ?>
			<p class="amro-empty">No customers found.</p>
		<?php endif; ?>
		<?php foreach ( $list as $c ) : ?>
			<a class="amro-custrow <?php echo (int) $c->id === $view ? 'is-on' : ''; ?>" href="<?php echo esc_url( amro_url( 'amro-customers', array( 'view' => $c->id, 'q' => $q, 'due' => $only_due ? 1 : false ) ) ); ?>">
				<span><strong><?php echo esc_html( $c->name ); ?></strong><small><?php echo esc_html( $c->phone ); ?></small></span>
				<span class="<?php echo $c->balance > 0.009 ? 'amro-red' : 'amro-green'; ?>"><?php echo $c->balance > 0.009 ? esc_html( amro_money( $c->balance ) ) : 'Clear'; ?></span>
			</a>
		<?php endforeach; ?>
	</section>

	<?php
	$c = $view ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $C WHERE id = %d", $view ) ) : null; // phpcs:ignore
	if ( $c ) :
		$balance  = amro_customer_balance( $c->id );
		$plants   = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $I WHERE customer_id = %d ORDER BY install_date DESC", $c->id ) ); // phpcs:ignore
		$ledger   = array();
		if ( (float) $c->opening_balance ) {
			$ledger[] = array( substr( $c->created_at, 0, 10 ), 'Old balance', (float) $c->opening_balance, 0, '', 0 );
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT id, invoice_no, sale_date, total FROM $S WHERE customer_id = %d", $c->id ) ) as $s ) { // phpcs:ignore
			$ledger[] = array( substr( $s->sale_date, 0, 10 ), 'Invoice ' . $s->invoice_no, (float) $s->total, 0, add_query_arg( array( 'action' => 'amro_invoice', 'id' => $s->id ), admin_url( 'admin-post.php' ) ), 1 );
		}
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $CP WHERE customer_id = %d", $c->id ) ) as $p ) { // phpcs:ignore
			$ledger[] = array( $p->pay_date, $p->note, 0, (float) $p->amount, $p->sale_id ? '' : 'pay:' . $p->id, 2 );
		}
		usort(
			$ledger,
			function ( $a, $b ) {
				return strcmp( $a[0], $b[0] ) ?: $a[5] - $b[5];
			}
		);
		?>
		<section class="amro-grow2 amro-stack">
			<div class="amro-card amro-custhead">
				<div>
					<h2 class="amro-h2big"><?php echo esc_html( $c->name ); ?></h2>
					<p class="amro-muted"><?php echo esc_html( trim( $c->phone . ' · ' . $c->address, ' ·' ) ); ?></p>
					<?php foreach ( $plants as $pl ) : ?>
						<p class="amro-muted amro-small">Installed: <?php echo esc_html( $pl->model . ' · ' . amro_date( $pl->install_date ) ); ?></p>
					<?php endforeach; ?>
					<p class="amro-small"><a href="<?php echo esc_url( amro_url( 'amro-customers', array( 'edit' => $c->id ) ) ); ?>">Edit details</a></p>
				</div>
				<div class="amro-right">
					<span class="amro-label">Udhaar Balance</span>
					<div class="amro-balance <?php echo $balance > 0.009 ? 'amro-red' : 'amro-green'; ?>"><?php echo $balance > 0.009 ? esc_html( amro_money( $balance ) ) : ( $balance < -0.009 ? esc_html( 'Advance ' . amro_money( -$balance ) ) : 'Clear' ); ?></div>
					<?php amro_form_open( 'amro_receive_payment', 'class="amro-payform"' ); ?>
						<input type="hidden" name="customer_id" value="<?php echo esc_attr( $c->id ); ?>">
						<label class="screen-reader-text" for="rp-amt">Amount</label>
						<input id="rp-amt" name="amount" inputmode="decimal" class="amro-input amro-input-sm" placeholder="Amount" required>
						<label class="screen-reader-text" for="rp-date">Date</label>
						<input id="rp-date" type="date" name="pay_date" class="amro-input amro-input-sm" value="<?php echo esc_attr( amro_today() ); ?>">
						<button class="amro-btn amro-btn-green" type="submit">Receive Payment</button>
					</form>
				</div>
			</div>

			<div class="amro-card">
				<div class="amro-card-head"><h2>Purchase History &amp; Ledger</h2><a class="amro-link amro-noprint" href="#" onclick="window.print();return false;">Print statement</a></div>
				<div class="amro-scroll">
					<table class="amro-table">
						<thead><tr><th>Date</th><th>Detail</th><th class="num">Debit</th><th class="num">Paid</th><th class="num">Balance</th></tr></thead>
						<tbody>
						<?php if ( ! $ledger ) : ?>
							<tr><td colspan="5" class="amro-empty">No transactions yet.</td></tr>
						<?php endif; ?>
						<?php
						$run = 0;
						foreach ( $ledger as $l ) :
							$run += $l[2] - $l[3];
							?>
							<tr>
								<td class="amro-muted amro-nowrap"><?php echo esc_html( amro_date( $l[0] ) ); ?></td>
								<td>
									<?php if ( $l[4] && 0 !== strpos( $l[4], 'pay:' ) ) : ?>
										<a target="_blank" href="<?php echo esc_url( $l[4] ); ?>"><?php echo esc_html( $l[1] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $l[1] ); ?>
										<?php if ( $l[4] && current_user_can( 'amro_settings' ) ) : ?>
											<a class="amro-del amro-small amro-noprint" data-confirm="Remove this payment?" href="<?php echo esc_url( amro_action_url( 'amro_delete_payment', array( 'id' => (int) substr( $l[4], 4 ) ) ) ); ?>">remove</a>
										<?php endif; ?>
									<?php endif; ?>
								</td>
								<td class="num"><?php echo $l[2] ? esc_html( amro_money( $l[2] ) ) : ''; ?></td>
								<td class="num amro-green"><?php echo $l[3] ? esc_html( amro_money( $l[3] ) ) : ''; ?></td>
								<td class="num"><strong><?php echo esc_html( amro_money( $run ) ); ?></strong></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</section>
	<?php else : ?>
		<section class="amro-card amro-grow2"><p class="amro-empty">Add a customer to see their history and udhaar here.</p></section>
	<?php endif; ?>
</div>

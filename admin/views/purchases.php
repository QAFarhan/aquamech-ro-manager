<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$SU = amro_t( 'suppliers' );
$PU = amro_t( 'purchases' );
$PI = amro_t( 'purchase_items' );
$SP = amro_t( 'supplier_payments' );
$P  = amro_t( 'products' );

$suppliers = $wpdb->get_results( 'SELECT s.*, ' . amro_supplier_balance_sql() . " AS balance FROM $SU s ORDER BY s.name" ); // phpcs:ignore
$sid       = amro_in_int( 'supplier' );

/* ---------- Supplier ledger ---------- */
if ( $sid ) :
	$s = $wpdb->get_row( $wpdb->prepare( 'SELECT s.*, ' . amro_supplier_balance_sql() . " AS balance FROM $SU s WHERE s.id = %d", $sid ) ); // phpcs:ignore
	if ( ! $s ) {
		echo '<p>Supplier not found.</p>';
		return;
	}
	$ledger = array();
	if ( (float) $s->opening_balance ) {
		$ledger[] = array( substr( $s->created_at, 0, 10 ), 'Old balance', (float) $s->opening_balance, 0, 0 );
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $PU WHERE supplier_id = %d", $sid ) ) as $p ) { // phpcs:ignore
		$ledger[] = array( $p->purchase_date, 'Purchase bill ' . ( $p->bill_no ? $p->bill_no : '#' . $p->id ), (float) $p->total, 0, 1 );
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $SP WHERE supplier_id = %d", $sid ) ) as $p ) { // phpcs:ignore
		$ledger[] = array( $p->pay_date, $p->note, 0, (float) $p->amount, 2 );
	}
	usort(
		$ledger,
		function ( $a, $b ) {
			return strcmp( $a[0], $b[0] ) ?: $a[4] - $b[4];
		}
	);
	amro_page_head( $s->name, amro_btn( '← All suppliers', amro_url( 'amro-purchases' ), 'secondary' ), trim( $s->phone . ' · ' . $s->city, ' ·' ) );
	?>
	<div class="amro-row amro-align-start">
		<section class="amro-card amro-grow2">
			<div class="amro-card-head"><h2>Supplier Ledger</h2><a class="amro-link amro-noprint" href="#" onclick="window.print();return false;">Print</a></div>
			<div class="amro-scroll"><table class="amro-table">
				<thead><tr><th>Date</th><th>Detail</th><th class="num">Bill</th><th class="num">Paid</th><th class="num">Payable</th></tr></thead>
				<tbody>
				<?php
				$run = 0;
				foreach ( $ledger as $l ) :
					$run += $l[2] - $l[3];
					?>
					<tr><td class="amro-muted amro-nowrap"><?php echo esc_html( amro_date( $l[0] ) ); ?></td><td><?php echo esc_html( $l[1] ); ?></td>
					<td class="num"><?php echo $l[2] ? esc_html( amro_money( $l[2] ) ) : ''; ?></td><td class="num amro-green"><?php echo $l[3] ? esc_html( amro_money( $l[3] ) ) : ''; ?></td>
					<td class="num"><strong><?php echo esc_html( amro_money( $run ) ); ?></strong></td></tr>
				<?php endforeach; ?>
				<?php if ( ! $ledger ) : ?><tr><td colspan="5" class="amro-empty">No transactions yet.</td></tr><?php endif; ?>
				</tbody>
			</table></div>
		</section>
		<aside class="amro-card amro-grow1 amro-formcard">
			<span class="amro-label">Payable</span>
			<div class="amro-balance <?php echo $s->balance > 0.009 ? 'amro-red' : 'amro-green'; ?>"><?php echo $s->balance > 0.009 ? esc_html( amro_money( $s->balance ) ) : 'Clear'; ?></div>
			<h2>Make Payment</h2>
			<?php amro_form_open( 'amro_pay_supplier' ); ?>
				<input type="hidden" name="supplier_id" value="<?php echo esc_attr( $sid ); ?>">
				<div class="amro-field"><label for="sp-a">Amount</label><input id="sp-a" name="amount" inputmode="decimal" required class="amro-input"></div>
				<div class="amro-field"><label for="sp-d">Date</label><input id="sp-d" type="date" name="pay_date" class="amro-input" value="<?php echo esc_attr( amro_today() ); ?>"></div>
				<div class="amro-field"><label for="sp-n">Note</label><input id="sp-n" name="note" class="amro-input" placeholder="Cash / bank transfer / cheque no."></div>
				<button class="amro-btn amro-btn-primary amro-btn-block" type="submit">Save Payment</button>
			</form>
			<details class="amro-more"><summary>Edit supplier</summary>
				<?php amro_form_open( 'amro_save_supplier' ); ?>
					<input type="hidden" name="id" value="<?php echo esc_attr( $s->id ); ?>">
					<div class="amro-field"><label for="es-n">Name</label><input id="es-n" name="name" class="amro-input" value="<?php echo esc_attr( $s->name ); ?>"></div>
					<div class="amro-grid2">
						<div><label for="es-p">Phone</label><input id="es-p" name="phone" class="amro-input" value="<?php echo esc_attr( $s->phone ); ?>"></div>
						<div><label for="es-c">City</label><input id="es-c" name="city" class="amro-input" value="<?php echo esc_attr( $s->city ); ?>"></div>
					</div>
					<div class="amro-field"><label for="es-o">Old balance</label><input id="es-o" name="opening_balance" class="amro-input" value="<?php echo esc_attr( (float) $s->opening_balance ); ?>"></div>
					<button class="amro-btn amro-btn-secondary" type="submit">Update</button>
				</form>
			</details>
		</aside>
	</div>
	<?php
	return;
endif;

/* ---------- Main purchases screen ---------- */
$products = amro_get_products( true );
amro_page_head( 'Purchases & Suppliers' );
?>
<div class="amro-supcards">
	<?php foreach ( $suppliers as $s ) : ?>
		<div class="amro-card amro-supcard">
			<strong><?php echo esc_html( $s->name ); ?></strong>
			<small class="amro-muted"><?php echo esc_html( trim( $s->phone . ' · ' . $s->city, ' ·' ) ); ?></small>
			<div class="amro-listrow">
				<div><span class="amro-label">Payable</span><div class="amro-supbal <?php echo $s->balance > 0.009 ? 'amro-red' : 'amro-green'; ?>"><?php echo $s->balance > 0.009 ? esc_html( amro_money( $s->balance ) ) : 'Clear'; ?></div></div>
				<a class="amro-link" href="<?php echo esc_url( amro_url( 'amro-purchases', array( 'supplier' => $s->id ) ) ); ?>">Pay / Ledger →</a>
			</div>
		</div>
	<?php endforeach; ?>
	<details class="amro-card amro-supcard amro-addsup" <?php echo $suppliers ? '' : 'open'; ?>>
		<summary>+ Add Supplier</summary>
		<?php amro_form_open( 'amro_save_supplier' ); ?>
			<input name="name" class="amro-input" required placeholder="Supplier name *" aria-label="Supplier name">
			<div class="amro-grid2">
				<input name="phone" class="amro-input" placeholder="Phone" aria-label="Phone">
				<input name="city" class="amro-input" placeholder="City" aria-label="City">
			</div>
			<input name="opening_balance" class="amro-input" placeholder="Old balance we owe (optional)" aria-label="Old balance">
			<button class="amro-btn amro-btn-primary" type="submit">Save Supplier</button>
		</form>
	</details>
</div>

<section class="amro-card">
	<h2>New Purchase Entry</h2>
	<?php if ( ! $suppliers || ! $products ) : ?>
		<p class="amro-empty">Add at least one supplier and one product first.</p>
	<?php else : ?>
		<?php amro_form_open( 'amro_save_purchase', 'id="amro-purchase-form"' ); ?>
			<div class="amro-grid3">
				<div><label for="pu-s">Supplier *</label><select id="pu-s" name="supplier_id" class="amro-input" required><option value="">Select…</option><?php foreach ( $suppliers as $s ) : ?><option value="<?php echo esc_attr( $s->id ); ?>"><?php echo esc_html( $s->name ); ?></option><?php endforeach; ?></select></div>
				<div><label for="pu-b">Bill No.</label><input id="pu-b" name="bill_no" class="amro-input"></div>
				<div><label for="pu-d">Date</label><input id="pu-d" type="date" name="purchase_date" class="amro-input" value="<?php echo esc_attr( amro_today() ); ?>"></div>
			</div>
			<div class="amro-scroll">
				<table class="amro-table amro-itemtable">
					<thead><tr><th>Product</th><th class="num">Qty</th><th class="num">Purchase Price</th><th class="num">Total</th><th></th></tr></thead>
					<tbody id="amro-pitems"></tbody>
				</table>
			</div>
			<template id="amro-prow">
				<tr>
					<td><select name="product_id[]" class="amro-input amro-p-prod" aria-label="Product"><option value="">Select product…</option><?php foreach ( $products as $p ) : ?><option value="<?php echo esc_attr( $p->id ); ?>" data-price="<?php echo esc_attr( (float) $p->purchase_price ); ?>"><?php echo esc_html( $p->name . ' (stock ' . (int) $p->stock . ')' ); ?></option><?php endforeach; ?></select></td>
					<td class="num"><input name="qty[]" type="number" min="1" value="1" class="amro-input amro-input-sm amro-p-qty" aria-label="Quantity"></td>
					<td class="num"><input name="price[]" inputmode="decimal" value="0" class="amro-input amro-input-sm amro-p-price" aria-label="Purchase price"></td>
					<td class="num amro-p-total"><strong>0</strong></td>
					<td><button type="button" class="amro-x amro-p-del" aria-label="Remove row">×</button></td>
				</tr>
			</template>
			<p><button type="button" class="amro-link amro-btnlink" id="amro-padd">+ Add item</button></p>
			<div class="amro-formbar amro-wrap">
				<div class="amro-inline-sums">
					<span>Total: <strong id="amro-ptotal">0</strong></span>
					<label for="pu-paid">Paid now</label><input id="pu-paid" name="paid" inputmode="decimal" class="amro-input amro-input-sm" value="0">
					<span class="amro-red">Payable: <strong id="amro-ppayable">0</strong></span>
				</div>
				<button class="amro-btn amro-btn-primary" type="submit">Save &amp; Update Stock</button>
			</div>
		</form>
	<?php endif; ?>
</section>

<?php
$recent = $wpdb->get_results( "SELECT pu.*, su.name sname, (SELECT GROUP_CONCAT(CONCAT(pi.qty, '× ', p.name) SEPARATOR ', ') FROM $PI pi LEFT JOIN $P p ON p.id = pi.product_id WHERE pi.purchase_id = pu.id) items FROM $PU pu LEFT JOIN $SU su ON su.id = pu.supplier_id ORDER BY pu.purchase_date DESC, pu.id DESC LIMIT 15" ); // phpcs:ignore
?>
<section class="amro-card">
	<h2>Recent Purchases</h2>
	<div class="amro-scroll"><table class="amro-table">
		<thead><tr><th>Date</th><th>Bill</th><th>Supplier</th><th>Items</th><th class="num">Amount</th><?php if ( current_user_can( 'amro_settings' ) ) : ?><th></th><?php endif; ?></tr></thead>
		<tbody>
		<?php if ( ! $recent ) : ?><tr><td colspan="6" class="amro-empty">No purchases yet.</td></tr><?php endif; ?>
		<?php foreach ( $recent as $r ) : ?>
			<tr>
				<td class="amro-muted amro-nowrap"><?php echo esc_html( amro_date( $r->purchase_date ) ); ?></td>
				<td><strong><?php echo esc_html( $r->bill_no ? $r->bill_no : '#' . $r->id ); ?></strong></td>
				<td><?php echo esc_html( $r->sname ); ?></td>
				<td class="amro-muted amro-clip"><?php echo esc_html( $r->items ); ?></td>
				<td class="num"><strong><?php echo esc_html( amro_money( $r->total ) ); ?></strong></td>
				<?php if ( current_user_can( 'amro_settings' ) ) : ?>
					<td><a class="amro-del" data-confirm="Delete this purchase? Its stock will be removed again." href="<?php echo esc_url( amro_action_url( 'amro_delete_purchase', array( 'id' => $r->id ) ) ); ?>">Delete</a></td>
				<?php endif; ?>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table></div>
</section>

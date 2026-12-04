<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$I     = amro_t( 'installations' );
$C     = amro_t( 'customers' );
$L     = amro_t( 'service_logs' );
$today = amro_today();
$days  = (int) amro_settings()['reminder_days'];
$until = gmdate( 'Y-m-d', strtotime( $today . " +$days days" ) );
$month = amro_add_months( $today, 1 );
$tab   = amro_in_text( 'tab', 'all' );
$q     = amro_in_text( 'q' );

$where = '1=1';
if ( 'due' === $tab ) {
	$where = $wpdb->prepare( 'i.next_service IS NOT NULL AND i.next_service <= %s', $until );
} elseif ( 'expiring' === $tab ) {
	$where = $wpdb->prepare( 'DATE_ADD(i.install_date, INTERVAL i.warranty_months MONTH) BETWEEN %s AND %s', $today, $month );
} elseif ( 'expired' === $tab ) {
	$where = $wpdb->prepare( 'DATE_ADD(i.install_date, INTERVAL i.warranty_months MONTH) < %s', $today );
}
if ( '' !== $q ) {
	$like   = '%' . $wpdb->esc_like( $q ) . '%';
	$where .= $wpdb->prepare( ' AND (c.name LIKE %s OR c.phone LIKE %s OR i.model LIKE %s OR i.address LIKE %s)', $like, $like, $like, $like );
}
$order = 'due' === $tab ? 'i.next_service ASC' : 'i.install_date DESC, i.id DESC';
$rows  = $wpdb->get_results( "SELECT i.*, c.name cname, c.phone FROM $I i LEFT JOIN $C c ON c.id = i.customer_id WHERE $where ORDER BY $order LIMIT 500" ); // phpcs:ignore

$edit_id   = amro_in_int( 'edit' );
$e         = $edit_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $I WHERE id = %d", $edit_id ) ) : null; // phpcs:ignore
$customers = amro_get_customers();
$plants    = amro_get_products( true );
$sel_cust  = $e ? (int) $e->customer_id : amro_in_int( 'customer' );

amro_page_head( 'RO Plant Installations' );
?>
<div class="amro-row amro-align-start">
	<section class="amro-grow3 amro-stack">
		<div class="amro-chips">
			<?php
			$tabs = array( 'all' => 'All', 'due' => 'Service Due', 'expiring' => 'Warranty Expiring', 'expired' => 'Warranty Expired' );
			foreach ( $tabs as $k => $label ) :
				?>
				<a class="amro-chip <?php echo $tab === $k ? 'is-on' : ''; ?>" href="<?php echo esc_url( amro_url( 'amro-installations', array( 'tab' => $k, 'q' => $q ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
			<form method="get" class="amro-inline-search">
				<input type="hidden" name="page" value="amro-installations"><input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<label class="screen-reader-text" for="i-q">Search</label>
				<input id="i-q" type="search" name="q" class="amro-input" placeholder="Search customer, phone, area…" value="<?php echo esc_attr( $q ); ?>">
			</form>
		</div>
		<div class="amro-card amro-scroll">
			<table class="amro-table">
				<thead><tr><th>Customer</th><th>Model</th><th>Installed</th><th>Warranty</th><th>Next Service</th><th class="num">Charges</th><th>Actions</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="7" class="amro-empty">No installations here.</td></tr>
				<?php endif; ?>
				<?php
				$wk = array( 'active' => 'green', 'soon' => 'yellow', 'expired' => 'grey' );
				foreach ( $rows as $r ) :
					$w   = amro_warranty_status( $r->install_date, $r->warranty_months );
					$ns  = $r->next_service;
					$cls = ! $ns ? 'amro-muted' : ( $ns <= $today ? 'amro-red' : ( $ns <= $until ? 'amro-warn' : 'amro-muted' ) );
					?>
					<tr>
						<td><a href="<?php echo esc_url( amro_url( 'amro-customers', array( 'view' => $r->customer_id ) ) ); ?>"><strong><?php echo esc_html( $r->cname ); ?></strong></a><br><small class="amro-muted"><?php echo esc_html( trim( $r->phone . ' · ' . $r->address, ' ·' ) ); ?></small></td>
						<td><?php echo esc_html( $r->model ); ?></td>
						<td class="amro-muted amro-nowrap"><?php echo esc_html( amro_date( $r->install_date ) ); ?></td>
						<td><?php echo amro_badge( $w[1], $wk[ $w[0] ] ); // phpcs:ignore ?><br><small class="amro-muted">till <?php echo esc_html( amro_date( $w[2] ) ); ?></small></td>
						<td class="<?php echo esc_attr( $cls ); ?> amro-nowrap"><strong><?php echo esc_html( $ns ? ( $ns === $today ? 'Today' : amro_date( $ns ) ) : '—' ); ?></strong></td>
						<td class="num"><?php echo esc_html( amro_money( $r->charges ) ); ?></td>
						<td class="amro-nowrap">
							<?php if ( $r->service_months ) : ?>
								<a data-confirm="Mark service done today for <?php echo esc_attr( $r->cname ); ?>?" class="amro-confirm" href="<?php echo esc_url( amro_action_url( 'amro_mark_serviced', array( 'id' => $r->id ) ) ); ?>">Serviced ✓</a> ·
							<?php endif; ?>
							<a href="<?php echo esc_url( amro_url( 'amro-installations', array( 'edit' => $r->id, 'tab' => $tab ) ) ); ?>">Edit</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</section>

	<aside class="amro-card amro-grow1 amro-formcard">
		<h2><?php echo $e ? 'Edit Installation' : 'New Installation'; ?></h2>
		<?php amro_form_open( 'amro_save_installation', 'id="amro-inst-form"' ); ?>
			<input type="hidden" name="id" value="<?php echo esc_attr( $e ? $e->id : 0 ); ?>">
			<div class="amro-field"><label for="in-c">Customer *</label>
				<select id="in-c" name="customer_id" class="amro-input" required>
					<option value="">Select customer…</option>
					<?php foreach ( $customers as $c ) : ?>
						<option value="<?php echo esc_attr( $c->id ); ?>" data-address="<?php echo esc_attr( $c->address ); ?>" <?php selected( $sel_cust, (int) $c->id ); ?>><?php echo esc_html( $c->name . ( $c->phone ? ' · ' . $c->phone : '' ) ); ?></option>
					<?php endforeach; ?>
				</select>
				<small><a href="<?php echo esc_url( amro_url( 'amro-customers', array( 'edit' => 'new' ) ) ); ?>">+ Add new customer</a></small>
			</div>
			<div class="amro-field"><label for="in-p">RO plant model</label>
				<select id="in-p" name="product_id" class="amro-input">
					<option value="0">— Type model below —</option>
					<?php foreach ( $plants as $p ) : ?>
						<option value="<?php echo esc_attr( $p->id ); ?>" <?php selected( $e ? (int) $e->product_id : 0, (int) $p->id ); ?>><?php echo esc_html( $p->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<input name="model" class="amro-input amro-mt" aria-label="Model name" placeholder="Model name (optional if selected above)" value="<?php echo esc_attr( $e ? $e->model : '' ); ?>">
			</div>
			<div class="amro-field"><label for="in-a">Installation address</label><input id="in-a" name="address" class="amro-input" value="<?php echo esc_attr( $e ? $e->address : '' ); ?>" placeholder="House, street, area"></div>
			<div class="amro-grid2">
				<div><label for="in-d">Install date</label><input id="in-d" type="date" name="install_date" class="amro-input" value="<?php echo esc_attr( $e ? $e->install_date : $today ); ?>"></div>
				<div><label for="in-w">Warranty (months)</label><input id="in-w" type="number" min="0" name="warranty_months" class="amro-input" value="<?php echo esc_attr( $e ? $e->warranty_months : 12 ); ?>"></div>
				<div><label for="in-s">Service every (months)</label><input id="in-s" type="number" min="0" name="service_months" class="amro-input" value="<?php echo esc_attr( $e ? $e->service_months : 3 ); ?>"></div>
				<div><label for="in-ch">Install charges</label><input id="in-ch" inputmode="decimal" name="charges" class="amro-input" value="<?php echo esc_attr( $e ? (float) $e->charges : 0 ); ?>"></div>
				<?php if ( $e ) : ?>
					<div class="amro-span2"><label for="in-n">Next service date</label><input id="in-n" type="date" name="next_service" class="amro-input" value="<?php echo esc_attr( $e->next_service ); ?>"></div>
				<?php endif; ?>
			</div>
			<div class="amro-field"><label for="in-t">Technician</label><input id="in-t" name="technician" class="amro-input" value="<?php echo esc_attr( $e ? $e->technician : '' ); ?>"></div>
			<div class="amro-field"><label for="in-no">Notes</label><textarea id="in-no" name="notes" rows="2" class="amro-input" placeholder="Water TDS, remarks"><?php echo esc_textarea( $e ? $e->notes : '' ); ?></textarea></div>
			<button class="amro-btn amro-btn-primary amro-btn-block" type="submit">Save Installation</button>
			<p class="amro-small amro-muted">Warranty expiry and service reminders are calculated automatically. Charge the customer by adding an "Installation Charges" service item in POS.</p>
			<?php if ( $e ) : ?>
				<p class="amro-formbar">
					<a href="<?php echo esc_url( amro_url( 'amro-installations' ) ); ?>">Cancel edit</a>
					<?php if ( current_user_can( 'amro_settings' ) ) : ?>
						<a class="amro-del" data-confirm="Delete this installation?" href="<?php echo esc_url( amro_action_url( 'amro_delete_installation', array( 'id' => $e->id ) ) ); ?>">Delete</a>
					<?php endif; ?>
				</p>
				<?php
				$logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $L WHERE installation_id = %d ORDER BY service_date DESC LIMIT 10", $e->id ) ); // phpcs:ignore
				if ( $logs ) :
					?>
					<h3>Service history</h3>
					<?php foreach ( $logs as $lg ) : ?>
						<div class="amro-listrow"><span><?php echo esc_html( $lg->note ); ?></span><span class="amro-muted"><?php echo esc_html( amro_date( $lg->service_date ) ); ?></span></div>
					<?php endforeach; ?>
				<?php endif; ?>
			<?php endif; ?>
		</form>
	</aside>
</div>

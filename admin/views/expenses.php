<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$E     = amro_t( 'expenses' );
$month = amro_in_text( 'month', current_time( 'Y-m' ) );
if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
	$month = current_time( 'Y-m' );
}
$from = $month . '-01';
$to   = gmdate( 'Y-m-t', strtotime( $from ) );
$cats = amro_lines( amro_settings()['expense_categories'] );

$by    = $wpdb->get_results( $wpdb->prepare( "SELECT category, SUM(amount) amt FROM $E WHERE expense_date BETWEEN %s AND %s GROUP BY category ORDER BY amt DESC", $from, $to ) ); // phpcs:ignore
$total = array_sum( wp_list_pluck( $by, 'amt' ) );
$max   = $by ? max( wp_list_pluck( $by, 'amt' ) ) : 1;
$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $E WHERE expense_date BETWEEN %s AND %s ORDER BY expense_date DESC, id DESC", $from, $to ) ); // phpcs:ignore

$months = array();
for ( $i = 0; $i < 12; $i++ ) {
	$ts                           = strtotime( current_time( 'Y-m-01' ) . " -$i months" );
	$months[ gmdate( 'Y-m', $ts ) ] = date_i18n( 'F Y', $ts );
}
if ( ! isset( $months[ $month ] ) ) {
	$months[ $month ] = date_i18n( 'F Y', strtotime( $from ) );
}
ob_start();
?>
<form method="get" class="amro-inline-search"><input type="hidden" name="page" value="amro-expenses">
	<label class="screen-reader-text" for="ex-m">Month</label>
	<select id="ex-m" name="month" class="amro-input" onchange="this.form.submit()"><?php echo amro_options( $months, $month ); // phpcs:ignore ?></select>
</form>
<?php
amro_page_head( 'Expenses', ob_get_clean() );
?>
<div class="amro-row amro-align-start">
	<section class="amro-card amro-grow1 amro-formcard">
		<h2>Add Expense</h2>
		<?php amro_form_open( 'amro_save_expense' ); ?>
			<div class="amro-field"><label for="ex-c">Category</label><select id="ex-c" name="category" class="amro-input"><?php echo amro_options( array_combine( $cats, $cats ) ); // phpcs:ignore ?></select></div>
			<div class="amro-field"><label for="ex-a">Amount *</label><input id="ex-a" name="amount" inputmode="decimal" required class="amro-input" placeholder="0"></div>
			<div class="amro-field"><label for="ex-d">Date</label><input id="ex-d" type="date" name="expense_date" class="amro-input" value="<?php echo esc_attr( amro_today() ); ?>"></div>
			<div class="amro-field"><label for="ex-n">Note</label><input id="ex-n" name="note" class="amro-input" placeholder="Optional"></div>
			<button class="amro-btn amro-btn-primary amro-btn-block" type="submit">Save Expense</button>
			<?php if ( current_user_can( 'amro_settings' ) ) : ?>
				<p class="amro-small amro-muted">Edit the category list in <a href="<?php echo esc_url( amro_url( 'amro-settings' ) ); ?>">Settings</a>.</p>
			<?php endif; ?>
		</form>
	</section>

	<section class="amro-grow2 amro-stack">
		<div class="amro-card">
			<div class="amro-card-head"><h2><?php echo esc_html( $months[ $month ] ); ?> by Category</h2><strong class="amro-bigsum"><?php echo esc_html( amro_money( $total ) ); ?></strong></div>
			<?php if ( ! $by ) : ?><p class="amro-empty">No expenses this month.</p><?php endif; ?>
			<?php foreach ( $by as $b ) : ?>
				<div class="amro-hbar">
					<div class="amro-listrow"><strong><?php echo esc_html( $b->category ); ?></strong><span><?php echo esc_html( amro_money( $b->amt ) ); ?></span></div>
					<div class="amro-hbar-track"><div class="amro-hbar-fill" style="width: <?php echo esc_attr( round( $b->amt / $max * 100 ) ); ?>%"></div></div>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="amro-card">
			<h2>All Expenses</h2>
			<?php foreach ( $rows as $r ) : ?>
				<div class="amro-listrow amro-sep">
					<span><strong><?php echo esc_html( $r->category ); ?></strong> <span class="amro-muted">· <?php echo esc_html( trim( $r->note . ' · ' . amro_date( $r->expense_date, 'j M' ), ' ·' ) ); ?></span></span>
					<span class="amro-nowrap"><strong><?php echo esc_html( amro_money( $r->amount ) ); ?></strong>
						<a class="amro-x amro-del" aria-label="Delete expense" data-confirm="Delete this expense?" href="<?php echo esc_url( amro_action_url( 'amro_delete_expense', array( 'id' => $r->id ) ) ); ?>">×</a></span>
				</div>
			<?php endforeach; ?>
			<?php if ( ! $rows ) : ?><p class="amro-empty">Nothing recorded.</p><?php endif; ?>
		</div>
	</section>
</div>

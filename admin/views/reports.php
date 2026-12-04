<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$types = amro_report_types();
$type  = amro_in_text( 'report', 'profit' );
$type  = isset( $types[ $type ] ) ? $type : 'profit';
$from  = amro_in_date( 'from', current_time( 'Y-m-01' ) );
$to    = amro_in_date( 'to' );
if ( $from > $to ) {
	list( $from, $to ) = array( $to, $from );
}
$r     = amro_report( $type, $from, $to );
$p     = amro_report( 'profit', $from, $to );
$base  = array( 'report' => $type, 'from' => $from, 'to' => $to );

$actions  = '<a class="amro-btn amro-btn-secondary" href="#" onclick="window.print();return false;">Print / Save PDF</a>';
$actions .= amro_btn( 'Export Excel (CSV)', amro_action_url( 'amro_export_report', $base ) );
amro_page_head( 'Reports', $actions );

$today = amro_today();
$quick = array(
	'Today'      => array( $today, $today ),
	'This week'  => array( gmdate( 'Y-m-d', strtotime( 'monday this week', strtotime( $today ) ) ), $today ),
	'This month' => array( current_time( 'Y-m-01' ), $today ),
	'Last month' => array( gmdate( 'Y-m-01', strtotime( current_time( 'Y-m-01' ) . ' -1 month' ) ), gmdate( 'Y-m-t', strtotime( current_time( 'Y-m-01' ) . ' -1 month' ) ) ),
	'This year'  => array( current_time( 'Y-01-01' ), $today ),
);
?>
<div class="amro-chips amro-noprint">
	<?php foreach ( $types as $k => $label ) : ?>
		<a class="amro-chip <?php echo $type === $k ? 'is-on' : ''; ?>" href="<?php echo esc_url( amro_url( 'amro-reports', array_merge( $base, array( 'report' => $k ) ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</div>

<form class="amro-card amro-filters amro-noprint" method="get">
	<input type="hidden" name="page" value="amro-reports"><input type="hidden" name="report" value="<?php echo esc_attr( $type ); ?>">
	<div><label for="r-f">From</label><input id="r-f" type="date" name="from" class="amro-input" value="<?php echo esc_attr( $from ); ?>"></div>
	<div><label for="r-t">To</label><input id="r-t" type="date" name="to" class="amro-input" value="<?php echo esc_attr( $to ); ?>"></div>
	<button class="amro-btn amro-btn-dark" type="submit">Apply</button>
	<span class="amro-muted amro-quick">Quick:
		<?php
		$links = array();
		foreach ( $quick as $label => $d ) {
			$links[] = '<a href="' . esc_url( amro_url( 'amro-reports', array( 'report' => $type, 'from' => $d[0], 'to' => $d[1] ) ) ) . '">' . esc_html( $label ) . '</a>';
		}
		echo implode( ' · ', $links ); // phpcs:ignore
		?>
	</span>
</form>

<div class="amro-kpis">
	<div class="amro-kpi"><span>Net Sales</span><strong><?php echo esc_html( amro_money( $p['summary']['sales'] ) ); ?></strong></div>
	<div class="amro-kpi"><span>Gross Profit</span><strong><?php echo esc_html( amro_money( $p['summary']['gross'] ) ); ?></strong></div>
	<div class="amro-kpi"><span>Expenses</span><strong><?php echo esc_html( amro_money( $p['summary']['expenses'] ) ); ?></strong></div>
	<div class="amro-kpi"><span>Net Profit</span><strong class="<?php echo $p['summary']['net'] >= 0 ? 'amro-green' : 'amro-red'; ?>"><?php echo esc_html( amro_money( $p['summary']['net'] ) ); ?></strong></div>
</div>

<section class="amro-card amro-report">
	<h2><?php echo esc_html( amro_settings()['shop_name'] . ' — ' . $r['title'] ); ?></h2>
	<div class="amro-scroll">
		<table class="amro-table">
			<thead><tr>
				<?php foreach ( $r['cols'] as $i => $c ) : ?>
					<th class="<?php echo in_array( $r['types'][ $i ], array( 'money', 'int' ), true ) ? 'num' : ''; ?>"><?php echo esc_html( $c ); ?></th>
				<?php endforeach; ?>
			</tr></thead>
			<tbody>
				<?php if ( ! $r['rows'] ) : ?>
					<tr><td colspan="<?php echo count( $r['cols'] ); ?>" class="amro-empty">No data for this period.</td></tr>
				<?php endif; ?>
				<?php foreach ( $r['rows'] as $row ) : ?>
					<tr>
						<?php foreach ( $row as $i => $cell ) : ?>
							<td class="<?php echo in_array( $r['types'][ $i ], array( 'money', 'int' ), true ) ? 'num' : ''; ?><?php echo is_numeric( $cell ) && 'money' === $r['types'][ $i ] && $cell < 0 ? ' amro-red' : ''; ?>"><?php echo esc_html( amro_report_cell( $cell, $r['types'][ $i ] ) ); ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<?php if ( $r['total'] && $r['rows'] ) : ?>
				<tfoot><tr>
					<?php foreach ( $r['total'] as $i => $cell ) : ?>
						<th class="<?php echo in_array( $r['types'][ $i ], array( 'money', 'int' ), true ) ? 'num' : ''; ?>"><?php echo esc_html( 0 === $i ? $cell : amro_report_cell( $cell, $r['types'][ $i ] ) ); ?></th>
					<?php endforeach; ?>
				</tr></tfoot>
			<?php endif; ?>
		</table>
	</div>
</section>

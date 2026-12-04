<?php
/**
 * Standalone invoice page. Variables: $sale, $items, $customer, $received, $balance, $settings, $paper.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$self = add_query_arg( array( 'action' => 'amro_invoice', 'id' => $sale->id ), admin_url( 'admin-post.php' ) );
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $sale->invoice_no . ' – ' . $settings['shop_name'] ); ?></title>
<style>
	* { box-sizing: border-box; }
	body { margin: 0; background: #e9ebee; font-family: "Segoe UI", Arial, sans-serif; color: #111; }
	.bar { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; padding: 14px; background: #1d2327; }
	.bar a, .bar button { font: inherit; font-size: 14px; padding: 9px 16px; border-radius: 6px; border: 0; background: #fff; color: #1d2327; text-decoration: none; cursor: pointer; }
	.bar .primary { background: #0b6fa4; color: #fff; font-weight: 600; }
	.paper { background: #fff; margin: 20px auto; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
	.p80 { width: 80mm; padding: 4mm 3mm; font-family: "Courier New", monospace; font-size: 12px; }
	.pa4 { width: 210mm; min-height: 297mm; padding: 16mm; font-size: 13px; }
	.center { text-align: center; }
	.shop { font-family: "Segoe UI", Arial, sans-serif; font-weight: 700; }
	.p80 .shop { font-size: 17px; } .pa4 .shop { font-size: 24px; }
	.logo { max-height: 60px; max-width: 100%; display: block; margin: 0 auto 4px; }
	.pa4 .logo { margin: 0 0 6px; }
	.dash { border-top: 1px dashed #111; margin: 6px 0; }
	.row { display: flex; justify-content: space-between; gap: 8px; }
	table { width: 100%; border-collapse: collapse; }
	.p80 td, .p80 th { padding: 2px 0; vertical-align: top; }
	.pa4 th { background: #f0f2f5; text-align: left; padding: 8px; } .pa4 td { padding: 8px; border-bottom: 1px solid #ddd; }
	.r { text-align: right; } .b { font-weight: 700; } .big { font-size: 1.25em; }
	.pa4 .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0b6fa4; padding-bottom: 12px; margin-bottom: 14px; }
	.pa4 .sum { width: 300px; margin-left: auto; margin-top: 12px; }
	.pa4 .sum .row { padding: 4px 0; }
	@media print {
		body { background: #fff; }
		.bar { display: none; }
		.paper { margin: 0; box-shadow: none; }
		@page { margin: <?php echo '80mm' === $paper ? '0' : '10mm'; ?>; <?php echo '80mm' === $paper ? 'size: 80mm auto;' : 'size: A4;'; ?> }
		.pa4 { padding: 0; width: auto; min-height: 0; }
	}
</style>
</head>
<body>
<div class="bar">
	<button class="primary" onclick="window.print()">Print</button>
	<a href="<?php echo esc_url( add_query_arg( 'paper', '80mm' === $paper ? 'a4' : '80mm', $self ) ); ?>">Switch to <?php echo '80mm' === $paper ? 'A4' : '80mm thermal'; ?></a>
	<a href="<?php echo esc_url( amro_url( 'amro-pos' ) ); ?>">New Sale</a>
	<a href="<?php echo esc_url( amro_url( 'amro-sales' ) ); ?>">Sales History</a>
</div>

<?php if ( '80mm' === $paper ) : ?>
<div class="paper p80">
	<div class="center">
		<?php if ( $settings['logo'] ) : ?><img class="logo" src="<?php echo esc_url( $settings['logo'] ); ?>" alt=""><?php endif; ?>
		<div class="shop"><?php echo esc_html( $settings['shop_name'] ); ?></div>
		<?php if ( $settings['tagline'] ) : ?><div><?php echo esc_html( $settings['tagline'] ); ?></div><?php endif; ?>
		<?php if ( $settings['address'] ) : ?><div><?php echo esc_html( $settings['address'] ); ?></div><?php endif; ?>
		<?php if ( $settings['phone'] ) : ?><div>Ph: <?php echo esc_html( $settings['phone'] ); ?></div><?php endif; ?>
	</div>
	<div class="dash"></div>
	<div class="row"><span>Invoice: <?php echo esc_html( $sale->invoice_no ); ?></span><span><?php echo esc_html( amro_date( $sale->sale_date, 'd/m/Y' ) ); ?></span></div>
	<div class="row"><span>Customer: <?php echo esc_html( $customer ? $customer->name : 'Walk-in' ); ?></span><span><?php echo esc_html( amro_date( $sale->sale_date, 'g:i A' ) ); ?></span></div>
	<?php if ( $customer && $customer->phone ) : ?><div>Phone: <?php echo esc_html( $customer->phone ); ?></div><?php endif; ?>
	<div class="dash"></div>
	<table>
		<tr class="b"><td>Item</td><td class="r">Qty</td><td class="r">Amount</td></tr>
		<?php foreach ( $items as $it ) : ?>
			<tr><td colspan="3"><?php echo esc_html( $it->name ); ?></td></tr>
			<tr><td>@ <?php echo esc_html( amro_num( $it->price ) ); ?></td><td class="r"><?php echo esc_html( $it->qty ); ?></td><td class="r"><?php echo esc_html( amro_num( $it->line_total ) ); ?></td></tr>
		<?php endforeach; ?>
	</table>
	<div class="dash"></div>
	<div class="row"><span>Subtotal</span><span><?php echo esc_html( amro_num( $sale->subtotal ) ); ?></span></div>
	<?php if ( (float) $sale->discount > 0 ) : ?><div class="row"><span>Discount</span><span>-<?php echo esc_html( amro_num( $sale->discount ) ); ?></span></div><?php endif; ?>
	<div class="row b big"><span>TOTAL (<?php echo esc_html( $settings['currency'] ); ?>)</span><span><?php echo esc_html( amro_num( $sale->total ) ); ?></span></div>
	<div class="row"><span>Paid</span><span><?php echo esc_html( amro_num( $received ) ); ?></span></div>
	<?php if ( $customer ) : ?><div class="row b"><span>Account Balance</span><span><?php echo esc_html( amro_num( $balance ) ); ?></span></div><?php endif; ?>
	<?php if ( $settings['footer'] ) : ?>
		<div class="dash"></div>
		<div class="center b"><?php echo esc_html( $settings['footer'] ); ?></div>
	<?php endif; ?>
</div>
<?php else : ?>
<div class="paper pa4">
	<div class="head">
		<div>
			<?php if ( $settings['logo'] ) : ?><img class="logo" src="<?php echo esc_url( $settings['logo'] ); ?>" alt=""><?php endif; ?>
			<div class="shop"><?php echo esc_html( $settings['shop_name'] ); ?></div>
			<div><?php echo esc_html( $settings['tagline'] ); ?></div>
			<div><?php echo esc_html( $settings['address'] ); ?></div>
			<?php if ( $settings['phone'] ) : ?><div>Phone: <?php echo esc_html( $settings['phone'] ); ?></div><?php endif; ?>
		</div>
		<div class="r">
			<div class="shop" style="font-size:20px;color:#0b6fa4">INVOICE</div>
			<div><b><?php echo esc_html( $sale->invoice_no ); ?></b></div>
			<div><?php echo esc_html( amro_date( $sale->sale_date, 'd M Y, g:i A' ) ); ?></div>
		</div>
	</div>
	<div style="margin-bottom:14px"><b>Bill to:</b> <?php echo esc_html( $customer ? $customer->name : 'Walk-in customer' ); ?>
		<?php if ( $customer ) : ?><br><?php echo esc_html( trim( $customer->phone . ' · ' . $customer->address, ' ·' ) ); ?><?php endif; ?></div>
	<table>
		<thead><tr><th>#</th><th>Item</th><th class="r">Rate</th><th class="r">Qty</th><th class="r">Amount</th></tr></thead>
		<tbody>
		<?php foreach ( $items as $i => $it ) : ?>
			<tr><td><?php echo (int) $i + 1; ?></td><td><?php echo esc_html( $it->name ); ?></td><td class="r"><?php echo esc_html( amro_num( $it->price ) ); ?></td><td class="r"><?php echo esc_html( $it->qty ); ?></td><td class="r"><?php echo esc_html( amro_num( $it->line_total ) ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<div class="sum">
		<div class="row"><span>Subtotal</span><span><?php echo esc_html( amro_money( $sale->subtotal ) ); ?></span></div>
		<?php if ( (float) $sale->discount > 0 ) : ?><div class="row"><span>Discount</span><span>-<?php echo esc_html( amro_money( $sale->discount ) ); ?></span></div><?php endif; ?>
		<div class="row b big" style="border-top:1px solid #111;padding-top:6px"><span>Total</span><span><?php echo esc_html( amro_money( $sale->total ) ); ?></span></div>
		<div class="row"><span>Paid</span><span><?php echo esc_html( amro_money( $received ) ); ?></span></div>
		<?php if ( $customer ) : ?><div class="row b"><span>Account balance</span><span><?php echo esc_html( amro_money( $balance ) ); ?></span></div><?php endif; ?>
	</div>
	<?php if ( $sale->note ) : ?><p><b>Note:</b> <?php echo esc_html( $sale->note ); ?></p><?php endif; ?>
	<p class="center" style="margin-top:40px"><?php echo esc_html( $settings['footer'] ); ?></p>
</div>
<?php endif; ?>
<?php if ( amro_in_int( 'autoprint' ) ) : ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php endif; ?>
</body>
</html>

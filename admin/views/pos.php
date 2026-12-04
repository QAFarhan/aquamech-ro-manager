<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$products  = amro_get_products();
$customers = amro_get_customers();
$settings  = amro_settings();
$cats      = array_unique( array_merge( amro_lines( $settings['product_categories'] ), array_filter( wp_list_pluck( $products, 'category' ) ) ) );

$pdata = array();
foreach ( $products as $p ) {
	$pdata[] = array(
		'id'      => (int) $p->id,
		'name'    => $p->name,
		'code'    => $p->code,
		'cat'     => $p->category,
		'price'   => (float) $p->sale_price,
		'stock'   => (int) $p->stock,
		'min'     => (int) $p->min_stock,
		'service' => (int) $p->is_service,
	);
}
$cdata = array();
foreach ( $customers as $c ) {
	$cdata[ (int) $c->id ] = array( 'balance' => (float) $c->balance );
}

amro_page_head( 'New Sale', amro_btn( 'Sales History', amro_url( 'amro-sales' ), 'secondary' ) );
?>
<script>window.AMRO_POS = <?php echo wp_json_encode( array( 'products' => $pdata, 'customers' => $cdata ) ); ?>;</script>

<?php amro_form_open( 'amro_save_sale', 'id="amro-pos-form" autocomplete="off"' ); ?>
<input type="hidden" name="items" id="amro-items" value="">
<div class="amro-pos">
	<section class="amro-pos-products">
		<label class="screen-reader-text" for="amro-pos-search">Search products</label>
		<input type="search" id="amro-pos-search" class="amro-input amro-input-lg" placeholder="Search product, filter or spare part…">
		<div class="amro-chips" id="amro-pos-cats">
			<button type="button" class="amro-chip is-on" data-cat="">All</button>
			<?php foreach ( $cats as $c ) : ?>
				<button type="button" class="amro-chip" data-cat="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="amro-pgrid" id="amro-pos-grid">
			<?php if ( ! $products ) : ?>
				<p class="amro-empty">No products yet. <a href="<?php echo esc_url( amro_url( 'amro-products', array( 'edit' => 'new' ) ) ); ?>">Add your first product</a>.</p>
			<?php endif; ?>
		</div>
	</section>

	<aside class="amro-card amro-pos-cart">
		<div class="amro-field">
			<label for="amro-customer">Customer</label>
			<select name="customer_id" id="amro-customer" class="amro-input">
				<option value="0">Walk-in customer (cash only)</option>
				<option value="new">+ Add new customer</option>
				<?php foreach ( $customers as $c ) : ?>
					<option value="<?php echo esc_attr( $c->id ); ?>"><?php echo esc_html( $c->name . ( $c->phone ? ' · ' . $c->phone : '' ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<div id="amro-new-customer" class="amro-grid2" hidden>
				<input type="text" name="new_name" class="amro-input" placeholder="Name *" aria-label="New customer name">
				<input type="text" name="new_phone" class="amro-input" placeholder="Phone" aria-label="New customer phone">
				<input type="text" name="new_address" class="amro-input amro-span2" placeholder="Address" aria-label="New customer address">
			</div>
			<p class="amro-warn amro-small" id="amro-prev-balance" hidden></p>
		</div>

		<div id="amro-cart" class="amro-cart">
			<p class="amro-empty">Tap a product to add it</p>
		</div>

		<div class="amro-totals">
			<div><span>Subtotal</span><span id="amro-subtotal">0</span></div>
			<div><label for="amro-discount">Discount (<?php echo esc_html( $settings['currency'] ); ?>)</label><input type="text" inputmode="decimal" name="discount" id="amro-discount" class="amro-input amro-input-sm" value="0"></div>
			<div class="amro-grand"><span>Total</span><span id="amro-total">0</span></div>
		</div>

		<div class="amro-field">
			<span class="amro-label">Payment type</span>
			<div class="amro-seg" id="amro-paytype">
				<button type="button" class="is-on" data-type="cash">Cash</button>
				<button type="button" data-type="credit">Credit</button>
				<button type="button" data-type="partial">Partial</button>
			</div>
			<div class="amro-inline">
				<label for="amro-paid">Amount received</label>
				<input type="text" inputmode="decimal" name="paid" id="amro-paid" class="amro-input amro-input-sm" value="0">
			</div>
			<p class="amro-small amro-warn" id="amro-udhaar-note" hidden></p>
		</div>

		<details class="amro-more">
			<summary>Date &amp; note</summary>
			<div class="amro-grid2">
				<div><label for="amro-sale-date">Sale date</label><input type="date" name="sale_date" id="amro-sale-date" class="amro-input" value="<?php echo esc_attr( amro_today() ); ?>"></div>
				<div><label for="amro-note">Note</label><input type="text" name="note" id="amro-note" class="amro-input" placeholder="Optional"></div>
			</div>
		</details>

		<div class="amro-grid2">
			<button type="submit" name="after" value="save" class="amro-btn amro-btn-secondary amro-btn-block">Save Only</button>
			<button type="submit" name="after" value="print" class="amro-btn amro-btn-primary amro-btn-block">Save &amp; Print</button>
		</div>
		<p class="amro-small amro-muted amro-center">Stock updates automatically · prints on <?php echo esc_html( '80mm' === $settings['paper'] ? '80mm thermal' : 'A4' ); ?></p>
	</aside>
</div>
</form>

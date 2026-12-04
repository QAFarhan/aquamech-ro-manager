<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$P        = amro_t( 'products' );
$settings = amro_settings();
$edit     = amro_in_text( 'edit' );

/* ---------- Add / edit form ---------- */
if ( '' !== $edit ) :
	$p = 'new' === $edit ? null : $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $P WHERE id = %d", (int) $edit ) ); // phpcs:ignore
	$v = function ( $k, $d = '' ) use ( $p ) {
		return $p ? $p->$k : $d;
	};
	$cats = array_unique( array_merge( amro_lines( $settings['product_categories'] ), $wpdb->get_col( "SELECT DISTINCT category FROM $P WHERE category <> ''" ) ) ); // phpcs:ignore
	amro_page_head( $p ? 'Edit Product' : 'Add Product', amro_btn( '← Back to products', amro_url( 'amro-products' ), 'secondary' ) );
	?>
	<section class="amro-card amro-narrow">
		<?php amro_form_open( 'amro_save_product' ); ?>
			<input type="hidden" name="id" value="<?php echo esc_attr( $p ? $p->id : 0 ); ?>">
			<div class="amro-grid2">
				<div class="amro-span2"><label for="p-name">Product name *</label><input id="p-name" name="name" class="amro-input" required value="<?php echo esc_attr( $v( 'name' ) ); ?>" placeholder="e.g. RO Plant 7-Stage Domestic"></div>
				<div><label for="p-code">Code / SKU</label><input id="p-code" name="code" class="amro-input" value="<?php echo esc_attr( $v( 'code' ) ); ?>" placeholder="e.g. RO-07"></div>
				<div><label for="p-cat">Category</label><input id="p-cat" name="category" class="amro-input" list="amro-cats" value="<?php echo esc_attr( $v( 'category' ) ); ?>">
					<datalist id="amro-cats"><?php foreach ( $cats as $c ) : ?><option value="<?php echo esc_attr( $c ); ?>"></option><?php endforeach; ?></datalist></div>
				<div><label for="p-buy">Purchase price</label><input id="p-buy" name="purchase_price" inputmode="decimal" class="amro-input" value="<?php echo esc_attr( (float) $v( 'purchase_price', 0 ) ); ?>"></div>
				<div><label for="p-sell">Sale price</label><input id="p-sell" name="sale_price" inputmode="decimal" class="amro-input" value="<?php echo esc_attr( (float) $v( 'sale_price', 0 ) ); ?>"></div>
				<div class="amro-stockfield"><label for="p-stock">Available stock</label><input id="p-stock" name="stock" type="number" class="amro-input" value="<?php echo esc_attr( (int) $v( 'stock', 0 ) ); ?>">
					<?php if ( $p ) : ?><span class="amro-small amro-muted">Change only to correct a count. Purchases and sales update stock automatically.</span><?php endif; ?></div>
				<div class="amro-stockfield"><label for="p-min">Low-stock alert at</label><input id="p-min" name="min_stock" type="number" min="0" class="amro-input" value="<?php echo esc_attr( (int) $v( 'min_stock', 3 ) ); ?>"></div>
				<div class="amro-span2"><label class="amro-check"><input type="checkbox" name="is_service" value="1" id="p-service" <?php checked( (int) $v( 'is_service', 0 ), 1 ); ?>> This is a service (installation, repair, visit) – no stock</label></div>
				<div class="amro-span2"><h2 style="margin:12px 0 0">Website</h2></div>
				<div class="amro-span2"><label for="p-web">Show on website as</label><select id="p-web" name="web_type" class="amro-input"><?php echo amro_options( amro_web_types(), $v( 'web_type', '' ) ); // phpcs:ignore ?></select></div>
				<div class="amro-span2"><label for="p-desc">Short description (shown on the website)</label><textarea id="p-desc" name="description" rows="2" class="amro-input" placeholder="e.g. Wall-mounted RO plant with mineral cartridge and UV lamp, for a family of 4–6."><?php echo esc_textarea( $v( 'description' ) ); ?></textarea></div>
				<div class="amro-span2"><label for="p-specs">Specifications (one per line, as Label: value)</label><textarea id="p-specs" name="specs" rows="5" class="amro-input" placeholder="Stages: 7 (Sediment, Carbon, RO membrane, Mineral, UV)&#10;Output: 75 GPD&#10;Storage: 10 litre tank&#10;Warranty: 1 year"><?php echo esc_textarea( $v( 'specs' ) ); ?></textarea></div>
			</div>
			<div class="amro-formbar">
				<button class="amro-btn amro-btn-primary" type="submit">Save Product</button>
				<?php if ( $p ) : ?>
					<a class="amro-del" data-confirm="Delete this product?" href="<?php echo esc_url( amro_action_url( 'amro_delete_product', array( 'id' => $p->id ) ) ); ?>">Delete product</a>
				<?php endif; ?>
			</div>
		</form>
	</section>
	<?php
	return;
endif;

/* ---------- List ---------- */
$q      = amro_in_text( 'q' );
$cat    = amro_in_text( 'cat' );
$status = amro_in_text( 'status' );
$where  = '1=1';
if ( '' !== $q ) {
	$like   = '%' . $wpdb->esc_like( $q ) . '%';
	$where .= $wpdb->prepare( ' AND (name LIKE %s OR code LIKE %s)', $like, $like );
}
if ( '' !== $cat ) {
	$where .= $wpdb->prepare( ' AND category = %s', $cat );
}
if ( 'low' === $status ) {
	$where .= ' AND is_service = 0 AND stock <= min_stock AND stock > 0';
} elseif ( 'out' === $status ) {
	$where .= ' AND is_service = 0 AND stock <= 0';
}
$rows  = $wpdb->get_results( "SELECT * FROM $P WHERE $where ORDER BY category, name" ); // phpcs:ignore
$sum   = $wpdb->get_row( "SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN is_service = 0 AND stock > 0 THEN stock * purchase_price ELSE 0 END),0) value, SUM(CASE WHEN is_service = 0 AND stock <= min_stock AND stock > 0 THEN 1 ELSE 0 END) low, SUM(CASE WHEN is_service = 0 AND stock <= 0 THEN 1 ELSE 0 END) out_n FROM $P" ); // phpcs:ignore
$cats  = $wpdb->get_col( "SELECT DISTINCT category FROM $P WHERE category <> '' ORDER BY category" ); // phpcs:ignore
$money = current_user_can( 'amro_reports' );

$actions = '';
if ( $money ) {
	$actions .= amro_btn( 'Export Excel', amro_action_url( 'amro_export_report', array( 'report' => 'stock', 'from' => gmdate( 'Y-m-01' ), 'to' => amro_today() ) ), 'secondary' );
}
$actions .= amro_btn( '+ Add Product', amro_url( 'amro-products', array( 'edit' => 'new' ) ) );
amro_page_head( 'Products & Stock', $actions );
?>
<div class="amro-kpis">
	<div class="amro-kpi"><span>Total Products</span><strong><?php echo esc_html( (int) $sum->n ); ?></strong></div>
	<?php if ( $money ) : ?><div class="amro-kpi"><span>Stock Value (cost)</span><strong><?php echo esc_html( amro_money( $sum->value ) ); ?></strong></div><?php endif; ?>
	<div class="amro-kpi"><span>Low Stock</span><strong class="amro-red"><?php echo esc_html( (int) $sum->low ); ?></strong></div>
	<div class="amro-kpi"><span>Out of Stock</span><strong><?php echo esc_html( (int) $sum->out_n ); ?></strong></div>
</div>

<section class="amro-card">
	<form class="amro-filters amro-filters-plain" method="get">
		<input type="hidden" name="page" value="amro-products">
		<label class="screen-reader-text" for="f-q">Search</label>
		<input id="f-q" type="search" name="q" class="amro-input amro-grow1" value="<?php echo esc_attr( $q ); ?>" placeholder="Search by name or code…">
		<label class="screen-reader-text" for="f-cat">Category</label>
		<select id="f-cat" name="cat" class="amro-input"><option value="">All categories</option><?php echo amro_options( array_combine( $cats, $cats ), $cat ); // phpcs:ignore ?></select>
		<label class="screen-reader-text" for="f-st">Stock status</label>
		<select id="f-st" name="status" class="amro-input"><?php echo amro_options( array( '' => 'All stock', 'low' => 'Low stock', 'out' => 'Out of stock' ), $status ); // phpcs:ignore ?></select>
		<button class="amro-btn amro-btn-dark" type="submit">Filter</button>
	</form>
	<div class="amro-scroll">
		<table class="amro-table">
			<thead><tr><th>Code</th><th>Product</th><th>Category</th><?php if ( $money ) : ?><th class="num">Purchase Price</th><?php endif; ?><th class="num">Sale Price</th><th class="num">Stock</th><th>Status</th><th>Actions</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="8" class="amro-empty">No products found.</td></tr>
			<?php endif; ?>
			<?php
			foreach ( $rows as $r ) :
				if ( $r->is_service ) {
					$b = amro_badge( 'Service', 'grey' );
				} elseif ( $r->stock <= 0 ) {
					$b = amro_badge( 'Out of stock', 'red' );
				} elseif ( $r->stock <= $r->min_stock ) {
					$b = amro_badge( 'Low', 'yellow' );
				} else {
					$b = amro_badge( 'In stock', 'green' );
				}
				?>
				<tr>
					<td class="amro-muted"><?php echo esc_html( $r->code ); ?></td>
					<td><strong><?php echo esc_html( $r->name ); ?></strong></td>
					<td><?php echo esc_html( $r->category ); ?></td>
					<?php if ( $money ) : ?><td class="num"><?php echo esc_html( amro_money( $r->purchase_price ) ); ?></td><?php endif; ?>
					<td class="num"><strong><?php echo esc_html( amro_money( $r->sale_price ) ); ?></strong></td>
					<td class="num"><strong><?php echo $r->is_service ? '—' : esc_html( (int) $r->stock ); ?></strong></td>
					<td><?php echo $b; // phpcs:ignore ?></td>
					<td><a href="<?php echo esc_url( amro_url( 'amro-products', array( 'edit' => $r->id ) ) ); ?>">Edit</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

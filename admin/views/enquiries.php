<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wpdb;
$T      = amro_t( 'enquiries' );
$status = amro_in_text( 'status', 'new' );
$status = in_array( $status, array( 'new', 'done', 'all' ), true ) ? $status : 'new';
$where  = 'all' === $status ? '1=1' : $wpdb->prepare( 'status = %s', $status );
$rows   = $wpdb->get_results( "SELECT * FROM $T WHERE $where ORDER BY created_at DESC LIMIT 300" ); // phpcs:ignore
$types  = amro_enquiry_types();
$kinds  = array( 'booking' => 'blue', 'service' => 'yellow', 'callback' => 'green', 'contact' => 'grey', 'product' => 'grey' );

amro_page_head( 'Website Enquiries', amro_btn( 'View website', home_url( '/' ), 'secondary', 'target="_blank"' ) );
?>
<div class="amro-chips">
	<?php foreach ( array( 'new' => 'New', 'done' => 'Handled', 'all' => 'All' ) as $k => $label ) : ?>
		<a class="amro-chip <?php echo $status === $k ? 'is-on' : ''; ?>" href="<?php echo esc_url( amro_url( 'amro-enquiries', array( 'status' => $k ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
	<?php endforeach; ?>
</div>
<section class="amro-card">
	<div class="amro-scroll">
		<table class="amro-table">
			<thead><tr><th>Received</th><th>Type</th><th>Name &amp; phone</th><th>Address</th><th>Details</th><th>Actions</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="6" class="amro-empty">No enquiries here. Forms on the website (booking, service, contact) arrive in this list.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td class="amro-muted amro-nowrap"><?php echo esc_html( amro_date( $r->created_at, 'j M, g:i A' ) ); ?></td>
					<td><?php echo amro_badge( $types[ $r->type ] ?? $r->type, $kinds[ $r->type ] ?? 'grey' ); // phpcs:ignore ?></td>
					<td><strong><?php echo esc_html( $r->name ); ?></strong><br><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $r->phone ) ); ?>"><?php echo esc_html( $r->phone ); ?></a></td>
					<td><?php echo esc_html( $r->address ); ?></td>
					<td>
						<?php if ( $r->item ) : ?><strong><?php echo esc_html( $r->item ); ?></strong><br><?php endif; ?>
						<?php if ( $r->pref_date || $r->pref_time ) : ?><span class="amro-muted">Preferred: <?php echo esc_html( trim( ( $r->pref_date ? amro_date( $r->pref_date ) : '' ) . ' ' . $r->pref_time ) ); ?></span><br><?php endif; ?>
						<?php echo nl2br( esc_html( $r->message ) ); ?>
					</td>
					<td class="amro-nowrap">
						<?php if ( 'new' === $r->status ) : ?>
							<a href="<?php echo esc_url( amro_action_url( 'amro_enquiry_status', array( 'id' => $r->id, 'status' => 'done' ) ) ); ?>">Mark handled ✓</a>
						<?php else : ?>
							<a href="<?php echo esc_url( amro_action_url( 'amro_enquiry_status', array( 'id' => $r->id, 'status' => 'new' ) ) ); ?>">Mark new</a>
						<?php endif; ?>
						<?php if ( 'booking' === $r->type && current_user_can( 'amro_installations' ) ) : ?>
							<br><a href="<?php echo esc_url( amro_url( 'amro-customers', array( 'edit' => 'new' ) ) ); ?>">Add as customer</a>
						<?php endif; ?>
						<?php if ( current_user_can( 'amro_settings' ) ) : ?>
							<br><a class="amro-del" data-confirm="Delete this enquiry?" href="<?php echo esc_url( amro_action_url( 'amro_delete_enquiry', array( 'id' => $r->id ) ) ); ?>">Delete</a>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

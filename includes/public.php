<?php
/**
 * Public side: website forms post here, and the theme reads products from here.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_nopriv_amro_enquiry', 'amro_handle_enquiry' );
add_action( 'admin_post_amro_enquiry', 'amro_handle_enquiry' );

function amro_handle_enquiry() {
	global $wpdb;
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( array( 'sent', 'err' ), $back );

	if ( ! isset( $_POST['amro_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['amro_nonce'] ) ), 'amro_enquiry' ) ) {
		wp_safe_redirect( add_query_arg( 'err', 'expired', $back ) . '#form' );
		exit;
	}
	// Honeypot: real people never fill this hidden field.
	if ( '' !== amro_in_text( 'website' ) ) {
		wp_safe_redirect( add_query_arg( 'sent', 1, $back ) . '#form' );
		exit;
	}
	$name  = amro_in_text( 'name' );
	$phone = amro_in_text( 'phone' );
	if ( '' === $name || ! preg_match( '/\d{7,}/', preg_replace( '/\D/', '', $phone ) ) ) {
		wp_safe_redirect( add_query_arg( 'err', 'missing', $back ) . '#form' );
		exit;
	}
	// Simple flood limit: 5 enquiries per phone per hour.
	$recent = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . amro_t( 'enquiries' ) . ' WHERE phone = %s AND created_at > %s', $phone, gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - HOUR_IN_SECONDS ) ) ); // phpcs:ignore
	if ( $recent >= 5 ) {
		wp_safe_redirect( add_query_arg( 'sent', 1, $back ) . '#form' );
		exit;
	}
	$type = amro_in_text( 'type', 'contact' );
	$type = array_key_exists( $type, amro_enquiry_types() ) ? $type : 'contact';
	$date = amro_in_date( 'pref_date', '' );

	$wpdb->insert(
		amro_t( 'enquiries' ),
		array(
			'type'       => $type,
			'name'       => mb_substr( $name, 0, 190 ),
			'phone'      => mb_substr( $phone, 0, 50 ),
			'address'    => mb_substr( amro_in_text( 'address' ), 0, 250 ),
			'item'       => mb_substr( amro_in_text( 'item' ), 0, 190 ),
			'pref_date'  => $date ? $date : null,
			'pref_time'  => mb_substr( amro_in_text( 'pref_time' ), 0, 50 ),
			'message'    => mb_substr( amro_in_textarea( 'message' ), 0, 2000 ),
			'status'     => 'new',
			'created_at' => current_time( 'mysql' ),
		)
	);

	$to = amro_settings()['email'];
	if ( $to && is_email( $to ) ) {
		$types = amro_enquiry_types();
		wp_mail( $to, 'New website enquiry: ' . $types[ $type ], "Name: $name\nPhone: $phone\n\nSee it in WordPress > " . amro_settings()['shop_name'] . ' > Website Enquiries.' );
	}
	wp_safe_redirect( add_query_arg( 'sent', 1, $back ) . '#form' );
	exit;
}

/** Products for the website, by web type(s). */
function amro_web_products( $types, $limit = 0 ) {
	global $wpdb;
	$types = array_filter( (array) $types );
	if ( ! $types ) {
		return array();
	}
	$in  = implode( ',', array_map( function ( $t ) use ( $wpdb ) {
		return $wpdb->prepare( '%s', $t );
	}, $types ) );
	$sql = 'SELECT * FROM ' . amro_t( 'products' ) . " WHERE web_type IN ($in) ORDER BY FIELD(web_type, 'domestic','commercial','filter','part'), sale_price ASC, name ASC";
	if ( $limit ) {
		$sql .= ' LIMIT ' . (int) $limit;
	}
	return $wpdb->get_results( $sql ); // phpcs:ignore
}

function amro_web_product( $id ) {
	global $wpdb;
	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . amro_t( 'products' ) . " WHERE id = %d AND web_type IN ('domestic','commercial','filter','part')", $id ) ); // phpcs:ignore
}

/** "Label: value" lines → array. */
function amro_spec_lines( $text ) {
	$out = array();
	foreach ( amro_lines( $text ) as $line ) {
		$parts = array_map( 'trim', explode( ':', $line, 2 ) );
		$out[] = count( $parts ) === 2 ? $parts : array( '', $parts[0] );
	}
	return $out;
}

<?php
/**
 * Validazione del codice prodotto.
 *
 * Formato LETTERE-000: lettere maiuscole della famiglia (B buste, C copriabiti, BO bobine,
 * A accessori), trattino e tre cifre. Esempio: B-002. Il codice identifica il modello: resta
 * stabile anche se il nome cambia e non si riusa. Deve essere unico tra i prodotti.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'acf/validate_value/name=codice', function ( $valid, $value ) {
	if ( $valid !== true || $value === '' || $value === null ) return $valid;

	if ( ! preg_match( '/^[A-Z]{1,2}-\d{3}$/', $value ) ) {
		return 'Formato non valido: lettere maiuscole, trattino e tre cifre, per esempio B-002.';
	}

	$post_id = isset( $_POST['post_ID'] ) ? (int) $_POST['post_ID'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$others  = get_posts( [
		'post_type'      => 'prodotto',
		'post_status'    => 'any',
		'meta_key'       => 'codice',
		'meta_value'     => $value,
		'post__not_in'   => [ $post_id ],
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
	] );

	return $others ? sprintf( 'Il codice %s è già usato da un altro prodotto.', $value ) : $valid;
}, 10, 2 );

<?php
/**
 * Query sui dati di Cergi (prefisso cergi_).
 *
 * Modello delle relazioni: il dato vive in UN solo posto, sul prodotto
 * (campi 'settori' e 'materiali', vedi fields/prodotto.php). Le pagine Settore e
 * Materiale non memorizzano nulla: i loro prodotti si ricavano con la query inversa.
 *
 * Queste funzioni leggono il post meta direttamente (non get_field): i template
 * continuano a funzionare anche se ACF e disattivato.
 *
 * Nota sul formato: ACF salva un campo Relationship come array serializzato di ID
 * in stringa (a:2:{i:0;s:3:"123";...}). La query inversa usa LIKE sul valore
 * quotato ("123"), quindi non confonde 12 con 123. Con un catalogo da decine o
 * centinaia di prodotti il costo e trascurabile.
 */

defined( 'ABSPATH' ) || exit;

/**
 * ID collegati tramite un campo Relationship.
 *
 * @param string   $field    Nome del campo (es. 'settori').
 * @param int|null $post_id  Default: post corrente.
 * @return int[]
 */
function cergi_related_ids( string $field, ?int $post_id = null ): array {
	$post_id = $post_id ?: (int) get_the_ID();
	if ( ! $post_id ) return [];

	$value = get_post_meta( $post_id, $field, true );
	if ( ! is_array( $value ) ) return [];

	return array_values( array_filter( array_map( 'intval', $value ) ) );
}

/**
 * Post collegati tramite un campo Relationship, nell'ordine scelto in admin.
 * Solo pubblicati.
 *
 * @return WP_Post[]
 */
function cergi_related_posts( string $field, ?int $post_id = null ): array {
	$ids = cergi_related_ids( $field, $post_id );
	if ( ! $ids ) return []; // post__in vuoto restituirebbe TUTTO

	return get_posts( [
		'post__in'       => $ids,
		'orderby'        => 'post__in',
		'post_type'      => 'any',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
	] );
}

/**
 * Prodotti che puntano a un Settore o a un Materiale (query inversa).
 *
 * @param int    $related_id  ID del settore o del materiale.
 * @param string $field       'settori' oppure 'materiali'.
 * @param array  $args        Argomenti WP_Query che sovrascrivono i default.
 */
function cergi_products_for( int $related_id, string $field, array $args = [] ): WP_Query {
	return new WP_Query( array_merge(
		[
			'post_type'      => 'prodotto',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
			'meta_query'     => [
				[
					'key'     => $field,
					'value'   => '"' . $related_id . '"',
					'compare' => 'LIKE',
				],
			],
		],
		$args
	) );
}

<?php
/**
 * Materiale: pagina editoriale gestita dal cliente (testi, immagini).
 *
 * I prodotti collegati non sono memorizzati qui: si ricavano con
 * cergi_products_for( $id, 'materiali' ). Vedi inc/data/queries.php.
 *
 * URL: /materiali/ (indice), /materiali/{slug}/.
 */

return [
	'singular' => 'Materiale',
	'plural'   => 'Materiali',
	'gender'   => 'm',
	'args'     => [
		'menu_icon'     => 'dashicons-image-filter',
		'menu_position' => 7,
		'has_archive'   => 'materiali',
		'rewrite'       => [ 'slug' => 'materiali' ],
		// page-attributes = campo "Ordine" per ordinare l'indice a mano.
		'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ],
	],
];

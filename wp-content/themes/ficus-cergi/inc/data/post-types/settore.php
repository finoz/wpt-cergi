<?php
/**
 * Settore: pagina editoriale gestita dal cliente (testi, immagini).
 *
 * I prodotti collegati non sono memorizzati qui: si ricavano con
 * cergi_products_for( $id, 'settori' ). Vedi inc/data/queries.php.
 *
 * URL: /settori/ (indice), /settori/{slug}/.
 */

return [
	'singular' => 'Settore',
	'plural'   => 'Settori',
	'gender'   => 'm',
	'args'     => [
		'menu_icon'     => 'dashicons-building',
		'menu_position' => 6,
		'has_archive'   => 'settori',
		'rewrite'       => [ 'slug' => 'settori' ],
		// page-attributes = campo "Ordine" per ordinare l'indice a mano.
		'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ],
	],
];

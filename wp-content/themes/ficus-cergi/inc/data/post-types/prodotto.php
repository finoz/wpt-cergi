<?php
/**
 * Prodotto: scheda prodotto (PDP).
 *
 * URL: singolo /prodotto/{slug}/, archivio /prodotti/.
 * Le pagine di famiglia (/prodotti/buste/) sono la tassonomia 'famiglia'.
 * Il singolo non sta sotto /prodotti/ per non collidere con le regole della tassonomia.
 */

return [
	'singular' => 'Prodotto',
	'plural'   => 'Prodotti',
	'gender'   => 'm',
	'args'     => [
		'menu_icon'     => 'dashicons-archive',
		'menu_position' => 5,
		'has_archive'   => 'prodotti',
		'rewrite'       => [ 'slug' => 'prodotto' ],
		// excerpt = micro-descrizione della card nel listato (60-90 caratteri).
		// page-attributes = campo "Ordine" per ordinare i prodotti a mano.
		'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ],
	],
];

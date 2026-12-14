<?php
/**
 * Famiglia: Buste, Copriabiti, Bobine, Accessori.
 *
 * Gerarchica (sottofamiglie possibili in futuro). Pagina pubblica: il listato
 * prodotti di una famiglia e l'archivio del termine, /prodotti/{famiglia}/.
 */

return [
	'singular'   => 'Famiglia',
	'plural'     => 'Famiglie',
	'gender'     => 'f',
	'post_types' => [ 'prodotto' ],
	'args'       => [
		'hierarchical' => true,
		'rewrite'      => [ 'slug' => 'prodotti', 'hierarchical' => true ],
	],
];

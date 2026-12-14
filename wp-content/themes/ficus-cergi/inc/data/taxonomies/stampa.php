<?php
/**
 * Stampa: attributo di prodotto, mostrato come testo nella scheda.
 *
 * Vocabolario controllato, senza pagine pubbliche. Vedi finitura.php per il
 * perche di 'hierarchical' => true.
 */

return [
	'singular'   => 'Stampa',
	'plural'     => 'Stampe',
	'gender'     => 'f',
	'post_types' => [ 'prodotto' ],
	'args'       => [
		'public'            => false,
		'show_ui'           => true,
		'show_in_nav_menus' => false,
		'hierarchical'      => true,
		'rewrite'           => false,
	],
];

<?php
/**
 * Certificazione: attributo di prodotto mostrato come chip nella scheda.
 *
 * Vocabolario controllato, senza pagine pubbliche (le voci non sono link).
 * Il testo per il tooltip info, quando sara sviluppato, sta nella descrizione del termine.
 * Vedi finitura.php per il perche di 'hierarchical' => true.
 */

return [
	'singular'   => 'Certificazione',
	'plural'     => 'Certificazioni',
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

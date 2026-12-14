<?php
/**
 * Finitura: attributo di prodotto mostrato come icona/chip nella scheda.
 *
 * Vocabolario controllato, senza pagine pubbliche (nessun listato per finitura).
 * L'icona si ricava dallo slug del termine: assets/icons/finiture/{slug}.svg
 * (vedi ficus_icon() in inc/icons.php).
 *
 * 'hierarchical' => true serve solo ad avere in editor la lista a checkbox
 * invece del campo libero: niente refusi, niente termini creati al volo.
 * Non c'e alcuna gerarchia.
 */

return [
	'singular'   => 'Finitura',
	'plural'     => 'Finiture',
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

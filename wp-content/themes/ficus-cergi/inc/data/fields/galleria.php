<?php
/**
 * Galleria immagini, condivisa da prodotto, settore e materiale.
 *
 * Le pagine hanno tutte lo stesso layout (galleria a sinistra, testo a destra),
 * quindi la galleria e un campo strutturato e non un blocco nel contenuto.
 * Richiede ACF Pro (campo Gallery).
 */

return [
	'title'    => 'Galleria',
	'location' => [ 'post_type' => [ 'prodotto', 'settore', 'materiale' ] ],
	'fields'   => [
		[
			'type'          => 'gallery',
			'name'          => 'galleria',
			'label'         => 'Immagini',
			'instructions'  => 'Immagini mostrate nella galleria della pagina. Trascina per cambiare l\'ordine.',
			'return_format' => 'id',
			'preview_size'  => 'medium',
			'insert'        => 'append',
			'library'       => 'all',
			'mime_types'    => 'jpg,jpeg,png,webp',
		],
	],
];

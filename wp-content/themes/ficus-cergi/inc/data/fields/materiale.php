<?php
/**
 * Campi del materiale (oltre alla galleria, vedi galleria.php).
 *
 * Nel documento del cliente ogni materiale ha una nota tecnica/normativa di 100-150 caratteri
 * (es. lo standard UNI EN 15343 per il riciclato). I prodotti collegati non sono un campo:
 * si ricavano con cergi_products_for( $id, 'materiali' ).
 */

return [
	'title'    => 'Dati materiale',
	'location' => [ 'post_type' => 'materiale' ],
	'fields'   => [
		[
			'type'         => 'textarea',
			'name'         => 'note_tecniche',
			'label'        => 'Note tecniche e normative',
			'instructions' => '100-150 caratteri: norme e standard a cui il materiale risponde.',
			'rows'         => 3,
			'maxlength'    => 150,
			'new_lines'    => '',
		],
	],
];

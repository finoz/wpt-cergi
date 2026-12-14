<?php
/**
 * Campi del prodotto.
 *
 * Mappa dei contenuti della scheda:
 *   titolo              -> nome del prodotto
 *   excerpt (nativo)    -> micro-descrizione della card nel listato (60-90 caratteri)
 *   sottotitolo         -> campo qui sotto (sotto il titolo nella scheda)
 *   contenuto (nativo)  -> descrizione lunga
 *   galleria            -> fields/galleria.php
 *   famiglia            -> tassonomia (taxonomies/famiglia.php)
 *   finiture, stampa, certificazioni -> tassonomie
 *   settori, materiali  -> relazioni, qui sotto
 *
 * DA DEFINIRE: le specifiche numeriche (spessore, larghezza, passo, quantita minime...).
 * Il documento cliente le dichiara per famiglia: se tutti i prodotti di una famiglia
 * mostrano gli stessi intervalli bastano campi sul termine 'famiglia', altrimenti vanno
 * qui sul prodotto. Non sono ancora definite.
 */

return [
	'title'    => 'Dati prodotto',
	'location' => [ 'post_type' => 'prodotto' ],
	'fields'   => [
		[
			'type'  => 'text',
			'name'  => 'codice',
			'label' => 'Codice',
		],
		[
			'type'         => 'textarea',
			'name'         => 'sottotitolo',
			'label'        => 'Sottotitolo',
			'instructions' => '160-220 caratteri: a chi serve il prodotto e quale vantaggio concreto porta. Non ripetere la descrizione SEO ne il testo lungo.',
			'rows'         => 3,
			'maxlength'    => 220,
			'new_lines'    => '',
		],
		[
			'type'          => 'relationship',
			'name'          => 'settori',
			'label'         => 'Settori',
			'instructions'  => 'Il prodotto compare nella pagina di ogni settore scelto.',
			'post_type'     => [ 'settore' ],
			'filters'       => [ 'search' ],
			'return_format' => 'id',
		],
		[
			'type'          => 'relationship',
			'name'          => 'materiali',
			'label'         => 'Materiali',
			'instructions'  => 'Il prodotto compare nella pagina di ogni materiale scelto.',
			'post_type'     => [ 'materiale' ],
			'filters'       => [ 'search' ],
			'return_format' => 'id',
		],
	],
];

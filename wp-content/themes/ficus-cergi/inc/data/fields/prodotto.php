<?php
/**
 * Campi del prodotto.
 *
 * Mappa dei contenuti della scheda:
 *   titolo              -> nome del prodotto
 *   excerpt (nativo)    -> micro-descrizione della card nel listato (60-90 caratteri)
 *   immagine in evidenza-> immagine principale (la prima della galleria nella scheda)
 *   sottotitolo         -> sotto il titolo, nel blocco colorato (160-220 caratteri)
 *   contenuto (nativo)  -> descrizione lunga
 *   galleria            -> fields/galleria.php (immagini aggiuntive)
 *   famiglia            -> tassonomia (taxonomies/famiglia.php)
 *   finiture, stampa, certificazioni -> tassonomie
 *   settori, materiali  -> relazioni
 *   dimensioni, spessore, quantita minima, capacita -> celle delle specifiche
 *
 * Le specifiche sono sul prodotto (non sulla famiglia) cosi ogni prodotto puo avere valori propri.
 * Il seed le compila per famiglia dai dati del cliente: se un giorno sono sempre uguali per tutta
 * la famiglia si possono spostare sul termine.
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
		[
			'type'         => 'repeater',
			'name'         => 'dimensioni',
			'label'        => 'Vincoli dimensionali',
			'instructions' => 'Celle a due colonne in cima alle specifiche. Buste: Passo minimo, Passaggio macchina. Copriabiti: Larghezza massima, Altezza massima. Bobine: Tubolare minimo e massimo. Accessori: Dimensione, Peso.',
			'layout'       => 'table',
			'button_label' => 'Aggiungi voce',
			'sub_fields'   => [
				[
					'type'  => 'text',
					'name'  => 'label',
					'label' => 'Voce',
				],
				[
					'type'  => 'text',
					'name'  => 'valore',
					'label' => 'Valore, con unita',
				],
			],
		],
		[
			'type'         => 'number',
			'name'         => 'spessore_min',
			'label'        => 'Spessore minimo (µm)',
			'min'          => 0,
		],
		[
			'type'         => 'number',
			'name'         => 'spessore_max',
			'label'        => 'Spessore massimo (µm)',
			'min'          => 0,
		],
		[
			'type'         => 'text',
			'name'         => 'quantita_minima',
			'label'        => 'Quantita minima',
			'instructions' => 'Con l\'unita: 5.000 pz, oppure 50 kg.',
		],
		[
			'type'         => 'text',
			'name'         => 'capacita_produttiva',
			'label'        => 'Capacita produttiva',
			'instructions' => 'Ad esempio 30.000 pz / gg.',
		],
	],
];

<?php
/**
 * Helper della scheda prodotto (prefisso cergi_). Usati dai blocchi blocks/product-*.
 *
 * Leggono il post meta direttamente: i template non dipendono da ACF.
 */

defined( 'ABSPATH' ) || exit;

/**
 * ID del prodotto: dal contesto del blocco, altrimenti dal loop corrente.
 */
function cergi_product_id( ?WP_Block $block = null ): int {
	return (int) ( $block->context['postId'] ?? get_the_ID() );
}

/**
 * Famiglia del prodotto (il primo termine assegnato).
 */
function cergi_product_family( int $post_id ): ?WP_Term {
	$terms = get_the_terms( $post_id, 'famiglia' );
	return ( $terms && ! is_wp_error( $terms ) ) ? reset( $terms ) : null;
}

/**
 * Titoli delle sezioni "Altre ..." e "Tutte ..." per famiglia.
 * Il genere e il numero cambiano per ogni famiglia, quindi sono scritti a mano.
 * Una famiglia nuova ricade sul testo generico.
 */
function cergi_family_labels( ?WP_Term $term ): array {
	$labels = [
		'buste'      => [ 'altre' => 'Altre buste',      'tutte' => 'Tutte le buste' ],
		'copriabiti' => [ 'altre' => 'Altri copriabiti', 'tutte' => 'Tutti i copriabiti' ],
		'bobine'     => [ 'altre' => 'Altre bobine',     'tutte' => 'Tutte le bobine' ],
		'accessori'  => [ 'altre' => 'Altri accessori',  'tutte' => 'Tutti gli accessori' ],
	];

	return $labels[ $term->slug ?? '' ] ?? [ 'altre' => 'Altri prodotti', 'tutte' => 'Tutti i prodotti' ];
}

/**
 * Immagini della scheda: immagine in evidenza, poi la galleria. Senza duplicati.
 *
 * @return int[]
 */
function cergi_product_gallery_ids( int $post_id ): array {
	$ids   = [];
	$thumb = get_post_thumbnail_id( $post_id );
	if ( $thumb ) $ids[] = (int) $thumb;

	$extra = get_post_meta( $post_id, 'galleria', true );
	if ( is_array( $extra ) ) {
		foreach ( $extra as $id ) $ids[] = (int) $id;
	}

	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * Righe di un campo Repeater di ACF, lette dal post meta.
 *
 * @param string[] $sub_fields  Nomi dei sotto-campi.
 * @return array<int, array<string, string>>
 */
function cergi_repeater_rows( int $post_id, string $name, array $sub_fields ): array {
	$count = (int) get_post_meta( $post_id, $name, true );
	$rows  = [];

	for ( $i = 0; $i < $count; $i++ ) {
		$row = [];
		foreach ( $sub_fields as $sub ) {
			$row[ $sub ] = trim( (string) get_post_meta( $post_id, "{$name}_{$i}_{$sub}", true ) );
		}
		$rows[] = $row;
	}

	return $rows;
}

/**
 * Testo dello spessore. Versione lunga: "Da 30 µm a 150 µm". Corta: "Da 30 a 150 µm".
 */
function cergi_thickness_label( int $post_id, bool $short = false ): string {
	$min = get_post_meta( $post_id, 'spessore_min', true );
	$max = get_post_meta( $post_id, 'spessore_max', true );
	$min = $min !== '' ? number_format_i18n( (float) $min ) : '';
	$max = $max !== '' ? number_format_i18n( (float) $max ) : '';

	if ( $min !== '' && $max !== '' ) {
		return $short ? "Da {$min} a {$max} µm" : "Da {$min} µm a {$max} µm";
	}
	if ( $max !== '' ) return "Fino a {$max} µm";
	if ( $min !== '' ) return "Da {$min} µm";

	return '';
}

/**
 * Link alla pagina Contatti. L'oggetto precompilato serve al form di contatto diffuso.
 */
function cergi_contact_url( string $subject = '' ): string {
	$page = get_page_by_path( 'contatti' );
	$url  = $page ? get_permalink( $page ) : home_url( '/contatti/' );

	return $subject ? add_query_arg( 'oggetto', rawurlencode( $subject ), $url ) : $url;
}

// -- Markup delle specifiche ---------------------------------------------------

/**
 * Cella: etichetta + contenuto gia pronto (HTML costruito con escape dagli helper sotto).
 */
function cergi_spec_cell( string $label, string $body ): string {
	return '<div class="spec-cell"><p class="spec-cell__label">' . esc_html( $label ) . '</p>' . $body . '</div>';
}

/**
 * Riga di celle: 2 colonne, con la cella dispari finale a tutta larghezza.
 *
 * @param string[] $cells
 */
function cergi_spec_row( array $cells ): string {
	$cells = array_filter( $cells );
	return $cells ? '<div class="spec-grid">' . implode( '', $cells ) . '</div>' : '';
}

function cergi_spec_value( string $text ): string {
	return '<p class="spec-cell__value">' . esc_html( $text ) . '</p>';
}

/**
 * Elenco di icone con etichetta. L'icona e opzionale: manca il file, resta l'etichetta.
 *
 * @param array<int, array{icon:string,label:string}> $items
 */
function cergi_spec_icons( array $items ): string {
	$html = '<ul class="spec-icons">';
	foreach ( $items as $item ) {
		$html .= '<li class="spec-icons__item">' . ficus_icon( $item['icon'] )
			. '<span class="spec-icons__label">' . esc_html( $item['label'] ) . '</span></li>';
	}
	return $html . '</ul>';
}

/**
 * Elenco di chip (voci non cliccabili).
 *
 * @param string[] $labels
 */
function cergi_spec_chips( array $labels ): string {
	$html = '<ul class="spec-chips">';
	foreach ( $labels as $label ) {
		$html .= '<li class="spec-chip">' . esc_html( $label ) . '</li>';
	}
	return $html . '</ul>';
}

/**
 * Termini di una tassonomia del prodotto come array (vuoto se non ce ne sono).
 *
 * @return WP_Term[]
 */
function cergi_product_terms( int $post_id, string $taxonomy ): array {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? array_values( $terms ) : [];
}

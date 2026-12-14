<?php
/**
 * Registrazione block styles e rimozione di quelli core non necessari.
 *
 * CONTRATTO CON LO SCSS:
 * Ogni stile registrato qui aggiunge una classe CSS al markup (es. .is-style-outline),
 * ma non ha CSS proprio. Per ogni nome elencato qui deve esistere lo stile in
 * assets/scss/ (cartella blocks/ e _layout.scss per reading-width).
 *
 * Nomi registrati:
 *   core/button                                             -> outline, text-link
 *   core/quote                                              -> highlight
 *   core/group                                              -> valign-top, valign-space-between
 *   core/cover                                              -> valign-top, valign-space-between
 *   core/separator                                          -> special
 *   core/gallery                                            -> carousel, carousel-arrows, carousel-dots, grid-lightbox
 *   core/paragraph, core/heading, core/group, core/columns  -> reading-width
 *
 * Struttura editoriale (home e pagine), stili in assets/scss/blocks/_editorial.scss:
 *   core/group     -> section, section-header, band, hero, meta-row, split, cells
 *   core/paragraph -> label, big-number
 *   core/gallery   -> slider (contatore e frecce)
 * Il blocco cergi/entry-list registra i suoi stili (rows, cells, cards) in inc/data/entry-list.php.
 *
 * Le gallery usano Swiper: comportamento in assets/ts/components/gallery.ts,
 * stili in assets/scss/blocks/_images-and-galleries.scss.
 *
 * core/image "rounded" e rimosso via filtro JS (vedi sotto), non tramite
 * unregister_block_style(): quello stile e dichiarato nel block.json core,
 * non nel registry server-side.
 */

defined( 'ABSPATH' ) || exit;

// --- IMAGE ---
// "rounded" e dichiarato nel campo "styles" del block.json core, non nel
// registry server-side: unregister_block_style() non ha effetto su di esso.
// Si intercetta la registrazione stessa col filtro JS blocks.registerBlockType,
// agganciato "after" su wp-blocks: wp-block-library dipende da wp-blocks,
// quindi questo codice gira sempre PRIMA che core/image venga registrato.
add_action( 'enqueue_block_editor_assets', function () {
	wp_add_inline_script(
		'wp-blocks',
		"wp.hooks.addFilter( 'blocks.registerBlockType', 'ficus/remove-rounded-image-style', function ( settings, name ) {
			if ( name === 'core/image' && settings.styles ) {
				settings.styles = settings.styles.filter( function ( style ) { return style.name !== 'rounded'; } );
			}
			return settings;
		} );"
	);
} );

add_action( 'init', function () {

	// --- BUTTON ---
	register_block_style( 'core/button', [
		'name'  => 'outline',
		'label' => __( 'Outline', 'ficus-cergi' ),
	] );
	register_block_style( 'core/button', [
		'name'  => 'text-link',
		'label' => __( 'Text link', 'ficus-cergi' ),
	] );

	// --- QUOTE ---
	unregister_block_style( 'core/quote', 'plain' );
	register_block_style( 'core/quote', [
		'name'  => 'highlight',
		'label' => __( 'Highlight', 'ficus-cergi' ),
	] );

	// --- GROUP ---
	register_block_style( 'core/group', [
		'name'  => 'valign-top',
		'label' => __( 'Valign: Top', 'ficus-cergi' ),
	] );
	register_block_style( 'core/group', [
		'name'  => 'valign-space-between',
		'label' => __( 'Valign: Space between', 'ficus-cergi' ),
	] );

	// --- COVER ---
	register_block_style( 'core/cover', [
		'name'  => 'valign-top',
		'label' => __( 'Valign: Top', 'ficus-cergi' ),
	] );
	register_block_style( 'core/cover', [
		'name'  => 'valign-space-between',
		'label' => __( 'Valign: Space between', 'ficus-cergi' ),
	] );

	// --- SEPARATOR ---
	register_block_style( 'core/separator', [
		'name'  => 'special',
		'label' => __( 'Special', 'ficus-cergi' ),
	] );

	// --- GALLERY ---
	register_block_style( 'core/gallery', [
		'name'  => 'carousel',
		'label' => __( 'Carousel', 'ficus-cergi' ),
	] );
	register_block_style( 'core/gallery', [
		'name'  => 'carousel-arrows',
		'label' => __( 'Carousel (solo frecce)', 'ficus-cergi' ),
	] );
	register_block_style( 'core/gallery', [
		'name'  => 'carousel-dots',
		'label' => __( 'Carousel (solo dots)', 'ficus-cergi' ),
	] );
	register_block_style( 'core/gallery', [
		'name'  => 'grid-lightbox',
		'label' => __( 'Griglia + Lightbox', 'ficus-cergi' ),
	] );

	// --- STRUTTURA EDITORIALE (home e pagine) ---
	// Etichette in italiano: il sito e solo italiano.
	foreach ( [
		'section'        => 'Sezione',
		'section-header' => 'Intestazione di sezione',
		'band'           => 'Fascia a tutta larghezza',
		'hero'           => 'Hero',
		'meta-row'       => 'Riga alta',
		'split'          => 'Testo e azioni',
		'cells'          => 'Celle dati',
	] as $name => $label ) {
		register_block_style( 'core/group', [ 'name' => $name, 'label' => $label ] );
	}

	register_block_style( 'core/paragraph', [ 'name' => 'label',      'label' => 'Etichetta' ] );
	register_block_style( 'core/paragraph', [ 'name' => 'big-number', 'label' => 'Numero grande' ] );

	register_block_style( 'core/gallery', [
		'name'  => 'slider',
		'label' => 'Slider con contatore',
	] );

	// --- READING WIDTH (testo e contenuto) ---
	foreach ( [ 'core/paragraph', 'core/heading', 'core/group', 'core/columns' ] as $block ) {
		register_block_style( $block, [
			'name'  => 'reading-width',
			'label' => __( 'Reading', 'ficus-cergi' ),
		] );
	}
} );

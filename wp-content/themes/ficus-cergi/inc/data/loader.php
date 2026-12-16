<?php
/**
 * Dati di Cergi: carica gli helper e registra tutto da inc/data/*.
 *
 * Ordine: post type, poi tassonomie (init, priorita 5), poi i gruppi di campi ACF (acf/init).
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/queries.php';
require_once __DIR__ . '/product.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/entry-list.php';
require_once __DIR__ . '/seed.php'; // strumento dati di esempio, non esiste in produzione

add_action( 'init', function () {
	foreach ( ficus_data_configs( 'post-types' ) as $slug => $config ) {
		ficus_register_post_type( $slug, $config );
	}
	foreach ( ficus_data_configs( 'taxonomies' ) as $slug => $config ) {
		ficus_register_taxonomy( $slug, $config );
	}
}, 5 );

// Blocchi server-side della scheda prodotto (blocks/product-*), usati da templates/single-prodotto.html.
add_action( 'init', function () {
	foreach ( [ 'product-hero', 'product-details', 'product-cta', 'product-related' ] as $block ) {
		register_block_type( get_theme_file_path( "blocks/{$block}" ) );
	}
} );

add_action( 'acf/init', function () {
	foreach ( ficus_data_configs( 'fields' ) as $slug => $config ) {
		ficus_register_field_group( $slug, $config );
	}
} );

// Al cambio tema gli URL di post type e tassonomie vanno rigenerati.
// Se si modificano gli slug in post-types/ o taxonomies/ basta risalvare
// Impostazioni > Permalink.
add_action( 'after_switch_theme', 'flush_rewrite_rules' );

// Senza ACF i campi non compaiono in admin: lo diciamo invece di lasciare il sito "vuoto".
add_action( 'admin_notices', function () {
	if ( function_exists( 'acf_add_local_field_group' ) || ! current_user_can( 'activate_plugins' ) ) return;

	echo '<div class="notice notice-warning"><p>'
		. esc_html__( 'FiCus Cergi: i campi di prodotti, settori e materiali richiedono il plugin ACF Pro. Installalo e attivalo.', 'ficus-cergi' )
		. '</p></div>';
} );

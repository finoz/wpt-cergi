<?php
/**
 * FiCus Cergi - tema unico (block theme).
 *
 * inc/        base comune, derivata da Ficus (prefisso ficus_): setup, asset Vite,
 *             logo, icone, block styles, titoli, liste post, updater.
 * inc/data/   dati del progetto: post type, tassonomie, campi e query.
 *             Vedi inc/data/README.md.
 * inc/contact.php  modale di richiesta informazioni (usa il plugin FNZ Forms).
 */

defined( 'ABSPATH' ) || exit;

foreach ( [ 'setup', 'assets', 'logo', 'icons', 'breadcrumb', 'patterns', 'block-styles', 'title', 'posts-list', 'updater' ] as $module ) {
	require_once get_theme_file_path( "inc/{$module}.php" );
}

require_once get_theme_file_path( 'inc/data/loader.php' );
require_once get_theme_file_path( 'inc/contact.php' ); // dopo i dati: usa gli helper dei prodotti

// Aggiornamento automatico da GitHub Release (vedi README per la procedura).
// Lo slug 'ficus-cergi' deve coincidere con il nome della cartella del tema.
add_action( 'after_setup_theme', function () {
	// Solo in produzione: in locale e su UAT il codice arriva dal deploy, non dalle release.
	if ( wp_get_environment_type() !== 'production' ) return;

	new Ficus_GitHub_Updater(
		'ficus-cergi',
		'finoz/wpt-cergi',
		wp_get_theme()->get( 'Version' )
	);
} );

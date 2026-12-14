<?php
/**
 * Asset Vite: enqueue frontend e CSS dell'editor.
 *
 * Tema unico: nessun parametro, i path vengono dal tema attivo.
 *
 * Dev mode: file sentinel .vite-dev (scritto da vite.config.ts al boot, contiene la porta)
 * + WP_DEBUG attivo. Funziona anche in Docker, dove fsockopen dal container non
 * raggiunge il Mac host.
 * Prod: manifest in assets/dist/.vite/manifest.json.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legge il manifest Vite (una sola volta per richiesta).
 */
function ficus_get_vite_manifest(): array {
	static $manifest = null;
	if ( $manifest === null ) {
		$path     = get_theme_file_path( 'assets/dist/.vite/manifest.json' );
		$manifest = file_exists( $path )
			? ( json_decode( file_get_contents( $path ), true ) ?? [] )
			: [];
	}
	return $manifest;
}

/**
 * Porta del dev server Vite.
 *
 * Priorita:
 *   1. File .vite-dev (scritto da vite.config.ts al boot): fonte primaria.
 *   2. Costante FICUS_VITE_PORT in wp-config.php: override manuale.
 *   3. 5173: default.
 *
 * Basta impostare VITE_PORT nel .env della root del repo: Vite scrive la porta
 * in .vite-dev quando parte.
 */
function ficus_get_vite_port(): int {
	$flag = get_theme_file_path( '.vite-dev' );
	if ( file_exists( $flag ) ) {
		$port = (int) trim( file_get_contents( $flag ) );
		if ( $port > 0 ) return $port;
	}
	return defined( 'FICUS_VITE_PORT' ) ? (int) FICUS_VITE_PORT : 5173;
}

/**
 * Il dev server Vite e attivo?
 *
 * Gate WP_DEBUG: in produzione non si entra mai in dev mode,
 * anche se il file sentinel esistesse per errore.
 * Override esplicito: define( 'FICUS_VITE_DEV', true|false ) in wp-config.
 */
function ficus_is_vite_dev(): bool {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) return false;
	if ( defined( 'FICUS_VITE_DEV' ) ) return (bool) FICUS_VITE_DEV;
	return file_exists( get_theme_file_path( '.vite-dev' ) );
}

/**
 * Enqueue degli asset del frontend.
 */
function ficus_enqueue_assets(): void {
	$handle  = 'ficus-main';
	$version = wp_get_theme()->get( 'Version' );

	if ( ficus_is_vite_dev() ) {
		// Vite inietta /@vite/client automaticamente nel modulo: non serve enqueue separato.
		$src = 'http://localhost:' . ficus_get_vite_port() . '/ts/main.ts';
		wp_enqueue_script( $handle, $src, [], null, true );
	} else {
		$entry = ficus_get_vite_manifest()['ts/main.ts'] ?? null;
		if ( ! $entry ) return;

		$src = get_theme_file_uri( 'assets/dist/' . $entry['file'] );
		wp_enqueue_script( $handle, $src, [], $version, true );

		foreach ( $entry['css'] ?? [] as $i => $css_file ) {
			wp_enqueue_style(
				'ficus-style-' . $i,
				get_theme_file_uri( 'assets/dist/' . $css_file ),
				[],
				$version
			);
		}
	}

	// <script type="module">: add_data('type','module') non funziona in tutti i contesti WP.
	add_filter( 'script_loader_tag', function ( $tag, $tag_handle ) use ( $handle, $src ) {
		if ( $tag_handle !== $handle ) return $tag;
		return '<script type="module" src="' . esc_url( $src ) . '"></script>' . "\n";
	}, 10, 2 );

	// Rimuove stili WP superflui nei block themes
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'classic-theme-styles' );
}
add_action( 'wp_enqueue_scripts', 'ficus_enqueue_assets' );

/**
 * CSS nell'editor FSE (iframe Gutenberg).
 *
 * Dev mode: carica il CSS di Vite dentro l'iframe dell'editor via JS (same-origin).
 * Vite serve gli SCSS come CSS puro quando richiesti con Accept: text/css
 * (come fa un <link rel="stylesheet">), quindi l'URL diretto funziona.
 *
 * Prod mode: add_editor_style() con il CSS dal manifest.
 */
function ficus_add_editor_styles(): void {
	if ( ficus_is_vite_dev() ) {
		$css_url = 'http://localhost:' . ficus_get_vite_port() . '/scss/main.scss';

		add_action( 'enqueue_block_editor_assets', function () use ( $css_url ) {
			$js = <<<JS
(function(){
	var CSS_URL = '{$css_url}';
	var STYLE_ID = 'ficus-vite-editor-css';

	function inject() {
		document.querySelectorAll('iframe').forEach(function(frame) {
			try {
				var doc = frame.contentDocument;
				if (!doc || !doc.head || doc.getElementById(STYLE_ID)) return;
				var link = doc.createElement('link');
				link.rel = 'stylesheet';
				link.href = CSS_URL;
				link.id   = STYLE_ID;
				doc.head.appendChild(link);
			} catch(e) {}
		});
	}

	// Prova subito e a intervalli mentre l'editor carica
	[100, 500, 1000, 2000].forEach(function(ms){ setTimeout(inject, ms); });

	// Osserva nuovi iframe (es. quando si apre il site editor)
	new MutationObserver(function(muts) {
		muts.forEach(function(m) {
			m.addedNodes.forEach(function(n) {
				if (n.nodeName === 'IFRAME' ||
					(n.querySelector && n.querySelector('iframe'))) {
					setTimeout(inject, 200);
				}
			});
		});
	}).observe(document.body, { childList: true, subtree: true });
})();
JS;
			wp_add_inline_script( 'wp-blocks', $js, 'after' );
		} );
		return;
	}

	$entry = ficus_get_vite_manifest()['ts/main.ts'] ?? null;
	if ( ! $entry ) return;
	foreach ( $entry['css'] ?? [] as $css_file ) {
		add_editor_style( get_theme_file_uri( 'assets/dist/' . $css_file ) );
	}
}
add_action( 'after_setup_theme', 'ficus_add_editor_styles' );

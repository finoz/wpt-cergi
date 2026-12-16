<?php
/**
 * Sistema logo con fallback, senza gestione da admin.
 *
 * Il logo vive nel tema, in assets/images/:
 *   logo.svg         versione normale (header)
 *   logo-white.svg   versione bianca (footer su fondo scuro)
 * Estensioni cercate, in ordine: svg, png, webp, jpg.
 *
 * Nei template si usa il blocco wp:site-logo. Una classe "is-logo-{variante}" sul blocco
 * sceglie il file logo-{variante}.* (es. is-logo-white -> logo-white.svg).
 *
 * Flusso:
 * 1. Il blocco wp:site-logo renderizza il logo caricato in admin, se c'e (ha la precedenza).
 * 2. Se non c'e, il blocco ritorna stringa vuota e il filtro render_block_core/site-logo
 *    chiama ficus_default_logo_html con la variante richiesta.
 * 3. Il callback di default cerca il file nel tema. Se non esiste, nessun logo.
 *
 * Per un alt o delle dimensioni diversi si sovrascrive ficus_default_logo_html con
 * priorita piu alta (> 10).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Genera l'HTML del logo coerente con il markup di wp:site-logo.
 *
 * @param string $src     URL assoluto del file immagine (svg, png, webp...)
 * @param string $alt     Testo alternativo (solitamente il nome del sito)
 * @param int    $width   Larghezza opzionale
 * @param int    $height  Altezza opzionale
 */
function ficus_logo_img( string $src, string $alt, int $width = 0, int $height = 0 ): string {
	$size_attrs = '';
	if ( $width )  $size_attrs .= ' width="'  . $width  . '"';
	if ( $height ) $size_attrs .= ' height="' . $height . '"';

	return sprintf(
		'<a href="%s" class="custom-logo-link site-header__logo-link" rel="home" aria-current="page">'
		. '<img src="%s" alt="%s" class="custom-logo"%s />'
		. '</a>',
		esc_url( home_url( '/' ) ),
		esc_url( $src ),
		esc_attr( $alt ),
		$size_attrs
	);
}

/**
 * Callback di default: cerca assets/images/logo[-variante].{svg,png,webp,jpg}.
 * Il logo e quadrato 80x80: gli attributi evitano lo spostamento del layout al caricamento.
 */
add_filter( 'ficus_default_logo_html', function ( string $html, string $variant = '' ): string {
	$name = $variant !== '' ? "logo-{$variant}" : 'logo';

	foreach ( [ 'svg', 'png', 'webp', 'jpg' ] as $ext ) {
		$relative = "assets/images/{$name}.{$ext}";
		if ( file_exists( get_theme_file_path( $relative ) ) ) {
			return ficus_logo_img( get_theme_file_uri( $relative ), get_bloginfo( 'name' ), 80, 80 );
		}
	}

	return $html;
}, 10, 2 );

/**
 * Se wp:site-logo non ha un logo da mostrare (nessun logo admin impostato),
 * usa il logo del tema, nella variante indicata dalla classe is-logo-{variante}.
 */
add_filter( 'render_block_core/site-logo', function ( string $block_content, array $block ): string {
	if ( ! empty( $block_content ) ) {
		return $block_content;
	}

	$variant = '';
	if ( preg_match( '/\bis-logo-([a-z0-9-]+)/', (string) ( $block['attrs']['className'] ?? '' ), $match ) ) {
		$variant = $match[1];
	}

	return (string) apply_filters( 'ficus_default_logo_html', '', $variant );
}, 10, 2 );

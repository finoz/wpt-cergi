<?php
/**
 * Sistema logo con fallback.
 *
 * Flusso:
 * 1. Il blocco wp:site-logo renderizza il logo caricato in admin (Impostazioni > Generali).
 * 2. Se nessun logo admin e impostato, il blocco ritorna stringa vuota.
 * 3. Il filtro render_block_core/site-logo intercetta il caso vuoto
 *    e chiama ficus_default_logo_html.
 * 4. Il callback di default (qui sotto) cerca per convenzione il file
 *    assets/images/logo.{png,svg,webp,jpg} nella cartella del tema.
 * 5. Se servono alt diverso o dimensioni esplicite, si sovrascrive il filtro
 *    con priorita piu alta (> 10).
 *
 * Se il file non esiste e nessun logo admin e impostato,
 * il blocco non renderizza nulla (comportamento standard WP).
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
 * Callback di default: cerca assets/images/logo.{png,svg,webp,jpg}.
 */
add_filter( 'ficus_default_logo_html', function (): string {
	foreach ( [ 'png', 'svg', 'webp', 'jpg' ] as $ext ) {
		$relative = 'assets/images/logo.' . $ext;
		if ( file_exists( get_theme_file_path( $relative ) ) ) {
			return ficus_logo_img( get_theme_file_uri( $relative ), get_bloginfo( 'name' ) );
		}
	}

	return '';
} );

/**
 * Se wp:site-logo non ha un logo da mostrare (nessun logo admin impostato),
 * prova con il logo di default via filtro ficus_default_logo_html.
 */
add_filter( 'render_block_core/site-logo', function ( string $block_content ): string {
	if ( ! empty( $block_content ) ) {
		return $block_content;
	}
	return (string) apply_filters( 'ficus_default_logo_html', '' );
} );

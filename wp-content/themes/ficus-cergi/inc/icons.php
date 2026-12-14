<?php
/**
 * Icone SVG inline.
 *
 * Convenzione: assets/icons/{gruppo}/{nome}.svg, con gli stessi nomi del file Figma
 * (icon/materiali/biobased -> assets/icons/materiali/biobased.svg).
 * Gruppi: materiali, finiture, settori, specifiche, interfaccia.
 *
 * Il nome file e lo slug del contenuto: l'icona di un termine o di un post si ricava
 * dallo slug, senza campi in admin (es. finitura "zip" -> finiture/zip).
 *
 * Gli SVG vanno esportati con stroke/fill in currentColor, cosi il colore si
 * controlla da CSS. I file sono del tema (fidati): l'SVG viene stampato cosi com'e.
 *
 *   echo ficus_icon( 'settori/moda' );
 *   echo ficus_icon( 'interfaccia/info', [ 'label' => 'Informazioni', 'class' => 'is-small' ] );
 *
 * Se il file non esiste ritorna stringa vuota: nessun errore, nessuna icona.
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param string $name  gruppo/nome, senza estensione.
 * @param array  $args  class (string), label (string: se presente l'icona e esposta agli screen reader).
 */
function ficus_icon( string $name, array $args = [] ): string {
	static $cache = [];

	$name = trim( $name, '/' );
	if ( ! preg_match( '#^[a-z0-9_\-/]+$#i', $name ) ) return '';

	if ( ! isset( $cache[ $name ] ) ) {
		$path = get_theme_file_path( "assets/icons/{$name}.svg" );
		$svg  = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
		// Toglie prologo XML, doctype e commenti: resta solo l'elemento <svg>.
		$svg  = (string) preg_replace( '/<\?xml[^>]*\?>|<!DOCTYPE[^>]*>|<!--.*?-->/s', '', $svg );
		$cache[ $name ] = trim( $svg );
	}
	if ( $cache[ $name ] === '' ) return '';

	$class = trim( 'icon icon--' . sanitize_html_class( str_replace( '/', '-', $name ) ) . ' ' . ( $args['class'] ?? '' ) );
	$attrs = ' class="' . esc_attr( $class ) . '" focusable="false"';
	$attrs .= ! empty( $args['label'] )
		? ' role="img" aria-label="' . esc_attr( $args['label'] ) . '"'
		: ' aria-hidden="true"';

	return (string) preg_replace_callback(
		'/<svg\b[^>]*>/i',
		function ( array $m ) use ( $attrs ): string {
			// Toglie gli attributi che andrebbero in conflitto con quelli aggiunti.
			$tag = preg_replace( '/\s(class|aria-hidden|focusable|role|aria-label)="[^"]*"/i', '', $m[0] );
			return substr( $tag, 0, 4 ) . $attrs . substr( $tag, 4 );
		},
		$cache[ $name ],
		1
	);
}

<?php
/**
 * Breadcrumb generico: Home > archivio del post type > termine > contenuto corrente.
 *
 * Singolo (non pagina): archivio del post type (se esiste) e il primo termine di una
 * tassonomia gerarchica pubblica. Archivio di tassonomia: archivio del post type e
 * antenati del termine. Pagina: antenati.
 *
 * Il filtro ficus_breadcrumb_items permette di correggere il percorso.
 * Ogni voce: [ 'label' => string, 'url' => string ]. L'ultima non ha url.
 */

defined( 'ABSPATH' ) || exit;

function ficus_breadcrumb_items(): array {
	$items = [ [ 'label' => __( 'Home', 'ficus-cergi' ), 'url' => home_url( '/' ) ] ];

	if ( is_singular() ) {
		$post = get_queried_object();

		if ( $post->post_type === 'page' ) {
			foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
				$items[] = [ 'label' => get_the_title( $ancestor ), 'url' => (string) get_permalink( $ancestor ) ];
			}
		} else {
			$archive = get_post_type_archive_link( $post->post_type );
			if ( $archive ) {
				$items[] = [ 'label' => get_post_type_object( $post->post_type )->labels->name, 'url' => $archive ];
			}

			$term = ficus_breadcrumb_primary_term( $post );
			if ( $term ) {
				$items = array_merge( $items, ficus_breadcrumb_term_trail( $term ) );
			}
		}

		$items[] = [ 'label' => get_the_title( $post ), 'url' => '' ];

	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term     = get_queried_object();
		$taxonomy = get_taxonomy( $term->taxonomy );
		$type     = $taxonomy->object_type[0] ?? '';
		$archive  = $type ? get_post_type_archive_link( $type ) : false;

		if ( $archive ) {
			$items[] = [ 'label' => get_post_type_object( $type )->labels->name, 'url' => $archive ];
		}

		$trail   = ficus_breadcrumb_term_trail( $term );
		$current = array_pop( $trail );
		$items   = array_merge( $items, $trail );
		$items[] = [ 'label' => $current['label'], 'url' => '' ];

	} elseif ( is_post_type_archive() ) {
		$items[] = [ 'label' => post_type_archive_title( '', false ), 'url' => '' ];

	} else {
		$items[] = [ 'label' => wp_strip_all_tags( get_the_archive_title() ), 'url' => '' ];
	}

	return apply_filters( 'ficus_breadcrumb_items', $items );
}

/**
 * Primo termine di una tassonomia gerarchica pubblica del post.
 */
function ficus_breadcrumb_primary_term( WP_Post $post ): ?WP_Term {
	foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $taxonomy ) {
		if ( ! $taxonomy->hierarchical || ! is_taxonomy_viewable( $taxonomy ) ) continue;

		$terms = get_the_terms( $post, $taxonomy->name );
		if ( $terms && ! is_wp_error( $terms ) ) return reset( $terms );
	}

	return null;
}

/**
 * Antenati del termine e termine stesso, dal piu lontano.
 */
function ficus_breadcrumb_term_trail( WP_Term $term ): array {
	$trail = [];

	foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $id ) {
		$ancestor = get_term( $id, $term->taxonomy );
		if ( $ancestor instanceof WP_Term ) {
			$link    = get_term_link( $ancestor );
			$trail[] = [ 'label' => $ancestor->name, 'url' => is_wp_error( $link ) ? '' : $link ];
		}
	}

	$link    = get_term_link( $term );
	$trail[] = [ 'label' => $term->name, 'url' => is_wp_error( $link ) ? '' : $link ];

	return $trail;
}

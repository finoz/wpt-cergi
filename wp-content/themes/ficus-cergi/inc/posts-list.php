<?php
/**
 * Helper per il rendering delle liste di post.
 *
 * Struttura HTML garantita in ogni contesto (Query Loop e blocchi PHP):
 *
 *   div.{wrapper_class}
 *     ul.wp-block-post-template
 *       li.wp-block-post
 *         {contenuto del parziale card}
 *
 * Il Query Loop genera questa struttura automaticamente via WP core.
 * I blocchi PHP (prodotti correlati, ecc.) devono replicarla usando
 * ficus_render_posts_list() per garantire coerenza.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renderizza una lista di post con il parziale specificato.
 *
 * Deve essere chiamata DENTRO il render callback di un blocco, dove il
 * contesto WP_Block e attivo (serve get_block_wrapper_attributes()).
 *
 * @param WP_Query $query          Query gia eseguita.
 * @param string   $wrapper_class  Classe CSS del div contenitore (es. 'posts-grid').
 * @param string   $card_part      Path assoluto del file PHP del parziale card.
 * @return string  HTML completo della lista.
 */
function ficus_render_posts_list( WP_Query $query, string $wrapper_class, string $card_part ): string {
	if ( ! $query->have_posts() ) return '';

	ob_start();
	echo '<div ' . get_block_wrapper_attributes( [ 'class' => $wrapper_class ] ) . '>';
	echo '<ul class="wp-block-post-template">';
	while ( $query->have_posts() ) {
		$query->the_post();
		require $card_part;
	}
	wp_reset_postdata();
	echo '</ul></div>';
	return ob_get_clean();
}

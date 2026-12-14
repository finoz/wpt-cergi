<?php
/**
 * Block render: cergi/product-cta
 *
 * Fascia "Le tue misure, le tue quantita". Il testo e quello del design, con lo spessore
 * del prodotto se presente. Filtro cergi_product_cta_text per cambiarlo.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

$post_id   = cergi_product_id( $block );
$thickness = cergi_thickness_label( $post_id, true );

$text = ( $thickness ? $thickness . ' di spessore: partiamo' : 'Partiamo' )
	. ' dalle misure del tuo prodotto, non da un formato standard.'
	. ' Estrusione, stampa e saldatura sono nei nostri stabilimenti, quindi calibriamo le tirature sul tuo piano di produzione.'
	. ' Raccontaci cosa devi confezionare e in che quantità: ti rispondiamo con una proposta costruita sul tuo progetto.';

$text = (string) apply_filters( 'cergi_product_cta_text', $text, $post_id );
?>
<section <?php echo get_block_wrapper_attributes( [ 'class' => 'product-cta' ] ); ?>>
	<h2 class="product-cta__title">Le tue misure,<br> le tue quantità</h2>
	<p class="product-cta__text"><?php echo esc_html( $text ); ?></p>
	<hr class="product-cta__rule">
	<a class="wp-element-button product-cta__button" href="<?php echo esc_url( cergi_contact_url( 'Richiesta info - ' . get_the_title( $post_id ) ) ); ?>">
		<?php esc_html_e( 'Parlaci del tuo progetto', 'ficus-cergi' ); ?>
	</a>
</section>

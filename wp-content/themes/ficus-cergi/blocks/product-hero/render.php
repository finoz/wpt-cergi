<?php
/**
 * Block render: cergi/product-hero
 *
 * Blocco colorato in cima alla scheda: famiglia e codice, titolo, sottotitolo, CTA.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

$post_id  = cergi_product_id( $block );
$family   = cergi_product_family( $post_id );
$code     = trim( (string) get_post_meta( $post_id, 'codice', true ) );
$subtitle = trim( (string) get_post_meta( $post_id, 'sottotitolo', true ) );
$title    = get_the_title( $post_id );
?>
<div <?php echo get_block_wrapper_attributes( [ 'class' => 'product-hero' ] ); ?>>

	<div class="product-hero__meta">
		<span><?php echo esc_html( $family?->name ?? '' ); ?></span>
		<?php if ( $code ) : ?>
			<span>Cod. <?php echo esc_html( $code ); ?></span>
		<?php endif; ?>
	</div>

	<h1 class="product-hero__title"><?php echo ficus_render_title_markup( esc_html( $title ) ); ?></h1>

	<div class="product-hero__intro">
		<?php if ( $subtitle ) : ?>
			<p class="product-hero__subtitle"><?php echo esc_html( $subtitle ); ?></p>
		<?php endif; ?>
		<?php
		// Apre la modale di contatto (inc/contact.php); l'oggetto "Richiesta info - titolo" e automatico.
		echo cergi_contact_cta_html( [
			'label'   => __( 'Richiedi preventivo', 'ficus-cergi' ),
			'post_id' => $post_id,
			'class'   => 'wp-element-button product-hero__cta',
		] );
		?>
	</div>

</div>

<?php
/**
 * Block render: cergi/product-details
 *
 * Galleria (immagine in evidenza + galleria) e specifiche. Ogni sezione delle specifiche
 * compare solo se ha dati. Le voci di materiali, settori, finiture, stampa e certificazioni
 * non sono link: i rimandi ai gruppi arriveranno con i tooltip.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

$post_id = cergi_product_id( $block );
$images  = cergi_product_gallery_ids( $post_id );

// -- Specifiche, nell'ordine del design --------------------------------------

$specs = '';

// 1. Vincoli dimensionali (celle a due colonne)
$dimension_cells = [];
foreach ( cergi_repeater_rows( $post_id, 'dimensioni', [ 'label', 'valore' ] ) as $row ) {
	if ( $row['label'] === '' || $row['valore'] === '' ) continue;
	$dimension_cells[] = cergi_spec_cell( $row['label'], cergi_spec_value( $row['valore'] ) );
}
$specs .= cergi_spec_row( $dimension_cells );

// 2. Spessore
$thickness = cergi_thickness_label( $post_id );
$specs    .= cergi_spec_row( [ $thickness ? cergi_spec_cell( 'Spessore', cergi_spec_value( $thickness ) ) : '' ] );

// 3. Materiali (pagine collegate)
$materials = array_map(
	fn( WP_Post $p ) => [ 'icon' => 'materiali/' . $p->post_name, 'label' => $p->post_title ],
	cergi_related_posts( 'materiali', $post_id )
);
$specs .= cergi_spec_row( [ $materials ? cergi_spec_cell( 'Materiali', cergi_spec_icons( $materials ) ) : '' ] );

// 4. Finiture compatibili (tassonomia)
$finishes = array_map(
	fn( WP_Term $t ) => [ 'icon' => 'finiture/' . $t->slug, 'label' => $t->name ],
	cergi_product_terms( $post_id, 'finitura' )
);
$specs .= cergi_spec_row( [ $finishes ? cergi_spec_cell( 'Finiture compatibili', cergi_spec_icons( $finishes ) ) : '' ] );

// 5. Settori (pagine collegate)
$sectors = array_map( fn( WP_Post $p ) => $p->post_title, cergi_related_posts( 'settori', $post_id ) );
$specs  .= cergi_spec_row( [ $sectors ? cergi_spec_cell( 'Settori', cergi_spec_chips( $sectors ) ) : '' ] );

// 6. Stampa e certificazioni
$print = array_map( fn( WP_Term $t ) => $t->name, cergi_product_terms( $post_id, 'stampa' ) );
$certs = array_map( fn( WP_Term $t ) => $t->name, cergi_product_terms( $post_id, 'certificazione' ) );
$specs .= cergi_spec_row( [
	$print ? cergi_spec_cell( 'Stampa', cergi_spec_value( implode( ', ', $print ) ) ) : '',
	$certs ? cergi_spec_cell( 'Certificazioni', cergi_spec_chips( $certs ) ) : '',
] );

// 7. Quantita minima e capacita produttiva
$min_qty  = trim( (string) get_post_meta( $post_id, 'quantita_minima', true ) );
$capacity = trim( (string) get_post_meta( $post_id, 'capacita_produttiva', true ) );
$specs   .= cergi_spec_row( [
	$min_qty ? cergi_spec_cell( 'Quantità minima', cergi_spec_value( $min_qty ) ) : '',
	$capacity ? cergi_spec_cell( 'Capacità produttiva', cergi_spec_value( $capacity ) ) : '',
] );
?>
<div <?php echo get_block_wrapper_attributes( [ 'class' => 'product-details' ] ); ?>>

	<div class="product-gallery<?php echo $images ? '' : ' product-gallery--empty'; ?>">
		<?php if ( $images ) : ?>
			<?php foreach ( $images as $i => $image_id ) : ?>
				<figure class="product-gallery__item">
					<?php
					echo wp_get_attachment_image( $image_id, 'large', false, [
						'class'   => 'product-gallery__img',
						'loading' => $i === 0 ? 'eager' : 'lazy',
						'sizes'   => '(min-width: 1024px) 660px, 85vw',
					] );
					?>
				</figure>
			<?php endforeach; ?>
		<?php else : ?>
			<?php // Nessuna immagine: riquadro vuoto che tiene il layout. ?>
			<figure class="product-gallery__item" aria-hidden="true"></figure>
		<?php endif; ?>
	</div>

	<?php if ( $specs ) : ?>
		<div class="product-specs"><?php echo $specs; // Costruito dagli helper con escape. ?></div>
	<?php endif; ?>

</div>

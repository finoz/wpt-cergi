<?php
/**
 * Block render: cergi/product-related
 *
 * Altri prodotti della stessa famiglia. La griglia usa lo stesso markup del query loop
 * (ficus_render_posts_list) con le card di parts/post-card.php.
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

$post_id = cergi_product_id( $block );
$family  = cergi_product_family( $post_id );
if ( ! $family ) return;

$query = new WP_Query( [
	'post_type'      => 'prodotto',
	'post_status'    => 'publish',
	'posts_per_page' => 4,
	'post__not_in'   => [ $post_id ],
	'tax_query'      => [ [ 'taxonomy' => 'famiglia', 'terms' => $family->term_id ] ],
	'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
	'no_found_rows'  => true,
] );
if ( ! $query->have_posts() ) return;

$labels    = cergi_family_labels( $family );
$term_link = get_term_link( $family );
?>
<section class="product-related">
	<div class="product-related__header">
		<h2 class="product-related__title"><?php echo esc_html( $labels['altre'] ); ?></h2>
		<?php if ( ! is_wp_error( $term_link ) ) : ?>
			<a class="product-related__all" href="<?php echo esc_url( $term_link ); ?>"><?php echo esc_html( $labels['tutte'] ); ?></a>
		<?php endif; ?>
	</div>
	<?php echo ficus_render_posts_list( $query, 'posts-grid posts-grid--products', get_theme_file_path( 'parts/post-card.php' ) ); ?>
</section>

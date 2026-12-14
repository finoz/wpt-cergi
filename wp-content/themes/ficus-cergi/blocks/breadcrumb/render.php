<?php
/**
 * Block render: ficus/breadcrumb
 *
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

$items = ficus_breadcrumb_items();
if ( count( $items ) < 2 ) return;

$last = count( $items ) - 1;
?>
<nav <?php echo get_block_wrapper_attributes( [ 'class' => 'breadcrumb', 'aria-label' => __( 'Percorso', 'ficus-cergi' ) ] ); ?>>
	<ol class="breadcrumb__list">
		<?php foreach ( $items as $i => $item ) : ?>
			<li class="breadcrumb__item"<?php echo $i === $last ? ' aria-current="page"' : ''; ?>>
				<?php if ( $item['url'] && $i !== $last ) : ?>
					<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $item['label'] ); ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>

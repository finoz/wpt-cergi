<?php
/**
 * Blocco "Elenco" (cergi/entry-list).
 *
 * Un elenco dinamico di voci. Separa tre cose:
 *   - fonte del contenuto: attributo "source" (famiglie, settori, materiali, prodotti)
 *   - layout: stili del blocco, scelti dal pannello Stile (Righe, Celle, Card)
 *   - aspetto: colori e tipografia da theme.json; sezioni e fasce dagli stili dei gruppi
 *
 * Ogni voce ha sempre la stessa struttura (immagine, icona, etichetta, titolo, testo, freccia):
 * gli stili mostrano o nascondono i pezzi e li dispongono, senza cambiare il markup.
 * Per questo lo stesso elenco serve in home, negli indici e altrove.
 *
 * Pannello opzioni: generato da WordPress per i blocchi solo-PHP (supports.autoRegister).
 */

defined( 'ABSPATH' ) || exit;

function cergi_entry_list_sources(): array {
	return [
		'famiglie'  => 'Famiglie di prodotto',
		'settori'   => 'Settori',
		'materiali' => 'Materiali',
		'prodotti'  => 'Prodotti',
	];
}

/**
 * Voci normalizzate della fonte scelta.
 *
 * @return array<int, array{title:string,url:string,label:string,icon:string,excerpt:string,image:int}>
 */
function cergi_entry_list_items( string $source, int $limit = 0 ): array {
	$items = [];

	if ( $source === 'famiglie' ) {
		// Ordine di creazione: Buste, Copriabiti, Bobine, Accessori (non alfabetico)
		$terms = get_terms( [
			'taxonomy'   => 'famiglia',
			'hide_empty' => false,
			'parent'     => 0,
			'orderby'    => 'id',
			'number'     => max( 0, $limit ),
		] );
		if ( is_wp_error( $terms ) ) return [];

		foreach ( $terms as $term ) {
			$link    = get_term_link( $term );
			$items[] = [
				'title'   => $term->name,
				'url'     => is_wp_error( $link ) ? '' : $link,
				'label'   => '',
				'icon'    => '',
				'excerpt' => $term->description,
				'image'   => 0,
			];
		}

		return $items;
	}

	$types = [ 'settori' => 'settore', 'materiali' => 'materiale', 'prodotti' => 'prodotto' ];
	$type  = $types[ $source ] ?? '';
	if ( ! $type ) return [];

	$posts = get_posts( [
		'post_type'      => $type,
		'post_status'    => 'publish',
		'posts_per_page' => $limit > 0 ? $limit : -1,
		'orderby'        => [ 'menu_order' => 'ASC', 'title' => 'ASC' ],
	] );

	$type_label = get_post_type_object( $type )->labels->singular_name;

	foreach ( $posts as $post ) {
		if ( $type === 'prodotto' ) {
			$family = cergi_product_family( $post->ID );
			$label  = $family ? $family->name : '';
			$icon   = '';
		} else {
			$label = $type_label;
			$icon  = ( $type === 'settore' ? 'settori/' : 'materiali/' ) . $post->post_name;
		}

		$items[] = [
			'title'   => get_the_title( $post ),
			'url'     => get_permalink( $post ),
			'label'   => $label,
			'icon'    => $icon,
			'excerpt' => has_excerpt( $post ) ? get_the_excerpt( $post ) : '',
			'image'   => (int) get_post_thumbnail_id( $post ),
		];
	}

	return $items;
}

function cergi_entry_list_render( array $attributes ): string {
	$source     = (string) ( $attributes['source'] ?? 'settori' );
	$show_icon  = $attributes['showIcon'] ?? true;
	$show_label = $attributes['showLabel'] ?? true;
	$items      = cergi_entry_list_items( $source, (int) ( $attributes['limit'] ?? 0 ) );

	// Nell'editor una fonte vuota non deve sparire senza spiegazioni.
	if ( ! $items ) {
		return ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			? '<p class="entry-list__empty">Nessuna voce da mostrare per questa fonte.</p>'
			: '';
	}

	// Colonne delle celle su desktop: tante quante le voci, fino a 5.
	$wrapper = get_block_wrapper_attributes( [
		'class' => 'entry-list',
		'style' => '--cols:' . max( 1, min( count( $items ), 5 ) ),
	] );

	ob_start();
	?>
	<div <?php echo $wrapper; ?>>
		<ul class="entry-list__items">
			<?php foreach ( $items as $item ) : ?>
				<li class="entry-list__item">
					<a class="entry-list__link"<?php echo $item['url'] ? ' href="' . esc_url( $item['url'] ) . '"' : ''; ?>>
						<span class="entry-list__image" aria-hidden="true">
							<?php echo $item['image'] ? wp_get_attachment_image( $item['image'], 'medium_large', false, [ 'loading' => 'lazy' ] ) : ''; ?>
						</span>
						<?php if ( $show_icon && $item['icon'] ) : ?>
							<?php $svg = ficus_icon( $item['icon'] ); ?>
							<?php if ( $svg ) : ?>
								<span class="entry-list__icon"><?php echo $svg; ?></span>
							<?php endif; ?>
						<?php endif; ?>
						<?php if ( $show_label && $item['label'] ) : ?>
							<span class="entry-list__label"><?php echo esc_html( $item['label'] ); ?></span>
						<?php endif; ?>
						<span class="entry-list__title"><?php echo esc_html( $item['title'] ); ?></span>
						<?php if ( $item['excerpt'] ) : ?>
							<span class="entry-list__excerpt"><?php echo esc_html( $item['excerpt'] ); ?></span>
						<?php endif; ?>
						<span class="entry-list__arrow" aria-hidden="true"><?php echo ficus_icon( 'ui/freccia-destra' ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<?php
	return (string) ob_get_clean();
}

add_action( 'init', function () {
	register_block_type( 'cergi/entry-list', [
		'api_version'     => 3,
		'title'           => 'Elenco',
		'description'     => 'Elenco di famiglie, settori, materiali o prodotti. Il layout si sceglie dal pannello Stile: Righe, Celle, Card.',
		'category'        => 'theme',
		'icon'            => 'list-view',
		'attributes'      => [
			'source'    => [ 'type' => 'string', 'enum' => array_keys( cergi_entry_list_sources() ), 'default' => 'settori' ],
			'limit'     => [ 'type' => 'integer', 'default' => 0 ],
			'showIcon'  => [ 'type' => 'boolean', 'default' => true ],
			'showLabel' => [ 'type' => 'boolean', 'default' => true ],
		],
		'supports'        => [ 'autoRegister' => true, 'html' => false ],
		'render_callback' => fn( array $attributes ): string => cergi_entry_list_render( $attributes ),
	] );

	register_block_style( 'cergi/entry-list', [ 'name' => 'rows',  'label' => 'Righe', 'is_default' => true ] );
	register_block_style( 'cergi/entry-list', [ 'name' => 'cells', 'label' => 'Celle' ] );
	register_block_style( 'cergi/entry-list', [ 'name' => 'cards', 'label' => 'Card' ] );
} );

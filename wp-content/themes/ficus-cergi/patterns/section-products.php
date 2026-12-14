<?php
/**
 * Title: Sezione - Prodotti
 * Slug: ficus-cergi/section-products
 * Description: Intestazione con link, testo di richiamo a sinistra e elenco delle famiglie a righe a destra.
 * Categories: ficus-cergi
 * Keywords: prodotti, famiglie, categorie, elenco
 * Viewport Width: 1440
 */
?>
<!-- wp:group {"className":"is-style-section"} -->
<div class="wp-block-group is-style-section">

	<!-- wp:group {"className":"is-style-section-header"} -->
	<div class="wp-block-group is-style-section-header">
		<!-- wp:heading -->
		<h2 class="wp-block-heading">Prodotti</h2>
		<!-- /wp:heading -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-text-link"} -->
		<div class="wp-block-button is-style-text-link"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/prodotti/' ) ); ?>">Tutti i prodotti</a></div>
		<!-- /wp:button --></div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:columns -->
	<div class="wp-block-columns"><!-- wp:column {"width":"40%"} -->
	<div class="wp-block-column" style="flex-basis:40%"><!-- wp:paragraph -->
	<p>Ogni modello nella misura e nella quantità che serve a te: scegli la categoria e vai al dettaglio.</p>
	<!-- /wp:paragraph --></div>
	<!-- /wp:column -->

	<!-- wp:column {"width":"60%"} -->
	<div class="wp-block-column" style="flex-basis:60%"><!-- wp:cergi/entry-list {"source":"famiglie","className":"is-style-rows"} /--></div>
	<!-- /wp:column --></div>
	<!-- /wp:columns -->

</div>
<!-- /wp:group -->

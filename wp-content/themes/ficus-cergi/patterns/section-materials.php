<?php
/**
 * Title: Sezione - Materiali e sostenibilità
 * Slug: ficus-cergi/section-materials
 * Description: Intestazione con link, testo di richiamo, loghi delle certificazioni e materiali in celle.
 * Categories: ficus-cergi
 * Keywords: materiali, sostenibilità, certificazioni, celle
 * Viewport Width: 1440
 */
?>
<!-- wp:group {"className":"is-style-section"} -->
<div class="wp-block-group is-style-section">

	<!-- wp:group {"className":"is-style-section-header"} -->
	<div class="wp-block-group is-style-section-header">
		<!-- wp:heading -->
		<h2 class="wp-block-heading">Materiali e sostenibilità</h2>
		<!-- /wp:heading -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-text-link"} -->
		<div class="wp-block-button is-style-text-link"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/materiali/' ) ); ?>">Tutti i materiali</a></div>
		<!-- /wp:button --></div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:columns -->
	<div class="wp-block-columns"><!-- wp:column {"width":"45%"} -->
	<div class="wp-block-column" style="flex-basis:45%"><!-- wp:paragraph -->
	<p>Dalle plastiche tradizionali ai materiali biobased, riciclati e biocompostabili: scegli quello più adatto.</p>
	<!-- /wp:paragraph --></div>
	<!-- /wp:column -->

	<!-- wp:column {"width":"55%"} -->
	<div class="wp-block-column" style="flex-basis:55%"><!-- wp:paragraph {"className":"is-style-label"} -->
	<p class="is-style-label">Certificazioni</p>
	<!-- /wp:paragraph -->

	<!-- wp:gallery {"columns":3,"linkTo":"none"} -->
	<figure class="wp-block-gallery has-nested-images columns-3 is-cropped"></figure>
	<!-- /wp:gallery --></div>
	<!-- /wp:column --></div>
	<!-- /wp:columns -->

	<!-- wp:cergi/entry-list {"source":"materiali","className":"is-style-cells"} /-->

</div>
<!-- /wp:group -->

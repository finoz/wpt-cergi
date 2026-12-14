<?php
/**
 * Title: Sezione - Settori
 * Slug: ficus-cergi/section-sectors
 * Description: Intestazione con link e settori in celle affiancate (righe su mobile).
 * Categories: ficus-cergi
 * Keywords: settori, celle, elenco
 * Viewport Width: 1440
 */
?>
<!-- wp:group {"className":"is-style-section"} -->
<div class="wp-block-group is-style-section">

	<!-- wp:group {"className":"is-style-section-header"} -->
	<div class="wp-block-group is-style-section-header">
		<!-- wp:heading -->
		<h2 class="wp-block-heading">Settori</h2>
		<!-- /wp:heading -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-text-link"} -->
		<div class="wp-block-button is-style-text-link"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/settori/' ) ); ?>">Tutti i settori</a></div>
		<!-- /wp:button --></div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:cergi/entry-list {"source":"settori","className":"is-style-cells"} /-->

</div>
<!-- /wp:group -->

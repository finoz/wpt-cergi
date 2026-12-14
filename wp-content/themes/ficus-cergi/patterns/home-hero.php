<?php
/**
 * Title: Home - Hero
 * Slug: ficus-cergi/home-hero
 * Description: Fascia di apertura: riga alta, titolo, testo con due pulsanti e slider di immagini.
 * Categories: ficus-cergi
 * Keywords: hero, home, apertura, slider
 * Viewport Width: 1440
 */
?>
<!-- wp:group {"align":"full","backgroundColor":"middle-blue","className":"is-style-hero"} -->
<div class="wp-block-group alignfull is-style-hero has-middle-blue-background-color has-background">

	<!-- wp:group {"className":"is-style-meta-row"} -->
	<div class="wp-block-group is-style-meta-row">
		<!-- wp:paragraph {"className":"is-style-label"} -->
		<p class="is-style-label">Flexible packaging</p>
		<!-- /wp:paragraph -->

		<!-- wp:paragraph {"className":"is-style-label"} -->
		<p class="is-style-label">Dal 1961</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:heading {"level":1} -->
	<h1 class="wp-block-heading">Packaging flessibile<br>su misura.</h1>
	<!-- /wp:heading -->

	<!-- wp:group {"className":"is-style-split"} -->
	<div class="wp-block-group is-style-split">
		<!-- wp:paragraph -->
		<p>Buste, copriabiti, bobine e accessori nella misura e nella quantità che serve a te. Dal 1961 a Cardano al Campo.</p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons"><!-- wp:button -->
		<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/prodotti/' ) ); ?>">Scopri i prodotti</a></div>
		<!-- /wp:button -->

		<!-- wp:button {"className":"is-style-outline"} -->
		<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/contatti/' ) ); ?>">Richiedi informazioni</a></div>
		<!-- /wp:button --></div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:gallery {"linkTo":"none","className":"is-style-slider"} -->
	<figure class="wp-block-gallery has-nested-images columns-default is-cropped is-style-slider"></figure>
	<!-- /wp:gallery -->

</div>
<!-- /wp:group -->

<?php
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_post_type_support( 'page', 'excerpt' ); // abilita il campo excerpt nelle pagine (usato come intro nei template di listato)
	add_theme_support( 'html5', [
		'search-form', 'gallery', 'caption', 'style', 'script',
	] );

	add_image_size( 'card', 800, 500, true );
	add_image_size( 'hero', 1600, 800, true );

	load_theme_textdomain( 'ficus-cergi', get_theme_file_path( 'languages' ) );

	register_nav_menus( [
		'primary' => __( 'Navigazione principale', 'ficus-cergi' ),
	] );

	// Pattern: restano solo quelli registrati dal tema.
	remove_theme_support( 'core-block-patterns' );
} );
add_filter( 'should_load_remote_block_patterns', '__return_false' );

// -- Block styles: rimossi per controllo CSS totale dal tema -------------------

add_theme_support( 'disable-layout-styles' );

add_action( 'wp_enqueue_scripts', function () {
	$handles = [
		'wp-block-library',
		'wp-block-library-theme',
		'wp-block-site-logo',
		'wp-block-page-list',
		'wp-block-navigation',
		'wp-block-group',
		'wp-block-button',
		'wp-block-buttons',
		'wp-block-heading',
		'wp-block-paragraph',
		'wp-block-post-content',
		'wp-block-site-title',
		'wp-block-query',
		'wp-block-post-template',
		'wp-block-post-featured-image',
		'wp-block-post-title',
		'wp-block-post-excerpt',
		'wp-block-post-terms',
		'wp-block-post-date',
		'wp-block-columns',
		'wp-block-column',
		'wp-block-image',
		'wp-block-separator',
		'wp-block-quote',
	];
	foreach ( $handles as $handle ) {
		wp_dequeue_style( $handle );
		wp_deregister_style( $handle );
	}
}, 200 );

add_action( 'wp_enqueue_scripts', function () {
	// Navigation block: rimuoviamo il JS nativo, gestiamo noi il toggle
	wp_dequeue_script( 'wp-block-navigation-view' );
	wp_deregister_script( 'wp-block-navigation-view' );
}, 200 );

// -- Blocchi custom server-side ------------------------------------------------

add_action( 'init', function () {
	register_block_type( get_theme_file_path( 'blocks/archive-header' ) );
	register_block_type( get_theme_file_path( 'blocks/breadcrumb' ) );
} );

// Navigazione principale: bottone toggle + wp_nav_menu (location "primary").
// Usato in parts/header.html come <!-- wp:ficus/primary-nav /-->
add_action( 'init', function () {
	register_block_type(
		get_theme_file_path( 'blocks/primary-nav' ),
		[
			'render_callback' => function (): string {
				if ( ! has_nav_menu( 'primary' ) ) return '';

				ob_start();
				?>
				<nav class="site-header__nav">
					<button
						class="site-nav__toggle"
						aria-expanded="false"
						aria-controls="site-nav-menu"
						data-nav="toggle"
						type="button"
					><span class="site-nav__toggle-text site-nav__toggle-text--open"><?php esc_html_e( 'Menu', 'ficus-cergi' ); ?></span><span class="site-nav__toggle-text site-nav__toggle-text--close"><?php esc_html_e( 'Chiudi', 'ficus-cergi' ); ?></span></button>
					<?php
					wp_nav_menu( [
						'theme_location' => 'primary',
						'container'      => false,
						'menu_id'        => 'site-nav-menu',
						'menu_class'     => 'site-nav__menu',
						'items_wrap'     => '<ul id="%1$s" class="%2$s">%3$s</ul>',
						'depth'          => 2,
						'fallback_cb'    => false,
					] );
					?>
				</nav>
				<?php
				return ob_get_clean();
			},
		]
	);
} );

// Rimuove l'SVG dal bottone hamburger: l'icona e gestita via CSS (::before/::after)
add_filter( 'render_block_core/navigation', function ( string $html ): string {
	return preg_replace(
		'/(<button[^>]+wp-block-navigation__responsive-container-open[^>]*>)\s*<svg[\s\S]*?<\/svg>\s*(<\/button>)/i',
		'$1$2',
		$html
	);
} );

// Voce di menu che punta a un archivio (es. Prodotti): resta attiva anche sui singoli,
// sulle tassonomie del post type e sulle sottovoci. WP non lo fa da solo.
add_filter( 'nav_menu_css_class', function ( array $classes, $item ): array {
	if ( $item->type !== 'post_type_archive' ) return $classes;

	$type   = $item->object;
	$active = is_singular( $type ) || is_post_type_archive( $type );

	if ( ! $active && is_tax() ) {
		$taxonomy = get_taxonomy( get_queried_object()->taxonomy );
		$active   = $taxonomy && in_array( $type, (array) $taxonomy->object_type, true );
	}

	if ( $active ) $classes[] = 'current-menu-ancestor';

	return $classes;
}, 10, 2 );

// -- Pulizia <head> ------------------------------------------------------------

add_action( 'after_setup_theme', function () {
	remove_action( 'wp_head',         'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head',         'wp_generator' );
	remove_action( 'wp_head',         'rsd_link' );
	remove_action( 'wp_head',         'rest_output_link_wp_head' );
	remove_action( 'wp_head',         'wp_oembed_add_host_js' );
	// wp_global_styles_render_svg_filters: NON rimuovere.
	// Inietta i filtri SVG nel <body> necessari per il duotone sulle immagini.
} );

// -- Duotone SVG filters -------------------------------------------------------
// Fallback: in alcuni contesti FSE wp_body_open non basta.
// wp_footer garantisce che i filtri SVG siano sempre presenti.
add_action( 'wp_footer', 'wp_global_styles_render_svg_filters' );

// Rimuove i preset duotone di WP core, mantiene solo quelli del tema.
// Equivalente a defaultDuotone: false ma senza disabilitare la UI.
add_filter( 'wp_theme_json_data_default', function ( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
	$data = $theme_json->get_data();
	if ( isset( $data['settings']['color']['duotone'] ) ) {
		$data['settings']['color']['duotone'] = [];
	}
	return new WP_Theme_JSON_Data( $data, 'default' );
} );

// -- Titoli archivio senza prefisso --------------------------------------------
// "Famiglia: Buste" -> "Buste". Vale per tassonomie, autori, date.
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

// -- Excerpt automatico: 20 parole ---------------------------------------------
// excerpt_length non funziona con core/post-excerpt (WP7): intercettiamo il risultato finale.
// $raw e vuoto solo per excerpt auto-generati; se e manuale non tocchiamo nulla.
add_filter( 'wp_trim_excerpt', function ( string $text, string $raw ): string {
	if ( $raw !== '' ) return $text;
	return wp_trim_words( $text, 20, '&hellip;' );
}, 999, 2 );

// -- Commenti: disabilitati a livello tema -------------------------------------

add_action( 'init', function () {
	remove_post_type_support( 'post', 'comments' );
	remove_post_type_support( 'page', 'comments' );
} );

add_filter( 'comments_open',  '__return_false', 20, 2 );
add_filter( 'pings_open',     '__return_false', 20, 2 );
add_filter( 'comments_array', '__return_empty_array', 10, 2 );

add_action( 'admin_menu', function () {
	remove_menu_page( 'edit-comments.php' );                                // voce "Commenti" sidebar
	remove_submenu_page( 'options-general.php', 'options-discussion.php' ); // voce "Discussione" in Impostazioni
} );

// -- Dimensioni media: setup automatico all'attivazione tema -------------------
// Gira una sola volta: non sovrascrive se l'admin ha cambiato i valori a mano.

add_action( 'after_switch_theme', function () {

	// Miniatura: 600x600, crop centrato
	update_option( 'thumbnail_size_w', 600 );
	update_option( 'thumbnail_size_h', 600 );
	update_option( 'thumbnail_crop',   1   );

	// Media: 1200 di larghezza, altezza proporzionale
	update_option( 'medium_size_w', 1200 );
	update_option( 'medium_size_h', 0    );

	// Grande: 2400 di larghezza, altezza proporzionale
	update_option( 'large_size_w', 2400 );
	update_option( 'large_size_h', 0    );
} );

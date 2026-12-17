<?php
/**
 * Dati di esempio per sviluppo e staging.
 *
 * Strumenti > Dati di esempio Cergi: crea termini, materiali, settori, prodotti, pagine e menu
 * leggendo inc/data/seed/cergi.json. Le relazioni (prodotto -> settori e materiali) sono
 * risolte per slug, quindi funzionano su qualsiasi database.
 *
 * - Esiste solo in locale e in staging (WP_ENVIRONMENT_TYPE = local, impostato da docker-compose;
 *   staging si imposta in wp-config.php della UAT): in produzione non c'e, cosi non puo
 *   sovrascrivere i contenuti inseriti dal cliente.
 * - Si puo rilanciare: i contenuti gia presenti non vengono toccati, a meno di spuntare
 *   "Aggiorna". Il menu non viene mai sovrascritto; dei termini si aggiorna solo la descrizione.
 * - I testi sono segnaposto: il cliente fornisce quelli veri. Nessuna immagine.
 */

defined( 'ABSPATH' ) || exit;

if ( ! in_array( wp_get_environment_type(), [ 'local', 'staging' ], true ) ) return;

add_action( 'admin_menu', function () {
	add_management_page(
		'Dati di esempio Cergi',
		'Dati di esempio Cergi',
		'manage_options',
		'cergi-seed',
		'cergi_seed_screen'
	);
} );

function cergi_seed_screen(): void {
	$log = null;

	if ( isset( $_POST['cergi_seed'] ) && current_user_can( 'manage_options' ) && check_admin_referer( 'cergi_seed' ) ) {
		$log = cergi_seed_run( ! empty( $_POST['aggiorna'] ) );
	}
	?>
	<div class="wrap">
		<h1>Dati di esempio Cergi</h1>
		<p>Importa i dati di <code>inc/data/seed/cergi.json</code>: famiglie, finiture, stampa, certificazioni, materiali, settori, prodotti, pagine e menu principale. I testi sono segnaposto e non ci sono immagini.</p>
		<form method="post">
			<?php wp_nonce_field( 'cergi_seed' ); ?>
			<p>
				<label>
					<input type="checkbox" name="aggiorna" value="1">
					Aggiorna anche i contenuti gia presenti (sovrascrive titolo, testi e relazioni)
				</label>
			</p>
			<?php submit_button( 'Importa', 'primary', 'cergi_seed' ); ?>
		</form>
		<?php if ( $log ) : ?>
			<h2>Esito</h2>
			<pre><?php echo esc_html( implode( "\n", $log ) ); ?></pre>
		<?php endif; ?>
	</div>
	<?php
}

// -- Importer ------------------------------------------------------------------

function cergi_seed_run( bool $update ): array {
	$file = get_theme_file_path( 'inc/data/seed/cergi.json' );
	$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	if ( ! is_array( $data ) ) {
		return [ 'Errore: inc/data/seed/cergi.json mancante o non valido.' ];
	}

	$log = [];

	// Servono permalink "carini" per /prodotto/{slug}/, /settori/{slug}/ ecc.
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		$log[] = 'Permalink impostati su /%postname%/';
	}

	// 1. Termini delle tassonomie
	$terms = [];
	foreach ( [ 'famiglie' => 'famiglia', 'finiture' => 'finitura', 'stampa' => 'stampa', 'certificazioni' => 'certificazione' ] as $key => $tax ) {
		foreach ( $data[ $key ] ?? [] as $item ) {
			$terms[ $tax ][ $item['slug'] ] = cergi_seed_term( $tax, $item, $update, $log );
		}
	}

	// 2. Materiali e settori (prima dei prodotti: servono i loro ID per le relazioni)
	$ids = [ 'materiale' => [], 'settore' => [] ];
	foreach ( [ 'materiali' => 'materiale', 'settori' => 'settore' ] as $key => $type ) {
		foreach ( $data[ $key ] ?? [] as $order => $item ) {
			$item['order'] = $order;
			[ $id, $apply ] = cergi_seed_post( $type, $item, $update, $log );
			$ids[ $type ][ $item['slug'] ] = $id;

			// Note tecniche e normative dei materiali (campo ACF su materiale)
			if ( $id && $apply && ! empty( $item['note_tecniche'] ) ) {
				function_exists( 'update_field' )
					? update_field( 'field_materiale_note_tecniche', $item['note_tecniche'], $id )
					: update_post_meta( $id, 'note_tecniche', $item['note_tecniche'] );
			}
		}
	}

	// 3. Prodotti
	$defaults = $data['default_per_famiglia'] ?? [];
	$prefixes = array_column( $data['famiglie'] ?? [], 'prefisso', 'slug' );
	$counters = [];
	foreach ( $data['prodotti'] ?? [] as $order => $item ) {
		$item          = array_merge( $defaults[ $item['famiglia'] ] ?? [], $item );
		$item['order'] = $order;

		// Codice modello: prefisso della famiglia + numero d'ordine nella famiglia (B-001, B-002...),
		// oppure "codice" esplicito nel JSON. Il contatore avanza anche per i prodotti gia presenti.
		$family_slug              = $item['famiglia'];
		$counters[ $family_slug ] = ( $counters[ $family_slug ] ?? 0 ) + 1;
		$code                     = $item['codice'] ?? ( $prefixes[ $family_slug ] ?? '' ) . '-' . str_pad( (string) $counters[ $family_slug ], 3, '0', STR_PAD_LEFT );

		[ $id, $apply ] = cergi_seed_post( 'prodotto', $item, $update, $log );
		if ( ! $id || ! $apply ) continue;

		wp_set_object_terms( $id, array_filter( [ $terms['famiglia'][ $item['famiglia'] ] ?? 0 ] ), 'famiglia' );

		foreach ( [ 'finiture' => 'finitura', 'stampa' => 'stampa', 'certificazioni' => 'certificazione' ] as $key => $tax ) {
			$slugs    = cergi_seed_slugs( $item[ $key ] ?? [], $terms[ $tax ] ?? [] );
			$term_ids = array_values( array_filter( array_map( fn( $s ) => $terms[ $tax ][ $s ] ?? 0, $slugs ) ) );
			wp_set_object_terms( $id, $term_ids, $tax );
		}

		foreach ( [ 'settori' => 'settore', 'materiali' => 'materiale' ] as $key => $type ) {
			$slugs   = cergi_seed_slugs( $item[ $key ] ?? [], $ids[ $type ] );
			$related = array_values( array_filter( array_map( fn( $s ) => $ids[ $type ][ $s ] ?? 0, $slugs ) ) );
			cergi_seed_prodotto_field( $key, $related, $id );
		}

		cergi_seed_prodotto_field( 'codice', $code, $id );
		cergi_seed_prodotto_field( 'sottotitolo', $item['sottotitolo'] ?? cergi_seed_default( 'sottotitolo' ), $id );

		// Specifiche: dal JSON (default per famiglia o valori del prodotto)
		foreach ( [ 'spessore_min', 'spessore_max', 'quantita_minima', 'capacita_produttiva' ] as $name ) {
			if ( isset( $item[ $name ] ) ) cergi_seed_prodotto_field( $name, $item[ $name ], $id );
		}
		// Righe del prodotto, poi quelle comuni alla famiglia (dimensioni_extra: vincoli di macchina)
		$rows = array_merge( $item['dimensioni'] ?? [], $item['dimensioni_extra'] ?? [] );
		if ( $rows ) {
			cergi_seed_prodotto_field( 'dimensioni', $rows, $id );
		}
	}

	// 4. Pagine
	$page_ids = [];
	foreach ( $data['pagine'] ?? [] as $order => $item ) {
		$item['order'] = $order;
		[ $id ] = cergi_seed_post( 'page', $item, $update, $log );
		$page_ids[ $item['slug'] ] = $id;
	}

	// 5. Home come pagina iniziale (solo se il sito non ne ha gia una)
	$home = $page_ids[ $data['home'] ?? '' ] ?? 0;
	if ( $home && get_option( 'show_on_front' ) !== 'page' ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		$log[] = 'Home impostata come pagina iniziale';
	}

	// 6. Menu principale
	if ( ! empty( $data['menu'] ) ) {
		cergi_seed_menu( $data['menu'], $page_ids, $terms, $log );
	}

	flush_rewrite_rules();
	$log[] = 'Fatto.';

	return $log;
}

/**
 * Crea un termine se non esiste. Mai sovrascritto.
 */
function cergi_seed_term( string $tax, array $item, bool $update, array &$log ): int {
	$existing = get_term_by( 'slug', $item['slug'], $tax );
	if ( $existing ) {
		// Il titolo non cambia mai; la descrizione (testo introduttivo) si aggiorna con "Aggiorna".
		if ( $update && isset( $item['description'] ) ) {
			wp_update_term( $existing->term_id, $tax, [ 'description' => $item['description'] ] );
			$log[] = "~ {$tax} {$item['slug']}";
		}
		return (int) $existing->term_id;
	}

	$result = wp_insert_term( $item['title'], $tax, [ 'slug' => $item['slug'], 'description' => $item['description'] ?? '' ] );
	if ( is_wp_error( $result ) ) {
		$log[] = "! {$tax} {$item['slug']}: " . $result->get_error_message();
		return 0;
	}

	$log[] = "+ {$tax} {$item['slug']}";
	return (int) $result['term_id'];
}

/**
 * Crea o aggiorna un contenuto.
 *
 * @return array{0:int,1:bool}  [ ID, true se i dati collegati (termini, campi) vanno applicati ]
 */
function cergi_seed_post( string $type, array $item, bool $update, array &$log ): array {
	$path     = ! empty( $item['parent'] ) ? $item['parent'] . '/' . $item['slug'] : $item['slug'];
	$existing = get_page_by_path( $path, OBJECT, $type );

	if ( $existing && ! $update ) {
		$log[] = "= {$type} {$item['slug']}: gia presente, non toccato";
		return [ (int) $existing->ID, false ];
	}

	$args = [
		'post_type'    => $type,
		'post_status'  => $item['status'] ?? 'publish',
		'post_title'   => $item['title'],
		'post_name'    => $item['slug'],
		'post_excerpt' => $item['excerpt'] ?? cergi_seed_default( 'excerpt' ),
		'post_content' => cergi_seed_pattern( $item['pattern'] ?? '' ) ?: ( isset( $item['content'] ) ? cergi_seed_blocks( $item['content'] ) : cergi_seed_content() ),
		'menu_order'   => $item['order'] ?? 0,
	];

	if ( ! empty( $item['parent'] ) ) {
		$parent = get_page_by_path( $item['parent'], OBJECT, $type );
		if ( $parent ) $args['post_parent'] = $parent->ID;
	}

	if ( $existing ) {
		$args['ID'] = $existing->ID;
		$id         = wp_update_post( $args, true );
		$mark       = '~';
	} else {
		$id   = wp_insert_post( $args, true );
		$mark = '+';
	}

	if ( is_wp_error( $id ) ) {
		$log[] = "! {$type} {$item['slug']}: " . $id->get_error_message();
		return [ 0, false ];
	}

	if ( ! empty( $item['template'] ) ) {
		update_post_meta( $id, '_wp_page_template', $item['template'] );
	}

	$log[] = "{$mark} {$type} {$item['slug']}";
	return [ (int) $id, true ];
}

/**
 * Scrive un campo ACF del prodotto per key (field_prodotto_{nome}): ACF salva anche il
 * riferimento e l'editor mostra il valore. Senza ACF scrive il meta semplice.
 */
function cergi_seed_prodotto_field( string $name, $value, int $post_id ): void {
	if ( function_exists( 'update_field' ) ) {
		update_field( 'field_prodotto_' . $name, $value, $post_id );
		return;
	}
	update_post_meta( $post_id, $name, $value );
}

/**
 * '*' = tutti gli slug disponibili; altrimenti l'elenco indicato.
 */
function cergi_seed_slugs( $value, array $available ): array {
	return $value === '*' ? array_keys( $available ) : (array) $value;
}

function cergi_seed_menu( array $menu, array $page_ids, array $terms, array &$log ): void {
	if ( wp_get_nav_menu_object( $menu['nome'] ) ) {
		$log[] = "= menu {$menu['nome']}: gia presente, non toccato";
		return;
	}

	$menu_id = wp_create_nav_menu( $menu['nome'] );
	if ( is_wp_error( $menu_id ) ) {
		$log[] = '! menu: ' . $menu_id->get_error_message();
		return;
	}

	$add = null;
	$add = function ( array $voce, int $parent ) use ( &$add, $menu_id, $page_ids, $terms ): void {
		$args = [
			'menu-item-title'     => $voce['titolo'],
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
		];

		if ( isset( $voce['pagina'] ) ) {
			$args += [
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page_ids[ $voce['pagina'] ] ?? 0,
			];
		} elseif ( isset( $voce['archivio'] ) ) {
			$args += [
				'menu-item-type'   => 'post_type_archive',
				'menu-item-object' => $voce['archivio'],
			];
		} elseif ( isset( $voce['famiglia'] ) ) {
			$args += [
				'menu-item-type'      => 'taxonomy',
				'menu-item-object'    => 'famiglia',
				'menu-item-object-id' => $terms['famiglia'][ $voce['famiglia'] ] ?? 0,
			];
		}

		$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
		if ( is_wp_error( $item_id ) ) return;

		foreach ( $voce['figli'] ?? [] as $figlio ) {
			$add( $figlio, (int) $item_id );
		}
	};

	foreach ( $menu['voci'] as $voce ) {
		$add( $voce, 0 );
	}

	$locations                       = get_theme_mod( 'nav_menu_locations', [] );
	$locations[ $menu['location'] ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );

	$log[] = "+ menu {$menu['nome']} (posizione {$menu['location']})";
}

// -- Testi segnaposto ----------------------------------------------------------

function cergi_seed_default( string $key ): string {
	$defaults = [
		// 60-90 caratteri: micro-descrizione della card nel listato; 100-140 per settori e materiali.
		'excerpt'     => 'Micro-descrizione di esempio per la griglia, da sostituire con il testo del cliente.',
		// 160-220 caratteri.
		'sottotitolo' => 'Sottotitolo di esempio: a chi serve il prodotto e quale vantaggio concreto porta. Testo segnaposto, da sostituire con quello definitivo del cliente prima della messa online.',
	];

	return $defaults[ $key ] ?? '';
}

/**
 * Contenuto di un pattern del tema (es. la home), se esiste.
 */
function cergi_seed_pattern( string $slug ): string {
	if ( ! $slug ) return '';

	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );

	return is_array( $pattern ) ? (string) ( $pattern['content'] ?? '' ) : '';
}

/**
 * Testo semplice -> blocchi. Paragrafi separati da una riga vuota; "## " e "### " a inizio paragrafo = titoli H2 e H3; righe che iniziano con "- " = elenco.
 * Se il testo contiene gia blocchi (<!-- wp:) resta com'e.
 */
function cergi_seed_blocks( string $text ): string {
	if ( str_contains( $text, '<!-- wp:' ) ) return $text;

	$blocks = [];
	foreach ( (array) preg_split( '/\n\s*\n/', trim( $text ) ) as $chunk ) {
		$chunk = trim( $chunk );
		if ( $chunk === '' ) continue;

		if ( str_starts_with( $chunk, '- ' ) ) {
			$items = array_map(
				fn( $line ) => "<!-- wp:list-item -->\n<li>" . esc_html( trim( substr( trim( $line ), 2 ) ) ) . "</li>\n<!-- /wp:list-item -->",
				preg_split( '/\n/', $chunk )
			);
			$blocks[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', $items ) . "</ul>\n<!-- /wp:list -->";
		} elseif ( str_starts_with( $chunk, '### ' ) ) {
			$blocks[] = "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">" . esc_html( substr( $chunk, 4 ) ) . "</h3>\n<!-- /wp:heading -->";
		} elseif ( str_starts_with( $chunk, '## ' ) ) {
			$blocks[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( substr( $chunk, 3 ) ) . "</h2>\n<!-- /wp:heading -->";
		} else {
			$blocks[] = "<!-- wp:paragraph -->\n<p>" . esc_html( $chunk ) . "</p>\n<!-- /wp:paragraph -->";
		}
	}

	return implode( "\n\n", $blocks );
}

function cergi_seed_content(): string {
	$paragraphs = [
		'Testo segnaposto per il data entry: descrive il contenuto della pagina e serve a provare layout, interlinea e lunghezze. Va sostituito con il testo definitivo fornito dal cliente prima della messa online.',
		'Secondo paragrafo di esempio, per vedere come si comporta la colonna di testo su piu righe. Anche questo testo e solo un segnaposto: non descrive prodotti, materiali o processi reali.',
	];

	return implode(
		"\n\n",
		array_map( fn( $text ) => "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->", $paragraphs )
	);
}

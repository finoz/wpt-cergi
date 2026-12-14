<?php
/**
 * Helper generici per la registrazione dei dati da file di configurazione.
 *
 * Niente logica di progetto qui (prefisso ficus_, riusabile in altri temi):
 * i dati di Cergi stanno nei file di configurazione nelle sottocartelle.
 *
 *   post-types/{slug}.php   return [ 'singular', 'plural', 'gender', 'args' ]
 *   taxonomies/{slug}.php   return [ 'singular', 'plural', 'gender', 'post_types', 'args' ]
 *   fields/{gruppo}.php     return [ 'title', 'location', 'fields' ]  (richiede ACF)
 *
 * Lo slug e il nome del file. Aggiungere un tipo di dato = aggiungere un file.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legge tutti i file di configurazione di una cartella di inc/data/.
 *
 * @return array<string, array>  [ nome-file-senza-estensione => configurazione ]
 */
function ficus_data_configs( string $folder ): array {
	$configs = [];
	$files   = glob( get_theme_file_path( "inc/data/{$folder}/*.php" ) ) ?: [];

	foreach ( $files as $file ) {
		$config = require $file;
		if ( is_array( $config ) ) {
			$configs[ basename( $file, '.php' ) ] = $config;
		}
	}

	return $configs;
}

/**
 * Etichette admin in italiano a partire da singolare e plurale.
 *
 * @param string $gender  'm' (nuovo, tutti i) oppure 'f' (nuova, tutte le).
 */
function ficus_data_labels( string $singular, string $plural, string $gender = 'm' ): array {
	$f     = $gender === 'f';
	$s     = mb_strtolower( $singular );
	$p     = mb_strtolower( $plural );
	$new   = $f ? 'nuova' : 'nuovo';
	$all   = $f ? 'Tutte le' : 'Tutti i';
	$none  = $f ? 'Nessuna' : 'Nessun';
	$found = $f ? 'trovata' : 'trovato';

	return [
		'name'               => $plural,
		'singular_name'      => $singular,
		'menu_name'          => $plural,
		'all_items'          => "{$all} {$p}",
		'add_new'            => 'Aggiungi ' . $new,
		'add_new_item'       => "Aggiungi {$new} {$s}",
		'new_item'           => ucfirst( $new ) . " {$s}",
		'new_item_name'      => 'Nome ' . ( $f ? 'della nuova ' : 'del nuovo ' ) . $s,
		'edit_item'          => "Modifica {$s}",
		'update_item'        => "Aggiorna {$s}",
		'view_item'          => "Visualizza {$s}",
		'view_items'         => "Visualizza {$p}",
		'search_items'       => "Cerca {$p}",
		'not_found'          => "{$none} {$s} {$found}",
		'not_found_in_trash' => "{$none} {$s} {$found} nel cestino",
		'archives'           => "Archivio {$p}",
		'back_to_items'      => "Torna a {$p}",
	];
}

/**
 * Registra un custom post type da configurazione.
 * Default: pubblico, editor a blocchi (show_in_rest), senza archivio, rewrite senza with_front.
 */
function ficus_register_post_type( string $slug, array $config ): void {
	$args = array_merge(
		[
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => false,
			'supports'     => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
			'rewrite'      => [ 'slug' => $slug ],
		],
		$config['args'] ?? []
	);

	if ( is_array( $args['rewrite'] ) ) {
		$args['rewrite'] += [ 'with_front' => false ];
	}

	$args['labels'] = array_merge(
		ficus_data_labels( $config['singular'] ?? $slug, $config['plural'] ?? $slug, $config['gender'] ?? 'm' ),
		$args['labels'] ?? []
	);

	register_post_type( $slug, $args );
}

/**
 * Registra una tassonomia da configurazione.
 * Default: pubblica, in REST (editor a blocchi), colonna in lista admin, non gerarchica.
 */
function ficus_register_taxonomy( string $slug, array $config ): void {
	$args = array_merge(
		[
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'rewrite'           => [ 'slug' => $slug ],
		],
		$config['args'] ?? []
	);

	if ( is_array( $args['rewrite'] ) ) {
		$args['rewrite'] += [ 'with_front' => false ];
	}

	$args['labels'] = array_merge(
		ficus_data_labels( $config['singular'] ?? $slug, $config['plural'] ?? $slug, $config['gender'] ?? 'f' ),
		$args['labels'] ?? []
	);

	register_taxonomy( $slug, (array) ( $config['post_types'] ?? [] ), $args );
}

// -- ACF -----------------------------------------------------------------------
// I gruppi di campi sono registrati da codice (acf_add_local_field_group): la
// configurazione vive nel tema e arriva online col deploy, senza export/import
// ne "Sincronizza" nell'admin. Dall'admin ACF risultano in sola lettura.

/**
 * Registra un gruppo di campi ACF da configurazione.
 *
 * Differenze dall'array ACF nativo (tutto il resto e identico):
 *   - key del gruppo e dei campi generate dallo slug (stabili tra ambienti):
 *     group_{slug}, field_{slug}_{name}, field_{slug}_{name}_{subname}
 *   - location in forma breve: [ 'post_type' => 'prodotto' ]  oppure  [ 'post_type' => [ 'a', 'b' ] ]
 *     (anche 'taxonomy' e 'options_page'). Il formato ACF nativo resta valido.
 */
function ficus_register_field_group( string $slug, array $config ): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) return;

	$slug = str_replace( '-', '_', $slug );

	$config['key']      = 'group_' . $slug;
	$config['fields']   = ficus_acf_keys( $config['fields'] ?? [], $slug );
	$config['location'] = ficus_acf_location( $config['location'] ?? [] );

	acf_add_local_field_group(
		$config + [
			'position'              => 'normal',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'label',
			'active'                => true,
		]
	);
}

/**
 * Aggiunge la key ai campi che non ce l'hanno (ricorsivo su sub_fields).
 */
function ficus_acf_keys( array $fields, string $prefix ): array {
	foreach ( $fields as &$field ) {
		$field['key'] ??= 'field_' . $prefix . '_' . $field['name'];

		if ( ! empty( $field['sub_fields'] ) ) {
			$field['sub_fields'] = ficus_acf_keys( $field['sub_fields'], $prefix . '_' . $field['name'] );
		}
	}
	unset( $field );

	return $fields;
}

/**
 * Espande la location in forma breve nel formato ACF (gruppi in OR).
 */
function ficus_acf_location( array $location ): array {
	$groups = [];

	foreach ( [ 'post_type', 'taxonomy', 'options_page' ] as $param ) {
		foreach ( (array) ( $location[ $param ] ?? [] ) as $value ) {
			$groups[] = [ [ 'param' => $param, 'operator' => '==', 'value' => $value ] ];
		}
	}

	return $groups ?: $location;
}

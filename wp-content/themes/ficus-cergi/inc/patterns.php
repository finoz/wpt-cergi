<?php
/**
 * Pattern del tema (cartella patterns/): categoria nell'inseritore.
 * I file in patterns/ vengono registrati da WordPress in automatico.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_block_pattern_category( 'ficus-cergi', [ 'label' => 'Cergi' ] );
} );

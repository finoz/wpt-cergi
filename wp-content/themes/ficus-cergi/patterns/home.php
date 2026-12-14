<?php
/**
 * Title: Home completa
 * Slug: ficus-cergi/home
 * Description: Tutte le sezioni della home, nell'ordine del design: hero, prodotti, settori, materiali, produzione, chi siamo, fascia.
 * Categories: ficus-cergi
 * Keywords: home, pagina iniziale
 * Viewport Width: 1440
 */

// Compone i pattern delle sezioni: le modifiche a una sezione valgono anche qui.
foreach ( [ 'home-hero', 'section-products', 'section-sectors', 'section-materials', 'section-production', 'section-about', 'band-cta' ] as $part ) {
	include __DIR__ . "/{$part}.php";
	echo "\n\n";
}

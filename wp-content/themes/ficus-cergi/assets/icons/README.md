# Icone

SVG usati da `ficus_icon()` (vedi `inc/icons.php`).

```
assets/icons/{gruppo}/{nome}.svg
```

Gruppi e nomi come nel file Figma (`icon/materiali/biobased` diventa `materiali/biobased.svg`):
`materiali`, `finiture`, `settori`, `specifiche`, `interfaccia`.

**Il nome file e lo slug del contenuto.** L'icona di un termine o di un post si ricava dallo
slug, senza campi in admin:

```php
// finitura con slug "zip"
echo ficus_icon( 'finiture/' . $term->slug );

// settore (post) con slug "moda"
echo ficus_icon( 'settori/' . get_post_field( 'post_name', $settore_id ) );
```

Se il file manca, `ficus_icon()` restituisce stringa vuota: nessun errore, nessuna icona.

**Esportazione da Figma:** `stroke` e `fill` in `currentColor`, cosi il colore si controlla da CSS
(`.icon { color: ... }`).

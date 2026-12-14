# Dati del progetto

Post type, tassonomie e campi stanno nel tema ma separati da stile e template, in file di
configurazione. Aggiungere un tipo di dato = aggiungere un file. Lo slug è il nome del file.

```
inc/data/
  loader.php         carica tutto e aggancia gli hook
  helpers.php        funzioni generiche (ficus_*): registrazione da configurazione
  queries.php        query del progetto (cergi_*): relazioni e prodotti collegati
  post-types/        prodotto, settore, materiale
  taxonomies/        famiglia, finitura, stampa, certificazione
  fields/            gruppi di campi ACF (galleria, prodotto)
```

## Modello

| Cosa | Tipo | Note |
|---|---|---|
| Prodotto | post type | URL `/prodotto/{slug}/`, archivio `/prodotti/` |
| Settore | post type | pagina editoriale, `/settori/{slug}/`, indice `/settori/` |
| Materiale | post type | pagina editoriale, `/materiali/{slug}/`, indice `/materiali/` |
| Famiglia | tassonomia gerarchica su prodotto | `/prodotti/{famiglia}/` è il listato |
| Finitura, Stampa, Certificazione | tassonomie su prodotto | vocabolari controllati, senza pagine pubbliche |
| Galleria | campo ACF su prodotto, settore, materiale | |
| Codice, sottotitolo | campi ACF su prodotto | |
| Vincoli dimensionali, spessore, quantità minima, capacità | campi ACF su prodotto | celle delle specifiche nella scheda; il seed le compila per famiglia |
| Settori, materiali | campi Relationship su prodotto | vedi sotto |
| Micro-descrizione della card | excerpt nativo del prodotto | |
| Descrizione lunga | contenuto nativo del prodotto | |
| `post` | invariato | libero per un futuro blog |

### Relazioni senza duplicare i dati

La relazione vive solo sul **prodotto** (campi `settori` e `materiali`). Le pagine Settore e Materiale
non memorizzano nulla: i loro prodotti si ricavano con la query inversa.

```php
cergi_related_posts( 'settori' );                // settori del prodotto corrente
cergi_products_for( $settore_id, 'settori' );    // WP_Query dei prodotti di un settore
```

Le funzioni leggono il post meta direttamente: i template non dipendono da ACF.

### Icone

L'icona di un termine o di un post si ricava dallo slug: `ficus_icon( 'finiture/' . $term->slug )`.
Nessun campo in admin. Vedi `assets/icons/README.md`.

## Dati di esempio

**Strumenti > Dati di esempio Cergi** importa `seed/cergi.json`: famiglie, finiture, stampa, certificazioni,
materiali, settori, 12 prodotti (10 buste e 2 copriabiti), pagine e menu principale. Le relazioni
prodotto-settori seguono la mappatura confermata da Cergi (Notion, aggiornamento del 6 ottobre).
I testi sono segnaposto e non ci sono immagini.

Si puo rilanciare: cio che esiste gia non viene toccato, a meno di spuntare "Aggiorna". Lo strumento
non esiste quando `WP_ENVIRONMENT_TYPE` e `production`. Per aggiungere o cambiare dati si modifica il JSON.

## Aggiungere un tipo di dato

**Tassonomia**: nuovo file `taxonomies/{slug}.php`

```php
return [
	'singular'   => 'Colore',
	'plural'     => 'Colori',
	'gender'     => 'm',                 // 'm' o 'f': genera le etichette in italiano
	'post_types' => [ 'prodotto' ],
	'args'       => [ 'public' => false, 'show_ui' => true, 'hierarchical' => true, 'rewrite' => false ],
];
```

**Post type**: nuovo file `post-types/{slug}.php` (stessa forma, senza `post_types`).
`args` accetta tutti gli argomenti di `register_post_type()`.

**Campi**: nuovo file `fields/{gruppo}.php`

```php
return [
	'title'    => 'Dati prodotto',
	'location' => [ 'post_type' => 'prodotto' ],   // oppure [ 'post_type' => [ 'a', 'b' ] ]
	'fields'   => [
		[ 'type' => 'text', 'name' => 'codice', 'label' => 'Codice' ],
	],
];
```

I campi sono array ACF standard. Le `key` si generano da sole (`field_{gruppo}_{nome}`) e sono
stabili tra ambienti. Lettura: `get_field( 'codice' )` oppure `get_post_meta( $id, 'codice', true )`.

## Locale e online

Tutto vive nel codice: niente export/import di ACF, niente "Sincronizza". Il deploy del tema porta
con sé post type, tassonomie e definizione dei campi. Dopo aver cambiato slug o rewrite:
**Impostazioni > Permalink > Salva**. I contenuti (e i termini delle tassonomie) invece sono dati
del database e vanno migrati a parte.

I gruppi registrati da codice compaiono in sola lettura nell'admin di ACF: per modificarli si
modifica il file.

URL: `/settori/` e `/materiali/` al plurale (deciso). Si cambiano in una riga (`rewrite` nel file del post type).

## Da decidere

- **Specifiche numeriche** (spessore, larghezza, passo, quantità minime...): il documento cliente le
  dichiara per famiglia. Se tutti i prodotti di una famiglia mostrano gli stessi intervalli bastano
  campi sul termine `famiglia` (la tassonomia resta semplice); se ogni prodotto ha i suoi valori,
  vanno sul prodotto. Per ora sono campi del prodotto; spostarle sul termine non cambia i template, solo dove si leggono.
- **Pagine delle tassonomie**: finitura, stampa e certificazione non hanno URL pubblici. Se servisse
  un listato per finitura, si attiva cambiando `public` e `rewrite` nel file.

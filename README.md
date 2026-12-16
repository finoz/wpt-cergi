# wpt-cergi

Tema WordPress **FiCus Cergi** per il sito di Cergi (packaging flessibile).

Un solo tema (block theme, nessun parent/child). Nasce da Ficus (base PHP e template) e da Adapta-tom
(pipeline Vite + SCSS + TypeScript), con in più il livello dati del progetto: post type, tassonomie e campi.

## Prerequisiti

- Docker Desktop
- nvm + Node 22
- ACF Pro (zip da account ACF): serve per i campi di prodotti, settori e materiali
- Plugin FNZ Forms (repo `finoz/wpp-fnz-forms`): serve per la modale e il modulo di richiesta informazioni.
  Senza, il sito funziona e i pulsanti portano alla pagina Contatti; in admin compare un avviso

## Avvio locale

```bash
# 1. Variabili locali (porte, db). Opzionale: i default funzionano.
cp .env.example .env

# 2. WordPress
docker compose up -d
# WP su http://localhost:8086, Adminer su http://localhost:8087

# 3. Primo setup: http://localhost:8086/wp-admin
#    - decomprimi ACF Pro in wp-content/plugins/advanced-custom-fields-pro e attivalo
#    - FNZ Forms in wp-content/plugins/fnz-forms (per svilupparlo: volume in docker-compose verso la cartella del repo,
#      ../wpp-fnz-forms:/var/www/html/wp-content/plugins/fnz-forms) e attivalo
#    - Impostazioni > FNZ Forms > Recipients: indirizzo che riceve le richieste
#    - Impostazioni > Privacy: scegli la pagina Privacy Policy (il link nel modulo punta a quella)
#    - nella pagina Contatti inserisci lo shortcode [fnz_form id="richiesta"]
#    - attiva il tema "FiCus Cergi"
#    - Impostazioni > Permalink > Salva (rigenera gli URL di prodotti, settori, materiali)

# 4. Vite in modalita dev
cd wp-content/themes/ficus-cergi
nvm use
npm install    # solo la prima volta
npm run dev
```

Plugin e upload locali stanno in `wp-content/plugins/` e `wp-content/uploads/` (montati da Docker,
non versionati: sopravvivono a `docker compose down`).

Porte diverse (più progetti in parallelo): modificare `.env`. Elenco delle porte già usate in `.env.example`.

## Font

Inter (testi) e Montserrat (titoli) sono self-hosted. `theme.json` li dichiara, ma i file vanno
aggiunti a mano in `wp-content/themes/ficus-cergi/assets/fonts/`:

- `Inter-Variable.woff2`
- `Montserrat-Variable.woff2`

Versioni variabili (asse peso 100-900), subset latin: bastano per le lettere accentate italiane.
Senza i file il sito usa il font di sistema.

## Build produzione

```bash
cd wp-content/themes/ficus-cergi
npm run build
# Output in assets/dist/ (gitignored)
```

## Struttura

```
wpt-cergi/
  docker-compose.yml
  wp-content/themes/ficus-cergi/
    functions.php
    style.css                tema + versione (usata dall'updater)
    theme.json               token dal Figma (palette, font, scala testo, spacing) e struttura
    inc/                     base comune, derivata da Ficus (prefisso ficus_)
      setup.php              theme support, pulizia head, blocchi custom, commenti off
      assets.php             enqueue Vite (dev e prod) e CSS editor
      logo.php               logo con fallback da assets/images/logo.*
      icons.php              ficus_icon(): SVG inline da assets/icons/
      block-styles.php       block styles registrati (contratto con lo SCSS)
      title.php              **grassetto** e _corsivo_ nei titoli
      posts-list.php         markup uniforme delle liste post
      updater.php            aggiornamenti da GitHub Release
      data/                  dati del progetto (prefisso cergi_): vedi inc/data/README.md
    blocks/                  blocchi server-side (archive-header, primary-nav)
    parts/  templates/       header, footer, template FSE
    assets/
      scss/  ts/             sorgenti (entry: ts/main.ts, che importa scss/main.scss)
      icons/  fonts/  images/
      dist/                  output Vite (gitignored)
```

## Convenzioni (le stesse di Adapta-tom)

- Root font-size 10px (`html { font-size: 62.5% }`): 1rem = 10px.
- Font-size sempre da `var(--wp--preset--font-size--*)`: i valori in `theme.json` sono mobile,
  `_typography.scss` li sovrascrive per desktop da 769px.
- Spacing in rem diretti, oppure `--space-s|m|l|xl` (fluidi, definiti in `_layout.scss`).
- Colori e famiglie font sempre da `var(--wp--preset--*)`.
- Gli slug hanno gli stessi nomi dei token e degli stili del Figma: `Type/H1` e `--font-size--h1`,
  `color/grey-600` e `--color--grey-600`, `space/24` e `--spacing--24`.
- Un mixin per ogni stile testo del Figma in `_typography.scss`:
  `@use 'typography' as t;` poi `@include t.card-title;`.
- Nessuna variabile Sass per i valori di design: le misure del grid vengono da `theme.json` (content-size,
  wide-size, `custom.reading-size`) tramite variabili CSS (`--grid-*`, `--site-padding`, `--header-h`).
  I breakpoint (768 e 1024) restano numeri scritti nelle media query: le variabili CSS non funzionano in `@media`.
- Un file SCSS per contesto; `blocks/` ha un file per ogni core block personalizzato.
- Prefisso `ficus_` per la base riusabile, `cergi_` per il codice specifico del progetto.

## Stili e pattern per le pagine

Le pagine editoriali (home e altre) si compongono con blocchi core e il blocco **Elenco**; l'aspetto
si sceglie dal pannello **Stile** del blocco. Registrati in `inc/block-styles.php` e `inc/data/entry-list.php`,
CSS in `assets/scss/blocks/_editorial.scss` e `_entry-list.scss`.

| Blocco | Stili |
|---|---|
| Gruppo | Sezione, Intestazione di sezione, Fascia a tutta larghezza, Hero, Riga alta, Testo e azioni, Celle dati |
| Paragrafo | Etichetta, Numero grande |
| Galleria | Slider con contatore (e i carousel) |
| Elenco (famiglie, settori, materiali, prodotti) | Righe, Celle, Card |

I **pattern** in `patterns/` (categoria "Cergi") mettono insieme le sezioni della home; "Home completa"
le include tutte. Colori di sfondo e testo si scelgono dalla palette del tema.

## Ambienti: locale, UAT, produzione

| | Locale | UAT | Produzione |
|---|---|---|---|
| `WP_ENVIRONMENT_TYPE` | `local` (impostato da docker-compose) | `staging` | `production` |
| Codice | git | deploy da VS Code (ftp-kr) | updater da GitHub Release |
| Dati di esempio (Strumenti) | si | no | no |
| Updater GitHub | no | no | si |
| Indicizzazione | - | bloccata | consentita |

Il UAT non e una copia usa e getta: **diventa la produzione** al momento del lancio. Il contenuto
inserito dal cliente vive li e non torna mai piu da locale: una volta partito il data entry, il
database si sposta solo da UAT verso locale (per provare), mai da locale verso UAT.

Nel `wp-config.php` del server:

```php
define( 'WP_ENVIRONMENT_TYPE', 'staging' );   // 'production' al lancio
define( 'WP_DEBUG', false );
define( 'ACF_PRO_LICENSE', '...' );           // chiave ACF Pro (verificare che la licenza copra il dominio)
```

**Primo caricamento del database su UAT**

```bash
# 1. Dump locale con gli URL gia sostituiti (non tocca il db locale)
bin/db-export.sh https://uat.cergi.it

# 2. Su UAT: WordPress installato, tema e ACF Pro caricati; importa dist-db/cergi-*.sql
#    (phpMyAdmin / Adminer / mysql), poi cambia la password dell'admin.
#    Il prefisso delle tabelle deve essere lo stesso (wp_).
```

Il tema va caricato con ftp-kr ignorando `.vite-dev`, `node_modules`, `.git`, `assets/scss`, `assets/ts`
e i file di build (`package*.json`, `vite.config.ts`, `tsconfig.json`), ma **non** `assets/dist`:
prima di caricare `npm run build`.

WP-CLI in locale: `docker compose run --rm wpcli <comando>`.

## Rilascio e aggiornamenti automatici

Il tema si aggiorna da GitHub tramite `Ficus_GitHub_Updater` (repo `finoz/wpt-cergi`).
Un semplice push non innesca nulla: serve una **Release** con tag semver.

```bash
# 1. Bump versione in wp-content/themes/ficus-cergi/style.css  (Version: 0.1.0 -> 0.2.0)
# 2. Commit e push
git add . && git commit -m "release: v0.2.0 - descrizione" && git push
# 3. Tag: la GitHub Action builda gli asset e allega lo zip alla release
git tag v0.2.0 && git push origin v0.2.0
```

Il tag deve coincidere col valore `Version:` di `style.css`, preceduto da `v`.
La Action usa `npm ci`: serve `package-lock.json` committato (si genera con il primo `npm install`).
Per repo privati, in `wp-config.php`: `define( 'FICUS_GITHUB_TOKEN', 'ghp_...' );`

# wpt-cergi

Tema WordPress **FiCus Cergi** per il sito di Cergi (packaging flessibile).

Un solo tema (block theme, nessun parent/child). Nasce da Ficus (base PHP e template) e da Adapta-tom
(pipeline Vite + SCSS + TypeScript), con in più il livello dati del progetto: post type, tassonomie e campi.

## Prerequisiti

- Docker Desktop
- nvm + Node 22
- ACF Pro (zip da account ACF): serve per i campi di prodotti, settori e materiali

## Avvio locale

```bash
# 1. Variabili locali (porte, db). Opzionale: i default funzionano.
cp .env.example .env

# 2. WordPress
docker compose up -d
# WP su http://localhost:8086, Adminer su http://localhost:8087

# 3. Primo setup: http://localhost:8086/wp-admin
#    - decomprimi ACF Pro in wp-content/plugins/advanced-custom-fields-pro e attivalo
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
- Le misure del grid sono variabili Sass in cima a `_layout.scss` e vanno tenute uguali a `theme.json`.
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

# Note sui dati di esempio (cergi.json)

## Fonte

**"15-12- Sito Cergi- contenuti-I tranche"** (Google Doc di Cergi, modificato il 15 dicembre 2026),
che sostituisce la "Griglia caratteristiche prodotti.docx" di ottobre. Per ogni prodotto ha una scheda
(titolo, descrizione breve SEO, sintesi di 250 caratteri, descrizione estesa, dimensioni, spessore,
materiali, settori, CTA) e una tabella etichetta (vincoli, finiture, materiali, settori, stampa,
certificazioni, quantità, capacità). Ci sono anche le pagine dei materiali, dei settori e le introduzioni
delle 4 categorie.

Dove scheda e tabella etichetta si contraddicono, nel JSON vale la **scheda prodotto**; la tabella
etichetta si usa solo per ciò che la scheda non ha (finiture, stampa, certificazioni, quantità,
capacità, passo minimo e passaggio macchina).

## Mappatura sul sito

| Documento                          | Sito                                         |
| ---------------------------------- | -------------------------------------------- |
| Titolo pagina                      | titolo del prodotto                          |
| Descrizione breve (SEO)            | estratto (provvisorio, vedi sotto)           |
| Sintesi 250 caratteri              | campo Sottotitolo (sotto il titolo)          |
| Descrizione estesa                 | contenuto del prodotto                       |
| Dimensioni, vincoli                | righe del campo Dimensioni                   |
| Spessore                           | spessore min e max                           |
| B1, C1, BO1, A1... (tabella)       | campo Codice                                 |
| Introduzione categoria             | descrizione del termine della famiglia       |
| Nota tecnica/normativa materiale   | campo Note tecniche del materiale (nuovo)    |

## Testi barrati

Il documento è letto in markdown, dove il barrato è `~~testo~~`. Ce n'è uno solo:

- **C2 Copriabiti taglio dritto**, finiture compatibili: ~~SAGOMATO TAGLIO RETTO~~.

Le stesse voci in C1 non sono barrate. Ma "sagomato" e "taglio retto" sono i due tipi di copriabito,
non finiture: nel JSON i Copriabiti non hanno finiture.
Rispetto alla griglia di ottobre, le finiture e la stampa degli Accessori (barrate lì) non compaiono più.

## Incongruenze da risolvere con il cliente

1. **Spessore**: scheda 30-120 µm (50-120 per B2, B3, B4, B9), tabella etichetta 30-150, 50-150, 70-120
   (C2) o 20-150 (bobine). Nel JSON: scheda.
2. **Materiali**: la scheda esclude Vergine da tutte le buste, B4 ha 3 materiali, B10 e B11 ne hanno 2, le
   bobine hanno Vergine ma non le resine; la tabella etichetta dice tutti e 5 ovunque. Gli Accessori sono in
   HDPE, che non è tra i materiali: è una riga di dimensioni ("Materiale: HDPE").
3. **Settori**: B10 e B11 sono "Utensileria e aftermarket", ma il testo di B11 parla di brand moda. Le pagine
   settore elencano per Moda "B1, B2, B3, B5, B6, B10, C1, C2" (B10 contraddice la sua scheda, B11 manca) e
   ripetono lo stesso elenco copiato in tutti e quattro i settori. La tabella etichetta assegna tutti e 4 i
   settori a ogni prodotto.
4. **Copriabiti, larghezza massima**: 70 cm nella scheda, 700 cm nella tabella (l'altezza 2100 mm
   coincide con i 210 cm della scheda). Torna con 700 mm. Nel JSON: 70 cm. Prima era stato confermato
   "700 cm": da riconfermare.
5. **Bobine, lato massimo**: 130 cm nella scheda, tubolare massimo 1.100 mm (110 cm) nella tabella.
6. **Mancano**: lato massimo di B2, lato minimo e massimo di B6, capacità produttiva delle bobine, tutti
   i dati di quantità e capacità degli Accessori, la sintesi di 250 caratteri di A2 (c'è il testo
   d'istruzione incollato).
7. **Lunghezze**: titoli sopra i 30 caratteri (B7, B8, B9, B10), descrizioni brevi sotto i 100 (B5, A1,
   A2), sintesi di B7 oltre i 250. La **micro-descrizione di 60-90 caratteri** delle card non esiste nel
   documento ("dato recuperato dal DB"): provvisoriamente le card mostrano la descrizione breve SEO.
8. **Copia e incolla**: i 4 materiali diversi dal Riciclato hanno il testo del Riciclato (importato solo
   quello); i settori Utensileria, Promozionale e Imballaggio hanno titolo e descrizione breve di Moda
   (importate solo le descrizioni estese); la tabella dei Ganci riporta il modello Alby (maniglia).
   Peso "ca 36 mg" probabile errore (g).
9. **Soffietto e tipi**: soffietto, gancio e foro euro sono finiture di tutte le buste ma anche parte del
   nome di alcuni tipi (B6, B8, B9, B7).
10. **Refusi lasciati come nel documento**: "ed praticità" (B9), "foro ometto" (C2), "in stesa" (BO2),
    "µA" nelle tabelle. Rimossi solo gli spazi doppi e gli asterischi di *minigrip*.
11. **CTA**: bobine e accessori non ne hanno. **Titoli pagina** diversi dal nome: "Buste in Plastica",
    "Accessori per il packaging", "Packaging per la Moda": non importati, il titolo resta il nome.
12. **Immagini**: segnaposto nel documento, non importate.

## Codici

Formato `LETTERE-000`, con la numerazione del cliente: B-001...B-011 (buste), C-001...C-002 (copriabiti),
BO-001...BO-002 (bobine), A-001...A-002 (accessori). Nel JSON sono il campo `codice`, esplicito su ogni
prodotto: non cambia se si aggiungono prodotti in mezzo. Se manca, il seed lo ricava dal `prefisso` della
famiglia e dall'ordine. In admin (`inc/data/validation.php`) il campo è obbligatorio, accetta solo il
formato (1-2 lettere maiuscole, trattino, 3 cifre) e deve essere unico tra i prodotti.

## Pagine

La home si costruisce a mano con i pattern. Le altre hanno una base di contenuto, scritta **solo con ciò
che c'è nei testi del cliente** (ciclo produttivo, materiali, UNI EN 15343, certificazioni CSI e OK
Compost, quantità minime e capacità, indirizzo e contatti del footer): Chi siamo, Sostenibilità e
certificazioni, Produzione, Contatti. Non ci sono storia, date, numeri o claim inventati: sono un punto di
partenza da far rivedere al cliente. Privacy policy e Cookie policy sono bozze (non pubblicate) in attesa dei
testi. Il modulo di richiesta preventivo non c'è ancora: la pagina Contatti ha solo i recapiti.

**Materiali e settori.** Dal documento c'è il testo vero solo del Riciclato (con la nota UNI EN 15343), della
Moda e le descrizioni estese degli altri tre settori. Le descrizioni brevi di Utensileria, Promozionale e
Imballaggio sono riassunti dei loro testi lunghi. I testi di Biobased, Biocompostabile, Vergine e Resine
biologiche **non vengono dal cliente**: sono scritti da noi, brevi e senza dati tecnici, solo con ciò che
torna dalle schede prodotto. Il cliente li deve rivedere o sostituire. I template `single-settore` e
`single-materiale` sono ancora provvisori: titolo, estratto e testo, senza prodotti collegati né note
tecniche.

Nel testo del JSON, `## ` è un titolo H2, `### ` un H3 e le righe con `- ` un elenco.

## Prima di rilanciare il seed

Gli slug dei prodotti sono cambiati (da `busta-con-zip` a `buste-con-cerniera-a-pressione`, e così via):
vanno cestinati i 12 prodotti vecchi, altrimenti restano accanto ai nuovi. Poi Strumenti > Dati di
esempio Cergi, con "Aggiorna" spuntato: aggiorna anche le descrizioni delle famiglie, i materiali e i settori.

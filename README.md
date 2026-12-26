# DB Piloti

Plugin WordPress per le schede di piloti e mongolfiere di un raduno aerostatico. Ogni scheda è un equipaggio: un pallone, un pilota, un numero di iscrizione.

Le schede si mostrano sul sito con lo shortcode `[db_piloti]` e nelle app e PWA tramite un file JSON statico.

Niente servizi esterni, niente registrazioni, niente tracciamento.

## La scheda

| Pilota | Pallone |
|---|---|
| Numero di iscrizione (unico: avviso se è già usato) | Nome del pallone o sponsor |
| Nome e cognome | Foto del pallone |
| Nazionalità (codice ISO a 2 lettere: IT, FR, DE…) | Matricola, costruttore, modello |
| Foto del pilota | Volume (m³), anno, forma classica o special shape |

In più ci sono le curiosità in italiano e in inglese, e il riquadro **Consenso alla pubblicazione**.

## Quando una scheda è visibile

Solo se è **pubblicata** e ha **numero**, **nome e cognome** e la **spunta del consenso**. Se manca qualcosa, WordPress la salva in bozza e dice cosa manca. Anche l'elenco mostra per ogni scheda "Visibile" oppure "Manca: …".

## Consenso e privacy

- Il consenso si raccoglie con un modulo firmato dal pilota. Nella scheda si registrano la spunta, la data e un riferimento al modulo (per esempio il numero di protocollo). Il plugin annota anche chi ha messo la spunta e quando. Questi dati non vengono mai pubblicati.
- **Revoca:** togli la spunta. La scheda sparisce da sito e app, e le sue foto pubblicate vengono cancellate entro pochi minuti, appena il file viene rigenerato.
- **Cancellazione:** cancellando la scheda definitivamente (dal cestino) si cancellano anche le foto caricate dalla scheda stessa.
- **Foto pubblicate:** sono copie ridimensionate (720 px) nella cartella `wp-content/uploads/dbpl/`, **senza dati EXIF** (posizione GPS, fotocamera). Gli originali restano nella libreria media.
- Se **DB Privacy Hub** è installato, il trattamento compare nel registro dei trattamenti.

## Shortcode

```
[db_piloti]
[db_piloti lingua="en"]
[db_piloti filtri="no"]
```

Mostra una griglia di schede con il numero e, in grande, nome e cognome del pilota; sotto compare il nome del pallone, se c'è. Ci sono la ricerca (pilota, pallone, matricola, nazione) e i filtri (special shape e nazioni, quando ce ne sono). Toccando una scheda si apre il dettaglio con le due foto e i dati tecnici. È accessibile da tastiera e funziona anche senza JavaScript (solo la griglia).

I colori si cambiano dal tema con le variabili CSS `--dbpl-accent` e `--dbpl-ink` su `.dbpl-wall`.

## File per app e PWA

`wp-content/uploads/dbpl/piloti.json`, rigenerato a ogni modifica:

```json
{
  "version": 1,
  "updated": "2027-01-02T18:00:00+01:00",
  "foto": "https://esempio.it/wp-content/uploads/dbpl/",
  "piloti": [
    {
      "id": "dbpl-321",
      "numero": 12,
      "nome": "Mario",
      "cognome": "Rossi",
      "nazione": "IT",
      "foto_pilota": "321-pilota-1a2b3c4d5e.webp",
      "foto_pallone": "321-pallone-6f7a8b9c0d.webp",
      "pallone": {
        "nome": "Città di Mondovì",
        "matricola": "I-ABCD",
        "costruttore": "Cameron Balloons",
        "modello": "Z-105",
        "volume_m3": 3000,
        "anno": 2019,
        "forma": "classica"
      },
      "info": { "it": "…", "en": "…" }
    }
  ]
}
```

- Le schede sono ordinate per numero. I campi vuoti valgono `null`.
- Le foto sono nomi di file da unire a `foto`. Il nome cambia quando cambia la foto, quindi le app possono tenerle in cache per sempre.

## Permessi

La capacità `dbpl_manage` viene data ad amministratori, editor e a chi gestisce già DB Voli Oggi o DB Punti Mappa. Altri ruoli: filtro `dbpl_roles`.

## Requisiti

WordPress 5.8+, PHP 7.4+. Per le foto in WebP serve il supporto WebP di GD o Imagick; altrimenti il plugin usa JPEG.

## Aggiornamenti

Automatici dalle release GitHub di `dadebertolino/db-piloti`.

## Licenza

GPL v2 o successiva.

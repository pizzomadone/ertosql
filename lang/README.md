# Aggiungere una lingua

Il sito è già pronto per più lingue: per ora esiste solo l'italiano.

1. Copia `lang/it.php` in `lang/<codice>.php` (es. `lang/en.php`) e traduci i
   testi. Le chiavi a sinistra non vanno cambiate, i segnaposto tra graffe
   (`{name}`, `{count}`...) vanno lasciati identici.
   Le chiavi mancanti vengono prese dalla lingua predefinita.
2. Traduci le pagine lunghe copiando i file con il suffisso della lingua:
   - `app/views/pages/guide.it.php` → `guide.en.php`
   - `app/views/pages/privacy.it.php` → `privacy.en.php`
3. Attiva la lingua in `config/config.php`:

   ```php
   'languages' => [
       'it' => 'Italiano',
       'en' => 'English',
   ],
   ```

Quando le lingue sono più di una compare il selettore nell'intestazione.
La lingua viene scelta così: parametro `?lang=en` (ricordato in un cookie),
preferenza salvata nell'account, lingua del browser, lingua predefinita.

## Cosa resta legato all'italiano

- Le frasi della «Lettura del modello» usano plurale e genere dei nomi. Le
  regole italiane sono in `public/assets/js/core/grammar.js`: per una nuova
  lingua si può registrare un oggetto con le funzioni `gender()` e `plural()`
  (senza regole i nomi restano invariati).
- I progetti di esempio (`public/assets/js/core/examples.js`) sono scritti in
  italiano.
- Gli URL delle pagine (`/guida`, `/registrati`, ...) sono in italiano e sono
  definiti in `app/routes.php`.

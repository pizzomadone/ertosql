# Translations

ERtoSQL ships in English (the reference language), Italian, Spanish, French,
German and Portuguese (Brazil).

## Adding a language

1. Copy `lang/en.php` to `lang/<code>.php` (e.g. `lang/nl.php`) and translate
   the texts. Do not change the keys on the left, and keep the placeholders in
   braces (`{name}`, `{count}`…) exactly as they are. A missing key falls back
   to English.
2. A few keys are settings rather than text:
   - `meta.locale`: locale for Open Graph (`nl_NL`);
   - `format.*`: date formats (PHP `date()` letters) and number separators;
   - `model.fk_order`: `entity_first` builds foreign keys as `CityID`,
     `key_first` as `IdCity`;
   - `model.surrogate_key` and `editor.default_pk`: name patterns for keys,
     `{entity}` is replaced by the entity name;
   - `home.demo_line_*` and `editor.end_sentence_*`: word order of the
     sentences, so that languages like German can put the verb at the end.
3. Translate the long pages:
   - `app/views/pages/privacy.en.php` → `privacy.nl.php` (copy the file);
   - the guide is a standalone page: in *Admin → Articles* open it, choose
     the new language and translate the copy the editor starts from.
4. Add the language to `languages` in `config/defaults.php` (or in
   `config/config.php`):

   ```php
   'languages' => [
       'en' => 'English',
       // ...
       'nl' => 'Nederlands',
   ],
   ```

5. Run `python3 tests/i18n-keys.py`: it lists keys that are missing or extra
   compared with English, and placeholders that do not match.

The new language is then served under `/nl/…`, appears in the language menu
and in the footer, and gets its own `hreflang` tags and sitemap entries.

## Grammar of the “model in words”

The sentences that read the model back (“Each city may host one or more
museums”) need the gender and plural of entity names. The rules live in
`public/assets/js/core/grammar.js`, one object per language with `gender()`,
`plural()` and `lowerNouns`. Without rules, names are left as they are.
German avoids the problem by using “Instanz von …” in its sentences.

## Example projects

The examples in `public/assets/js/core/examples.js` have their names
translated per language (entities, attributes, relationships and comments).
Add an entry for the new language there; otherwise the English names are used.

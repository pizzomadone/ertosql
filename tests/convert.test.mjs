// Test del motore di conversione: node tests/convert.test.mjs
// Usa le stringhe reali delle lingue (lette da lang/*.php tramite PHP):
// prima l'italiano, poi l'inglese e le altre lingue.
import { execFileSync } from 'node:child_process';
import assert from 'node:assert/strict';
import { setI18n } from '../public/assets/js/core/i18n.js';
import { convert } from '../public/assets/js/core/convert.js';
import { generateSQL } from '../public/assets/js/core/sql.js';
import { readModel } from '../public/assets/js/core/reading.js';
import { loadExample } from '../public/assets/js/core/examples.js';
import { normalize, newRelationship } from '../public/assets/js/core/model.js';
import { grammarFor } from '../public/assets/js/core/grammar.js';

const loadLang = (lang) => JSON.parse(execFileSync('php', ['-r', `echo json_encode(require "lang/${lang}.php");`]));
setI18n('it', loadLang('it'));

let passed = 0;
function test(name, fn) {
  try { fn(); passed++; console.log('ok  ' + name); } catch (e) { console.error('FAIL ' + name); throw e; }
}
const table = (res, name) => res.tables.find((t) => t.name === name);
const cols = (t) => t.columns.map((c) => c.name);

test('musei: tre tabelle con chiavi esterne dal lato N', () => {
  const { model } = loadExample('musei');
  const res = convert(model);
  assert.deepEqual(res.tables.map((t) => t.name), ['Museo', 'Opera', 'Città', 'Artista']);
  assert.deepEqual(cols(table(res, 'Museo')), ['CodiceMuseo', 'Denominazione', 'CodiceCittà']);
  assert.deepEqual(cols(table(res, 'Opera')), ['NumeroCatalogo', 'Titolo', 'Tipo', 'Anno', 'CodiceMuseo', 'CodiceArtista']);
  const museo = table(res, 'Museo');
  assert.equal(museo.columns[2].nullable, false, 'ogni museo DEVE stare in una città');
  assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0);
});

test('ospedale: attributi delle associazioni e nomi di chiave generici', () => {
  const { model } = loadExample('ospedale');
  const res = convert(model);
  const paz = table(res, 'Paziente');
  assert.deepEqual(cols(paz), ['Codice', 'Cognome', 'Nome', 'Indirizzo', 'NumTelef',
    'NumeroStanza', 'InizioRicovero', 'FineRicovero', 'CodiceChirurgo', 'DataIntervento', 'OraIntervento', 'SalaOperatoria']);
  const byName = Object.fromEntries(paz.columns.map((c) => [c.name, c]));
  assert.equal(byName.NumeroStanza.nullable, false);
  assert.equal(byName.InizioRicovero.nullable, false);
  assert.equal(byName.CodiceChirurgo.nullable, true);
  assert.equal(byName.DataIntervento.type, 'DATE');
  assert.equal(byName.OraIntervento.type, 'TIME');
});

test('scuola: N:N con attributi, ricorsiva con ruoli, multivalore', () => {
  const { model } = loadExample('scuola');
  const res = convert(model);
  assert.deepEqual(res.tables.map((t) => t.name), ['Studente', 'Corso', 'Docente', 'Frequentare', 'Precedere', 'Telefono']);
  assert.deepEqual(cols(table(res, 'Frequentare')), ['Matricola', 'CodiceCorso', 'Voto', 'DataEsame']);
  assert.deepEqual(table(res, 'Frequentare').pk, ['Matricola', 'CodiceCorso']);
  assert.deepEqual(cols(table(res, 'Precedere')), ['CodiceCorsoPropedeutico', 'CodiceCorsoSuccessivo']);
  assert.deepEqual(cols(table(res, 'Corso')), ['CodiceCorso', 'Titolo', 'Ore', 'CodiceDocente']);
  assert.deepEqual(cols(table(res, 'Telefono')), ['Matricola', 'Telefono']);
  assert.deepEqual(table(res, 'Telefono').pk, ['Matricola', 'Telefono']);
});

test('entità debole: la chiave esterna entra nella chiave primaria', () => {
  const m = normalize({
    entities: [
      { id: 'ed', name: 'Edificio', attributes: [{ name: 'CodiceEdificio', pk: true }] },
      { id: 'au', name: 'Aula', attributes: [{ name: 'Numero', pk: true }, { name: 'Posti' }] },
    ],
    relationships: [{ id: 'r', name: 'Contenere', ends: [
      { entity: 'ed', min: 0, max: 'N' }, { entity: 'au', min: 1, max: '1', identifying: true }] }],
  });
  const res = convert(m);
  const aula = table(res, 'Aula');
  assert.deepEqual(aula.pk, ['Numero', 'CodiceEdificio']);
  assert.equal(aula.fks.length, 1);
});

test('1:1 con UNIQUE dal lato obbligatorio', () => {
  const m = normalize({
    entities: [
      { id: 'p', name: 'Persona', attributes: [{ name: 'CodiceFiscale', pk: true }] },
      { id: 'c', name: 'Patente', attributes: [{ name: 'NumeroPatente', pk: true }] },
    ],
    relationships: [{ id: 'r', name: 'Possedere', ends: [
      { entity: 'p', min: 0, max: '1' }, { entity: 'c', min: 1, max: '1' }] }],
  });
  const res = convert(m);
  assert.deepEqual(cols(table(res, 'Patente')), ['NumeroPatente', 'CodiceFiscale']);
  assert.deepEqual(table(res, 'Patente').uniques, [['CodiceFiscale']]);
  assert.equal(table(res, 'Persona').fks.length, 0);
  assert.equal(table(res, 'Persona').columns[0].type, 'CHAR(16)');
});

test('entità senza chiave: aggiunta chiave surrogata e avviso', () => {
  const m = normalize({ entities: [{ id: 'x', name: 'Prodotto', attributes: [{ name: 'Descrizione' }] }] });
  const res = convert(m);
  assert.equal(table(res, 'Prodotto').pk[0], 'IdProdotto');
  assert.ok(res.warnings.some((w) => w.code === 'entity_no_pk'));
});

test('attributo che duplica la chiave esterna genera un avviso', () => {
  const { model } = loadExample('musei');
  model.entities.find((e) => e.name === 'Museo').attributes.push({ id: 'zz', name: 'CodiceCittà', type: 'INT', pk: false });
  const res = convert(model);
  assert.ok(res.warnings.some((w) => w.code === 'attr_looks_fk'));
});

test('SQL MySQL: ordine delle tabelle e chiavi esterne', () => {
  const { model, title } = loadExample('musei');
  const sql = generateSQL(convert(model), title, { dialect: 'mysql' });
  const iCitta = sql.indexOf('CREATE TABLE Citta');
  const iMuseo = sql.indexOf('CREATE TABLE Museo');
  assert.ok(iCitta >= 0 && iMuseo > iCitta, 'Città prima di Museo');
  assert.match(sql, /FOREIGN KEY \(CodiceCitta\) REFERENCES Citta \(CodiceCitta\)/);
  assert.match(sql, /ENGINE=InnoDB/);
});

test('SQL per tutti i dialetti senza errori evidenti', () => {
  for (const key of ['musei', 'ospedale', 'scuola']) {
    const { model, title } = loadExample(key);
    const res = convert(model);
    for (const dialect of ['mysql', 'postgresql', 'sqlite', 'sqlserver']) {
      const sql = generateSQL(res, title, { dialect, dropTables: true, createDatabase: true });
      assert.ok(!/undefined|NaN|\[object/.test(sql), `${key}/${dialect}`);
      assert.ok(!/sql\.|model\./.test(sql), 'chiavi di traduzione mancanti in ' + dialect);
    }
  }
  const s = generateSQL(convert(loadExample('ospedale').model), 'x', { dialect: 'sqlserver' });
  assert.match(s, /Televisore BIT/);
});

test('lettura del modello in italiano', () => {
  const { model } = loadExample('musei');
  const r = readModel(model);
  const osp = r.find((x) => x.rel.name === 'Ospitare');
  assert.equal(osp.sentences[0], 'Ogni città può ospitare uno o più musei.');
  assert.equal(osp.sentences[1], 'Ogni museo deve essere ospitato in una sola città.');
  const esp = r.find((x) => x.rel.name === 'Esporre');
  assert.equal(esp.sentences[0], 'Ogni museo può esporre una o più opere.');
});

test('plurali italiani', () => {
  const g = grammarFor('it');
  const cases = { Museo: 'Musei', Opera: 'Opere', Città: 'Città', Artista: 'Artisti', Chirurgo: 'Chirurghi', Medico: 'Medici', Stanza: 'Stanze', Paziente: 'Pazienti', Banca: 'Banche', Negozio: 'Negozi' };
  for (const [s, p] of Object.entries(cases)) assert.equal(g.plural(s), p);
});

test('relazione di default 1:N e normalize robusto', () => {
  const r = newRelationship('X', 'a', 'b');
  assert.equal(r.ends[0].max, 'N');
  const m = normalize({ entities: [{ id: 'a', name: 'A' }], relationships: [{ ends: [{ entity: 'a' }, { entity: 'zzz' }] }] });
  assert.equal(m.relationships.length, 0, 'associazioni verso entità inesistenti scartate');
});

// ---------------------------------------------------------------------------
// Inglese (lingua principale) e altre lingue
// ---------------------------------------------------------------------------
setI18n('en', loadLang('en'));

test('en: museums, foreign keys named entity first (CityID)', () => {
  const { model } = loadExample('museums', 'en');
  const res = convert(model);
  assert.deepEqual(res.tables.map((t) => t.name), ['Museum', 'Artwork', 'City', 'Artist']);
  assert.deepEqual(cols(table(res, 'Museum')), ['MuseumID', 'Name', 'CityID']);
  assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0);
});

test('en: generic keys get the entity name in front (SurgeonID, RoomNumber)', () => {
  const { model } = loadExample('hospital', 'en');
  const names = cols(table(convert(model), 'Patient'));
  assert.ok(names.includes('SurgeonID'), names.join(','));
  assert.ok(names.includes('RoomNumber'), names.join(','));
});

test('en: model in words', () => {
  const r = readModel(loadExample('museums', 'en').model);
  const host = r.find((x) => x.rel.name === 'Host');
  assert.equal(host.sentences[0], 'Each city may host one or more museums.');
  assert.equal(host.sentences[1], 'Each museum must be hosted in one and only one city.');
});

test('en: movies example in crow notation with a junction table', () => {
  const { model } = loadExample('movies', 'en');
  assert.equal(model.notation, 'crow');
  const res = convert(model);
  const classify = table(res, 'Classify');
  assert.ok(classify, 'N:N becomes a table');
  assert.deepEqual(classify.pk.slice().sort(), ['CategoryID', 'FilmID']);
});

test('en: surrogate key when an entity has no identifier', () => {
  const m = normalize({ entities: [{ id: 'a', name: 'Order', attributes: [{ id: 'x', name: 'Total' }] }] });
  const res = convert(m);
  assert.equal(table(res, 'Order').pk[0], 'OrderID');
});

for (const lang of ['en', 'it', 'es', 'fr', 'de', 'pt']) {
  test(`${lang}: all examples convert and produce clean SQL and sentences`, () => {
    setI18n(lang, loadLang(lang));
    for (const key of ['museums', 'hospital', 'school', 'movies']) {
      const ex = loadExample(key, lang);
      assert.ok(ex && ex.title, `${lang}/${key} exists`);
      const res = convert(ex.model);
      assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0, `${lang}/${key} errors`);
      for (const dialect of ['mysql', 'postgresql', 'sqlite', 'sqlserver']) {
        const sql = generateSQL(res, ex.title, { dialect, dropTables: true, createDatabase: true });
        assert.ok(!/undefined|NaN|\[object|\{[a-z_]+\}/.test(sql), `${lang}/${key}/${dialect}`);
        assert.ok(!/\b(sql|model)\.[a-z_]+/.test(sql), `missing translation in ${lang}/${key}/${dialect}`);
      }
      for (const r of readModel(ex.model)) {
        for (const s of r.sentences) assert.ok(!/\{|reading\.|undefined/.test(s), `${lang}: ${s}`);
      }
    }
  });
}

test('de: sentences use "Instanz von" and keep the verb at the end', () => {
  setI18n('de', loadLang('de'));
  const r = readModel(loadExample('museums', 'de').model);
  assert.ok(r.length > 0);
  for (const x of r) for (const s of x.sentences) assert.match(s, /^Jede Instanz von /);
});

console.log(`\n${passed} test superati`);

// Test del motore di conversione: node tests/convert.test.mjs
// Usa le stringhe reali delle lingue (lette da lang/*.php tramite PHP):
// prima l'italiano, poi l'inglese e le altre lingue.
import { execFileSync } from 'node:child_process';
import assert from 'node:assert/strict';
import { setI18n, t } from '../public/assets/js/core/i18n.js';
import { convert } from '../public/assets/js/core/convert.js';
import { generateSQL } from '../public/assets/js/core/sql.js';
import { readModel, readHierarchies } from '../public/assets/js/core/reading.js';
import { loadExample } from '../public/assets/js/core/examples.js';
import { normalize, newRelationship, removeEntity, isAncestor } from '../public/assets/js/core/model.js';
import { grammarFor } from '../public/assets/js/core/grammar.js';

const loadLang = (lang) => JSON.parse(execFileSync('php', ['-r', `echo json_encode(require "lang/${lang}.php");`]));
setI18n('it', loadLang('it'));

let passed = 0;
function test(name, fn) {
  try { fn(); passed++; console.log('ok  ' + name); } catch (e) { console.error('FAIL ' + name); throw e; }
}
const table = (res, name) => res.tables.find((t) => t.name === name);
const cols = (t) => t.columns.map((c) => c.name);

test('etichette e album: tre tabelle con chiavi esterne dal lato N', () => {
  const { model } = loadExample('music');
  const res = convert(model);
  assert.deepEqual(res.tables.map((t) => t.name), ['Etichetta', 'Album', 'Paese', 'Artista']);
  assert.deepEqual(cols(table(res, 'Etichetta')), ['CodiceEtichetta', 'Denominazione', 'CodicePaese']);
  assert.deepEqual(cols(table(res, 'Album')), ['CodiceAlbum', 'Titolo', 'Genere', 'AnnoUscita', 'CodiceEtichetta', 'CodiceArtista']);
  const etichetta = table(res, 'Etichetta');
  assert.equal(etichetta.columns[2].nullable, false, 'ogni etichetta DEVE avere sede in un paese');
  assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0);
});

test('pensione per cani: attributi delle associazioni e nomi di chiave generici', () => {
  const { model } = loadExample('kennel');
  const res = convert(model);
  const cane = table(res, 'Cane');
  assert.deepEqual(cols(cane), ['Microchip', 'Nome', 'Razza', 'Nascita', 'TelefonoProprietario',
    'NumeroBox', 'DataArrivo', 'DataPartenza', 'CodiceVeterinario', 'DataVisita', 'OraVisita', 'Ambulatorio']);
  const byName = Object.fromEntries(cane.columns.map((c) => [c.name, c]));
  assert.equal(byName.NumeroBox.nullable, false);
  assert.equal(byName.DataArrivo.nullable, false);
  assert.equal(byName.CodiceVeterinario.nullable, true);
  assert.equal(byName.DataVisita.type, 'DATE');
  assert.equal(byName.OraVisita.type, 'TIME');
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
  const { model } = loadExample('music');
  model.entities.find((e) => e.name === 'Etichetta').attributes.push({ id: 'zz', name: 'CodicePaese', type: 'CHAR(2)', pk: false });
  const res = convert(model);
  assert.ok(res.warnings.some((w) => w.code === 'attr_looks_fk'));
});

test('SQL MySQL: ordine delle tabelle e chiavi esterne', () => {
  const { model, title } = loadExample('music');
  const sql = generateSQL(convert(model), title, { dialect: 'mysql' });
  const iPaese = sql.indexOf('CREATE TABLE Paese');
  const iEtichetta = sql.indexOf('CREATE TABLE Etichetta');
  assert.ok(iPaese >= 0 && iEtichetta > iPaese, 'Paese prima di Etichetta');
  assert.match(sql, /FOREIGN KEY \(CodicePaese\) REFERENCES Paese \(CodicePaese\)/);
  assert.match(sql, /ENGINE=InnoDB/);
});

test('SQL per tutti i dialetti senza errori evidenti', () => {
  for (const key of ['music', 'kennel', 'scuola']) {
    const { model, title } = loadExample(key);
    const res = convert(model);
    for (const dialect of ['mysql', 'postgresql', 'sqlite', 'sqlserver']) {
      const sql = generateSQL(res, title, { dialect, dropTables: true, createDatabase: true });
      assert.ok(!/undefined|NaN|\[object/.test(sql), `${key}/${dialect}`);
      assert.ok(!/sql\.|model\./.test(sql), 'chiavi di traduzione mancanti in ' + dialect);
    }
  }
  const s = generateSQL(convert(loadExample('kennel').model), 'x', { dialect: 'sqlserver' });
  assert.match(s, /Riscaldato BIT/);
});

test('lettura del modello in italiano', () => {
  const { model } = loadExample('music');
  const r = readModel(model);
  const osp = r.find((x) => x.rel.name === 'Ospitare');
  assert.equal(osp.sentences[0], 'Ogni paese può ospitare una o più etichette.');
  assert.equal(osp.sentences[1], 'Ogni etichetta deve avere sede in un solo paese.');
  const pub = r.find((x) => x.rel.name === 'Pubblicare');
  assert.equal(pub.sentences[0], 'Ogni etichetta può pubblicare uno o più album.');
  const vis = readModel(loadExample('kennel').model).find((x) => x.rel.name === 'Visitare');
  assert.equal(vis.sentences[1], 'Ogni cane può essere visitato da un solo veterinario.');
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

test('en: record labels, foreign keys keep the key name (CountryCode)', () => {
  const { model } = loadExample('music', 'en');
  const res = convert(model);
  assert.deepEqual(res.tables.map((t) => t.name), ['Label', 'Album', 'Country', 'Artist']);
  assert.deepEqual(cols(table(res, 'Label')), ['LabelID', 'Name', 'CountryCode']);
  assert.deepEqual(cols(table(res, 'Album')).slice().sort(), ['AlbumID', 'ArtistID', 'Genre', 'LabelID', 'ReleaseYear', 'Title']);
  assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0);
});

test('old example names open the examples that replaced them', () => {
  assert.equal(loadExample('museums', 'en').title, loadExample('music', 'en').title);
  assert.equal(loadExample('ospedale', 'it').title, loadExample('kennel', 'it').title);
});

test('en: generic keys get the entity name in front (VeterinarianID, KennelNumber)', () => {
  const { model } = loadExample('kennel', 'en');
  const names = cols(table(convert(model), 'Dog'));
  assert.ok(names.includes('VeterinarianID'), names.join(','));
  assert.ok(names.includes('KennelNumber'), names.join(','));
});

test('en: model in words', () => {
  const r = readModel(loadExample('music', 'en').model);
  const host = r.find((x) => x.rel.name === 'Host');
  assert.equal(host.sentences[0], 'Each country may host one or more labels.');
  assert.equal(host.sentences[1], 'Each label must be based in one and only one country.');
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
    for (const key of ['music', 'kennel', 'school', 'movies', 'university']) {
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
      for (const r of readHierarchies(ex.model)) {
        for (const s of r.sentences) assert.ok(!/\{|reading\.|undefined/.test(s), `${lang}: ${s}`);
      }
    }
    // la gerarchia dell'esempio "università" con tutti i metodi e tutte le coperture
    for (const strategy of ['tables', 'single', 'merge']) {
      for (const [total, exclusive] of [[true, true], [true, false], [false, true], [false, false]]) {
        const ex = loadExample('university', lang);
        Object.assign(ex.model.generalizations[0], { strategy, total, exclusive });
        const res = convert(ex.model);
        assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0);
        for (const dialect of ['mysql', 'postgresql', 'sqlite', 'sqlserver']) {
          const sql = generateSQL(res, ex.title, { dialect });
          assert.ok(!/undefined|NaN|\[object|\{[a-z_]+\}/.test(sql), `${lang}/${strategy}/${dialect}`);
          assert.ok(!/\b(sql|model|editor)\.[a-z_]+/.test(sql), `missing translation in ${lang}/${strategy}/${dialect}`);
        }
        for (const c of res.constraints) {
          const text = t('model.constraint_' + c.code, c.params);
          assert.ok(!/\{|model\./.test(text), `${lang}: ${text}`);
        }
        for (const w of res.warnings) assert.ok(!/\{|warnings\./.test(t('warnings.' + w.code, w.params)), `${lang}: ${w.code}`);
      }
    }
  });
}

// ---------------------------------------------------------------------
// Gerarchie (generalizzazioni)
// ---------------------------------------------------------------------
const uni = (patch = {}) => {
  setI18n('en', loadLang('en'));
  const { model } = loadExample('university', 'en');
  Object.assign(model.generalizations[0], patch);
  return model;
};

test('hierarchy, one table per entity: the child key is also a foreign key to the parent', () => {
  const res = convert(uni({ strategy: 'tables' }));
  assert.deepEqual(res.tables.map((x) => x.name), ['Person', 'Student', 'Professor', 'Course', 'Department', 'Attend']);
  const st = table(res, 'Student');
  assert.deepEqual(st.pk, ['PersonID']);
  assert.equal(st.fks[0].kind, 'isa');
  assert.equal(res.byKey.get(st.fks[0].refTable).name, 'Person');
  assert.deepEqual(res.constraints.map((c) => c.code), ['gen_total', 'gen_exclusive']);
  assert.match(generateSQL(res, 'U', { dialect: 'mysql' }), /-- hierarchy: same key as Person/);
});

test('hierarchy, one table: children attributes become optional, a type column tells them apart', () => {
  const res = convert(uni({ strategy: 'single' }));
  assert.deepEqual(res.tables.map((x) => x.name), ['Person', 'Course', 'Department', 'Attend']);
  const p = table(res, 'Person');
  assert.deepEqual(cols(p), ['PersonID', 'LastName', 'FirstName', 'BirthDate', 'Type', 'StudentNumber', 'EnrollmentYear', 'Office', 'DepartmentID']);
  const by = Object.fromEntries(p.columns.map((c) => [c.name, c]));
  assert.equal(by.Type.nullable, false, 'total hierarchy: the type is required');
  assert.deepEqual(by.Type.check, ['Student', 'Professor']);
  assert.equal(by.StudentNumber.nullable, true);
  assert.equal(by.StudentNumber.unique, true);
  assert.equal(by.DepartmentID.nullable, true);
  assert.equal(res.byKey.get(table(res, 'Course').fks[0].refTable).name, 'Person');
  assert.ok(res.constraints.some((c) => c.code === 'gen_required' && c.params.column === 'StudentNumber'));
  assert.ok(res.constraints.some((c) => c.code === 'gen_rel_required' && c.params.rel === 'Include'));
  assert.deepEqual(res.merged.get('student').into, ['person']);
  assert.match(generateSQL(res, 'U', { dialect: 'postgresql' }), /"?Type"? VARCHAR\(30\) NOT NULL CHECK \("?Type"? IN \('Student', 'Professor'\)\)/);
  assert.match(t('model.from_entity_with', { name: 'Person', others: p.withNames.join(', ') }), /Student, Professor/);
});

test('hierarchy, one table, overlapping: one TRUE/FALSE column per child', () => {
  const res = convert(uni({ strategy: 'single', exclusive: false }));
  const p = table(res, 'Person');
  const flags = p.columns.filter((c) => c.type === 'BOOLEAN');
  assert.deepEqual(flags.map((c) => c.name), ['IsStudent', 'IsProfessor']);
  assert.ok(flags.every((c) => !c.nullable));
  assert.ok(res.constraints.some((c) => c.code === 'gen_flags_total'));
});

test('hierarchy, parent merged into the children: no parent table', () => {
  const res = convert(uni({ strategy: 'merge' }));
  assert.deepEqual(res.tables.map((x) => x.name), ['Student', 'Professor', 'Course', 'Department', 'Attend']);
  assert.deepEqual(cols(table(res, 'Student')), ['PersonID', 'LastName', 'FirstName', 'BirthDate', 'StudentNumber', 'EnrollmentYear']);
  assert.deepEqual(table(res, 'Professor').pk, ['PersonID']);
  assert.deepEqual(res.merged.get('person').into, ['student', 'professor']);
  assert.deepEqual(res.constraints.map((c) => c.code), ['gen_merge_exclusive']);
});

test('hierarchy, merge on a partial hierarchy falls back to one table per entity', () => {
  const res = convert(uni({ strategy: 'merge', total: false }));
  assert.ok(table(res, 'Person'));
  assert.ok(res.warnings.some((w) => w.code === 'gen_merge_partial'));
});

test('hierarchy, merge: parent relationships and multivalued attributes are copied to every child', () => {
  setI18n('en', loadLang('en'));
  const m = normalize({
    entities: [
      { id: 'p', name: 'Vehicle', attributes: [{ id: 'p1', name: 'Plate', pk: true }, { id: 'p2', name: 'Photo', multi: true }] },
      { id: 'c', name: 'Car', attributes: [{ id: 'c1', name: 'Doors' }] },
      { id: 't', name: 'Truck', attributes: [{ id: 't1', name: 'Load' }] },
      { id: 'o', name: 'Owner', attributes: [{ id: 'o1', name: 'OwnerID', pk: true }] },
    ],
    relationships: [{ id: 'r', name: 'Own', ends: [{ entity: 'o', min: 1, max: 'N' }, { entity: 'p', min: 1, max: '1' }] }],
    generalizations: [{ id: 'g', parent: 'p', children: ['c', 't'], total: true, strategy: 'merge' }],
  });
  const res = convert(m);
  assert.deepEqual(res.tables.map((x) => x.name), ['Car', 'Truck', 'Owner', 'CarPhoto', 'TruckPhoto']);
  assert.ok(cols(table(res, 'Car')).includes('OwnerID'));
  assert.ok(cols(table(res, 'Truck')).includes('OwnerID'));
  assert.ok(res.constraints.some((c) => c.code === 'gen_split_required' && c.params.entity === 'Owner'));
});

test('hierarchy, nested: a grandchild points to the table that holds its parent', () => {
  setI18n('en', loadLang('en'));
  const m = normalize({
    entities: [
      { id: 'p', name: 'Person', attributes: [{ id: 'p1', name: 'PersonID', pk: true }] },
      { id: 'e', name: 'Employee', attributes: [{ id: 'e1', name: 'Salary' }] },
      { id: 'm', name: 'Manager', attributes: [{ id: 'm1', name: 'Budget' }] },
    ],
    generalizations: [
      { id: 'g1', parent: 'p', children: ['e'], strategy: 'single' },
      { id: 'g2', parent: 'e', children: ['m'], strategy: 'tables' },
    ],
  });
  const res = convert(m);
  assert.deepEqual(res.tables.map((x) => x.name), ['Person', 'Manager']);
  assert.equal(res.byKey.get(table(res, 'Manager').fks[0].refTable).name, 'Person');
  assert.ok(res.constraints.some((c) => c.code === 'gen_isa_only'));
});

test('hierarchy, normalize: no cycles, one parent per entity, cleanup on delete', () => {
  const m = normalize({
    entities: [{ id: 'a', name: 'A' }, { id: 'b', name: 'B' }, { id: 'c', name: 'C' }],
    generalizations: [
      { id: 'g1', parent: 'a', children: ['b', 'a', 'zz'] },
      { id: 'g2', parent: 'b', children: ['a', 'c'] },
      { id: 'g3', parent: 'c', children: ['b'] },
    ],
    notes: [{ id: 'n', text: 'x', target: { kind: 'generalization', id: 'g2' } }],
  });
  assert.deepEqual(m.generalizations.find((g) => g.id === 'g1').children, ['b']);
  assert.deepEqual(m.generalizations.find((g) => g.id === 'g2').children, ['c']);
  assert.deepEqual(m.generalizations.find((g) => g.id === 'g3').children, []);
  assert.ok(isAncestor(m, 'a', 'c'));
  removeEntity(m, 'b');
  assert.equal(m.generalizations.some((g) => g.id === 'g2'), false);
  assert.equal(m.notes[0].target, null);
});

test('hierarchy sentences in several languages', () => {
  setI18n('en', loadLang('en'));
  assert.deepEqual(readHierarchies(uni())[0].sentences, [
    'Every student is a type of person.', 'Every professor is a type of person.',
    'Every person belongs to exactly one of these types: student, professor.']);
  setI18n('fr', loadLang('fr'));
  const m = normalize({
    entities: [{ id: 'p', name: 'Employé' }, { id: 'c', name: 'Cadre' }],
    generalizations: [{ id: 'g', parent: 'p', children: ['c'], total: false, exclusive: false }],
  });
  assert.equal(readHierarchies(m)[0].sentences[0], 'Chaque cadre est un type d’employé.');
  setI18n('it', loadLang('it'));
  assert.equal(readHierarchies(loadExample('university', 'it').model)[0].sentences[2],
    'Ogni persona appartiene a uno solo di questi tipi: studente, docente.');
});

test('de: sentences use "Instanz von" and keep the verb at the end', () => {
  setI18n('de', loadLang('de'));
  const r = readModel(loadExample('music', 'de').model);
  assert.ok(r.length > 0);
  for (const x of r) for (const s of x.sentences) assert.match(s, /^Jede Instanz von /);
});

console.log(`\n${passed} test superati`);

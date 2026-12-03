// Test dell'importazione da SQL e degli export Mermaid/DBML: node tests/sqlimport.test.mjs
import { execFileSync } from 'node:child_process';
import assert from 'node:assert/strict';
import { setI18n } from '../public/assets/js/core/i18n.js';
import { parseSQL, importSQL, SAMPLE_SQL } from '../public/assets/js/core/sqlimport.js';
import { convert } from '../public/assets/js/core/convert.js';
import { generateSQL } from '../public/assets/js/core/sql.js';
import { generateMermaid, generateDBML } from '../public/assets/js/core/exports.js';
import { loadExample } from '../public/assets/js/core/examples.js';
import { autoLayout } from '../public/assets/js/render/autolayout.js';
import { normalize } from '../public/assets/js/core/model.js';

const loadLang = (lang) => JSON.parse(execFileSync('php', ['-r', `echo json_encode(require "lang/${lang}.php");`]));
setI18n('en', loadLang('en'));

let passed = 0;
function test(name, fn) {
  try { fn(); passed++; console.log('ok  ' + name); } catch (e) { console.error('FAIL ' + name); throw e; }
}
const ent = (m, name) => m.entities.find((e) => e.name === name);
const attrs = (e) => e.attributes.map((a) => a.name);
const relBetween = (m, a, b) => m.relationships.filter((r) => {
  const names = r.ends.map((en) => m.entities.find((e) => e.id === en.entity).name);
  return (names[0] === a && names[1] === b) || (names[0] === b && names[1] === a);
});
const table = (res, name) => res.tables.find((t) => t.name === name);
const cols = (t) => t.columns.map((c) => c.name);

test('lettura: tipi, chiavi, contatori e commenti di più dialetti', () => {
  const p = parseSQL(`
    -- commento; con punto e virgola
    /* blocco; */
    CREATE TABLE IF NOT EXISTS public."Users" (
      id SERIAL PRIMARY KEY,
      email character varying(120) NOT NULL UNIQUE,
      born date,
      score numeric(5, 2) DEFAULT 0::numeric,
      flag tinyint(1) NOT NULL DEFAULT '1',
      created timestamp with time zone DEFAULT now(),
      kind enum('a','bbb') NOT NULL,
      note text COMMENT 'it\\'s; fine'
    );
    CREATE TABLE [dbo].[Logs]([Id] [bigint] IDENTITY(1,1) NOT NULL, [Msg] [nvarchar](max) NULL,
      CONSTRAINT [PK_Logs] PRIMARY KEY CLUSTERED ([Id] ASC) WITH (PAD_INDEX = OFF) ON [PRIMARY])
    GO
    CREATE TABLE t2 (a INTEGER PRIMARY KEY AUTOINCREMENT, b);
  `);
  assert.equal(p.tables.length, 3);
  const u = p.tables[0];
  assert.equal(u.name, 'Users');
  assert.deepEqual(u.pk, ['id']);
  const c = Object.fromEntries(u.columns.map((x) => [x.name, x]));
  assert.equal(c.id.type, 'INT');
  assert.equal(c.id.auto, true);
  assert.equal(c.email.type, 'VARCHAR(120)');
  assert.equal(c.email.notNull, true);
  assert.equal(c.email.unique, true);
  assert.equal(c.score.type, 'DECIMAL(5,2)');
  assert.equal(c.flag.type, 'BOOLEAN');
  assert.equal(c.created.type, 'TIMESTAMP');
  assert.equal(c.kind.type, 'VARCHAR(3)');
  assert.equal(c.note.type, 'TEXT');
  const logs = p.tables[1];
  assert.equal(logs.name, 'Logs');
  assert.deepEqual(logs.pk, ['Id']);
  assert.equal(logs.columns[0].type, 'BIGINT');
  assert.equal(logs.columns[0].auto, true);
  assert.equal(logs.columns[1].type, 'TEXT');
  assert.equal(p.tables[2].columns[0].auto, true);
  assert.equal(p.tables[2].columns[1].type, '');
  assert.equal(p.warnings.length, 0);
});

test('dump di phpMyAdmin: chiavi e contatori aggiunti dopo con ALTER TABLE', () => {
  const { model, warnings } = importSQL(`
    CREATE TABLE \`authors\` (\`id\` int(11) NOT NULL, \`name\` varchar(80) NOT NULL) ENGINE=InnoDB;
    CREATE TABLE \`books\` (\`id\` int(11) NOT NULL, \`title\` varchar(200) NOT NULL, \`author_id\` int(11) DEFAULT NULL,
      KEY \`fk_author\` (\`author_id\`)) ENGINE=InnoDB;
    INSERT INTO \`authors\` VALUES (1, 'Smith; John');
    ALTER TABLE \`authors\` ADD PRIMARY KEY (\`id\`);
    ALTER TABLE \`books\` ADD PRIMARY KEY (\`id\`), ADD KEY \`fk_author\` (\`author_id\`);
    ALTER TABLE \`authors\` MODIFY \`id\` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
    ALTER TABLE \`books\` ADD CONSTRAINT \`fk_author\` FOREIGN KEY (\`author_id\`) REFERENCES \`authors\` (\`id\`) ON DELETE SET NULL;
  `);
  assert.equal(warnings.length, 0);
  assert.deepEqual(attrs(ent(model, 'books')), ['id', 'title'], 'la chiave esterna non diventa un attributo');
  const id = ent(model, 'authors').attributes[0];
  assert.equal(id.pk, true);
  assert.equal(id.auto, true);
  const [r] = relBetween(model, 'books', 'authors');
  const books = r.ends.find((en) => en.entity === ent(model, 'books').id);
  const authors = r.ends.find((en) => en.entity === ent(model, 'authors').id);
  assert.deepEqual([books.min, books.max], [0, '1'], 'colonna NULL → partecipazione facoltativa');
  assert.deepEqual([authors.min, authors.max], [0, 'N']);
  assert.deepEqual(authors.fk, { id: 'author_id' });
});

test('ALTER TABLE prima del CREATE TABLE', () => {
  const { model } = importSQL(`
    ALTER TABLE b ADD CONSTRAINT fk FOREIGN KEY (a_id) REFERENCES a (id);
    CREATE TABLE a (id INT PRIMARY KEY);
    CREATE TABLE b (id INT PRIMARY KEY, a_id INT NOT NULL);
  `);
  assert.equal(model.relationships.length, 1);
});

test('tabella ponte, entità debole, gerarchia, estensione 1:1 e ricorsiva', () => {
  const { model, stats } = importSQL(`
    CREATE TABLE persons (id INT PRIMARY KEY, name TEXT);
    CREATE TABLE students (person_id INT PRIMARY KEY REFERENCES persons(id), enrolled DATE);
    CREATE TABLE teachers (person_id INT PRIMARY KEY REFERENCES persons(id));
    CREATE TABLE person_settings (person_id INT PRIMARY KEY REFERENCES persons(id), theme TEXT);
    CREATE TABLE courses (code CHAR(6) PRIMARY KEY, prerequisite CHAR(6) REFERENCES courses(code));
    CREATE TABLE enrolments (
      student_id INT REFERENCES students(person_id), course_code CHAR(6) REFERENCES courses(code),
      grade INT NOT NULL, PRIMARY KEY (student_id, course_code));
    CREATE TABLE lessons (course_code CHAR(6) NOT NULL REFERENCES courses(code), num INT, topic TEXT,
      PRIMARY KEY (course_code, num));
  `);
  assert.equal(stats.tables, 7);
  assert.equal(stats.entities, 6, 'la tabella ponte non è un\'entità');
  // gerarchia
  assert.equal(model.generalizations.length, 1);
  const g = model.generalizations[0];
  assert.equal(g.parent, ent(model, 'persons').id);
  assert.deepEqual(g.children.map((c) => model.entities.find((e) => e.id === c).name).sort(), ['students', 'teachers']);
  assert.equal(g.total, false);
  assert.equal(g.exclusive, false);
  // estensione 1:1 identificante
  const [ext] = relBetween(model, 'person_settings', 'persons');
  assert.ok(ext.ends.some((en) => en.identifying && en.max === '1'));
  assert.ok(ext.ends.some((en) => !en.identifying && en.max === '1'));
  // N:N con attributo
  const [nn] = relBetween(model, 'students', 'courses');
  assert.equal(nn.name, '');
  assert.equal(nn.table, 'enrolments', 'il nome della tabella ponte resta per il codice SQL');
  assert.deepEqual(nn.ends.map((en) => en.max), ['N', 'N']);
  assert.deepEqual(nn.attributes.map((a) => a.name), ['grade']);
  assert.equal(nn.attributes[0].required, true);
  // entità debole
  const lessons = ent(model, 'lessons');
  assert.deepEqual(attrs(lessons), ['num', 'topic']);
  assert.equal(lessons.attributes[0].pk, true);
  const [weak] = relBetween(model, 'lessons', 'courses');
  assert.ok(weak.ends.some((en) => en.identifying && en.entity === lessons.id));
  // ricorsiva con ruolo
  const [rec] = relBetween(model, 'courses', 'courses');
  assert.ok(rec.ends.some((en) => en.role === 'prerequisite'));
});

test('andata e ritorno: lo stesso schema SQL, con gli stessi nomi di colonna', () => {
  const src = `
    CREATE TABLE customers (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(120) NOT NULL UNIQUE);
    CREATE TABLE orders (id BIGINT AUTO_INCREMENT PRIMARY KEY, customer_id INT NOT NULL,
      FOREIGN KEY (customer_id) REFERENCES customers(id));
    CREATE TABLE products (sku CHAR(8) PRIMARY KEY, price DECIMAL(10,2));
    CREATE TABLE order_lines (order_id BIGINT, product_sku CHAR(8), qty INT NOT NULL, PRIMARY KEY (order_id, product_sku),
      FOREIGN KEY (order_id) REFERENCES orders(id), FOREIGN KEY (product_sku) REFERENCES products(sku));
    CREATE TABLE persons (pid INT PRIMARY KEY);
    CREATE TABLE employees (pid INT PRIMARY KEY REFERENCES persons(pid), salary DECIMAL(10,2));`;
  const { model } = importSQL(src);
  const res = convert(normalize(JSON.parse(JSON.stringify(model))));
  assert.equal(res.warnings.filter((w) => w.level === 'error').length, 0);
  assert.deepEqual(cols(table(res, 'orders')), ['id', 'customer_id']);
  assert.equal(table(res, 'orders').columns[1].nullable, false);
  assert.deepEqual(cols(table(res, 'order_lines')), ['order_id', 'product_sku', 'qty']);
  assert.deepEqual(table(res, 'order_lines').pk, ['order_id', 'product_sku']);
  assert.equal(table(res, 'order_lines').columns[0].type, 'BIGINT', 'la chiave esterna verso un contatore BIGINT resta BIGINT');
  assert.deepEqual(cols(table(res, 'employees')), ['pid', 'salary']);
  assert.deepEqual(table(res, 'employees').pk, ['pid']);
  const sql = generateSQL(res, 'Test', { dialect: 'postgresql', comments: false });
  assert.match(sql, /FOREIGN KEY \(customer_id\) REFERENCES customers \(id\)/);
  assert.match(sql, /id BIGSERIAL/);
});

test('senza chiavi esterne dichiarate: collegamenti dedotti dai nomi', () => {
  const { model, warnings, stats } = importSQL(`
    CREATE TABLE Cliente (CodiceCliente INT PRIMARY KEY, Nome VARCHAR(50));
    CREATE TABLE Ordine (NumeroOrdine INT PRIMARY KEY, CodiceCliente INT NOT NULL);
    CREATE TABLE users (id INT PRIMARY KEY);
    CREATE TABLE comments (id INT PRIMARY KEY, user_id INT, post_id INT);`);
  assert.equal(stats.guessed, 2);
  assert.ok(warnings.some((w) => w.code === 'i_guessed'));
  assert.equal(relBetween(model, 'Ordine', 'Cliente').length, 1);
  assert.equal(relBetween(model, 'comments', 'users').length, 1);
  assert.deepEqual(attrs(ent(model, 'comments')), ['id', 'post_id'], 'post_id resta: non c\'è la tabella posts');
});

test('avvisi: riferimenti a tabelle assenti, CREATE TABLE AS, nessuna tabella', () => {
  const { model, warnings } = importSQL(`
    CREATE TABLE a (id INT PRIMARY KEY, x_id INT REFERENCES missing(id));
    CREATE TABLE b AS SELECT * FROM a;`);
  assert.deepEqual(warnings.map((w) => w.code).sort(), ['w_create_as', 'w_unknown_ref']);
  assert.deepEqual(attrs(ent(model, 'a')), ['id', 'x_id']);
  assert.equal(importSQL('INSERT INTO a VALUES (1);').stats.tables, 0);
  assert.equal(importSQL('').stats.tables, 0);
});

test('tabella ponte con chiave artificiale (stile Django/Rails)', () => {
  const { model, stats } = importSQL(`
    CREATE TABLE posts (id INT PRIMARY KEY);
    CREATE TABLE tags (id INT PRIMARY KEY);
    CREATE TABLE post_tags (id SERIAL PRIMARY KEY, post_id INT NOT NULL REFERENCES posts(id),
      tag_id INT NOT NULL REFERENCES tags(id), UNIQUE (post_id, tag_id));`);
  assert.equal(stats.entities, 2);
  const [r] = relBetween(model, 'posts', 'tags');
  assert.equal(r.table, 'post_tags');
});

test('esempio della finestra di importazione', () => {
  const { model, warnings, stats } = importSQL(SAMPLE_SQL);
  assert.equal(warnings.length, 0);
  assert.deepEqual([stats.tables, stats.entities, stats.relationships], [5, 4, 4]);
  autoLayout(model);
  const pos = new Set(model.entities.map((e) => e.x + ',' + e.y));
  assert.equal(pos.size, model.entities.length, 'ogni entità ha una posizione diversa');
  const res = convert(model);
  assert.equal(res.warnings.filter((w) => w.level !== 'info').length, 0, 'in notazione crow le associazioni senza nome non sono un problema');
});

test('disposizione automatica: nessuna sovrapposizione anche con molte tabelle', () => {
  const parts = [];
  for (let i = 0; i < 60; i++) {
    const fk = i ? `, p_id INT REFERENCES t${Math.floor(i / 3)}(id)` : '';
    parts.push(`CREATE TABLE t${i} (id INT PRIMARY KEY, name VARCHAR(40)${fk});`);
  }
  const { model } = importSQL(parts.join('\n'), { notation: 'box' });
  autoLayout(model);
  const boxes = model.entities.map((e) => ({ x: e.x, y: e.y }));
  for (let a = 0; a < boxes.length; a++) {
    for (let b = a + 1; b < boxes.length; b++) {
      assert.ok(Math.abs(boxes[a].x - boxes[b].x) > 100 || Math.abs(boxes[a].y - boxes[b].y) > 60, 'entità sovrapposte');
    }
  }
});

test('Mermaid: entità, chiavi e cardinalità', () => {
  const { model } = loadExample('scuola');
  const res = convert(model);
  const mmd = generateMermaid(res, model, { title: 'School' });
  assert.match(mmd, /^---\ntitle: "School"\n---\nerDiagram\n/);
  assert.match(mmd, / {8}CHAR\(6\) StudentNumber PK\n/);
  assert.match(mmd, / {8}INT TeacherID FK\n/);
  assert.match(mmd, /Teacher \|\|\.\.o\{ Course : "Teach"/);
  assert.match(mmd, /Student \|\|--o\{ Attend : "Attend"/);
  // tipi con la virgola: nel commento
  const res2 = convert(importSQL('CREATE TABLE p (id INT PRIMARY KEY, price DECIMAL(10,2));').model);
  assert.match(generateMermaid(res2, null), /DECIMAL price "DECIMAL\(10,2\)"/);
});

test('DBML: tabelle, chiavi composte e riferimenti', () => {
  const { model } = importSQL(SAMPLE_SQL);
  const res = convert(model);
  const dbml = generateDBML(res, model, { title: 'Shop' });
  assert.match(dbml, /^\/\/ Shop/);
  assert.match(dbml, /Table customers \{\n {2}id INT \[pk, increment\]\n {2}email VARCHAR\(120\) \[not null, unique\]/);
  assert.match(dbml, /customer_id INT \[not null, ref: > customers\.id\]/);
  assert.match(dbml, /indexes \{\n {4}\(order_id, product_id\) \[pk\]\n {2}\}/);
  assert.match(dbml, /price DECIMAL\(10,2\) \[not null\]/);
  // nomi con spazi e accenti tra virgolette, riferimenti composti a parte
  const { model: m2 } = importSQL(`CREATE TABLE "Città" (a INT, b INT, PRIMARY KEY (a, b));
    CREATE TABLE "Via principale" (id INT PRIMARY KEY, ca INT, cb INT, FOREIGN KEY (ca, cb) REFERENCES "Città" (a, b));`);
  const d2 = generateDBML(convert(m2), m2, { ascii: false });
  assert.match(d2, /Table "Città" \{/);
  assert.match(d2, /Ref: Via_principale\.\(ca, cb\) > "Città"\.\(a, b\)/);
});

console.log(`\n${passed} test superati`);

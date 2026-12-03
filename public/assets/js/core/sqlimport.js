// Importazione da SQL: legge gli script CREATE TABLE (MySQL, PostgreSQL,
// SQLite, SQL Server, Oracle) e ricostruisce il diagramma E/R.
//
// 1. parseSQL(text)  → tabelle, colonne, chiavi primarie, chiavi esterne
// 2. buildModel(...) → entità, associazioni e gerarchie del modello
//
// Come una tabella diventa parte del diagramma:
//   - tabella "ponte" (chiave primaria = due chiavi esterne, nessuno la
//     riferisce) → associazione molti a molti con il nome della tabella
//   - chiave primaria = chiave esterna verso un'altra tabella → entità figlia
//     di una gerarchia (o associazione 1:1 identificante se il nome contiene
//     quello della tabella principale, es. user_profiles → users)
//   - chiave primaria che contiene una chiave esterna e altre colonne →
//     entità debole con associazione identificante
//   - ogni altra chiave esterna → associazione uno a molti (uno a uno se la
//     colonna è UNIQUE); obbligatoria se la colonna è NOT NULL
// Le colonne delle chiavi esterne non diventano attributi: le ricrea la
// traduzione, con lo stesso nome (end.fk).

import { emptyModel, normalize, uid } from './model.js';
import { nameKey } from './names.js';

export const MAX_SQL_LENGTH = 2000000;
export const MAX_TABLES = 300;
// chiave del sessionStorage con cui la pagina /sql-to-er-diagram passa lo script all'editor
export const IMPORT_STORAGE_KEY = 'ertosql_import';

export const SAMPLE_SQL = `-- A small online shop
CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  parent_id INT,
  FOREIGN KEY (parent_id) REFERENCES categories(id)
);

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  category_id INT NOT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  placed_at DATETIME NOT NULL,
  customer_id INT NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES customers(id)
);

CREATE TABLE order_items (
  order_id INT,
  product_id INT,
  quantity INT NOT NULL,
  PRIMARY KEY (order_id, product_id),
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (product_id) REFERENCES products(id)
);
`;

// ---------------------------------------------------------------------
// 1. Analisi lessicale
// ---------------------------------------------------------------------
const WORD_START = /[A-Za-z_\u00C0-\uFFFF#@]/;
const WORD_CHAR = /[A-Za-z0-9_$#@\u00C0-\uFFFF]/;

function tokenize(src) {
  const toks = [];
  const n = src.length;
  let i = 0;
  let line = 1;
  let lineStart = true;
  const push = (t, v, extra) => {
    toks.push({ t, v, up: t === 'word' ? v.toUpperCase() : null, line, ...extra });
    lineStart = false;
  };
  const countLines = (a, b) => {
    for (let k = a; k < b; k++) if (src.charCodeAt(k) === 10) line++;
  };
  while (i < n) {
    const c = src[i];
    if (c === '\n') { line++; i++; lineStart = true; continue; }
    if (c === ' ' || c === '\t' || c === '\r' || c === '\f' || c === '\v' || c === '\u00A0' || c === '\uFEFF') { i++; continue; }
    // commenti
    if (c === '-' && src[i + 1] === '-') { while (i < n && src[i] !== '\n') i++; continue; }
    if (c === '#' && lineStart) { while (i < n && src[i] !== '\n') i++; continue; }
    if (c === '/' && src[i + 1] === '*') {
      const end = src.indexOf('*/', i + 2);
      const stop = end < 0 ? n : end + 2;
      countLines(i, stop);
      i = stop;
      continue;
    }
    // stringhe
    if (c === "'") {
      const startLine = line;
      let j = i + 1;
      let v = '';
      while (j < n) {
        const d = src[j];
        if (d === '\\' && (src[j + 1] === "'" || src[j + 1] === '\\')) { v += src[j + 1]; j += 2; continue; }
        if (d === "'") {
          if (src[j + 1] === "'") { v += "'"; j += 2; continue; }
          break;
        }
        if (d === '\n') line++;
        v += d;
        j++;
      }
      toks.push({ t: 'str', v, up: null, line: startLine });
      lineStart = false;
      i = j + 1;
      continue;
    }
    // stringhe con il dollaro di PostgreSQL ($$ ... $$, $body$ ... $body$)
    if (c === '$') {
      const m = /^\$([A-Za-z_][A-Za-z0-9_]*)?\$/.exec(src.slice(i, i + 64));
      if (m) {
        const tag = m[0];
        const end = src.indexOf(tag, i + tag.length);
        const stop = end < 0 ? n : end + tag.length;
        const startLine = line;
        countLines(i, stop);
        toks.push({ t: 'str', v: src.slice(i + tag.length, end < 0 ? n : end), up: null, line: startLine });
        lineStart = false;
        i = stop;
        continue;
      }
    }
    // identificatori tra virgolette
    if (c === '"' || c === '`') {
      let j = i + 1;
      let v = '';
      while (j < n) {
        if (src[j] === c) {
          if (src[j + 1] === c) { v += c; j += 2; continue; }
          break;
        }
        if (src[j] === '\n') line++;
        v += src[j];
        j++;
      }
      push('qid', v);
      i = j + 1;
      continue;
    }
    if (c === '[') {
      const end = src.indexOf(']', i + 1);
      const inner = end > i ? src.slice(i + 1, end) : '';
      if (end > i && inner && !inner.includes('\n') && !/^\s*\d*\s*$/.test(inner)) {
        push('qid', inner);
        i = end + 1;
        continue;
      }
      push('punct', '[');
      i++;
      continue;
    }
    if (/[0-9]/.test(c) || (c === '.' && /[0-9]/.test(src[i + 1] || ''))) {
      const m = /^[0-9]*\.?[0-9]+(?:[eE][+-]?[0-9]+)?/.exec(src.slice(i, i + 64));
      push('num', m[0]);
      i += m[0].length;
      continue;
    }
    if (WORD_START.test(c)) {
      let j = i + 1;
      while (j < n && WORD_CHAR.test(src[j])) j++;
      push('word', src.slice(i, j));
      i = j;
      continue;
    }
    if (c === ':' && src[i + 1] === ':') { push('punct', '::'); i += 2; continue; }
    push('punct', c);
    i++;
  }
  return toks;
}

/** Divide i token in istruzioni (separate da ; oppure da GO su una riga da solo) */
function splitStatements(toks) {
  const out = [];
  let cur = [];
  for (let k = 0; k < toks.length; k++) {
    const tk = toks[k];
    if (tk.t === 'punct' && tk.v === ';') {
      if (cur.length) out.push(cur);
      cur = [];
      continue;
    }
    if (tk.t === 'word' && tk.up === 'GO') {
      const prev = toks[k - 1];
      const next = toks[k + 1];
      if ((!prev || prev.line < tk.line) && (!next || next.line > tk.line)) {
        if (cur.length) out.push(cur);
        cur = [];
        continue;
      }
    }
    cur.push(tk);
  }
  if (cur.length) out.push(cur);
  return out;
}

// ---------------------------------------------------------------------
// 2. Lettore di un'istruzione
// ---------------------------------------------------------------------
class Reader {
  constructor(toks) {
    this.t = toks;
    this.i = 0;
  }

  peek(k = 0) { return this.t[this.i + k]; }

  done() { return this.i >= this.t.length; }

  line() {
    const tk = this.t[Math.min(this.i, this.t.length - 1)];
    return tk ? tk.line : 0;
  }

  isWord(w, k = 0) {
    const x = this.peek(k);
    return !!x && x.t === 'word' && x.up === w;
  }

  isP(ch, k = 0) {
    const x = this.peek(k);
    return !!x && x.t === 'punct' && x.v === ch;
  }

  /** Accetta una sequenza di parole chiave (tutte o nessuna) */
  accept(...words) {
    if (words.every((w, k) => this.isWord(w, k))) {
      this.i += words.length;
      return true;
    }
    return false;
  }

  acceptP(ch) {
    if (this.isP(ch)) { this.i++; return true; }
    return false;
  }

  next() { return this.t[this.i++]; }

  /** Un nome (parola o identificatore tra virgolette) */
  ident() {
    const x = this.peek();
    if (!x) return null;
    if (x.t === 'word' || x.t === 'qid' || x.t === 'str') {
      this.i++;
      return x.v;
    }
    return null;
  }

  /** Nome con eventuale schema: public.utenti, [dbo].[Utenti] → ultimo pezzo */
  qualified() {
    let name = this.ident();
    if (name === null) return null;
    while (this.isP('.')) {
      this.i++;
      const part = this.ident();
      if (part === null) break;
      name = part;
    }
    return name;
  }

  /** Salta una parentesi bilanciata (il token corrente deve essere "(") e restituisce i token interni */
  parens() {
    if (!this.isP('(')) return [];
    const start = ++this.i;
    let depth = 1;
    while (!this.done()) {
      const x = this.next();
      if (x.t === 'punct') {
        if (x.v === '(') depth++;
        else if (x.v === ')') {
          depth--;
          if (depth === 0) return this.t.slice(start, this.i - 1);
        }
      }
    }
    return this.t.slice(start);
  }

  /** Salta fino alla virgola o alla parentesi chiusa dello stesso livello (non consumate) */
  skipItem() {
    let depth = 0;
    while (!this.done()) {
      const x = this.peek();
      if (x.t === 'punct') {
        if (x.v === '(') depth++;
        else if (x.v === ')') {
          if (depth === 0) return;
          depth--;
        } else if (x.v === ',' && depth === 0) return;
      }
      this.i++;
    }
  }

  atItemEnd() {
    return this.done() || this.isP(',') || this.isP(')');
  }
}

/** Elenco di colonne tra parentesi: (a, `b`(10) DESC, "c") */
function columnList(r) {
  const inner = r.parens();
  const out = [];
  let depth = 0;
  let first = true;
  for (const x of inner) {
    if (x.t === 'punct') {
      if (x.v === '(') depth++;
      else if (x.v === ')') depth--;
      else if (x.v === ',' && depth === 0) { first = true; continue; }
    }
    if (first && depth === 0) {
      if (x.t === 'word' || x.t === 'qid') out.push(x.v);
      else out.push(null); // espressione: non è una colonna
      first = false;
    }
  }
  return out;
}

// ---------------------------------------------------------------------
// 3. Tipi di dato
// ---------------------------------------------------------------------
const TYPE_STOP = new Set(['NOT', 'NULL', 'PRIMARY', 'UNIQUE', 'DEFAULT', 'REFERENCES', 'CHECK', 'CONSTRAINT',
  'AUTO_INCREMENT', 'AUTOINCREMENT', 'IDENTITY', 'GENERATED', 'COMMENT', 'COLLATE', 'CHARSET', 'ON', 'AS', 'KEY',
  'INVISIBLE', 'VISIBLE', 'STORAGE', 'COLUMN_FORMAT', 'ENCODE', 'SPARSE', 'FILESTREAM', 'ROWGUIDCOL', 'MASKED',
  'ENCRYPTED', 'COMPRESSION', 'NOCOMPRESS', 'ENABLE', 'DISABLE', 'USING', 'SRID']);

const TYPE_NAMES = new Set(['INT', 'INTEGER', 'INT2', 'INT4', 'INT8', 'TINYINT', 'SMALLINT', 'MEDIUMINT', 'BIGINT',
  'SERIAL', 'SERIAL2', 'SERIAL4', 'SERIAL8', 'BIGSERIAL', 'SMALLSERIAL', 'DECIMAL', 'NUMERIC', 'NUMBER', 'DEC', 'FIXED',
  'MONEY', 'SMALLMONEY', 'FLOAT', 'FLOAT4', 'FLOAT8', 'REAL', 'DOUBLE', 'BOOLEAN', 'BOOL', 'BIT', 'CHAR', 'CHARACTER',
  'NCHAR', 'BPCHAR', 'VARCHAR', 'VARCHAR2', 'NVARCHAR', 'NVARCHAR2', 'STRING', 'TEXT', 'TINYTEXT', 'MEDIUMTEXT',
  'LONGTEXT', 'NTEXT', 'CLOB', 'NCLOB', 'CITEXT', 'DATE', 'TIME', 'TIMETZ', 'DATETIME', 'DATETIME2', 'SMALLDATETIME',
  'DATETIMEOFFSET', 'TIMESTAMP', 'TIMESTAMPTZ', 'YEAR', 'INTERVAL', 'BLOB', 'TINYBLOB', 'MEDIUMBLOB', 'LONGBLOB',
  'BYTEA', 'IMAGE', 'BINARY', 'VARBINARY', 'RAW', 'UUID', 'UNIQUEIDENTIFIER', 'JSON', 'JSONB', 'ENUM', 'SET', 'XML',
  'GEOMETRY', 'POINT', 'INET', 'CIDR', 'MACADDR']);

const NOISE = new Set(['UNSIGNED', 'SIGNED', 'ZEROFILL', 'NATIONAL', 'WITH', 'WITHOUT', 'LOCAL', 'TIME', 'ZONE', 'BYTE']);

function firstNumber(args) {
  const m = /\d+/.exec(args[0] || '');
  return m ? Number(m[0]) : null;
}

/**
 * Converte il tipo letto nel tipo generico usato dal modello.
 * words: parole del tipo (maiuscole), args: argomenti tra parentesi
 */
function normalizeType(words, args, isArray, enums) {
  if (!words.length) return { type: '', auto: false };
  // "TIME WITH TIME ZONE": la prima parola resta, il resto è rumore
  const ws = words.filter((w, i) => (i === 0 ? !['UNSIGNED', 'SIGNED', 'NATIONAL'].includes(w) : !NOISE.has(w)));
  if (!ws.length) return { type: '', auto: false };
  const head = ws[0];
  const key = ws.join(' ');
  const n = firstNumber(args);
  const plain = (s) => ({ type: s, auto: false });
  if (isArray) return plain('TEXT');
  if (enums.has(head.toLowerCase()) && ws.length === 1) {
    return plain('VARCHAR(' + Math.max(1, enums.get(head.toLowerCase())) + ')');
  }
  switch (key) {
    case 'INT': case 'INTEGER': case 'INT4': case 'MEDIUMINT':
      return plain('INT');
    case 'BIGINT': case 'INT8': case 'BIG INT':
      return plain('BIGINT');
    case 'SMALLINT': case 'INT2':
      return plain('SMALLINT');
    case 'TINYINT':
      return plain(n === 1 ? 'BOOLEAN' : 'TINYINT');
    case 'SERIAL': case 'SERIAL4':
      return { type: 'INT', auto: true };
    case 'BIGSERIAL': case 'SERIAL8':
      return { type: 'BIGINT', auto: true };
    case 'SMALLSERIAL': case 'SERIAL2':
      return { type: 'SMALLINT', auto: true };
    case 'BOOLEAN': case 'BOOL':
      return plain('BOOLEAN');
    case 'BIT':
      return plain(!n || n === 1 ? 'BOOLEAN' : 'BIT(' + n + ')');
    case 'DECIMAL': case 'NUMERIC': case 'NUMBER': case 'DEC': case 'FIXED': {
      const a = args.map((x) => x.replace(/[^0-9]/g, '')).filter(Boolean).slice(0, 2);
      return plain(a.length ? 'DECIMAL(' + a.join(',') + ')' : 'DECIMAL(10,2)');
    }
    case 'MONEY': case 'SMALLMONEY':
      return plain('DECIMAL(19,4)');
    case 'FLOAT': case 'FLOAT4': case 'REAL':
      return plain('FLOAT');
    case 'DOUBLE': case 'DOUBLE PRECISION': case 'FLOAT8':
      return plain('DOUBLE');
    case 'VARCHAR': case 'CHARACTER VARYING': case 'CHAR VARYING': case 'VARCHAR2': case 'NVARCHAR':
    case 'NVARCHAR2': case 'STRING':
      if (args[0] && /max/i.test(args[0])) return plain('TEXT');
      return plain((key === 'NVARCHAR' ? 'NVARCHAR(' : 'VARCHAR(') + (n || 255) + ')');
    case 'CHAR': case 'CHARACTER': case 'NCHAR': case 'BPCHAR':
      return plain('CHAR(' + (n || 1) + ')');
    case 'TEXT': case 'TINYTEXT': case 'NTEXT': case 'CLOB': case 'NCLOB': case 'CITEXT': case 'XML': case 'LONG':
      return plain('TEXT');
    case 'MEDIUMTEXT': case 'LONGTEXT':
      return plain(key);
    case 'DATE':
      return plain('DATE');
    case 'TIME': case 'TIMETZ':
      return plain('TIME');
    case 'DATETIME': case 'DATETIME2': case 'SMALLDATETIME': case 'DATETIMEOFFSET':
      return plain('DATETIME');
    case 'TIMESTAMP': case 'TIMESTAMPTZ':
      return plain('TIMESTAMP');
    case 'YEAR':
      return plain('YEAR');
    case 'BLOB': case 'TINYBLOB': case 'MEDIUMBLOB': case 'LONGBLOB': case 'BYTEA': case 'IMAGE':
    case 'BINARY': case 'VARBINARY': case 'RAW': case 'LONG RAW':
      return plain('BLOB');
    case 'UUID': case 'UNIQUEIDENTIFIER':
      return plain('UUID');
    case 'JSON': case 'JSONB':
      return plain('JSON');
    case 'ENUM': {
      const longest = args.reduce((m, a) => Math.max(m, a.length), 1);
      return plain('VARCHAR(' + Math.max(longest, 1) + ')');
    }
    case 'SET':
      return plain('VARCHAR(255)');
    default: {
      const raw = key + (args.length ? '(' + args.join(',') + ')' : '');
      return plain(raw.slice(0, 40));
    }
  }
}

// ---------------------------------------------------------------------
// 4. Istruzioni
// ---------------------------------------------------------------------
function newTable(name, line) {
  return { name, line, columns: [], pk: [], uniques: [], fks: [] };
}

function findColumn(table, name) {
  const k = String(name || '').toLowerCase();
  return table.columns.find((c) => c.name.toLowerCase() === k) || null;
}

/** REFERENCES tabella [(colonne)] [MATCH ...] [ON DELETE ...] [ON UPDATE ...] */
function readReferences(r) {
  const ref = r.qualified();
  const refCols = r.isP('(') ? columnList(r) : [];
  for (;;) {
    if (r.accept('MATCH')) { r.next(); continue; }
    if (r.accept('ON', 'DELETE') || r.accept('ON', 'UPDATE')) {
      if (!r.accept('SET', 'NULL') && !r.accept('SET', 'DEFAULT') && !r.accept('NO', 'ACTION')) r.next();
      continue;
    }
    if (r.accept('NOT', 'DEFERRABLE') || r.accept('DEFERRABLE') || r.accept('INITIALLY', 'DEFERRED')
      || r.accept('INITIALLY', 'IMMEDIATE') || r.accept('NOT', 'FOR', 'REPLICATION') || r.accept('NOT', 'VALID')
      || r.accept('ENABLE') || r.accept('DISABLE') || r.accept('NOVALIDATE') || r.accept('VALIDATE')) continue;
    break;
  }
  return { ref, refCols: refCols.filter(Boolean) };
}

/** Salta un'espressione dopo DEFAULT o ON UPDATE; vero se usa nextval() (contatore) */
function skipExpr(r) {
  let auto = false;
  const term = () => {
    if (r.isP('(')) { r.parens(); return; }
    if (r.isP('-') || r.isP('+')) r.next();
    const x = r.next();
    if (!x) return;
    if (x.t === 'word' && /^nextval$/i.test(x.v)) auto = true;
    while (r.isP('(')) r.parens();
  };
  term();
  for (;;) {
    if (r.acceptP('::')) {
      r.next();
      while (r.isWord('VARYING') || r.isWord('PRECISION')) r.next();
      if (r.isP('(')) r.parens();
      if (r.isP('[') && r.isP(']', 1)) { r.next(); r.next(); }
      continue;
    }
    const x = r.peek();
    if (x && x.t === 'punct' && ['+', '-', '*', '/', '|', '%'].includes(x.v)) {
      r.next();
      if (r.isP('|')) r.next();
      term();
      continue;
    }
    break;
  }
  return auto;
}

/** Definizione di una colonna: nome tipo vincoli... */
function readColumn(r, table, enums, warnings, line) {
  const name = r.ident();
  if (name === null || name === '') { r.skipItem(); return null; }

  // tipo
  const words = [];
  let args = [];
  let isArray = false;
  let started = false;
  while (!r.atItemEnd()) {
    const x = r.peek();
    // una parola chiave chiude il tipo (o indica una colonna senza tipo, come in SQLite)
    if (x.t === 'word' && TYPE_STOP.has(x.up)) break;
    if (x.t === 'word' && x.up === 'CHARACTER' && r.isWord('SET', 1)) break;
    if (x.t === 'word' && (x.up === 'WITH' || x.up === 'WITHOUT') && !r.isWord('TIME', 1) && !r.isWord('LOCAL', 1)) break;
    if (x.t === 'punct' && x.v === '(') {
      const inner = r.parens();
      if (!args.length) {
        const parts = [];
        let cur = '';
        for (const tk of inner) {
          if (tk.t === 'punct' && tk.v === ',') { parts.push(cur.trim()); cur = ''; } else cur += (cur ? ' ' : '') + tk.v;
        }
        parts.push(cur.trim());
        args = parts.filter((p) => p !== '');
      }
      started = true;
      continue;
    }
    if (x.t === 'punct' && x.v === '[') {
      isArray = true;
      r.next();
      if (r.peek() && r.peek().t === 'num') r.next();
      r.acceptP(']');
      continue;
    }
    if (x.t === 'word' && x.up === 'ARRAY') { isArray = true; r.next(); continue; }
    if (x.t === 'word' || x.t === 'qid') {
      words.push(x.v.toUpperCase());
      started = true;
      r.next();
      // tipo con schema (public.mood): conta solo l'ultimo pezzo
      while (r.isP('.') && r.peek(1) && (r.peek(1).t === 'word' || r.peek(1).t === 'qid')) {
        r.next();
        words[words.length - 1] = r.next().v.toUpperCase();
      }
      continue;
    }
    break;
  }
  const typ = normalizeType(words, args, isArray, enums);
  const col = {
    name: String(name).slice(0, 100),
    type: typ.type,
    pk: false,
    notNull: false,
    unique: false,
    auto: typ.auto,
    line,
  };

  // vincoli
  while (!r.atItemEnd()) {
    if (r.accept('CONSTRAINT')) { r.ident(); continue; }
    if (r.accept('NOT', 'NULL')) { col.notNull = true; continue; }
    if (r.accept('NULL')) continue;
    if (r.accept('PRIMARY', 'KEY')) {
      col.pk = true;
      col.notNull = true;
      while (r.accept('ASC') || r.accept('DESC') || r.accept('CLUSTERED') || r.accept('NONCLUSTERED')) { /* ignorati */ }
      if (r.accept('ON', 'CONFLICT')) r.next();
      continue;
    }
    if (r.accept('UNIQUE')) {
      r.accept('KEY');
      col.unique = true;
      while (r.accept('CLUSTERED') || r.accept('NONCLUSTERED')) { /* ignorati */ }
      continue;
    }
    if (r.accept('KEY')) { col.pk = true; col.notNull = true; continue; } // MySQL: KEY da solo = PRIMARY KEY
    if (r.accept('DEFAULT')) {
      if (r.accept('VALUE')) continue; // SERIAL DEFAULT VALUE (MySQL)
      if (skipExpr(r)) col.auto = true;
      continue;
    }
    if (r.accept('AUTO_INCREMENT') || r.accept('AUTOINCREMENT')) { col.auto = true; continue; }
    if (r.accept('IDENTITY')) {
      if (r.isP('(')) r.parens();
      col.auto = true;
      continue;
    }
    if (r.accept('GENERATED')) {
      r.accept('ALWAYS');
      r.accept('BY', 'DEFAULT');
      r.accept('ON', 'NULL');
      if (r.accept('AS', 'IDENTITY')) {
        if (r.isP('(')) r.parens();
        col.auto = true;
      } else if (r.accept('AS')) {
        r.parens();
        r.accept('STORED') || r.accept('VIRTUAL') || r.accept('PERSISTENT');
      }
      continue;
    }
    if (r.accept('AS')) {
      r.parens();
      r.accept('PERSISTED') || r.accept('STORED') || r.accept('VIRTUAL');
      continue;
    }
    if (r.accept('REFERENCES')) {
      const ref = readReferences(r);
      if (ref.ref) table.fks.push({ cols: [col.name], ref: ref.ref, refCols: ref.refCols, line });
      continue;
    }
    if (r.accept('CHECK')) {
      r.accept('NOT', 'FOR', 'REPLICATION');
      r.parens();
      continue;
    }
    if (r.accept('ON', 'UPDATE')) { skipExpr(r); continue; }
    if (r.accept('COMMENT') || r.accept('COLLATE') || r.accept('CHARSET') || r.accept('CHARACTER', 'SET')
      || r.accept('COLUMN_FORMAT') || r.accept('STORAGE') || r.accept('SRID') || r.accept('COMPRESSION')
      || r.accept('ENCODE') || r.accept('MASKED', 'WITH')) {
      if (r.isP('(')) r.parens();
      else r.next();
      continue;
    }
    if (r.isP('(')) { r.parens(); continue; }
    r.next(); // parola sconosciuta: si ignora
  }

  if (findColumn(table, col.name)) {
    warnings.push({ code: 'w_duplicate_column', params: { table: table.name, column: col.name }, line });
    return null;
  }
  table.columns.push(col);
  return col;
}

/** Vincolo di tabella: PRIMARY KEY (...), UNIQUE (...), FOREIGN KEY (...) REFERENCES ... */
function readTableConstraint(r, table, line) {
  if (r.accept('PRIMARY', 'KEY')) {
    while (r.accept('CLUSTERED') || r.accept('NONCLUSTERED')) { /* ignorati */ }
    if (!r.isP('(')) r.ident(); // nome dell'indice (MySQL: PRIMARY KEY pk_nome (...))
    if (r.accept('USING')) r.next();
    const cols = columnList(r).filter(Boolean);
    if (cols.length) table.pk = cols;
    r.skipItem();
    return true;
  }
  if (r.accept('UNIQUE')) {
    r.accept('KEY') || r.accept('INDEX');
    while (r.accept('CLUSTERED') || r.accept('NONCLUSTERED')) { /* ignorati */ }
    if (!r.isP('(')) r.ident();
    if (r.accept('USING')) r.next();
    const cols = columnList(r);
    if (cols.length && cols.every(Boolean)) table.uniques.push(cols);
    r.skipItem();
    return true;
  }
  if (r.accept('FOREIGN', 'KEY')) {
    if (!r.isP('(')) r.ident();
    const cols = columnList(r).filter(Boolean);
    if (r.accept('REFERENCES')) {
      const ref = readReferences(r);
      if (ref.ref && cols.length) table.fks.push({ cols, ref: ref.ref, refCols: ref.refCols, line });
    }
    r.skipItem();
    return true;
  }
  if (r.accept('CHECK') || r.accept('EXCLUDE') || r.accept('PERIOD', 'FOR')) { r.skipItem(); return true; }
  return false;
}

const INDEX_WORDS = new Set(['KEY', 'INDEX', 'FULLTEXT', 'SPATIAL']);

function readCreateTable(r, state, line) {
  // CREATE [OR REPLACE] [GLOBAL|LOCAL] [TEMPORARY] [UNLOGGED] TABLE [IF NOT EXISTS] nome
  const name = r.qualified();
  if (!name) {
    state.warnings.push({ code: 'w_unreadable', params: {}, line });
    return;
  }
  if (!r.isP('(')) {
    const code = r.isWord('AS') || r.isWord('LIKE') || r.isWord('CLONE') ? 'w_create_as' : 'w_unreadable';
    state.warnings.push({ code, params: { table: name }, line });
    return;
  }
  const key = name.toLowerCase();
  if (state.byName.has(key)) {
    state.warnings.push({ code: 'w_duplicate_table', params: { table: name }, line });
    return;
  }
  const table = newTable(String(name).slice(0, 100), line);
  r.next(); // (
  while (!r.done() && !r.isP(')')) {
    const itemLine = r.line();
    if (r.acceptP(',')) continue;
    if (r.accept('CONSTRAINT')) {
      r.ident();
      if (!readTableConstraint(r, table, itemLine)) r.skipItem();
      continue;
    }
    // la parola dopo è un tipo? Allora è una colonna che si chiama "key", "unique"...
    const nextIsType = () => {
      const y = r.peek(1);
      return !!y && (y.t === 'word' || y.t === 'qid') && TYPE_NAMES.has(y.v.toUpperCase());
    };
    const x = r.peek();
    const kw = x && x.t === 'word' ? x.up : '';
    if (INDEX_WORDS.has(kw) && !nextIsType()) { r.skipItem(); continue; }
    if (kw === 'LIKE') { r.skipItem(); continue; }
    const isConstraint = ((kw === 'PRIMARY' || kw === 'FOREIGN') && r.isWord('KEY', 1))
      || (kw === 'UNIQUE' && !nextIsType() && (r.isP('(', 1) || r.isWord('KEY', 1) || r.isWord('INDEX', 1)
        || r.isWord('CLUSTERED', 1) || r.isWord('NONCLUSTERED', 1) || r.isP('(', 2)))
      || (kw === 'CHECK' && r.isP('(', 1)) || kw === 'EXCLUDE';
    if (isConstraint && readTableConstraint(r, table, itemLine)) continue;
    readColumn(r, table, state.enums, state.warnings, itemLine);
    r.skipItem();
  }
  // chiavi primarie scritte sulla colonna
  if (!table.pk.length) table.pk = table.columns.filter((c) => c.pk).map((c) => c.name);
  state.byName.set(key, table);
  state.tables.push(table);
}

function readAlterTable(r, state, line) {
  r.accept('IF', 'EXISTS');
  r.accept('ONLY');
  const name = r.qualified();
  const table = name ? state.byName.get(name.toLowerCase()) : null;
  if (!table) return false;
  while (!r.done()) {
    const itemLine = r.line();
    if (r.acceptP(',')) continue;
    if (r.accept('WITH', 'CHECK') || r.accept('WITH', 'NOCHECK')) continue;
    if (r.accept('ADD')) {
      const named = r.accept('CONSTRAINT');
      if (named) r.ident();
      if (r.isWord('PRIMARY') || r.isWord('UNIQUE') || r.isWord('FOREIGN') || r.isWord('CHECK')) {
        readTableConstraint(r, table, itemLine);
        continue;
      }
      if (r.isWord('KEY') || r.isWord('INDEX') || r.isWord('FULLTEXT') || r.isWord('SPATIAL')) { r.skipItem(); continue; }
      r.accept('COLUMN');
      r.accept('IF', 'NOT', 'EXISTS');
      if (r.isP('(')) {
        // ADD (col1 tipo, col2 tipo) di Oracle/MySQL
        r.next();
        while (!r.done() && !r.isP(')')) {
          if (r.acceptP(',')) continue;
          readColumn(r, table, state.enums, state.warnings, r.line());
          r.skipItem();
        }
        r.acceptP(')');
        continue;
      }
      readColumn(r, table, state.enums, state.warnings, itemLine);
      r.skipItem();
      continue;
    }
    if (r.accept('MODIFY') || r.accept('CHANGE')) {
      const change = r.t[r.i - 1].up === 'CHANGE';
      r.accept('COLUMN');
      if (change) {
        const old = r.ident();
        const col = findColumn(table, old);
        if (col) table.columns.splice(table.columns.indexOf(col), 1);
      }
      if (r.isP('(')) { r.skipItem(); continue; }
      const save = r.i;
      const colName = r.ident();
      r.i = save;
      const old = findColumn(table, colName);
      if (old) {
        const idx = table.columns.indexOf(old);
        table.columns.splice(idx, 1);
        const col = readColumn(r, table, state.enums, state.warnings, itemLine);
        if (col) {
          table.columns.splice(table.columns.indexOf(col), 1);
          col.pk = col.pk || old.pk;
          col.notNull = col.notNull || old.notNull;
          col.unique = col.unique || old.unique;
          table.columns.splice(idx, 0, col);
        } else table.columns.splice(idx, 0, old);
      } else readColumn(r, table, state.enums, state.warnings, itemLine);
      r.skipItem();
      continue;
    }
    if (r.accept('ALTER')) {
      r.accept('COLUMN');
      const col = findColumn(table, r.ident());
      if (col) {
        if (r.accept('SET', 'DEFAULT')) { if (skipExpr(r)) col.auto = true; } else if (r.accept('SET', 'NOT', 'NULL')) col.notNull = true;
        else if (r.accept('DROP', 'NOT', 'NULL')) col.notNull = false;
        else if (r.accept('ADD', 'GENERATED')) col.auto = true;
      }
      r.skipItem();
      continue;
    }
    r.skipItem();
    if (!r.acceptP(',')) break;
  }
  return true;
}

function readCreateIndex(r, state, unique) {
  // CREATE [UNIQUE] [CLUSTERED] INDEX [CONCURRENTLY] [IF NOT EXISTS] nome ON tabella (colonne) [WHERE ...]
  r.accept('CONCURRENTLY');
  r.accept('IF', 'NOT', 'EXISTS');
  if (!r.isWord('ON')) r.qualified();
  if (!r.accept('ON')) return;
  r.accept('ONLY');
  const name = r.qualified();
  const table = name ? state.byName.get(name.toLowerCase()) : null;
  if (r.accept('USING')) r.next();
  const cols = columnList(r);
  if (!unique || !table || !cols.length || !cols.every(Boolean)) return;
  // gli indici parziali (WHERE ...) non rendono unica la colonna per tutte le righe
  for (; !r.done(); r.next()) if (r.isWord('WHERE')) return;
  table.uniques.push(cols);
}

function readCreateType(r, state) {
  // CREATE TYPE nome AS ENUM ('a', 'b')
  const name = r.qualified();
  if (!name || !r.accept('AS', 'ENUM')) return;
  const values = r.parens().filter((x) => x.t === 'str').map((x) => x.v);
  state.enums.set(name.toLowerCase(), values.reduce((m, v) => Math.max(m, v.length), 1));
}

/**
 * Legge uno script SQL.
 * @returns {{ tables: object[], warnings: object[], statements: number, fkDeclared: number }}
 */
export function parseSQL(text) {
  const src = String(text || '').slice(0, MAX_SQL_LENGTH);
  const state = { tables: [], byName: new Map(), enums: new Map(), warnings: [] };
  const statements = splitStatements(tokenize(src));
  const pending = []; // ALTER TABLE su tabelle create più avanti nello script
  let creates = 0;
  statements.forEach((st, index) => {
    const r = new Reader(st);
    const line = st[0].line;
    try {
      if (r.accept('CREATE')) {
        r.accept('OR', 'REPLACE');
        while (r.accept('GLOBAL') || r.accept('LOCAL') || r.accept('TEMPORARY') || r.accept('TEMP') || r.accept('UNLOGGED')
          || r.accept('TRANSIENT') || r.accept('EXTERNAL') || r.accept('VOLATILE')) { /* ignorati */ }
        if (r.accept('TABLE')) {
          r.accept('IF', 'NOT', 'EXISTS');
          creates++;
          readCreateTable(r, state, line);
        } else if (r.accept('UNIQUE')) {
          r.accept('CLUSTERED') || r.accept('NONCLUSTERED');
          if (r.accept('INDEX')) readCreateIndex(r, state, true);
        } else if (r.accept('TYPE')) readCreateType(r, state);
      } else if (r.accept('ALTER', 'TABLE')) {
        if (readAlterTable(r, state, line) === false) pending.push(index);
      }
    } catch (e) {
      state.warnings.push({ code: 'w_unreadable', params: {}, line });
    }
  });
  for (const index of pending) {
    const st = statements[index];
    const r = new Reader(st);
    r.accept('ALTER', 'TABLE');
    try { readAlterTable(r, state, st[0].line); } catch (e) { /* ignorato */ }
  }
  for (const t of state.tables) {
    if (!t.pk.length) t.pk = t.columns.filter((c) => c.pk).map((c) => c.name);
    // i nomi delle colonne nelle chiavi vengono riportati come scritti nella definizione
    const fix = (n) => (findColumn(t, n) || { name: n }).name;
    t.pk = t.pk.map(fix);
    t.uniques = t.uniques.map((u) => u.map(fix));
    t.fks.forEach((fk) => { fk.cols = fk.cols.map(fix); });
    for (const c of t.columns) c.pk = t.pk.some((p) => p.toLowerCase() === c.name.toLowerCase());
  }
  return {
    tables: state.tables,
    warnings: state.warnings,
    creates,
    fkDeclared: state.tables.reduce((s, t) => s + t.fks.length, 0),
  };
}

// ---------------------------------------------------------------------
// 5. Dal modello relazionale al diagramma E/R
// ---------------------------------------------------------------------
const lower = (s) => String(s || '').toLowerCase();
const sameSet = (a, b) => a.length === b.length && a.every((x) => b.some((y) => lower(x) === lower(y)));
const subsetOf = (a, b) => a.every((x) => b.some((y) => lower(x) === lower(y)));
const hasCol = (list, c) => list.some((x) => lower(x) === lower(c));

/** Forme singolari/plurali di una parola (inglese e italiano), per confrontare i nomi */
function wordForms(word) {
  const w = nameKey(word);
  const out = new Set([w]);
  if (!w) return out;
  out.add(w + 's');
  out.add(w + 'es');
  if (w.endsWith('ies')) out.add(w.slice(0, -3) + 'y');
  if (w.endsWith('y')) out.add(w.slice(0, -1) + 'ies');
  if (w.endsWith('es')) out.add(w.slice(0, -2));
  if (w.endsWith('s')) out.add(w.slice(0, -1));
  // italiano: cliente/clienti, prodotto/prodotti, fattura/fatture
  if (/[aeio]$/.test(w)) {
    const stem = w.slice(0, -1);
    ['a', 'e', 'i', 'o'].forEach((v) => out.add(stem + v));
  }
  return out;
}

function sameWord(a, b) {
  const fa = wordForms(a);
  const kb = nameKey(b);
  if (fa.has(kb)) return true;
  return wordForms(b).has(nameKey(a));
}

/** "customer_id" → "customer", "id_cliente" → "cliente", "ManagerID" → "Manager" */
function columnStem(col) {
  const s = String(col || '');
  let m = /^(.+?)[_ ]?(?:id|ID|Id)$/.exec(s);
  if (m && m[1].length > 1) return m[1].replace(/[_ ]+$/, '');
  m = /^(?:id|ID|Id)[_ ]?(.+)$/.exec(s);
  if (m && m[1].length > 1 && /^[_ A-Z]/.test(s.slice(2))) return m[1];
  m = /^(?:fk|FK)[_ ](.+)$/.exec(s);
  if (m) return columnStem(m[1]);
  return '';
}

function typeFamily(type) {
  const s = String(type || '').toUpperCase();
  if (!s) return '';
  if (/INT|SERIAL/.test(s)) return 'int';
  if (/CHAR|TEXT|STRING|CLOB/.test(s)) return 'text';
  if (/UUID|UNIQUEIDENTIFIER/.test(s)) return 'uuid';
  if (/DEC|NUM|MONEY|FLOAT|DOUBLE|REAL/.test(s)) return 'num';
  return 'other';
}

/**
 * Chiavi esterne indovinate dai nomi, solo se lo script non ne dichiara nessuna
 * (tabelle MyISAM, progetti che non usano i vincoli).
 */
function guessForeignKeys(tables) {
  const guessed = [];
  const pkOwners = new Map(); // nome colonna PK non generico → tabella
  for (const t of tables) {
    if (t.pk.length === 1 && !/^(id|code|codice|codigo|key|pk|nr|num|numero|number)$/i.test(t.pk[0])) {
      const k = lower(t.pk[0]);
      if (!pkOwners.has(k)) pkOwners.set(k, t);
      else pkOwners.set(k, null); // nome usato da più tabelle: ambiguo
    }
  }
  for (const t of tables) {
    for (const c of t.columns) {
      const alone = t.pk.length === 1 && lower(t.pk[0]) === lower(c.name);
      let ref = null;
      const owner = pkOwners.get(lower(c.name));
      if (owner && owner !== t) ref = owner;
      if (!ref) {
        const stem = columnStem(c.name);
        if (stem) {
          const cands = tables.filter((x) => x.pk.length === 1 && sameWord(stem, x.name));
          if (cands.length === 1) ref = cands[0];
        }
      }
      if (!ref || (ref === t && alone)) continue;
      const refCol = findColumn(ref, ref.pk[0]);
      if (!refCol) continue;
      const fa = typeFamily(c.type);
      const fb = typeFamily(refCol.type);
      if (fa && fb && fa !== fb) continue;
      t.fks.push({ cols: [c.name], ref: ref.name, refCols: [ref.pk[0]], line: c.line, guessed: true });
      guessed.push(t.name + '.' + c.name + ' → ' + ref.name);
    }
  }
  return guessed;
}

/**
 * Costruisce il modello E/R a partire dalle tabelle lette.
 * @returns {{ model, warnings, stats }}
 */
export function buildModel(parsed, { notation = 'crow' } = {}) {
  const warnings = parsed.warnings.slice();
  let tables = parsed.tables;
  if (tables.length > MAX_TABLES) {
    warnings.push({ code: 'w_too_many', params: { max: MAX_TABLES, count: tables.length } });
    tables = tables.slice(0, MAX_TABLES);
  }
  const byName = new Map(tables.map((t) => [lower(t.name), t]));

  let guessed = [];
  if (!parsed.fkDeclared && tables.length > 1) {
    guessed = guessForeignKeys(tables);
    if (guessed.length) {
      warnings.push({ code: 'i_guessed', params: { count: guessed.length, examples: guessed.slice(0, 3).join(', ') } });
    }
  }

  // --- chiavi esterne: controllo e collegamento alle tabelle -------------
  for (const t of tables) {
    const kept = [];
    for (const fk of t.fks) {
      const ref = byName.get(lower(fk.ref));
      const cols = fk.cols.map((c) => findColumn(t, c));
      const params = { table: t.name, columns: fk.cols.join(', '), ref: fk.ref };
      if (!ref) { warnings.push({ code: 'w_unknown_ref', params, line: fk.line }); continue; }
      if (cols.some((c) => !c)) {
        warnings.push({ code: 'w_unknown_column', params: { table: t.name, column: fk.cols.find((c) => !findColumn(t, c)) }, line: fk.line });
        continue;
      }
      if (!ref.pk.length) { warnings.push({ code: 'w_ref_no_pk', params, line: fk.line }); continue; }
      const refCols = fk.refCols.length ? fk.refCols : ref.pk;
      if (refCols.length !== fk.cols.length) { warnings.push({ code: 'w_fk_mismatch', params, line: fk.line }); continue; }
      if (!sameSet(refCols, ref.pk)) {
        if (ref.pk.length !== fk.cols.length) { warnings.push({ code: 'w_fk_mismatch', params, line: fk.line }); continue; }
        warnings.push({ code: 'w_fk_not_pk', params: { ...params, ref_columns: refCols.join(', ') }, line: fk.line });
      }
      const dup = kept.find((k) => k.refT === ref && sameSet(k.cols, fk.cols));
      if (dup) continue;
      // nome originale di ogni colonna, indicizzato con la colonna della chiave a cui punta
      const target = sameSet(refCols, ref.pk) ? refCols.map((c) => (findColumn(ref, c) || { name: c }).name) : ref.pk;
      const names = {};
      target.forEach((rc, k) => { names[rc] = cols[k].name; });
      kept.push({ ...fk, cols: cols.map((c) => c.name), refT: ref, names });
    }
    t.rfks = kept;
  }

  const referenced = new Map(); // tabella → numero di chiavi esterne che la riferiscono
  for (const t of tables) for (const fk of t.rfks) if (fk.refT !== t) referenced.set(fk.refT, (referenced.get(fk.refT) || 0) + 1);

  // --- ruolo di ogni tabella ---------------------------------------------
  const isNotNull = (t, c) => { const col = findColumn(t, c); return !!col && (col.notNull || col.pk); };
  for (const t of tables) {
    const pk = t.pk;
    t.kind = 'entity';
    t.identifying = [];
    t.isaFk = null;
    // chiavi esterne che si sovrappongono solo in parte alla chiave primaria: restano colonne normali
    t.rfks = t.rfks.filter((fk) => {
      const inPk = fk.cols.filter((c) => hasCol(pk, c)).length;
      if ((inPk > 0 && inPk < fk.cols.length) || (inPk === fk.cols.length && fk.refT === t)) {
        warnings.push({ code: 'w_fk_overlap', params: { table: t.name, columns: fk.cols.join(', ') }, line: fk.line });
        return false;
      }
      return true;
    });
    const inPk = t.rfks.filter((fk) => subsetOf(fk.cols, pk));
    const others = t.rfks.filter((fk) => !inPk.includes(fk));
    const notReferenced = !referenced.get(t);

    // tabella ponte con chiave composta: PK = due chiavi esterne
    if (notReferenced && pk.length >= 2 && inPk.length === 2 && !others.length
      && !inPk[0].cols.some((c) => hasCol(inPk[1].cols, c))
      && sameSet([...inPk[0].cols, ...inPk[1].cols], pk)) {
      t.kind = 'junction';
      t.junction = inPk;
      continue;
    }
    // tabella ponte con chiave artificiale: id + due chiavi esterne uniche insieme, nient'altro
    if (notReferenced && pk.length === 1 && t.rfks.length === 2 && !inPk.length) {
      const both = [...t.rfks[0].cols, ...t.rfks[1].cols];
      const onlyKeys = t.columns.every((c) => hasCol(pk, c.name) || hasCol(both, c.name));
      const uniquePair = t.uniques.some((u) => sameSet(u, both));
      const pkCol = findColumn(t, pk[0]);
      if (onlyKeys && uniquePair && pkCol && (pkCol.auto || /^id$/i.test(pkCol.name)) && both.every((c) => isNotNull(t, c))) {
        t.kind = 'junction';
        t.junction = t.rfks;
        t.dropped = pk[0];
        continue;
      }
    }
    // figlia di una gerarchia o estensione 1:1: PK = chiave esterna verso la chiave di un'altra tabella
    if (inPk.length === 1 && sameSet(inPk[0].cols, pk)) {
      t.isaFk = inPk[0];
      continue;
    }
    // entità debole: la chiave contiene una o più chiavi esterne
    if (inPk.length) t.identifying = inPk;
  }

  // --- modello ----------------------------------------------------------
  const model = emptyModel(notation);
  model.settings.showTypes = notation === 'crow';
  const entityOf = new Map();
  const consumed = new Map(); // tabella → colonne che non diventano attributi
  const consume = (t, cols) => {
    if (!consumed.has(t)) consumed.set(t, []);
    consumed.get(t).push(...cols.map(lower));
  };
  for (const t of tables) {
    if (t.kind === 'junction') continue;
    t.rfks.forEach((fk) => consume(t, fk.cols));
  }

  const uniqueCol = (t, c) => {
    const col = findColumn(t, c);
    return (!!col && col.unique) || t.uniques.some((u) => u.length === 1 && lower(u[0]) === lower(c));
  };
  const makeAttr = (t, col, asRelAttr = false) => ({
    id: uid('a'),
    name: col.name,
    type: col.type,
    typeAuto: !col.type,
    pk: !asRelAttr && col.pk,
    required: !col.pk && col.notNull,
    unique: !col.pk && uniqueCol(t, col.name),
    multi: false,
    auto: !asRelAttr && col.pk && col.auto,
    dx: null,
    dy: null,
  });

  for (const t of tables) {
    if (t.kind === 'junction') continue;
    const skip = consumed.get(t) || [];
    const e = {
      id: uid('e'),
      name: t.name,
      x: 0,
      y: 0,
      color: null,
      attributes: t.columns.filter((c) => !skip.includes(lower(c.name))).map((c) => makeAttr(t, c)),
    };
    // in una chiave composta (anche con le colonne delle chiavi esterne) il contatore non ha senso
    if (e.attributes.filter((a) => a.pk).length > 1 || t.identifying.length) e.attributes.forEach((a) => { a.auto = false; });
    entityOf.set(t, e);
    model.entities.push(e);
  }

  const rel = (name, ends, extra = {}) => ({
    id: uid('r'),
    name: String(name || '').slice(0, 100),
    inverse: '',
    ends,
    direction: 0,
    attributes: [],
    x: null,
    y: null,
    attrBox: null,
    fkSide: 'auto',
    ...extra,
  });
  const end = (entity, min, max, opts = {}) => ({ entity, min, max, role: opts.role || '', identifying: !!opts.identifying, fk: opts.fk || null });

  // ruolo di una chiave esterna quando serve distinguerla (ricorsive, più legami verso la stessa tabella)
  const roleOf = (fk) => {
    if (fk.cols.length !== 1) return '';
    const stem = columnStem(fk.cols[0]) || fk.cols[0];
    return sameWord(stem, fk.refT.name) ? '' : stem;
  };

  // gerarchie: le figlie raggruppate per genitore
  const gens = new Map();
  for (const t of tables) {
    if (!t.isaFk) continue;
    const parent = t.isaFk.refT;
    const child = entityOf.get(t);
    const parentE = entityOf.get(parent);
    if (!child || !parentE) continue;
    const extension = nameKey(t.name).length > 0 && [...wordForms(parent.name)].some((f) => f.length > 2 && nameKey(t.name).includes(f));
    if (extension) {
      // estensione 1:1 (user_profiles → users): associazione identificante uno a uno
      model.relationships.push(rel('', [
        end(child.id, 1, '1', { identifying: true }),
        end(parentE.id, 0, '1', { fk: t.isaFk.names }),
      ]));
      continue;
    }
    if (!gens.has(parent)) gens.set(parent, { parent: parentE.id, children: [], fk: {} });
    const g = gens.get(parent);
    g.children.push(child.id);
    g.fk[child.id] = t.isaFk.names;
  }
  for (const g of gens.values()) {
    model.generalizations.push({
      id: uid('g'), parent: g.parent, children: g.children, total: false, exclusive: false,
      strategy: 'tables', discriminator: '', fk: g.fk, x: null, y: null,
    });
  }

  // entità deboli
  for (const t of tables) {
    for (const fk of t.identifying) {
      const weak = entityOf.get(t);
      const owner = entityOf.get(fk.refT);
      if (!weak || !owner) continue;
      model.relationships.push(rel('', [
        end(weak.id, 1, '1', { identifying: true }),
        end(owner.id, 0, 'N', { fk: fk.names }),
      ]));
    }
  }

  // tabelle ponte → associazioni molti a molti
  for (const t of tables) {
    if (t.kind !== 'junction') continue;
    const [fa, fb] = t.junction;
    const ea = entityOf.get(fa.refT);
    const eb = entityOf.get(fb.refT);
    if (!ea || !eb) continue;
    const recursive = fa.refT === fb.refT;
    const r = rel('', [
      end(ea.id, 0, 'N', { fk: fa.names, role: recursive ? (columnStem(fa.cols[0]) || fa.cols[0]) : '' }),
      end(eb.id, 0, 'N', { fk: fb.names, role: recursive ? (columnStem(fb.cols[0]) || fb.cols[0]) : '' }),
    ]);
    if (recursive && r.ends[0].role === r.ends[1].role) { r.ends[0].role = ''; r.ends[1].role = ''; }
    r.table = t.name; // nome della tabella ponte nel codice SQL
    const keyCols = [...fa.cols, ...fb.cols, ...(t.dropped ? [t.dropped] : [])];
    r.attributes = t.columns.filter((c) => !hasCol(keyCols, c.name)).map((c) => makeAttr(t, c, true));
    model.relationships.push(r);
  }

  // altre chiavi esterne → uno a molti / uno a uno
  for (const t of tables) {
    if (t.kind === 'junction') continue;
    const holder = entityOf.get(t);
    const special = new Set([...(t.identifying || []), ...(t.isaFk ? [t.isaFk] : [])]);
    const plain = t.rfks.filter((fk) => !special.has(fk));
    for (const fk of plain) {
      const target = entityOf.get(fk.refT);
      if (!holder || !target) continue;
      const mandatory = fk.cols.every((c) => isNotNull(t, c));
      const oneToOne = (fk.cols.length === 1 && uniqueCol(t, fk.cols[0])) || t.uniques.some((u) => sameSet(u, fk.cols));
      const recursive = fk.refT === t;
      const sameTarget = plain.filter((x) => x.refT === fk.refT).length > 1;
      const role = recursive || sameTarget ? roleOf(fk) : '';
      model.relationships.push(rel('', [
        end(holder.id, mandatory ? 1 : 0, '1'),
        end(target.id, 0, oneToOne ? '1' : 'N', { fk: fk.names, role }),
      ], oneToOne ? { fkSide: 0 } : {}));
    }
  }

  const clean = normalize(model);
  return {
    model: clean,
    warnings,
    stats: {
      tables: tables.length,
      entities: clean.entities.length,
      relationships: clean.relationships.length,
      generalizations: clean.generalizations.length,
      guessed: guessed.length,
    },
  };
}

/** Lettura + costruzione in un passo solo */
export function importSQL(text, opts = {}) {
  const parsed = parseSQL(text);
  const res = buildModel(parsed, opts);
  return { ...res, parsed };
}

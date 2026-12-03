// Generazione del codice SQL (CREATE TABLE) dal modello logico.

import { toIdentifier } from './names.js';
import { mapType, isIntegerType, parseType } from './types.js';
import { t } from './i18n.js';

export const DIALECTS = {
  mysql: 'MySQL / MariaDB',
  postgresql: 'PostgreSQL',
  sqlite: 'SQLite',
  sqlserver: 'SQL Server',
};

export const DEFAULT_SQL_OPTIONS = {
  dialect: 'mysql',
  dropTables: false,
  createDatabase: false,
  dbName: '',
  quote: 'auto',      // auto | always | never
  fkMode: 'inline',   // inline | alter
  onDelete: '',       // '' | CASCADE | SET NULL | RESTRICT
  onUpdate: '',       // '' | CASCADE
  comments: true,
  asciiNames: true,
};

// Parole riservate più comuni nei vari dialetti: se un nome coincide viene
// messo tra virgolette (modalità "auto").
const RESERVED = new Set(`
ADD ALL ALTER AND ANY AS ASC AUTHORIZATION BACKUP BEGIN BETWEEN BIGINT BINARY BLOB BOTH BY CALL CASCADE CASE CAST
CHANGE CHAR CHARACTER CHECK COLLATE COLUMN COMMENT COMMIT CONDITION CONSTRAINT CONTINUE CONVERT CREATE CROSS CURRENT
CURRENT_DATE CURRENT_TIME CURRENT_TIMESTAMP CURRENT_USER CURSOR DATABASE DATABASES DATE DAY DEC DECIMAL DECLARE
DEFAULT DELETE DESC DESCRIBE DISTINCT DIV DOUBLE DROP EACH ELSE ELSEIF END ESCAPE EXCEPT EXEC EXECUTE EXISTS EXIT
EXPLAIN FALSE FETCH FILE FLOAT FOR FORCE FOREIGN FROM FULL FULLTEXT FUNCTION GO GOTO GRANT GROUP HAVING HOUR IDENTITY
IF IGNORE IN INDEX INNER INOUT INSERT INT INTEGER INTERSECT INTERVAL INTO IS ITERATE JOIN KEY KEYS KILL LEADING LEAVE
LEFT LEVEL LIKE LIMIT LINES LOAD LOCK LONG LOOP MATCH MERGE MINUTE MOD MODIFY MONTH NATURAL NO NOT NULL NUMBER
NUMERIC OF OFF OFFSET ON OPEN OPTION OR ORDER OUT OUTER OVER PARTITION PERCENT PLAN POSITION PRECISION PRIMARY
PRINT PROCEDURE PUBLIC RANGE RANK READ REAL REFERENCES RENAME REPEAT REPLACE REQUIRE RESTRICT RETURN RETURNING REVOKE
RIGHT ROLE ROLLBACK ROW ROWS SCHEMA SECOND SELECT SESSION SET SHOW SIZE SMALLINT SOME SQL START STATUS TABLE TEMPORARY
THEN TIME TIMESTAMP TO TOP TRAILING TRAN TRANSACTION TRIGGER TRUE TRUNCATE UNION UNIQUE UNLOCK UNSIGNED UPDATE USAGE
USE USER USING VALUE VALUES VARCHAR VIEW WHEN WHERE WHILE WINDOW WITH WRITE YEAR ZONE
`.trim().split(/\s+/));

function quoteChars(dialect) {
  if (dialect === 'mysql') return ['`', '`'];
  if (dialect === 'sqlserver') return ['[', ']'];
  return ['"', '"'];
}

export function makeQuoter(o) {
  const [l, r] = quoteChars(o.dialect);
  return (name) => {
    const id = toIdentifier(name, o.asciiNames);
    const needs = o.quote === 'always'
      || (o.quote === 'auto' && (RESERVED.has(id.toUpperCase()) || /[^A-Za-z0-9_]/.test(id)));
    return needs ? l + id + r : id;
  };
}

function today() {
  const d = new Date();
  const p = (n) => String(n).padStart(2, '0');
  return t('sql.date_format')
    .replace('d', p(d.getDate()))
    .replace('m', p(d.getMonth() + 1))
    .replace('Y', String(d.getFullYear()));
}

/** Ordina le tabelle in modo che ogni tabella referenziata venga prima. */
export function sortTables(tables) {
  const created = new Set();
  const remaining = tables.slice();
  const order = [];
  const deps = (tb) => tb.fks.map((f) => f.refTable).filter((k) => k !== tb.key);
  while (remaining.length) {
    let idx = remaining.findIndex((tb) => deps(tb).every((k) => created.has(k)));
    if (idx < 0) idx = 0; // ciclo: si spezza con ALTER TABLE
    const [tb] = remaining.splice(idx, 1);
    order.push(tb);
    created.add(tb.key);
  }
  return order;
}

export function generateSQL(result, projectTitle, options = {}) {
  const o = { ...DEFAULT_SQL_OPTIONS, ...options };
  const D = o.dialect in DIALECTS ? o.dialect : 'mysql';
  o.dialect = D;
  const q = makeQuoter(o);
  const byKey = new Map(result.tables.map((tb) => [tb.key, tb]));
  const ordered = sortTables(result.tables);
  const out = [];
  const comment = (s) => { if (o.comments) out.push('-- ' + s); };

  // Intestazione
  if (o.comments) {
    out.push('-- ' + '='.repeat(60));
    out.push('-- ' + t('sql.header_project', { title: projectTitle || t('editor.untitled') }));
    out.push('-- ' + t('sql.header_generated', { date: today(), dialect: DIALECTS[D] }));
    out.push('-- ' + '='.repeat(60));
    out.push('');
  }

  if (!result.tables.length) {
    out.push('-- ' + t('sql.empty'));
    return out.join('\n') + '\n';
  }

  // Database
  if (o.createDatabase) {
    const dbName = q(o.dbName || projectTitle || 'database');
    if (D === 'mysql') {
      out.push(`CREATE DATABASE IF NOT EXISTS ${dbName} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`);
      out.push(`USE ${dbName};`);
    } else if (D === 'postgresql') {
      out.push(`CREATE DATABASE ${dbName};`);
      out.push(`-- ${t('sql.pg_connect', { db: dbName })}`);
    } else if (D === 'sqlserver') {
      out.push(`CREATE DATABASE ${dbName};`);
      out.push('GO');
      out.push(`USE ${dbName};`);
      out.push('GO');
    } else {
      comment(t('sql.sqlite_database'));
    }
    out.push('');
  }

  if (D === 'sqlite') {
    out.push('PRAGMA foreign_keys = ON;');
    out.push('');
  }

  // Eliminazione delle tabelle esistenti
  if (o.dropTables) {
    comment(t('sql.drop_comment'));
    const rev = ordered.slice().reverse();
    if (D === 'mysql') out.push('SET FOREIGN_KEY_CHECKS = 0;');
    if (D === 'sqlite') out.push('PRAGMA foreign_keys = OFF;');
    for (const tb of rev) {
      out.push(D === 'postgresql'
        ? `DROP TABLE IF EXISTS ${q(tb.name)} CASCADE;`
        : `DROP TABLE IF EXISTS ${q(tb.name)};`);
    }
    if (D === 'mysql') out.push('SET FOREIGN_KEY_CHECKS = 1;');
    if (D === 'sqlite') out.push('PRAGMA foreign_keys = ON;');
    out.push('');
  }

  const created = new Set();
  const deferred = [];
  const fkNames = new Set();
  const fkName = (tb, ref) => {
    let base = ('fk_' + toIdentifier(tb.name) + '_' + toIdentifier(ref.name)).slice(0, 60);
    let n = base;
    for (let i = 2; fkNames.has(n.toLowerCase()); i++) n = base.slice(0, 57) + '_' + i;
    fkNames.add(n.toLowerCase());
    return n;
  };
  const actions = () => {
    let s = '';
    if (o.onDelete) s += ' ON DELETE ' + o.onDelete;
    if (o.onUpdate) s += ' ON UPDATE ' + o.onUpdate;
    return s;
  };

  for (const tb of ordered) {
    if (o.comments) {
      if (tb.kind === 'entity') {
        comment(tb.withNames && tb.withNames.length
          ? t('sql.comment_entity_with', { name: tb.sourceName || tb.name, others: tb.withNames.join(', ') })
          : t('sql.comment_entity', { name: tb.sourceName || tb.name }));
      }
      else if (tb.kind === 'relationship') {
        const names = tb.fks.map((f) => (byKey.get(f.refTable) || {}).name).filter(Boolean).join(' – ');
        comment(t('sql.comment_relationship', { name: tb.sourceName || tb.name, entities: names }));
      } else {
        const owner = byKey.get(tb.fks[0] && tb.fks[0].refTable);
        comment(t('sql.comment_multivalued', { name: tb.sourceName, entity: owner ? owner.name : '?' }));
      }
    }

    const lines = [];
    const singleAutoPk = tb.pk.length === 1 && tb.columns.some((c) => c.auto && c.pk && isIntegerType(c.type));
    let sqliteInlinePk = false;

    for (const c of tb.columns) {
      let type = mapType(c.type, D);
      let def;
      if (c.auto && singleAutoPk) {
        if (D === 'mysql') def = `${type} NOT NULL AUTO_INCREMENT`;
        else if (D === 'postgresql') {
          const base = parseType(c.type).base;
          def = base === 'BIGINT' ? 'BIGSERIAL' : base === 'SMALLINT' ? 'SMALLSERIAL' : 'SERIAL';
        } else if (D === 'sqlite') {
          def = 'INTEGER PRIMARY KEY AUTOINCREMENT';
          sqliteInlinePk = true;
        } else def = `${type} IDENTITY(1,1) NOT NULL`;
      } else {
        def = type + (c.nullable && !c.pk ? '' : ' NOT NULL') + (c.unique ? ' UNIQUE' : '');
        if (c.check && c.check.length) {
          // valori ammessi per l'attributo che dice di che tipo è la riga (gerarchie)
          def += ` CHECK (${q(c.name)} IN (${c.check.map((v) => "'" + String(v).replace(/'/g, "''") + "'").join(', ')}))`;
        }
      }
      lines.push({ text: `${q(c.name)} ${def}` });
    }

    if (!sqliteInlinePk && tb.pk.length) {
      lines.push({ text: `PRIMARY KEY (${tb.pk.map(q).join(', ')})` });
    }
    for (const u of tb.uniques) {
      lines.push({ text: `UNIQUE (${u.map(q).join(', ')})` });
    }
    for (const fk of tb.fks) {
      const ref = byKey.get(fk.refTable);
      if (!ref) continue;
      const refReady = created.has(ref.key) || ref.key === tb.key;
      const inline = D === 'sqlite' || (o.fkMode === 'inline' && refReady);
      const clause = `FOREIGN KEY (${fk.columns.map(q).join(', ')}) REFERENCES ${q(ref.name)} (${fk.refColumns.map(q).join(', ')})${actions()}`;
      let note = '';
      if (o.comments) {
        if (fk.kind === 'identify') note = t('sql.fk_identify', { ref: ref.sourceName || ref.name });
        else if (fk.kind === 'isa') note = t('sql.fk_isa', { ref: ref.sourceName || ref.name });
        else if (fk.kind === 'rel' && tb.kind === 'entity') {
          note = fk.relName ? t('sql.fk_rel', { rel: fk.relName, ref: ref.sourceName || ref.name })
            : t('sql.fk_rel_unnamed', { ref: ref.sourceName || ref.name });
        }
      }
      if (inline) lines.push({ text: clause, note });
      else deferred.push({ table: tb, ref, text: `ALTER TABLE ${q(tb.name)} ADD CONSTRAINT ${q(fkName(tb, ref))} ${clause};`, note });
    }

    out.push(`CREATE TABLE ${q(tb.name)} (`);
    lines.forEach((ln, i) => {
      if (ln.note) out.push('  -- ' + ln.note);
      out.push('  ' + ln.text + (i < lines.length - 1 ? ',' : ''));
    });
    out.push(D === 'mysql' ? ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;' : ');');
    out.push('');
    created.add(tb.key);
  }

  if (deferred.length) {
    comment(t('sql.alter_comment'));
    for (const d of deferred) {
      if (d.note && o.comments) out.push('-- ' + d.note);
      out.push(d.text);
    }
    out.push('');
  }

  if (o.comments && result.constraints.length) {
    comment(t('sql.constraints_comment'));
    for (const c of result.constraints) comment('- ' + t('model.constraint_' + c.code, c.params));
    out.push('');
  }

  return out.join('\n').replace(/\n+$/, '') + '\n';
}

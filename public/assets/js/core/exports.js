// Altri formati per lo schema relazionale: Mermaid (erDiagram) e DBML
// (dbdiagram.io, dbdocs). Partono dalle stesse tabelle del codice SQL.

import { toIdentifier } from './names.js';
import { parseType } from './types.js';

export const EXPORT_FORMATS = {
  mermaid: { label: 'Mermaid', ext: 'mmd', mime: 'text/plain' },
  dbml: { label: 'DBML', ext: 'dbml', mime: 'text/plain' },
};

const lower = (s) => String(s || '').toLowerCase();
const inList = (list, name) => list.some((x) => lower(x) === lower(name));
const sameSet = (a, b) => a.length === b.length && a.every((x) => inList(b, x));

/** Informazioni comuni ai due formati, ricavate dal risultato della traduzione */
function describe(result, model, ascii) {
  const ident = (s) => toIdentifier(s, ascii);
  const rels = new Map((model && model.relationships ? model.relationships : []).map((r) => [r.id, r]));
  const entityOf = (key) => (key && key.startsWith('e:') ? key.slice(2) : null);
  const tables = result.tables.map((tb) => ({
    tb,
    name: ident(tb.name),
    cols: tb.columns.map((c) => ({ c, name: ident(c.name) })),
  }));
  const byKey = new Map(tables.map((x) => [x.tb.key, x]));
  const colName = (x, raw) => {
    const found = x.cols.find((cc) => cc.c.name === raw);
    return found ? found.name : ident(raw);
  };
  const links = [];
  for (const x of tables) {
    for (const fk of x.tb.fks) {
      const ref = byKey.get(fk.refTable);
      if (!ref) continue;
      const cols = fk.columns.map((c) => x.tb.columns.find((cc) => cc.name === c)).filter(Boolean);
      const required = cols.length > 0 && cols.every((c) => !c.nullable);
      const identifying = fk.columns.every((c) => inList(x.tb.pk, c));
      // una riga di "ref" corrisponde al massimo a una riga di "x"?
      const unique = sameSet(fk.columns, x.tb.pk) || x.tb.uniques.some((u) => sameSet(u, fk.columns))
        || (fk.columns.length === 1 && cols[0] && cols[0].unique);
      // ogni riga di "ref" deve averne almeno una in "x"? (solo dal diagramma E/R)
      let mandatory = false;
      const rel = fk.relId ? rels.get(fk.relId) : null;
      if (rel) {
        const target = entityOf(fk.refTable);
        const ends = rel.ends.filter((en) => en.entity === target);
        if (ends.length === 1) mandatory = ends[0].min === 1;
      }
      links.push({
        from: x,
        to: ref,
        cols: fk.columns.map((c) => colName(x, c)),
        refCols: fk.refColumns.map((c) => colName(ref, c)),
        required,
        identifying,
        unique,
        mandatory,
        label: fk.relName || fk.columns.join(', '),
      });
    }
  }
  return { tables, links };
}

// ---------------------------------------------------------------------
// Mermaid
// ---------------------------------------------------------------------
function mermaidName(s) {
  return /^[A-Za-z_][A-Za-z0-9_-]*$/.test(s) ? s : '"' + s.replace(/"/g, "'") + '"';
}

function mermaidType(type) {
  const p = parseType(type || '');
  const base = (p.base || 'TEXT').replace(/[^A-Za-z0-9_]+/g, '_').replace(/^_+|_+$/g, '') || 'TEXT';
  const safeBase = /^[A-Za-z]/.test(base) ? base : 'T_' + base;
  if (!p.args.length) return { type: safeBase, comment: '' };
  if (p.args.length === 1 && /^[A-Za-z0-9]+$/.test(p.args[0])) return { type: safeBase + '(' + p.args[0] + ')', comment: '' };
  // le virgole non sono ammesse nel tipo: il tipo completo va nel commento
  return { type: safeBase, comment: base + '(' + p.args.join(',') + ')' };
}

/**
 * Diagramma Mermaid (erDiagram).
 * @param {object} result  risultato di convert()
 * @param {object} model   modello E/R (per la partecipazione obbligatoria)
 */
export function generateMermaid(result, model, { title = '', ascii = true } = {}) {
  const { tables, links } = describe(result, model, ascii);
  const out = [];
  const cleanTitle = String(title || '').replace(/[\r\n]+/g, ' ').trim();
  if (cleanTitle) out.push('---', 'title: ' + JSON.stringify(cleanTitle), '---');
  out.push('erDiagram');
  if (!tables.length) return out.join('\n') + '\n';
  for (const x of tables) {
    const fkCols = new Set(x.tb.fks.flatMap((f) => f.columns));
    const singleUniques = x.tb.uniques.filter((u) => u.length === 1).map((u) => u[0]);
    out.push('    ' + mermaidName(x.name) + ' {');
    for (const { c, name } of x.cols) {
      const keys = [];
      if (c.pk) keys.push('PK');
      if (fkCols.has(c.name)) keys.push('FK');
      if (!c.pk && (c.unique || inList(singleUniques, c.name))) keys.push('UK');
      const ty = mermaidType(c.type);
      // il nome dell'attributo non può iniziare con una cifra né contenere simboli
      const attr = toIdentifier(name, true).replace(/^_+(?=\d)/, 'c');
      let row = '        ' + ty.type + ' ' + attr;
      if (keys.length) row += ' ' + keys.join(', ');
      if (ty.comment) row += ' "' + ty.comment + '"';
      out.push(row);
    }
    out.push('    }');
  }
  for (const l of links) {
    const left = l.required ? '||' : '|o';
    const right = l.unique ? 'o|' : (l.mandatory ? '|{' : 'o{');
    const line = l.identifying ? '--' : '..';
    const label = String(l.label || '').replace(/"/g, "'").replace(/[\r\n]+/g, ' ');
    out.push('    ' + mermaidName(l.to.name) + ' ' + left + line + right + ' ' + mermaidName(l.from.name) + ' : "' + label + '"');
  }
  return out.join('\n') + '\n';
}

// ---------------------------------------------------------------------
// DBML
// ---------------------------------------------------------------------
function dbmlName(s) {
  return /^[A-Za-z_][A-Za-z0-9_]*$/.test(s) ? s : '"' + s.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"';
}

function dbmlType(type) {
  const s = String(type || 'TEXT').trim() || 'TEXT';
  return /^[A-Za-z_][A-Za-z0-9_]*(\([0-9A-Za-z, ]*\))?$/.test(s) ? s.replace(/\s+/g, '') : '"' + s.replace(/"/g, '') + '"';
}

/**
 * Schema in DBML (dbdiagram.io).
 */
export function generateDBML(result, model, { title = '', ascii = true } = {}) {
  const { tables, links } = describe(result, model, ascii);
  const out = [];
  const cleanTitle = String(title || '').replace(/[\r\n]+/g, ' ').trim();
  out.push('// ' + (cleanTitle || 'ERtoSQL') + ' — https://ertosql.com', '');
  const linkFor = new Map(); // colonna singola → riferimento in linea
  for (const l of links) {
    if (l.cols.length === 1) {
      const k = l.from.tb.key + '|' + l.cols[0];
      if (!linkFor.has(k)) linkFor.set(k, l);
      else linkFor.set(k, null); // due riferimenti dalla stessa colonna: si scrivono a parte
    }
  }
  const inlineDone = new Set();
  for (const x of tables) {
    out.push('Table ' + dbmlName(x.name) + ' {');
    const singlePk = x.tb.pk.length === 1;
    const singleUniques = x.tb.uniques.filter((u) => u.length === 1).map((u) => u[0]);
    for (const { c, name } of x.cols) {
      const settings = [];
      if (c.pk && singlePk) settings.push('pk');
      if (c.auto) settings.push('increment');
      if (!c.nullable && !(c.pk && singlePk)) settings.push('not null');
      if (!c.pk && (c.unique || inList(singleUniques, c.name))) settings.push('unique');
      const l = linkFor.get(x.tb.key + '|' + name);
      if (l) {
        settings.push('ref: ' + (l.unique ? '-' : '>') + ' ' + dbmlName(l.to.name) + '.' + dbmlName(l.refCols[0]));
        inlineDone.add(l);
      }
      out.push('  ' + dbmlName(name) + ' ' + dbmlType(c.type) + (settings.length ? ' [' + settings.join(', ') + ']' : ''));
    }
    const idx = [];
    const colsOf = (list) => '(' + list.map((c) => dbmlName((x.cols.find((cc) => cc.c.name === c) || { name: c }).name)).join(', ') + ')';
    if (x.tb.pk.length > 1) idx.push('    ' + colsOf(x.tb.pk) + ' [pk]');
    for (const u of x.tb.uniques) if (u.length > 1) idx.push('    ' + colsOf(u) + ' [unique]');
    if (idx.length) out.push('', '  indexes {', ...idx, '  }');
    out.push('}', '');
  }
  const refs = links.filter((l) => !inlineDone.has(l));
  for (const l of refs) {
    const side = (t, cols) => dbmlName(t.name) + '.' + (cols.length === 1 ? dbmlName(cols[0]) : '(' + cols.map(dbmlName).join(', ') + ')');
    out.push('Ref: ' + side(l.from, l.cols) + ' ' + (l.unique ? '-' : '>') + ' ' + side(l.to, l.refCols));
  }
  while (out.length && out[out.length - 1] === '') out.pop();
  return out.join('\n') + '\n';
}

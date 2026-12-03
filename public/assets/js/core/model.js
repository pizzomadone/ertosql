// Modello dei dati di un diagramma E/R.
//
// Le cardinalità sono salvate per ogni "lato" dell'associazione con la
// convenzione della partecipazione (come nella notazione (min,max)):
//   end.min = 0|1  → ogni istanza di quell'entità PUÒ (0) o DEVE (1) partecipare
//   end.max = '1'|'N' → a quante istanze dell'altra entità è associata
// Esempio Città–Museo: Città {min:0,max:'N'}, Museo {min:1,max:'1'}
//   "Ogni città può ospitare uno o più musei, ogni museo deve essere in una sola città".
//
// Le generalizzazioni (gerarchie) collegano un'entità genitore alle sue figlie:
//   { parent, children: [...], total, exclusive, strategy }
//   total: ogni istanza del genitore appartiene ad almeno una figlia (totale/parziale)
//   exclusive: un'istanza appartiene al massimo a una figlia (esclusiva/sovrapposta)
//   strategy: come tradurla in tabelle
//     'tables' → una tabella per il genitore e una per ogni figlia (la chiave del genitore)
//     'single' → una sola tabella: le figlie confluiscono nel genitore, con un attributo "Tipo"
//     'merge'  → solo le tabelle delle figlie, che ricevono gli attributi del genitore

import { guessType } from './types.js';
import { camel } from './names.js';

export const MODEL_VERSION = 1;
export const NOTATIONS = ['box', 'chen', 'crow'];
export const ENTITY_COLORS = ['blue', 'yellow', 'orange', 'cyan', 'pink', 'green', 'gray'];
export const GEN_STRATEGIES = ['tables', 'single', 'merge'];

let counter = 0;
export function uid(prefix = 'x') {
  counter = (counter + 1) % 1679616;
  return prefix + Date.now().toString(36).slice(-5) + counter.toString(36) + Math.random().toString(36).slice(2, 5);
}

export function emptyModel(notation = 'box') {
  return {
    version: MODEL_VERSION,
    notation: NOTATIONS.includes(notation) ? notation : 'box',
    settings: { cardinality: 'minmax', showTypes: false, showRelNames: true },
    entities: [],
    relationships: [],
    generalizations: [],
    notes: [],
  };
}

export function newAttribute(name = '', opts = {}) {
  const pk = !!opts.pk;
  return {
    id: opts.id || uid('a'),
    name,
    type: opts.type || guessType(name, pk),
    typeAuto: opts.type ? false : true,
    pk,
    required: !!opts.required,
    unique: !!opts.unique,
    multi: !!opts.multi,
    auto: !!opts.auto,
    dx: opts.dx ?? null,
    dy: opts.dy ?? null,
  };
}

export function newEntity(name, x, y) {
  return { id: uid('e'), name, x: Math.round(x), y: Math.round(y), color: null, attributes: [] };
}

export function newRelationship(name, aId, bId) {
  return {
    id: uid('r'),
    name,
    inverse: '',
    ends: [
      { entity: aId, min: 0, max: 'N', role: '', identifying: false },
      { entity: bId, min: 1, max: '1', role: '', identifying: false },
    ],
    direction: 0,
    attributes: [],
    x: null,
    y: null,
    attrBox: null,
    fkSide: 'auto',
  };
}

export function newGeneralization(parentId, childIds = []) {
  return {
    id: uid('g'),
    parent: parentId,
    children: [...childIds],
    total: false,
    exclusive: true,
    strategy: 'tables',
    discriminator: '',
    x: null,
    y: null,
  };
}

export function newNote(text, x, y, target = null) {
  return { id: uid('n'), text, x: Math.round(x), y: Math.round(y), w: 210, target, color: 'yellow' };
}

function num(v, d = 0) {
  const n = Number(v);
  return Number.isFinite(n) ? n : d;
}
function optNum(v) {
  if (v === null || v === undefined || v === '') return null;
  const n = Number(v);
  return Number.isFinite(n) ? n : null;
}
function str(v, max = 200) {
  return String(v ?? '').slice(0, max);
}

/**
 * Nomi delle colonne di chiave esterna (dall'importazione SQL):
 * { colonnaRiferita: nomeColonna }. Vuoto → null.
 */
export function normFkNames(v) {
  if (!v || typeof v !== 'object' || Array.isArray(v)) return null;
  const out = {};
  let n = 0;
  for (const [k, val] of Object.entries(v)) {
    if (n >= 16) break;
    const key = str(k, 100).trim();
    const name = str(val, 100).trim();
    if (!key || !name) continue;
    out[key] = name;
    n++;
  }
  return n ? out : null;
}

function normAttr(a, ids) {
  let id = str(a && a.id, 40) || uid('a');
  if (ids.has(id)) id = uid('a');
  ids.add(id);
  const pk = !!(a && a.pk);
  const name = str(a && a.name, 100);
  const hasType = a && typeof a.type === 'string' && a.type.trim() !== '';
  return {
    id,
    name,
    type: hasType ? str(a.type, 40) : guessType(name, pk),
    typeAuto: a && a.typeAuto !== undefined ? !!a.typeAuto : !hasType,
    pk,
    required: !!(a && a.required),
    unique: !!(a && a.unique),
    multi: !!(a && a.multi) && !pk,
    auto: !!(a && a.auto) && pk,
    dx: optNum(a && a.dx),
    dy: optNum(a && a.dy),
  };
}

/** Ripulisce e completa un modello caricato (da server, file o esempio). */
export function normalize(raw) {
  const m = emptyModel(raw && raw.notation);
  if (!raw || typeof raw !== 'object') return m;
  const ids = new Set();
  const s = raw.settings || {};
  m.settings.cardinality = s.cardinality === 'simple' ? 'simple' : 'minmax';
  m.settings.showTypes = !!s.showTypes;
  m.settings.showRelNames = s.showRelNames === undefined ? true : !!s.showRelNames;

  for (const e of Array.isArray(raw.entities) ? raw.entities : []) {
    let id = str(e && e.id, 40) || uid('e');
    if (ids.has(id)) id = uid('e');
    ids.add(id);
    m.entities.push({
      id,
      name: str(e.name, 100),
      x: Math.round(num(e.x)),
      y: Math.round(num(e.y)),
      color: ENTITY_COLORS.includes(e.color) ? e.color : null,
      attributes: (Array.isArray(e.attributes) ? e.attributes : []).map((a) => normAttr(a, ids)),
    });
  }
  const entityIds = new Set(m.entities.map((e) => e.id));

  for (const r of Array.isArray(raw.relationships) ? raw.relationships : []) {
    if (!r || !Array.isArray(r.ends) || r.ends.length < 2) continue;
    const ends = r.ends.slice(0, 2).map((en) => ({
      entity: str(en && en.entity, 40),
      min: Number(en && en.min) === 1 ? 1 : 0,
      max: en && String(en.max).toUpperCase() === '1' ? '1' : 'N',
      role: str(en && en.role, 60),
      identifying: !!(en && en.identifying),
      fk: normFkNames(en && en.fk),
    }));
    if (!entityIds.has(ends[0].entity) || !entityIds.has(ends[1].entity)) continue;
    let id = str(r.id, 40) || uid('r');
    if (ids.has(id)) id = uid('r');
    ids.add(id);
    const box = r.attrBox && typeof r.attrBox === 'object' ? { dx: num(r.attrBox.dx), dy: num(r.attrBox.dy) } : null;
    m.relationships.push({
      id,
      name: str(r.name, 100),
      inverse: str(r.inverse, 100),
      ends,
      direction: Number(r.direction) === 1 ? 1 : 0,
      attributes: (Array.isArray(r.attributes) ? r.attributes : []).map((a) => normAttr(a, ids)),
      x: optNum(r.x),
      y: optNum(r.y),
      attrBox: box,
      fkSide: r.fkSide === 0 || r.fkSide === 1 ? r.fkSide : 'auto',
      // nome della tabella delle associazioni N:N importate da SQL
      table: str(r.table, 100).trim(),
    });
  }

  // Generalizzazioni: ogni figlia ha un solo genitore e nessuna entità è figlia di se stessa
  const childOf = new Map();
  for (const g of Array.isArray(raw.generalizations) ? raw.generalizations : []) {
    if (!g || !entityIds.has(str(g.parent, 40))) continue;
    const parent = str(g.parent, 40);
    const children = [];
    // vero se cid è il genitore stesso o uno dei suoi antenati (eviterebbe un ciclo)
    const ancestorOfParent = (cid) => {
      for (let cur = parent, i = 0; cur && i < 100; cur = childOf.get(cur), i++) if (cur === cid) return true;
      return false;
    };
    for (const c of Array.isArray(g.children) ? g.children : []) {
      const cid = str(c, 40);
      if (!entityIds.has(cid) || children.includes(cid) || childOf.has(cid) || ancestorOfParent(cid)) continue;
      children.push(cid);
    }
    let id = str(g.id, 40) || uid('g');
    if (ids.has(id)) id = uid('g');
    ids.add(id);
    children.forEach((c) => childOf.set(c, parent));
    let fk = null;
    if (g.fk && typeof g.fk === 'object') {
      for (const c of children) {
        const names = normFkNames(g.fk[c]);
        if (names) (fk = fk || {})[c] = names;
      }
    }
    m.generalizations.push({
      id,
      parent,
      children,
      total: !!g.total,
      exclusive: g.exclusive === undefined ? true : !!g.exclusive,
      strategy: GEN_STRATEGIES.includes(g.strategy) ? g.strategy : 'tables',
      discriminator: str(g.discriminator, 60),
      fk,
      x: optNum(g.x),
      y: optNum(g.y),
    });
  }

  for (const n of Array.isArray(raw.notes) ? raw.notes : []) {
    if (!n) continue;
    let id = str(n.id, 40) || uid('n');
    if (ids.has(id)) id = uid('n');
    ids.add(id);
    let target = null;
    if (n.target && typeof n.target === 'object' && n.target.id) {
      target = { kind: str(n.target.kind, 20), id: str(n.target.id, 40) };
    }
    m.notes.push({
      id,
      text: str(n.text, 2000),
      x: Math.round(num(n.x)),
      y: Math.round(num(n.y)),
      w: Math.max(120, Math.min(600, Math.round(num(n.w, 210)))),
      target,
      color: ['yellow', 'blue', 'green', 'pink'].includes(n.color) ? n.color : 'yellow',
    });
  }
  return m;
}

export function clone(obj) {
  return JSON.parse(JSON.stringify(obj));
}

// ---------------------------------------------------------------------
// Ricerca elementi
// ---------------------------------------------------------------------

export function findEntity(model, id) {
  return model.entities.find((e) => e.id === id) || null;
}
export function findRelationship(model, id) {
  return model.relationships.find((r) => r.id === id) || null;
}
export function findNote(model, id) {
  return model.notes.find((n) => n.id === id) || null;
}
export function findGeneralization(model, id) {
  return (model.generalizations || []).find((g) => g.id === id) || null;
}
/** Generalizzazione in cui l'entità è figlia (al massimo una) */
export function parentGeneralization(model, entityId) {
  return (model.generalizations || []).find((g) => g.children.includes(entityId)) || null;
}
/** Generalizzazioni in cui l'entità è il genitore */
export function childGeneralizations(model, entityId) {
  return (model.generalizations || []).filter((g) => g.parent === entityId);
}
/** Vero se "ancestor" è l'entità stessa o un suo antenato nella gerarchia */
export function isAncestor(model, ancestorId, entityId) {
  let cur = entityId;
  for (let i = 0; i < 100 && cur; i++) {
    if (cur === ancestorId) return true;
    const g = parentGeneralization(model, cur);
    cur = g ? g.parent : null;
  }
  return false;
}

/** Trova un attributo ovunque: restituisce { attr, owner, ownerKind } */
export function findAttribute(model, attrId) {
  for (const e of model.entities) {
    const a = e.attributes.find((x) => x.id === attrId);
    if (a) return { attr: a, owner: e, ownerKind: 'entity' };
  }
  for (const r of model.relationships) {
    const a = r.attributes.find((x) => x.id === attrId);
    if (a) return { attr: a, owner: r, ownerKind: 'relationship' };
  }
  return null;
}

export function relationshipsOf(model, entityId) {
  return model.relationships.filter((r) => r.ends.some((en) => en.entity === entityId));
}

/** Tipo dell'associazione rispetto ai lati: '1:1', '1:N', 'N:1', 'N:N' */
export function relKind(rel) {
  // "a 1:N b" = ogni b è associato a un solo a, ogni a a molti b
  const [a, b] = rel.ends;
  const left = b.max === '1' ? '1' : 'N';
  const right = a.max === '1' ? '1' : 'N';
  return left + ':' + right;
}

/** Imposta le cardinalità massime a partire dal tipo '1:1', '1:N', 'N:1', 'N:N' */
export function setRelKind(rel, kind) {
  const [left, right] = kind.split(':');
  rel.ends[1].max = left === '1' ? '1' : 'N';
  rel.ends[0].max = right === '1' ? '1' : 'N';
  if (rel.ends[0].max !== '1') rel.ends[0].identifying = false;
  if (rel.ends[1].max !== '1') rel.ends[1].identifying = false;
}

/** Nome libero del tipo "Entità3" */
export function nextName(list, base) {
  const used = new Set(list.map((x) => String(x.name || '').toLowerCase()));
  for (let i = 1; i < 10000; i++) {
    const n = base + i;
    if (!used.has(n.toLowerCase())) return n;
  }
  return base;
}

/** Elimina un'entità e tutto ciò che vi fa riferimento */
export function removeEntity(model, id) {
  const relIds = new Set(model.relationships.filter((r) => r.ends.some((en) => en.entity === id)).map((r) => r.id));
  const attrIds = new Set();
  const e = findEntity(model, id);
  if (e) e.attributes.forEach((a) => attrIds.add(a.id));
  model.relationships.filter((r) => relIds.has(r.id)).forEach((r) => r.attributes.forEach((a) => attrIds.add(a.id)));
  model.entities = model.entities.filter((x) => x.id !== id);
  model.relationships = model.relationships.filter((r) => !relIds.has(r.id));
  // Gerarchie: se sparisce il genitore sparisce la generalizzazione, se sparisce una figlia si toglie dall'elenco
  const genIds = new Set();
  model.generalizations = (model.generalizations || []).filter((g) => {
    if (g.parent === id) { genIds.add(g.id); return false; }
    g.children = g.children.filter((c) => c !== id);
    return true;
  });
  for (const n of model.notes) {
    if (n.target && (n.target.id === id || relIds.has(n.target.id) || attrIds.has(n.target.id) || genIds.has(n.target.id))) n.target = null;
  }
}

export function removeGeneralization(model, id) {
  model.generalizations = (model.generalizations || []).filter((g) => g.id !== id);
  for (const n of model.notes) {
    if (n.target && n.target.id === id) n.target = null;
  }
}

export function removeRelationship(model, id) {
  const r = findRelationship(model, id);
  const attrIds = new Set(r ? r.attributes.map((a) => a.id) : []);
  model.relationships = model.relationships.filter((x) => x.id !== id);
  for (const n of model.notes) {
    if (n.target && (n.target.id === id || attrIds.has(n.target.id))) n.target = null;
  }
}

export function removeAttribute(model, attrId) {
  const found = findAttribute(model, attrId);
  if (!found) return;
  found.owner.attributes = found.owner.attributes.filter((a) => a.id !== attrId);
  for (const n of model.notes) {
    if (n.target && n.target.id === attrId) n.target = null;
  }
}

export function removeNote(model, id) {
  model.notes = model.notes.filter((n) => n.id !== id);
}

/** Nome della chiave creata in automatico: pattern "{entity}ID", "Codice{entity}", ... */
export function defaultKeyName(pattern, entityName) {
  return String(pattern || '{entity}ID').replace('{entity}', camel(entityName || ''));
}

/**
 * Rinomina un'entità aggiornando anche la chiave creata in automatico
 * ("Entity1ID" → "MuseumID", "CodiceEntità1" → "CodiceMuseo").
 */
export function renameEntity(entity, newName, pattern = '{entity}ID') {
  const oldKey = defaultKeyName(pattern, entity.name);
  for (const a of entity.attributes) {
    if (a.pk && a.name === oldKey && camel(newName)) {
      a.name = defaultKeyName(pattern, newName);
    }
  }
  entity.name = newName;
}

// Conversione dal modello E/R al modello logico relazionale.
//
// Regole applicate (quelle dei libri di testo):
//  1. ogni entità diventa una tabella con i suoi attributi; gli
//     identificatori diventano la chiave primaria;
//  2. associazione 1:N → chiave esterna nella tabella dal lato "molti"
//     (l'entità che è associata a una sola istanza dell'altra);
//  3. associazione 1:1 → chiave esterna con vincolo UNIQUE, dal lato con
//     partecipazione obbligatoria (o quello scelto dall'utente);
//  4. associazione N:N → nuova tabella con le chiavi delle due entità;
//  5. attributi delle associazioni → nella tabella che riceve la chiave
//     esterna, oppure nella tabella dell'associazione N:N;
//  6. attributi multivalore → tabella separata;
//  7. identificatore esterno (entità debole) → la chiave esterna entra
//     nella chiave primaria;
//  8. generalizzazioni (gerarchie) → ristrutturate prima, con il metodo
//     scelto per ognuna (vedi hierarchy.js).

import { nameKey, camel, firstFree } from './names.js';
import { guessType, isIntegerType } from './types.js';
import { t } from './i18n.js';
import { restructure } from './hierarchy.js';

// Nomi di chiave troppo generici per essere riusati così come sono
// in un'altra tabella ("Codice" → "CodiceChirurgo").
const GENERIC = new Set([
  'id', 'codice', 'cod', 'code', 'numero', 'num', 'nr', 'n', 'nome', 'name', 'key', 'chiave',
  'number', 'no', 'identificativo', 'identificatore', 'progressivo', 'sigla',
  'codigo', 'nombre', 'clave', 'nom', 'cle', 'identifiant', 'nummer', 'schluessel', 'schlussel', 'kennung', 'chave', 'identificador',
]);

/**
 * Opzioni che dipendono dalla lingua:
 *  fkOrder: 'key_first' → CodiceChirurgo (italiano, spagnolo...), 'entity_first' → SurgeonID (inglese, tedesco)
 *  surrogate: nome della chiave aggiunta alle entità senza identificatore
 */
export function defaultOptions() {
  const order = t('model.fk_order');
  const surrogate = t('model.surrogate_key');
  return {
    fkOrder: order === 'entity_first' ? 'entity_first' : 'key_first',
    surrogate: surrogate.includes('{entity}') ? surrogate : 'Id{entity}',
  };
}

export function convert(source, options) {
  let model = source;
  const opt = { ...defaultOptions(), ...(options || {}) };
  const entityFirst = opt.fkOrder === 'entity_first';
  const compose = (modifier, base) => (entityFirst ? modifier + base : base + modifier);
  const warnings = [];
  const constraints = [];
  const tables = [];
  const byKey = new Map();
  const takenTables = new Set();
  const consumed = new Set();

  const warn = (level, code, params = {}, target = null) => warnings.push({ level, code, params, target });
  let entityById = new Map(model.entities.map((e) => [e.id, e]));
  // Le copie create dalla ristrutturazione delle gerarchie rimandano all'elemento originale
  const relTarget = (r) => (r.isa ? { kind: 'generalization', id: r.origin } : { kind: 'relationship', id: r.origin || r.id });
  const label = (e) => (e && e.name.trim()) || '?';

  // ------------------------------------------------------------------
  // Controlli sui nomi
  // ------------------------------------------------------------------
  const entityNames = new Set();
  // una figlia di una gerarchia può non avere attributi propri: eredita quelli del padre
  const children = new Set((model.generalizations || []).flatMap((g) => g.children));
  for (const e of model.entities) {
    const target = { kind: 'entity', id: e.id };
    if (!e.name.trim()) warn('error', 'entity_no_name', {}, target);
    else {
      const k = nameKey(e.name);
      if (entityNames.has(k)) warn('error', 'entity_duplicate', { name: e.name }, target);
      entityNames.add(k);
    }
    checkAttributes(e.attributes, label(e), target);
    if (!e.attributes.length && !children.has(e.id)) warn('info', 'entity_no_attributes', { entity: label(e) }, target);
  }
  // Associazioni senza nome: nella notazione a zampa di gallina il nome è facoltativo;
  // se sono molte (diagramma importato da SQL) basta un avviso solo
  const unnamed = [];
  for (const r of model.relationships) {
    const target = { kind: 'relationship', id: r.id };
    if (!r.name.trim()) unnamed.push(r);
    checkAttributes(r.attributes, r.name || '?', target);
  }
  const unnamedLevel = model.notation === 'crow' ? 'info' : 'warning';
  const pair = (r) => ({ a: label(entityById.get(r.ends[0].entity)), b: label(entityById.get(r.ends[1].entity)) });
  if (unnamed.length > 3) {
    warn(unnamedLevel, 'rel_no_name_many', { count: unnamed.length, ...pair(unnamed[0]) }, { kind: 'relationship', id: unnamed[0].id });
  } else {
    unnamed.forEach((r) => warn(unnamedLevel, 'rel_no_name', pair(r), { kind: 'relationship', id: r.id }));
  }

  function checkAttributes(list, owner, target) {
    const seen = new Set();
    for (const at of list) {
      if (!at.name.trim()) {
        warn('error', 'attr_no_name', { owner }, target);
        continue;
      }
      const k = nameKey(at.name);
      if (seen.has(k)) warn('error', 'attr_duplicate', { name: at.name, owner }, target);
      seen.add(k);
      if (at.auto && !isIntegerType(at.type || guessType(at.name, at.pk))) {
        warn('warning', 'auto_not_int', { name: at.name, owner }, target);
      }
    }
  }

  // ------------------------------------------------------------------
  // 0. Gerarchie: si eliminano prima della traduzione
  // ------------------------------------------------------------------
  const prep = restructure(model, { compose });
  warnings.push(...prep.warnings);
  constraints.push(...prep.constraints);
  model = prep.model;
  entityById = new Map(model.entities.map((e) => [e.id, e]));

  // ------------------------------------------------------------------
  // 1. Tabelle delle entità con gli attributi semplici
  // ------------------------------------------------------------------
  model.entities.forEach((e, i) => {
    const name = firstFree([e.name.trim() || 'Entita' + (i + 1)], takenTables);
    takenTables.add(nameKey(name));
    const t = {
      key: 'e:' + e.id,
      name,
      kind: 'entity',
      source: { kind: 'entity', id: e.id },
      sourceName: e.name,
      withNames: prep.withNames.get(e.id) || null,
      columns: [],
      pk: [],
      fks: [],
      uniques: [],
    };
    const taken = new Set();
    for (const at of e.attributes) {
      if (!at.name.trim() || at.multi) continue;
      const colName = firstFree([at.name.trim()], taken);
      taken.add(nameKey(colName));
      t.columns.push({
        name: colName,
        type: (at.type || '').trim() || guessType(at.name, at.pk),
        pk: !!at.pk,
        nullable: !(at.pk || at.required),
        unique: !!at.unique && !at.pk,
        auto: !!at.auto && !!at.pk,
        origin: 'attribute',
        sourceId: at.id,
        fk: null,
        check: Array.isArray(at.check) ? at.check : null,
      });
    }
    tables.push(t);
    byKey.set(t.key, t);
  });

  const entityTable = (id) => byKey.get('e:' + id);

  // ------------------------------------------------------------------
  // 2. Identificatori esterni (entità deboli)
  // ------------------------------------------------------------------
  const identifying = new Map(); // entità debole → [{ rel, i }]
  for (const r of model.relationships) {
    const target = relTarget(r);
    let used = false;
    r.ends.forEach((en, i) => {
      if (!en.identifying || used) return;
      const other = r.ends[1 - i];
      const weak = entityById.get(en.entity);
      if (en.max !== '1' || en.min !== 1) {
        warn('warning', 'identifying_card', { rel: r.name || '?', entity: label(weak) }, target);
        return;
      }
      if (other.entity === en.entity) {
        warn('warning', 'identifying_recursive', { rel: r.name || '?' }, target);
        return;
      }
      if (!identifying.has(en.entity)) identifying.set(en.entity, []);
      identifying.get(en.entity).push({ rel: r, i });
      consumed.add(r.id);
      used = true;
    });
  }

  const pkCache = new Map();
  const visiting = new Set();

  function pkColumns(entityId) {
    if (pkCache.has(entityId)) return pkCache.get(entityId);
    const t = entityTable(entityId);
    const e = entityById.get(entityId);
    if (!t || !e) return [];
    if (visiting.has(entityId)) {
      warn('error', 'identifying_cycle', { entity: label(e) }, { kind: 'entity', id: entityId });
      return [];
    }
    visiting.add(entityId);

    let insertAt = t.columns.filter((c) => c.pk).length;
    for (const { rel, i } of identifying.get(entityId) || []) {
      const ownerEnd = rel.ends[1 - i];
      const ownerTable = entityTable(ownerEnd.entity);
      const ownerPk = pkColumns(ownerEnd.entity);
      if (!ownerPk.length || !ownerTable) continue;
      const cols = addFkColumns(t, ownerTable, ownerPk, {
        role: ownerEnd.role, relName: rel.name, recursive: false, pk: true, nullable: false, relId: rel.id, insertAt, names: ownerEnd.fk,
      });
      insertAt += cols.length;
      t.fks.push(makeFk(t, cols, ownerTable, ownerPk, rel, rel.isa ? 'isa' : 'identify'));
    }

    if (!t.columns.some((c) => c.pk)) {
      const idName = firstFree([opt.surrogate.replace('{entity}', camel(e.name || 'Entity')), 'Id'], new Set(t.columns.map((c) => nameKey(c.name))));
      t.columns.unshift({
        name: idName, type: 'INT', pk: true, nullable: false, unique: false, auto: true,
        origin: 'surrogate', sourceId: null, fk: null,
      });
      warn('warning', 'entity_no_pk', { entity: label(e), column: idName }, { kind: 'entity', id: e.id });
    }
    t.pk = t.columns.filter((c) => c.pk).map((c) => c.name);
    const autos = t.columns.filter((c) => c.auto);
    if (autos.length && t.pk.length > 1) {
      warn('warning', 'auto_composite', { entity: label(e) }, { kind: 'entity', id: e.id });
      autos.forEach((c) => { c.auto = false; });
    }
    const pk = t.columns.filter((c) => c.pk).map((c) => ({ name: c.name, type: c.type, auto: c.auto }));
    visiting.delete(entityId);
    pkCache.set(entityId, pk);
    return pk;
  }

  model.entities.forEach((e) => pkColumns(e.id));

  // ------------------------------------------------------------------
  // Chiavi esterne
  // ------------------------------------------------------------------
  function addFkColumns(table, refTable, refPk, opts) {
    const taken = new Set(table.columns.map((c) => nameKey(c.name)));
    const refName = refTable.sourceName || refTable.name;
    const out = [];
    // nomi originali delle colonne (diagramma importato da SQL)
    const hint = (rcName) => {
      const names = opts.names;
      if (!names) return '';
      if (names[rcName]) return names[rcName];
      const k = Object.keys(names).find((x) => nameKey(x) === nameKey(rcName));
      return k ? names[k] : '';
    };
    for (const rc of refPk) {
      const base = rc.name;
      const cands = [];
      const named = hint(base);
      if (named) cands.push(named);
      if (opts.role) cands.push(compose(camel(opts.role), base));
      else if (opts.recursive) cands.push(compose(camel(opts.relName || 'Ref'), base));
      const withEntity = nameKey(base).includes(nameKey(refName)) ? base : compose(camel(refName), base);
      if (!GENERIC.has(nameKey(base))) cands.push(base);
      cands.push(withEntity);
      if (opts.relName) cands.push(compose(camel(opts.relName), withEntity));
      const name = firstFree(cands, taken);

      // Lo studente ha già inserito a mano la chiave esterna come attributo?
      const preferred = cands[0];
      const dup = table.columns.find((c) => c.origin === 'attribute' && !c.pk && nameKey(c.name) === nameKey(preferred));
      if (dup && table.kind === 'entity') {
        warn('warning', 'attr_looks_fk', { attr: dup.name, entity: table.name, ref: refName }, table.source);
      }

      taken.add(nameKey(name));
      const col = {
        name,
        // la chiave esterna non è un contatore: SERIAL → INT, BIGSERIAL → BIGINT
        type: /^SERIAL$/i.test(rc.type) ? 'INT' : /^BIGSERIAL$/i.test(rc.type) ? 'BIGINT'
          : rc.auto && !isIntegerType(rc.type) ? 'INT' : rc.type,
        pk: !!opts.pk,
        nullable: !!opts.nullable,
        unique: false,
        auto: false,
        origin: 'fk',
        sourceId: opts.relId || null,
        fk: { table: refTable.key, column: rc.name },
      };
      if (typeof opts.insertAt === 'number') table.columns.splice(opts.insertAt + out.length, 0, col);
      else table.columns.push(col);
      out.push(col);
    }
    return out;
  }

  function makeFk(table, cols, refTable, refPk, rel, kind) {
    return {
      columns: cols.map((c) => c.name),
      refTable: refTable.key,
      refColumns: refPk.map((c) => c.name),
      relId: rel ? rel.id : null,
      relName: rel ? rel.name : '',
      kind,
    };
  }

  function addRelAttributes(table, rel, { pkAllowed, mandatory }) {
    const taken = new Set(table.columns.map((c) => nameKey(c.name)));
    for (const at of rel.attributes) {
      if (!at.name.trim()) continue;
      if (at.multi) warn('info', 'rel_attr_multi', { name: at.name, rel: rel.name || '?' }, relTarget(rel));
      if (at.pk && !pkAllowed) warn('info', 'rel_attr_pk_ignored', { name: at.name, rel: rel.name || '?' }, relTarget(rel));
      const name = firstFree([at.name.trim(), at.name.trim() + camel(rel.name)], taken);
      taken.add(nameKey(name));
      const isPk = !!at.pk && pkAllowed;
      table.columns.push({
        name,
        type: (at.type || '').trim() || guessType(at.name, false),
        pk: isPk,
        nullable: isPk ? false : !(mandatory && at.required),
        unique: !!at.unique && !isPk,
        auto: false,
        origin: 'rel-attr',
        sourceId: at.id,
        fk: null,
      });
    }
  }

  // ------------------------------------------------------------------
  // 3. Associazioni
  // ------------------------------------------------------------------
  const fkPairs = new Map(); // holder|ref → numero di chiavi esterne, per suggerire i ruoli

  for (const r of model.relationships) {
    const [a, b] = r.ends;
    const ta = entityTable(a.entity);
    const tb = entityTable(b.entity);
    if (!ta || !tb) continue;
    const target = relTarget(r);
    const recursive = a.entity === b.entity;
    if (recursive && !a.role && !b.role) warn('info', 'recursive_no_roles', { rel: r.name || '?' }, target);

    if (consumed.has(r.id)) {
      // associazione identificante: la chiave esterna è già nella chiave primaria
      const weakIdx = a.identifying ? 0 : 1;
      addRelAttributes(entityTable(r.ends[weakIdx].entity), r, { pkAllowed: false, mandatory: true });
      continue;
    }

    if (a.max === 'N' && b.max === 'N') {
      // N:N → nuova tabella
      const base = r.name.trim() ? camel(r.name) : camel(label(entityById.get(a.entity))) + camel(label(entityById.get(b.entity)));
      const tname = firstFree([(r.table || '').trim() || r.name.trim() || base, base + 'Rel'], takenTables);
      takenTables.add(nameKey(tname));
      const t = {
        key: 'r:' + r.id,
        name: tname,
        kind: 'relationship',
        source: { kind: 'relationship', id: r.origin || r.id },
        sourceName: r.name,
        columns: [],
        pk: [],
        fks: [],
        uniques: [],
        relKind: 'N:N',
      };
      r.ends.forEach((en) => {
        const refT = entityTable(en.entity);
        const refPk = pkCache.get(en.entity) || [];
        const cols = addFkColumns(t, refT, refPk, {
          role: en.role, relName: r.name, recursive, pk: true, nullable: false, relId: r.id, names: en.fk,
        });
        t.fks.push(makeFk(t, cols, refT, refPk, r, 'rel'));
      });
      addRelAttributes(t, r, { pkAllowed: true, mandatory: true });
      t.pk = t.columns.filter((c) => c.pk).map((c) => c.name);
      tables.push(t);
      byKey.set(t.key, t);

      r.ends.forEach((en) => {
        if (en.min === 1) {
          constraints.push({
            code: 'nn_mandatory',
            params: { entity: label(entityById.get(en.entity)), rel: r.name || '?', table: tname },
            target,
          });
        }
      });
      continue;
    }

    // 1:N oppure 1:1 → chiave esterna in una delle due tabelle
    const oneToOne = a.max === '1' && b.max === '1';
    let holderIdx;
    if (a.max === '1' && b.max === 'N') holderIdx = 0;
    else if (a.max === 'N' && b.max === '1') holderIdx = 1;
    else if (r.fkSide === 0 || r.fkSide === 1) holderIdx = r.fkSide;
    else if (a.min === 1 && b.min === 0) holderIdx = 0;
    else if (b.min === 1 && a.min === 0) holderIdx = 1;
    else holderIdx = 1;

    const holderEnd = r.ends[holderIdx];
    const refEnd = r.ends[1 - holderIdx];
    const holder = entityTable(holderEnd.entity);
    const ref = entityTable(refEnd.entity);
    const refPk = pkCache.get(refEnd.entity) || [];
    const mandatory = holderEnd.min === 1;

    const pairKey = holder.key + '|' + ref.key;
    fkPairs.set(pairKey, (fkPairs.get(pairKey) || 0) + 1);
    if (fkPairs.get(pairKey) === 2 && !recursive && !refEnd.role) {
      warn('info', 'suggest_roles', { table: holder.name, ref: ref.name }, target);
    }

    const cols = addFkColumns(holder, ref, refPk, {
      role: refEnd.role, relName: r.name, recursive, pk: false, nullable: !mandatory, relId: r.id, names: refEnd.fk,
    });
    holder.fks.push(makeFk(holder, cols, ref, refPk, r, 'rel'));
    if (oneToOne) holder.uniques.push(cols.map((c) => c.name));
    addRelAttributes(holder, r, { pkAllowed: false, mandatory });

    if (refEnd.min === 1) {
      constraints.push({
        code: oneToOne ? 'one_mandatory_11' : 'one_mandatory',
        params: {
          entity: label(entityById.get(refEnd.entity)),
          other: label(entityById.get(holderEnd.entity)),
          rel: r.name || '?',
        },
        target,
      });
    }
  }

  // ------------------------------------------------------------------
  // 4. Attributi multivalore
  // ------------------------------------------------------------------
  for (const e of model.entities) {
    for (const at of e.attributes) {
      if (!at.multi || !at.name.trim()) continue;
      const owner = entityTable(e.id);
      const ownerPk = pkCache.get(e.id) || [];
      // un attributo ereditato in più figlie dà una tabella per figlia: il nome dice di quale
      const own = compose(camel(e.name), camel(at.name));
      const tname = firstFree(at.inherited ? [own, camel(at.name)] : [camel(at.name), own, camel(e.name) + '_' + camel(at.name)], takenTables);
      takenTables.add(nameKey(tname));
      const t = {
        key: 'm:' + at.id,
        name: tname,
        kind: 'multivalued',
        source: { kind: 'entity', id: e.id },
        sourceName: at.name,
        columns: [],
        pk: [],
        fks: [],
        uniques: [],
      };
      const cols = addFkColumns(t, owner, ownerPk, { pk: true, nullable: false, relName: '', recursive: false });
      t.fks.push(makeFk(t, cols, owner, ownerPk, null, 'multi'));
      const taken = new Set(t.columns.map((c) => nameKey(c.name)));
      t.columns.push({
        name: firstFree([at.name.trim(), at.name.trim() + 'Value'], taken),
        type: (at.type || '').trim() || guessType(at.name, false),
        pk: true, nullable: false, unique: false, auto: false, origin: 'multi', sourceId: at.id, fk: null,
      });
      t.pk = t.columns.filter((c) => c.pk).map((c) => c.name);
      tables.push(t);
      byKey.set(t.key, t);
    }
  }

  // Ordine di presentazione: entità, poi associazioni N:N, poi multivalore
  const order = { entity: 0, relationship: 1, multivalued: 2 };
  tables.sort((x, y) => order[x.kind] - order[y.kind]);

  // Le copie di una stessa associazione (gerarchie) danno lo stesso messaggio più volte
  const seenW = new Set();
  const uniqueWarnings = warnings.filter((w) => {
    const k = w.code + '|' + JSON.stringify(w.params) + '|' + (w.target ? w.target.id : '');
    if (seenW.has(k)) return false;
    seenW.add(k);
    return true;
  });
  return { tables, byKey, warnings: uniqueWarnings, constraints, merged: prep.merged };
}

/** Riepilogo numerico, utile per l'interfaccia */
export function stats(result) {
  return {
    tables: result.tables.length,
    fks: result.tables.reduce((n, t) => n + t.fks.length, 0),
    errors: result.warnings.filter((w) => w.level === 'error').length,
    warnings: result.warnings.filter((w) => w.level === 'warning').length,
  };
}

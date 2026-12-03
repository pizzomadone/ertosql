// Ristrutturazione delle generalizzazioni (gerarchie), come nei libri di
// testo: prima di tradurre il modello in tabelle ogni gerarchia viene
// eliminata con uno di tre metodi.
//
//  'tables' (sostituzione con associazioni): il genitore e ogni figlia restano
//           entità; ogni figlia è identificata dal genitore, quindi la sua
//           chiave primaria è anche chiave esterna verso il genitore.
//  'single' (accorpamento delle figlie nel genitore): una sola tabella con gli
//           attributi di tutti, facoltativi, più un attributo che dice di che
//           tipo è ogni riga (o un flag per figlia se la gerarchia è sovrapposta).
//  'merge'  (accorpamento del genitore nelle figlie): solo le tabelle delle
//           figlie, ognuna con gli attributi del genitore. Possibile solo se
//           la gerarchia è totale.
//
// Il risultato è un modello E/R senza gerarchie che convert() traduce come
// sempre, più i vincoli che le tabelle da sole non riescono a esprimere.

import { t } from './i18n.js';
import { nameKey, camel } from './names.js';

const clone = (o) => JSON.parse(JSON.stringify(o));

/**
 * @param {object} model modello normalizzato
 * @param {{compose: function(string,string):string}} opt
 * @returns {{model, warnings, constraints, merged: Map, withNames: Map}}
 *   merged: entità che non hanno più una tabella propria → { into: [id], strategy }
 *   withNames: tabella di un'entità → nomi delle entità confluite in essa
 */
export function restructure(model, opt) {
  const warnings = [];
  const constraints = [];
  const merged = new Map();
  const withNames = new Map();
  const all = model.generalizations || [];
  const out = { model, warnings, constraints, merged, withNames };
  if (!all.length) return out;

  const m = clone(model);
  const byId = new Map(m.entities.map((e) => [e.id, e]));
  const label = (id) => { const e = byId.get(id); return (e && e.name.trim()) || '?'; };
  const warn = (level, code, params, g) => warnings.push({ level, code, params, target: { kind: 'generalization', id: g.id } });
  const list = (ids) => ids.map(label).join(', ');
  const compose = opt.compose;

  const gens = [];
  for (const g of m.generalizations) {
    if (!g.children.length) {
      warn('warning', 'gen_no_children', { parent: label(g.parent) }, g);
      continue;
    }
    gens.push(g);
  }

  // Quanto è in profondità un'entità nella gerarchia
  const parentOf = new Map();
  for (const g of gens) g.children.forEach((c) => parentOf.set(c, g.parent));
  const depth = (id) => {
    let d = 0;
    for (let cur = parentOf.get(id); cur && d < 100; cur = parentOf.get(cur)) d++;
    return d;
  };

  // Metodo effettivo: 'merge' non sempre è possibile
  for (const g of gens) {
    g.method = g.strategy;
    if (g.method !== 'merge') continue;
    const parentLabel = label(g.parent);
    if (!g.total) {
      warn('warning', 'gen_merge_partial', { parent: parentLabel }, g);
      g.method = 'tables';
    } else if (parentOf.has(g.parent)) {
      warn('warning', 'gen_merge_nested', { parent: parentLabel }, g);
      g.method = 'tables';
    } else {
      // Un'associazione ricorsiva del genitore o un'entità identificata dal
      // genitore dovrebbero riferirsi a più tabelle insieme: non si può
      const blocking = m.relationships.find((r) => {
        const ix = r.ends.findIndex((en) => en.entity === g.parent);
        if (ix < 0) return false;
        const other = r.ends[1 - ix];
        return other.entity === g.parent || other.identifying;
      });
      if (blocking) {
        warn('warning', 'gen_merge_rel', { parent: parentLabel, rel: blocking.name || '?' }, g);
        g.method = 'tables';
      }
    }
  }

  // Le figlie ereditano la chiave del genitore: i loro identificatori diventano UNIQUE
  const demoteKeys = (childId, g) => {
    const e = byId.get(childId);
    if (!e) return;
    const keys = e.attributes.filter((a) => a.pk);
    if (!keys.length) return;
    warn('info', 'gen_child_pk', { child: label(childId), parent: label(g.parent) }, g);
    keys.forEach((a) => { a.pk = false; a.auto = false; a.unique = true; });
  };

  const freeName = (taken, cands) => {
    for (const c of cands) if (c && !taken.has(nameKey(c))) return c;
    const base = cands[0];
    for (let i = 2; i < 1000; i++) if (!taken.has(nameKey(base + i))) return base + i;
    return base;
  };

  // Dalle gerarchie più in basso verso l'alto
  gens.sort((a, b) => depth(b.parent) - depth(a.parent));

  for (const g of gens) {
    const parent = byId.get(g.parent);
    if (!parent) continue;
    const kids = g.children.filter((c) => byId.has(c));
    const childNames = list(kids);

    // ---------------------------------------------------------------
    if (g.method === 'tables') {
      for (const c of kids) {
        demoteKeys(c, g);
        m.relationships.push({
          id: 'isa~' + g.id + '~' + c,
          origin: g.id,
          isa: true,
          name: '',
          inverse: '',
          ends: [
            { entity: c, min: 1, max: '1', role: '', identifying: true },
            { entity: g.parent, min: 0, max: '1', role: '', identifying: false, fk: (g.fk && g.fk[c]) || null },
          ],
          direction: 0,
          attributes: [],
          x: null,
          y: null,
          attrBox: null,
          fkSide: 'auto',
        });
      }
      const target = { kind: 'generalization', id: g.id };
      if (g.total) constraints.push({ code: 'gen_total', params: { parent: label(g.parent), children: childNames }, target });
      if (g.exclusive && kids.length > 1) constraints.push({ code: 'gen_exclusive', params: { parent: label(g.parent), children: childNames }, target });
      continue;
    }

    // ---------------------------------------------------------------
    if (g.method === 'single') {
      const target = { kind: 'generalization', id: g.id };
      const pName = label(g.parent);
      const taken = new Set(parent.attributes.map((a) => nameKey(a.name)));
      // Attributo (o attributi) che dicono di che tipo è ogni riga
      const cond = new Map();
      if (g.exclusive) {
        const disc = freeName(taken, [g.discriminator.trim() || t('model.gen_discriminator'), 'Type', 'Kind']);
        taken.add(nameKey(disc));
        parent.attributes.push({
          id: 'disc~' + g.id, name: disc, type: 'VARCHAR(30)', typeAuto: false, pk: false,
          required: !!g.total, unique: false, multi: false, auto: false, dx: null, dy: null,
          check: kids.map(label),
        });
        kids.forEach((c) => cond.set(c, `${disc} = '${label(c)}'`));
      } else {
        const flags = [];
        for (const c of kids) {
          const flag = freeName(taken, [t('model.gen_flag').replace('{entity}', camel(label(c))), 'Is' + camel(label(c))]);
          taken.add(nameKey(flag));
          flags.push(flag);
          parent.attributes.push({
            id: 'flag~' + g.id + '~' + c, name: flag, type: 'BOOLEAN', typeAuto: false, pk: false,
            required: true, unique: false, multi: false, auto: false, dx: null, dy: null,
          });
          cond.set(c, `${flag} = TRUE`);
        }
        if (g.total) constraints.push({ code: 'gen_flags_total', params: { table: pName, columns: flags.join(', ') }, target });
      }

      for (const c of kids) {
        const child = byId.get(c);
        const cName = label(c);
        for (const a of child.attributes) {
          const name = freeName(taken, [a.name, compose(camel(cName), a.name.trim())]);
          taken.add(nameKey(name));
          if (a.required && !a.pk) {
            constraints.push({ code: 'gen_required', params: { table: pName, column: name, cond: cond.get(c) }, target });
          }
          parent.attributes.push({ ...a, name, pk: false, auto: false, required: false, unique: !!(a.unique || a.pk) });
        }
        for (const r of m.relationships) {
          r.ends.forEach((en) => {
            if (en.entity !== c) return;
            en.entity = g.parent;
            en.identifying = false;
            if (r.isa) {
              // una figlia di una figlia ora punta al genitore: solo alle righe del tipo giusto
              const sub = r.ends.find((x) => x !== en);
              constraints.push({ code: 'gen_isa_only', params: { child: label(sub.entity), table: pName, cond: cond.get(c) }, target: { kind: 'generalization', id: r.origin } });
              return;
            }
            constraints.push({ code: 'gen_rel_only', params: { rel: r.name || '?', table: pName, cond: cond.get(c) }, target: { kind: 'relationship', id: r.origin || r.id } });
            if (en.min === 1) {
              en.min = 0;
              constraints.push({ code: 'gen_rel_required', params: { rel: r.name || '?', table: pName, cond: cond.get(c) }, target: { kind: 'relationship', id: r.origin || r.id } });
            }
          });
        }
        m.entities = m.entities.filter((e) => e.id !== c);
        byId.delete(c);
        merged.set(c, { into: [g.parent], strategy: 'single' });
        for (const v of merged.values()) v.into = v.into.map((x) => (x === c ? g.parent : x));
        const already = withNames.get(c) || [];
        withNames.delete(c);
        withNames.set(g.parent, [...(withNames.get(g.parent) || []), cName, ...already]);
      }
      continue;
    }

    // ---------------------------------------------------------------
    // 'merge': il genitore sparisce, le figlie ricevono i suoi attributi e le sue associazioni
    const target = { kind: 'generalization', id: g.id };
    const pName = label(g.parent);
    const parentRels = m.relationships.filter((r) => r.ends.some((en) => en.entity === g.parent));
    for (const c of kids) {
      demoteKeys(c, g);
      const child = byId.get(c);
      const cName = label(c);
      const taken = new Set(child.attributes.map((a) => nameKey(a.name)));
      const inherited = parent.attributes.map((a) => {
        const name = freeName(taken, [a.name, compose(camel(pName), a.name.trim())]);
        taken.add(nameKey(name));
        return { ...clone(a), id: a.id + '~' + c, name, inherited: true };
      });
      child.attributes = [...inherited, ...child.attributes];
      withNames.set(c, [...(withNames.get(c) || []), pName]);

      for (const r of parentRels) {
        const copy = clone(r);
        copy.id = r.id + '~' + c;
        copy.origin = r.origin || r.id;
        const nn = r.ends[0].max === 'N' && r.ends[1].max === 'N';
        if (nn) copy.name = compose(camel(cName), r.name.trim() || 'Rel');
        copy.attributes = copy.attributes.map((a) => ({ ...a, id: a.id + '~' + c }));
        copy.ends.forEach((en) => {
          if (en.entity === g.parent) {
            en.entity = c;
            if (!en.role && kids.length > 1) en.role = camel(cName);
          } else if (en.min === 1 && kids.length > 1) {
            en.min = 0;
          }
        });
        copy.x = null;
        copy.y = null;
        m.relationships.push(copy);
      }
    }
    for (const r of parentRels) {
      const other = r.ends.find((en) => en.entity !== g.parent);
      if (!other || kids.length < 2) continue;
      const params = { rel: r.name || '?', entity: label(other.entity), tables: childNames };
      if (other.min === 1) constraints.push({ code: 'gen_split_required', params, target: { kind: 'relationship', id: r.id } });
      if (other.max === '1') constraints.push({ code: 'gen_split_one', params, target: { kind: 'relationship', id: r.id } });
    }
    const removed = new Set(parentRels.map((r) => r.id));
    m.relationships = m.relationships.filter((r) => !removed.has(r.id));
    m.entities = m.entities.filter((e) => e.id !== g.parent);
    byId.delete(g.parent);
    merged.set(g.parent, { into: kids, strategy: 'merge' });
    if (g.exclusive && kids.length > 1) constraints.push({ code: 'gen_merge_exclusive', params: { parent: pName, children: childNames }, target });
  }

  m.generalizations = [];
  out.model = m;
  return out;
}

// Disposizione automatica delle entità (diagrammi importati da SQL).
// Le entità vanno in una griglia: si parte da una visita in ampiezza dei
// collegamenti e poi si scambiano le celle finché la lunghezza totale dei
// collegamenti non smette di diminuire. Le figlie di una gerarchia stanno
// sotto il genitore.

import { computeLayout } from './geometry.js';

const GAPS = {
  crow: { x: 110, y: 90 },
  box: { x: 170, y: 120 },
  chen: { x: 150, y: 120 },
};

/** Ingombro di ogni entità (con gli ovali degli attributi nella notazione di Chen) */
function footprints(model) {
  const out = new Map();
  for (const e of model.entities) {
    const solo = { ...model, entities: [{ ...e, x: 0, y: 0 }], relationships: [], generalizations: [], notes: [] };
    const L = computeLayout(solo);
    const b = L.bounds && !L.bounds.empty ? L.bounds : { x: -100, y: -40, w: 200, h: 80 };
    out.set(e.id, { w: b.w, h: b.h, ox: -b.x, oy: -b.y });
  }
  return out;
}

/**
 * Ingombro di un'associazione molti a molti: la tabella ponte (zampa di gallina)
 * oppure il rombo con i suoi attributi. ox/oy = posizione del punto di riferimento
 * dell'associazione (r.x, r.y) rispetto all'angolo in alto a sinistra.
 */
function relFootprint(model, r) {
  const a = model.entities.find((e) => e.id === r.ends[0].entity);
  const b = model.entities.find((e) => e.id === r.ends[1].entity);
  const ents = a === b ? [{ ...a, x: 0, y: 0 }] : [{ ...a, x: -1500, y: 0 }, { ...b, x: 1500, y: 0 }];
  const mini = { ...model, entities: ents, relationships: [{ ...r, x: 0, y: 0 }], generalizations: [], notes: [] };
  const L = computeLayout(mini);
  const rg = L.rels.get(r.id);
  let minX = -40; let minY = -25; let maxX = 40; let maxY = 25;
  const add = (x, y, w, h) => { minX = Math.min(minX, x); minY = Math.min(minY, y); maxX = Math.max(maxX, x + w); maxY = Math.max(maxY, y + h); };
  if (rg) {
    if (rg.junction) add(rg.junction.x, rg.junction.y, rg.junction.w, rg.junction.h);
    if (rg.bbox) add(rg.bbox.x, rg.bbox.y, rg.bbox.w, rg.bbox.h);
    if (rg.attrBox) add(rg.attrBox.x, rg.attrBox.y, rg.attrBox.w, rg.attrBox.h);
  }
  for (const at of L.attrs.values()) {
    if (at.ownerKind === 'relationship' && at.ownerId === r.id && at.kind === 'ellipse') add(at.x, at.y, at.w, at.h);
  }
  return { w: maxX - minX, h: maxY - minY, ox: -minX, oy: -minY };
}

export function autoLayout(model) {
  const ents = model.entities;
  if (!ents.length) return model;
  const index = new Map(ents.map((e, i) => [e.id, i]));
  // le associazioni molti a molti hanno una cella tutta loro (tabella ponte o rombo con attributi)
  const relNodes = model.relationships.filter((r) => r.ends[0].max === 'N' && r.ends[1].max === 'N'
    && index.has(r.ends[0].entity) && index.has(r.ends[1].entity));
  const nodes = [...ents.map((e) => ({ kind: 'entity', item: e })), ...relNodes.map((r) => ({ kind: 'rel', item: r }))];
  const n = nodes.length;

  // collegamenti: { a, b, peso, figlia sotto il genitore? }
  const edges = [];
  relNodes.forEach((r, k) => {
    const v = ents.length + k;
    const a = index.get(r.ends[0].entity);
    const b = index.get(r.ends[1].entity);
    edges.push({ a, b: v, w: a === b ? 2 : 1, below: false });
    if (a !== b) edges.push({ a: v, b, w: 1, below: false });
  });
  for (const r of model.relationships) {
    if (relNodes.includes(r)) continue;
    const a = index.get(r.ends[0].entity);
    const b = index.get(r.ends[1].entity);
    if (a === undefined || b === undefined || a === b) continue;
    edges.push({ a, b, w: 1, below: false });
  }
  for (const g of model.generalizations || []) {
    const p = index.get(g.parent);
    for (const c of g.children) {
      const ci = index.get(c);
      if (p === undefined || ci === undefined) continue;
      edges.push({ a: p, b: ci, w: 2, below: true });
    }
  }
  const adj = nodes.map(() => []);
  edges.forEach((ed, k) => { adj[ed.a].push(k); adj[ed.b].push(k); });

  // ordine iniziale: componenti connesse, ciascuna visitata in ampiezza dal nodo con più collegamenti
  const order = [];
  const seen = new Array(n).fill(false);
  const byDegree = nodes.map((_, i) => i).sort((x, y) => adj[y].length - adj[x].length);
  for (const start of byDegree) {
    if (seen[start]) continue;
    const queue = [start];
    seen[start] = true;
    while (queue.length) {
      const v = queue.shift();
      order.push(v);
      const next = adj[v].map((k) => (edges[k].a === v ? edges[k].b : edges[k].a))
        .filter((u) => !seen[u])
        .sort((x, y) => adj[y].length - adj[x].length);
      for (const u of next) {
        if (seen[u]) continue;
        seen[u] = true;
        queue.push(u);
      }
    }
  }

  const entSizes = footprints(model);
  const sizes = nodes.map((nd) => (nd.kind === 'entity' ? entSizes.get(nd.item.id) : relFootprint(model, nd.item)));
  const avgW = sizes.reduce((s, z) => s + z.w, 0) / n;
  const avgH = sizes.reduce((s, z) => s + z.h, 0) / n;
  // griglia un po' più larga che alta, come lo schermo
  const cols = Math.max(1, Math.min(n, Math.round(Math.sqrt((n * 1.7 * (avgH + 90)) / (avgW + 110)))));
  const rows = Math.ceil(n / cols) + (n > 3 ? 1 : 0);
  const cells = cols * rows;
  const cellOf = new Array(n);
  const occupant = new Array(cells).fill(-1);
  // riempimento a serpentina: i vicini nella visita restano vicini nella griglia
  order.forEach((v, k) => {
    const r = Math.floor(k / cols);
    const c = r % 2 ? cols - 1 - (k % cols) : k % cols;
    const cell = r * cols + c;
    cellOf[v] = cell;
    occupant[cell] = v;
  });

  const edgeCost = (ed, ca, cb) => {
    const ra = Math.floor(ca / cols);
    const rb = Math.floor(cb / cols);
    const dc = Math.abs((ca % cols) - (cb % cols));
    const dr = Math.abs(ra - rb);
    let cost = (dc + dr * 1.2 + (dc && dr ? 0.6 : 0)) * ed.w;
    if (ed.below && rb <= ra) cost += 4;
    return cost;
  };
  const nodeCost = (v, cell, other, otherCell) => {
    let s = 0;
    for (const k of adj[v]) {
      const ed = edges[k];
      const u = ed.a === v ? ed.b : ed.a;
      const cu = u === other ? otherCell : cellOf[u];
      s += ed.a === v ? edgeCost(ed, cell, cu) : edgeCost(ed, cu, cell);
    }
    return s;
  };

  // miglioramento per scambi
  if (edges.length) {
    const passes = n > 150 ? 6 : n > 60 ? 12 : 30;
    for (let pass = 0; pass < passes; pass++) {
      let improved = false;
      for (let x = 0; x < cells; x++) {
        for (let y = x + 1; y < cells; y++) {
          const vx = occupant[x];
          const vy = occupant[y];
          if (vx < 0 && vy < 0) continue;
          let before = 0;
          let after = 0;
          if (vx >= 0) { before += nodeCost(vx, x, vy, y); after += nodeCost(vx, y, vy, x); }
          if (vy >= 0) { before += nodeCost(vy, y, vx, x); after += nodeCost(vy, x, vx, y); }
          if (after < before - 1e-9) {
            occupant[x] = vy;
            occupant[y] = vx;
            if (vx >= 0) cellOf[vx] = y;
            if (vy >= 0) cellOf[vy] = x;
            improved = true;
          }
        }
      }
      if (!improved) break;
    }
  }

  // righe e colonne vuote non occupano spazio
  const usedCols = [...new Set(cellOf.map((c) => c % cols))].sort((a, b) => a - b);
  const usedRows = [...new Set(cellOf.map((c) => Math.floor(c / cols)))].sort((a, b) => a - b);
  const colW = new Map(usedCols.map((c) => [c, 0]));
  const rowH = new Map(usedRows.map((r) => [r, 0]));
  nodes.forEach((nd, i) => {
    const z = sizes[i];
    const c = cellOf[i] % cols;
    const r = Math.floor(cellOf[i] / cols);
    colW.set(c, Math.max(colW.get(c), z.w));
    rowH.set(r, Math.max(rowH.get(r), z.h));
  });
  const gap = GAPS[model.notation] || GAPS.box;
  const colX = new Map();
  let x = 0;
  for (const c of usedCols) { colX.set(c, x); x += colW.get(c) + gap.x; }
  const rowY = new Map();
  let y = 0;
  for (const r of usedRows) { rowY.set(r, y); y += rowH.get(r) + gap.y; }

  const snap = (v) => Math.round(v / 10) * 10;
  for (const r of model.relationships) { r.x = null; r.y = null; }
  for (const g of model.generalizations || []) { g.x = null; g.y = null; }
  nodes.forEach((nd, i) => {
    const z = sizes[i];
    const c = cellOf[i] % cols;
    const r = Math.floor(cellOf[i] / cols);
    // centrata in orizzontale; le entità allineate in alto nella riga, le associazioni al centro
    const left = colX.get(c) + (colW.get(c) - z.w) / 2;
    const top = rowY.get(r) + (nd.kind === 'rel' ? (rowH.get(r) - z.h) / 2 : 0);
    nd.item.x = snap(left + z.ox);
    nd.item.y = snap(top + z.oy);
  });
  return model;
}

// Notazione a zampa di gallina (Information Engineering), in stile diagramma
// fisico: ogni entità è disegnata come la tabella che ne risulta, con chiavi
// primarie, chiavi esterne, tipi di dato e colonne che ammettono NULL.
// Le associazioni N:N compaiono come tabelle ponte.

import { measure, unit, rectBorder, FONT } from './geometry.js';
import { convert } from '../core/convert.js';
import { t } from '../core/i18n.js';

export const CROW = { header: 26, row: 20, padY: 5, minW: 180, size: 13, typeSize: 12 };

/** Colori delle entità: [intestazione, corpo, bordo] */
export const ENTITY_PALETTE = {
  blue: ['#bcd0f0', '#e8eff9', '#3d5a8a'],
  yellow: ['#f8ec9c', '#fffbd9', '#8a7a2b'],
  orange: ['#f5d0ab', '#fcebdb', '#8a5a2b'],
  cyan: ['#b4ecf3', '#e1f9fc', '#2b7486'],
  pink: ['#eec3ee', '#fae7fa', '#7a3a7a'],
  green: ['#c2e9c6', '#e8f7ea', '#2f6f3a'],
  gray: ['#dde2ea', '#f3f5f8', '#55607a'],
};

const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
const f = (n) => Math.round(n * 10) / 10;
const clamp = (v, a, b) => Math.max(a, Math.min(b, v));

/** Righe della tabella di un'entità, nell'ordine delle colonne */
function tableRows(table, entity, relAttrOwner, attrOwner) {
  const rows = [];
  if (!table) return rows;
  const fkCols = new Set(table.fks.flatMap((fk) => fk.columns));
  for (const c of table.columns) {
    const fk = fkCols.has(c.name);
    const kind = c.pk && fk ? 'pkfk' : c.pk ? 'pk' : fk ? 'fk' : 'col';
    let attrId = null;
    let ownerKind = null;
    let ownerId = null;
    if ((c.origin === 'attribute' || c.origin === 'rel-attr') && c.sourceId) {
      ownerKind = c.origin === 'attribute' ? 'entity' : 'relationship';
      ownerId = c.origin === 'attribute' ? attrOwner.get(c.sourceId) : relAttrOwner.get(c.sourceId);
      // una colonna ricevuta da un'altra entità della gerarchia non si modifica da qui
      if (ownerId && (ownerKind === 'relationship' || !entity || ownerId === entity.id)) attrId = c.sourceId;
    }
    rows.push({ name: c.name, type: c.type, kind, nullable: !!c.nullable && !c.pk, unique: !!c.unique, attrId, ownerKind, ownerId });
  }
  // Gli attributi multivalore finiscono in una tabella a parte: qui li ricordiamo
  if (entity) {
    for (const a of entity.attributes) {
      if (a.multi && a.name.trim()) {
        rows.push({ name: a.name, type: a.type, kind: 'multi', nullable: false, unique: false, attrId: a.id, ownerKind: 'entity', ownerId: entity.id });
      }
    }
  }
  return rows;
}

function sizeBox(name, rows) {
  let nameW = 0;
  let typeW = 0;
  let noteW = 0;
  for (const r of rows) {
    if (r.kind === 'note') { noteW = Math.max(noteW, measure(r.name, 12, 400, 'italic') + 24); continue; }
    nameW = Math.max(nameW, measure(r.name || '—', CROW.size, r.kind === 'pk' || r.kind === 'pkfk' ? 700 : 400, r.kind === 'fk' ? 'italic' : 'normal'));
    typeW = Math.max(typeW, measure(r.type || '', CROW.typeSize, r.kind === 'pk' || r.kind === 'pkfk' ? 700 : 400));
  }
  const inner = 10 + 18 + nameW + 22 + typeW + 10 + 16 + 8;
  const w = Math.ceil(Math.max(CROW.minW, inner, noteW, measure(name || '—', 14, 700) + 40));
  const h = CROW.header + (rows.length ? rows.length * CROW.row + CROW.padY * 2 : 22);
  return { w, h, nameW, typeW };
}

/** Entità che non ha più una tabella propria (gerarchia accorpata): i suoi attributi */
function mergedRows(entity) {
  return entity.attributes.filter((a) => a.name.trim()).map((a) => ({
    name: a.name, type: a.type, kind: a.multi ? 'multi' : a.pk ? 'pk' : 'col', nullable: false, unique: false,
    attrId: a.id, ownerKind: 'entity', ownerId: entity.id,
  }));
}

function placeRows(g, rows, L, entityId) {
  g.rows = rows.map((r, i) => ({ ...r, y: g.y + CROW.header + CROW.padY + i * CROW.row + CROW.row / 2 }));
  g.typeX = g.x + 10 + 18 + g.nameW + 22;
  for (const r of g.rows) {
    if (r.attrId) {
      L.attrs.set(r.attrId, { kind: 'row', ownerKind: r.ownerKind, ownerId: r.ownerId, entityId, x: g.x, y: r.y - CROW.row / 2, w: g.w, h: CROW.row, cy: r.y, cx: g.cx });
    }
  }
}

/** Percorso ortogonale tra due rettangoli; P (facoltativo) sposta il gomito */
function route(ga, gb, P, off) {
  const oy0 = Math.max(ga.y, gb.y) + 10;
  const oy1 = Math.min(ga.y + ga.h, gb.y + gb.h) - 10;
  const ox0 = Math.max(ga.x, gb.x) + 10;
  const ox1 = Math.min(ga.x + ga.w, gb.x + gb.w) - 10;
  const sepX = ga.x + ga.w + 24 < gb.x || gb.x + gb.w + 24 < ga.x;
  const sepY = ga.y + ga.h + 24 < gb.y || gb.y + gb.h + 24 < ga.y;
  const aLeft = ga.cx < gb.cx;
  const aTop = ga.cy < gb.cy;

  if (sepX && oy1 >= oy0) {
    const y = clamp(P ? P.y : (oy0 + oy1) / 2 + off, oy0, oy1);
    const Ea = { x: aLeft ? ga.x + ga.w : ga.x, y };
    const Eb = { x: aLeft ? gb.x : gb.x + gb.w, y };
    const px = P ? clamp(P.x, Math.min(Ea.x, Eb.x) + 20, Math.max(Ea.x, Eb.x) - 20) : (Ea.x + Eb.x) / 2;
    const M = { x: px, y };
    return { Ea, Eb, P: M, pathA: [Ea, M], pathB: [Eb, M], orient: 'h' };
  }
  if (sepY && ox1 >= ox0) {
    const x = clamp(P ? P.x : (ox0 + ox1) / 2 + off, ox0, ox1);
    const Ea = { x, y: aTop ? ga.y + ga.h : ga.y };
    const Eb = { x, y: aTop ? gb.y : gb.y + gb.h };
    const py = P ? clamp(P.y, Math.min(Ea.y, Eb.y) + 20, Math.max(Ea.y, Eb.y) - 20) : (Ea.y + Eb.y) / 2;
    const M = { x, y: py };
    return { Ea, Eb, P: M, pathA: [Ea, M], pathB: [Eb, M], orient: 'v' };
  }
  if (sepX) {
    // gomito: esce di lato, scende/sale a metà strada, entra di lato
    const Ea = { x: aLeft ? ga.x + ga.w : ga.x, y: clamp(ga.cy + off, ga.y + 12, ga.y + ga.h - 8) };
    const Eb = { x: aLeft ? gb.x : gb.x + gb.w, y: clamp(gb.cy + off, gb.y + 12, gb.y + gb.h - 8) };
    const lo = Math.min(Ea.x, Eb.x) + 24;
    const hi = Math.max(Ea.x, Eb.x) - 24;
    const mx = P ? clamp(P.x, lo, hi) : (Ea.x + Eb.x) / 2;
    const M = { x: mx, y: (Ea.y + Eb.y) / 2 };
    return { Ea, Eb, P: M, pathA: [Ea, { x: mx, y: Ea.y }, M], pathB: [Eb, { x: mx, y: Eb.y }, M], orient: 'zh' };
  }
  if (sepY) {
    const Ea = { x: clamp(ga.cx + off, ga.x + 12, ga.x + ga.w - 12), y: aTop ? ga.y + ga.h : ga.y };
    const Eb = { x: clamp(gb.cx + off, gb.x + 12, gb.x + gb.w - 12), y: aTop ? gb.y : gb.y + gb.h };
    const lo = Math.min(Ea.y, Eb.y) + 24;
    const hi = Math.max(Ea.y, Eb.y) - 24;
    const my = P ? clamp(P.y, lo, hi) : (Ea.y + Eb.y) / 2;
    const M = { x: (Ea.x + Eb.x) / 2, y: my };
    return { Ea, Eb, P: M, pathA: [Ea, { x: Ea.x, y: my }, M], pathB: [Eb, { x: Eb.x, y: my }, M], orient: 'zv' };
  }
  // tabelle vicinissime ma una sopra l'altra (o affiancate): linea dritta dal lato
  const apartY = ga.y + ga.h <= gb.y || gb.y + gb.h <= ga.y;
  const apartX = ga.x + ga.w <= gb.x || gb.x + gb.w <= ga.x;
  if (apartY && ox1 >= ox0) {
    const x = clamp(P ? P.x : (ox0 + ox1) / 2 + off, ox0, ox1);
    const Ea = { x, y: aTop ? ga.y + ga.h : ga.y };
    const Eb = { x, y: aTop ? gb.y : gb.y + gb.h };
    const M = { x, y: (Ea.y + Eb.y) / 2 };
    return { Ea, Eb, P: M, pathA: [Ea, M], pathB: [Eb, M], orient: 'v' };
  }
  if (apartX && oy1 >= oy0) {
    const y = clamp(P ? P.y : (oy0 + oy1) / 2 + off, oy0, oy1);
    const Ea = { x: aLeft ? ga.x + ga.w : ga.x, y };
    const Eb = { x: aLeft ? gb.x : gb.x + gb.w, y };
    const M = { x: (Ea.x + Eb.x) / 2, y };
    return { Ea, Eb, P: M, pathA: [Ea, M], pathB: [Eb, M], orient: 'h' };
  }
  // Tabelle vicinissime in diagonale: una sola curva (L), uscendo di lato da una
  // ed entrando dall'alto o dal basso nell'altra; tratti abbastanza lunghi per i simboli
  const ell = (g1, g2, swap) => {
    const right = g2.cx > g1.cx;
    const below = g2.cy > g1.cy;
    const sideX = right ? g1.x + g1.w : g1.x;
    // vicino all'angolo verso l'altra tabella: lascia libero il centro del lato per le altre linee
    const y = below ? Math.min(g1.y + g1.h - 12, g2.y - 26) : Math.max(g1.y + 12, g2.y + g2.h + 26);
    if (y < g1.y + 10 || y > g1.y + g1.h - 10) return null;
    const lo = Math.max(g2.x + 12, right ? sideX + 26 : -Infinity);
    const hi = Math.min(g2.x + g2.w - 12, right ? Infinity : sideX - 26);
    if (lo > hi) return null;
    const x = clamp(g2.cx + off, lo, hi);
    const E1 = { x: sideX, y };
    const E2 = { x, y: below ? g2.y : g2.y + g2.h };
    const C = { x, y };
    const horizLonger = Math.abs(C.x - E1.x) >= Math.abs(E2.y - C.y);
    const M = horizLonger ? { x: (E1.x + C.x) / 2, y } : { x, y: (C.y + E2.y) / 2 };
    const p1 = horizLonger ? [E1, M] : [E1, C, M];
    const p2 = horizLonger ? [E2, C, M] : [E2, M];
    const out = { orient: horizLonger ? 'h' : 'v', P: M };
    return swap ? { ...out, Ea: E2, Eb: E1, pathA: p2, pathB: p1 } : { ...out, Ea: E1, Eb: E2, pathA: p1, pathB: p2 };
  };
  const l1 = ell(ga, gb, false) || ell(gb, ga, true);
  if (l1) return l1;
  // rettangoli sovrapposti: linea diretta
  const Ea = rectBorder(ga, gb.cx, gb.cy);
  const Eb = rectBorder(gb, ga.cx, ga.cy);
  const M = { x: (Ea.x + Eb.x) / 2, y: (Ea.y + Eb.y) / 2 };
  return { Ea, Eb, P: M, pathA: [Ea, M], pathB: [Eb, M], orient: 'd' };
}

function dirAt(path) {
  return unit(path[1].x - path[0].x, path[1].y - path[0].y);
}

function labelFor(rg, name, show) {
  if (!show || !name) {
    rg.label = null;
    rg.bbox = { x: rg.P.x - 10, y: rg.P.y - 10, w: 20, h: 20 };
    return;
  }
  const w = measure(name, 12, 400, 'italic');
  let x;
  let y;
  if (rg.orient === 'h' || rg.orient === 'd') { x = rg.P.x - w / 2; y = rg.P.y - 7; }
  else { x = rg.P.x + 8; y = rg.P.y + 4; }
  rg.label = { x, y, w, textW: w, h: 16 };
  rg.bbox = { x: x - 4, y: y - 13, w: w + 8, h: 18 };
}

export function layoutCrow(model, L) {
  const res = convert(model);
  L.conversion = res;
  const showNames = !model.settings || model.settings.showRelNames !== false;
  const relAttrOwner = new Map();
  for (const r of model.relationships) for (const a of r.attributes) relAttrOwner.set(a.id, r.id);
  const attrOwner = new Map();
  for (const e of model.entities) for (const a of e.attributes) attrOwner.set(a.id, e.id);
  const nameOf = (id) => { const e = model.entities.find((x) => x.id === id); return (e && e.name) || '?'; };

  for (const e of model.entities) {
    const table = res.byKey.get('e:' + e.id);
    const merged = !table && res.merged ? res.merged.get(e.id) : null;
    let rows = merged ? mergedRows(e) : tableRows(table, e, relAttrOwner, attrOwner);
    let note = null;
    if (merged) {
      note = t('editor.gen_stored_in', { tables: merged.into.map(nameOf).join(', ') });
      rows = [...rows, { name: note, type: '', kind: 'note', nullable: false, unique: false, attrId: null }];
    }
    const name = e.name || '—';
    const { w, h, nameW, typeW } = sizeBox(name, rows);
    const g = { id: e.id, cx: e.x, cy: e.y, w, h, x: e.x - w / 2, y: e.y - h / 2, name, nameW, typeW, color: e.color || 'blue', weak: false, merged: !!merged };
    placeRows(g, rows, L, e.id);
    L.entities.set(e.id, g);
  }

  const pairs = new Map();
  for (const r of model.relationships) {
    const k = [r.ends[0].entity, r.ends[1].entity].sort().join('|');
    if (!pairs.has(k)) pairs.set(k, []);
    pairs.get(k).push(r.id);
  }

  for (const r of model.relationships) {
    const [a, b] = r.ends;
    const ga = L.entities.get(a.entity);
    const gb = L.entities.get(b.entity);
    if (!ga || !gb) continue;
    if (a.identifying || b.identifying) {
      (a.identifying ? ga : gb).weak = true;
    }
    const group = pairs.get([a.entity, b.entity].sort().join('|'));
    const k = group.indexOf(r.id);
    const off = (k - (group.length - 1) / 2) * 18;
    const manual = r.x !== null && r.x !== undefined && r.y !== null && r.y !== undefined;
    const recursive = a.entity === b.entity;
    const nn = a.max === 'N' && b.max === 'N';
    const rg = { id: r.id, recursive, crow: true, cards: [], markers: [], label: null, diamond: null, attrBox: null, horizontal: true };

    if (nn) {
      // Tabella ponte
      // con una gerarchia accorpata nelle figlie la tabella ponte può esistere solo come copia
      const table = res.byKey.get('r:' + r.id) || res.tables.find((x) => x.kind === 'relationship' && x.source.id === r.id);
      const rows = tableRows(table, null, relAttrOwner, attrOwner);
      const name = table ? table.name : (r.name || '—');
      const { w, h, nameW, typeW } = sizeBox(name, rows);
      let P;
      if (manual) P = { x: r.x, y: r.y };
      else if (recursive) P = { x: ga.x + ga.w + 60 + w / 2 + k * 30, y: ga.cy + k * 30 };
      else {
        const mx = (ga.cx + gb.cx) / 2;
        const my = (ga.cy + gb.cy) / 2;
        const u = unit(gb.cx - ga.cx, gb.cy - ga.cy);
        const o2 = (k - (group.length - 1) / 2) * (h + 30);
        P = { x: mx - u.y * o2, y: my + u.x * o2 };
      }
      const J = { cx: P.x, cy: P.y, w, h, x: P.x - w / 2, y: P.y - h / 2, name, nameW, typeW, color: 'gray', junction: true };
      placeRows(J, rows, L, null);
      const ra = route(ga, J, null, recursive ? -14 : 0);
      const rb = route(gb, J, null, recursive ? 14 : 0);
      rg.junction = J;
      rg.P = P;
      rg.auto = !manual;
      rg.Ea = ra.Ea;
      rg.Eb = rb.Ea;
      rg.pathA = [...ra.pathA, ...ra.pathB.slice(0, -1).reverse()];
      rg.pathB = [...rb.pathA, ...rb.pathB.slice(0, -1).reverse()];
      rg.da = dirAt(rg.pathA);
      rg.db = dirAt(rg.pathB);
      rg.identifying = true;
      const endJa = rg.pathA[rg.pathA.length - 1];
      const endJb = rg.pathB[rg.pathB.length - 1];
      const dJa = unit(rg.pathA[rg.pathA.length - 2].x - endJa.x, rg.pathA[rg.pathA.length - 2].y - endJa.y);
      const dJb = unit(rg.pathB[rg.pathB.length - 2].x - endJb.x, rg.pathB[rg.pathB.length - 2].y - endJb.y);
      // ogni riga della tabella ponte si riferisce a esattamente una riga dell'entità
      rg.markers.push({ E: rg.Ea, d: rg.da, max: '1', min: 1 });
      rg.markers.push({ E: rg.Eb, d: rg.db, max: '1', min: 1 });
      rg.markers.push({ E: endJa, d: dJa, max: 'N', min: a.min });
      rg.markers.push({ E: endJb, d: dJb, max: 'N', min: b.min });
      rg.bbox = { x: J.x, y: J.y, w: J.w, h: J.h };
      rg.label = null;
      L.rels.set(r.id, rg);
      continue;
    }

    if (recursive) {
      const gap = 44;
      let P = manual ? { x: r.x, y: r.y } : { x: ga.cx, y: ga.y - gap - k * 34 };
      P = { x: clamp(P.x, ga.x + 20, ga.x + ga.w - 20), y: Math.min(P.y, ga.y - gap) };
      const Ea = { x: ga.cx - ga.w / 4, y: ga.y };
      const Eb = { x: ga.cx + ga.w / 4, y: ga.y };
      Object.assign(rg, { P, auto: !manual, Ea, Eb, pathA: [Ea, { x: Ea.x, y: P.y }, P], pathB: [Eb, { x: Eb.x, y: P.y }, P], orient: 'h' });
    } else {
      const rt = route(ga, gb, manual ? { x: r.x, y: r.y } : null, off);
      Object.assign(rg, rt, { auto: !manual });
    }
    rg.da = dirAt(rg.pathA);
    rg.db = dirAt(rg.pathB);
    rg.identifying = !!(a.identifying || b.identifying);
    // vicino a ogni entità: quante istanze di quell'entità per un'istanza dell'altra
    rg.markers.push({ E: rg.Ea, d: rg.da, max: b.max, min: b.min });
    rg.markers.push({ E: rg.Eb, d: rg.db, max: a.max, min: a.min });
    labelFor(rg, r.name, showNames);
    L.rels.set(r.id, rg);
  }
}

// ---------------------------------------------------------------------
// Disegno
// ---------------------------------------------------------------------
function txt(x, y, s, { size = 13, weight = 400, style = 'normal', anchor = 'start', fill = '#1c2333' } = {}) {
  return `<text x="${f(x)}" y="${f(y)}" font-family="${esc(FONT)}" font-size="${size}" font-weight="${weight}"${style !== 'normal' ? ` font-style="${style}"` : ''} text-anchor="${anchor}" fill="${fill}">${esc(s)}</text>`;
}

function icon(kind, x, y) {
  // x,y = angolo in alto a sinistra di un'icona 14x14
  const key = (color, stroke) => `<circle cx="${f(x + 4.5)}" cy="${f(y + 5)}" r="3.4" fill="${color}" stroke="${stroke}" stroke-width="1.1"/>`
    + `<path d="M${f(x + 6.6)},${f(y + 7.2)} L${f(x + 11.5)},${f(y + 12.2)} M${f(x + 9.4)},${f(y + 10)} L${f(x + 10.9)},${f(y + 8.6)} M${f(x + 10.9)},${f(y + 11.5)} L${f(x + 12.4)},${f(y + 10.1)}" stroke="${stroke}" stroke-width="1.5" stroke-linecap="round" fill="none"/>`;
  const arrow = `<path d="M${f(x)},${f(y + 13)} Q${f(x + 1)},${f(y + 7)} ${f(x + 6)},${f(y + 7.5)}" stroke="#1d8a6e" stroke-width="1.6" fill="none"/><path d="M${f(x + 4.5)},${f(y + 5.2)} L${f(x + 7.6)},${f(y + 7.6)} L${f(x + 4.6)},${f(y + 10)}" fill="#1d8a6e"/>`;
  if (kind === 'pk') return key('#f2c230', '#8a6a00');
  if (kind === 'pkfk') return key('#f2c230', '#8a6a00') + arrow;
  if (kind === 'fk') return key('#9fd9c8', '#1d6e5a') + arrow;
  if (kind === 'multi') return `<rect x="${f(x + 1)}" y="${f(y + 1)}" width="9" height="10" rx="1.5" fill="#fff" stroke="#5b7fbf" stroke-width="1.1"/><rect x="${f(x + 4)}" y="${f(y + 4)}" width="9" height="10" rx="1.5" fill="#fff" stroke="#5b7fbf" stroke-width="1.1"/>`;
  return `<rect x="${f(x + 2)}" y="${f(y + 1)}" width="10" height="12" rx="1.5" fill="#fff" stroke="#5b7fbf" stroke-width="1.1"/><path d="M${f(x + 4.5)},${f(y + 5)} H${f(x + 9.5)} M${f(x + 4.5)},${f(y + 8)} H${f(x + 9.5)} M${f(x + 4.5)},${f(y + 11)} H${f(x + 8)}" stroke="#5b7fbf" stroke-width="1"/>`;
}

function tableBox(g, interactive) {
  const [head, body, stroke] = g.junction ? ['#e3e7ee', '#f6f7fa', '#5d6780'] : (ENTITY_PALETTE[g.color] || ENTITY_PALETTE.blue);
  let s = `<rect x="${f(g.x + 2.5)}" y="${f(g.y + 2.5)}" width="${g.w}" height="${g.h}" rx="7" fill="#c9cfda" opacity="0.6"/>`;
  const dashed = g.junction || g.merged ? ' stroke-dasharray="5 3"' : '';
  s += `<rect x="${f(g.x)}" y="${f(g.y)}" width="${g.w}" height="${g.h}" rx="7" fill="${g.merged ? '#ffffff' : body}" stroke="${stroke}" stroke-width="1.2"${dashed}/>`;
  s += `<path d="M${f(g.x)},${f(g.y + CROW.header)} V${f(g.y + 7)} Q${f(g.x)},${f(g.y)} ${f(g.x + 7)},${f(g.y)} H${f(g.x + g.w - 7)} Q${f(g.x + g.w)},${f(g.y)} ${f(g.x + g.w)},${f(g.y + 7)} V${f(g.y + CROW.header)} Z" fill="${g.merged ? body : head}" stroke="${stroke}" stroke-width="1.2"${dashed}/>`;
  if (g.weak) s += `<rect x="${f(g.x + 3)}" y="${f(g.y + 3)}" width="${g.w - 6}" height="${g.h - 6}" rx="5" fill="none" stroke="${stroke}" stroke-width="0.9"/>`;
  s += txt(g.cx, g.y + CROW.header / 2 + 5, g.name, { size: 14, weight: 700, anchor: 'middle' });
  for (const r of g.rows) {
    if (r.kind === 'note') {
      s += txt(g.x + 12, r.y + 4.5, r.name, { size: 12, style: 'italic', fill: '#4a5368' });
      continue;
    }
    const bold = r.kind === 'pk' || r.kind === 'pkfk';
    let row = '';
    if (interactive) row += `<rect x="${f(g.x + 1)}" y="${f(r.y - CROW.row / 2)}" width="${g.w - 2}" height="${CROW.row}" fill="transparent"/>`;
    row += icon(r.kind, g.x + 9, r.y - 7);
    row += txt(g.x + 28, r.y + 4.5, r.name || '—', { size: CROW.size, weight: bold ? 700 : 400, style: r.kind === 'fk' || r.kind === 'pkfk' ? 'italic' : 'normal' });
    row += txt(g.typeX, r.y + 4.5, r.type || '', { size: CROW.typeSize, weight: bold ? 700 : 400, style: r.kind === 'fk' || r.kind === 'pkfk' ? 'italic' : 'normal', fill: '#38425a' });
    if (r.nullable) {
      const bx = g.x + g.w - 20;
      row += `<rect x="${f(bx)}" y="${f(r.y - 6.5)}" width="12" height="13" rx="2.5" fill="#fff" stroke="#6b7489" stroke-width="1"/>`;
      row += txt(bx + 6, r.y + 3.6, 'N', { size: 9.5, weight: 700, anchor: 'middle', fill: '#4a5368' });
    }
    if (r.attrId && interactive) {
      s += `<g data-kind="attribute" data-id="${esc(r.attrId)}" data-owner="${esc(r.ownerId || '')}" data-entity="${esc(g.id)}">${row}</g>`;
    } else if (r.attrId) {
      s += `<g>${row}</g>`;
    } else {
      s += row;
    }
  }
  return s;
}

function marker(m) {
  const { E, d } = m;
  const n = { x: -d.y, y: d.x };
  const P = (t, s = 0) => ({ x: E.x + d.x * t + n.x * s, y: E.y + d.y * t + n.y * s });
  const ln = (a, b) => `<line x1="${f(a.x)}" y1="${f(a.y)}" x2="${f(b.x)}" y2="${f(b.y)}" stroke="#1c2333" stroke-width="1.3" stroke-linecap="round"/>`;
  let s = '';
  // massimo: zampa di gallina (molti) o trattino (uno), vicino all'entità
  if (m.max === 'N') {
    s += ln(P(0, 7), P(13)) + ln(P(0, -7), P(13)) + ln(P(0), P(13));
  } else {
    s += ln(P(7, -6.5), P(7, 6.5));
  }
  // minimo: cerchio (zero) o trattino (uno), più lontano
  if (m.min === 0) {
    const c = P(21);
    s += `<circle cx="${f(c.x)}" cy="${f(c.y)}" r="4.6" fill="#ffffff" stroke="#1c2333" stroke-width="1.3"/>`;
  } else {
    s += ln(P(16, -6.5), P(16, 6.5));
  }
  return s;
}

const poly = (pts, dash) => `<polyline points="${pts.map((p) => f(p.x) + ',' + f(p.y)).join(' ')}" fill="none" stroke="#1c2333" stroke-width="1.3"${dash ? ' stroke-dasharray="6 4"' : ''} stroke-linejoin="round"/>`;

export function renderCrowEntity(e, g, opts) {
  return `<g data-kind="entity" data-id="${esc(e.id)}">${tableBox(g, opts.interactive)}</g>`;
}

export function renderCrowRelationship(r, rg, opts) {
  let s = `<g data-kind="relationship" data-id="${esc(r.id)}">`;
  if (opts.interactive) {
    const pts = [...rg.pathA, ...rg.pathB.slice().reverse()];
    s += `<path d="M${pts.map((p) => f(p.x) + ',' + f(p.y)).join(' L')}" fill="none" stroke="transparent" stroke-width="14"/>`;
  }
  const dash = !rg.identifying;
  s += poly(rg.pathA, dash) + poly(rg.pathB, dash);
  for (const m of rg.markers) s += marker(m);
  if (rg.junction) s += tableBox(rg.junction, opts.interactive);
  if (rg.label) s += txt(rg.label.x, rg.label.y, r.name, { size: 12, style: 'italic', fill: '#4a5368' });
  s += '</g>';
  return s;
}

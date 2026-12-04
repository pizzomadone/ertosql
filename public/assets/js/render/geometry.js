// Calcolo delle posizioni e delle dimensioni di tutti gli elementi del
// diagramma, per entrambe le notazioni. Il risultato serve al disegno,
// alla selezione con il mouse e all'esportazione.

import { layoutCrow } from './crow.js';
import { t } from '../core/i18n.js';

export const FONT = "'Atkinson Hyperlegible', Arial, Helvetica, sans-serif";

export const SIZES = {
  box: { header: 34, row: 21, padY: 7, minW: 150, nameSize: 15, attrSize: 14, tagSize: 12 },
  chen: { entityH: 48, minEntityW: 110, diamondH: 62, minDiamondW: 108, attrRy: 15 },
  rel: { labelSize: 14, cardSize: 14 },
  note: { size: 13, line: 17, pad: 10 },
};

// ---------------------------------------------------------------------
// Misura del testo (canvas nel browser, stima altrove)
// ---------------------------------------------------------------------
let ctx = null;
const cache = new Map();
export function measure(text, size = 14, weight = 400, style = 'normal') {
  const key = size + '|' + weight + '|' + style + '|' + text;
  if (cache.has(key)) return cache.get(key);
  let w;
  if (typeof document !== 'undefined') {
    if (!ctx) ctx = document.createElement('canvas').getContext('2d');
    ctx.font = `${style} ${weight} ${size}px ${FONT}`;
    w = ctx.measureText(String(text)).width;
  } else {
    w = String(text).length * size * (weight >= 700 ? 0.6 : 0.55);
  }
  if (cache.size > 5000) cache.clear();
  cache.set(key, w);
  return w;
}
export function clearMeasureCache() {
  cache.clear();
}

// ---------------------------------------------------------------------
// Geometria di base
// ---------------------------------------------------------------------
export function unit(dx, dy) {
  const l = Math.hypot(dx, dy) || 1;
  return { x: dx / l, y: dy / l };
}

/** Punto sul bordo di un rettangolo (centro cx,cy) in direzione di (tx,ty) */
export function rectBorder(g, tx, ty) {
  const dx = tx - g.cx;
  const dy = ty - g.cy;
  if (Math.abs(dx) < 1e-6 && Math.abs(dy) < 1e-6) return { x: g.cx, y: g.cy - g.h / 2 };
  const sx = Math.abs(dx) > 1e-6 ? (g.w / 2) / Math.abs(dx) : Infinity;
  const sy = Math.abs(dy) > 1e-6 ? (g.h / 2) / Math.abs(dy) : Infinity;
  const s = Math.min(sx, sy);
  return { x: g.cx + dx * s, y: g.cy + dy * s };
}

/** Punto sul bordo di un rombo */
export function diamondBorder(g, tx, ty) {
  const dx = tx - g.cx;
  const dy = ty - g.cy;
  const a = g.w / 2;
  const b = g.h / 2;
  const den = Math.abs(dx) / a + Math.abs(dy) / b;
  if (den < 1e-9) return { x: g.cx, y: g.cy - b };
  return { x: g.cx + dx / den, y: g.cy + dy / den };
}

/** Punto sul bordo di un'ellisse */
export function ellipseBorder(g, tx, ty) {
  const dx = tx - g.cx;
  const dy = ty - g.cy;
  const den = Math.sqrt((dx * dx) / (g.rx * g.rx) + (dy * dy) / (g.ry * g.ry));
  if (den < 1e-9) return { x: g.cx, y: g.cy - g.ry };
  return { x: g.cx + dx / den, y: g.cy + dy / den };
}

export function perpendicular(d, horizontal) {
  let n = { x: -d.y, y: d.x };
  if (horizontal ? n.y > 0 : n.x < 0) n = { x: -n.x, y: -n.y };
  return n;
}

/** Posizione dell'etichetta di cardinalità vicino all'estremità E */
function cardPosition(E, d, horizontal, along, textW, normal = null) {
  const n = normal || perpendicular(d, horizontal);
  const p = { x: E.x + d.x * along + n.x * 9, y: E.y + d.y * along + n.y * 9 };
  let anchor = 'middle';
  if (n.x > 0.35) anchor = 'start';
  else if (n.x < -0.35) anchor = 'end';
  const dy = n.y < -0.35 ? -1 : n.y > 0.35 ? 11 : 5;
  const x0 = anchor === 'start' ? p.x : anchor === 'end' ? p.x - textW : p.x - textW / 2;
  return { x: p.x, y: p.y + dy, anchor, box: { x: x0 - 3, y: p.y + dy - 13, w: textW + 6, h: 17 } };
}

/** Lato esterno delle etichette di un anello ricorsivo */
function recNormal(side, i) {
  if (!side) return null;
  if (side === 'top' || side === 'bottom') return i === 0 ? { x: -1, y: 0 } : { x: 1, y: 0 };
  return i === 0 ? { x: 0, y: -1 } : { x: 0, y: 1 };
}

function boxOverlap(a, b, m = 0) {
  return a.x - m < b.x + b.w && a.x + a.w + m > b.x && a.y - m < b.y + b.h && a.y + a.h + m > b.y;
}

const clampN = (v, lo, hi) => Math.max(lo, Math.min(hi, v));

/** Lato di un'entità rivolto verso il punto P (null se P è dentro l'entità) */
function facingSide(g, P) {
  const dx = (P.x - g.cx) / (g.w / 2);
  const dy = (P.y - g.cy) / (g.h / 2);
  if (Math.abs(dx) <= 1 && Math.abs(dy) <= 1) return null;
  if (Math.abs(dx) >= Math.abs(dy)) return dx > 0 ? 'right' : 'left';
  return dy > 0 ? 'bottom' : 'top';
}

/** Lato di g rivolto verso l'entità o (solo orizzontale o solo verticale) */
function sideToward(g, o, horizontal) {
  if (horizontal) return o.cx > g.cx ? 'right' : 'left';
  return o.cy > g.cy ? 'bottom' : 'top';
}

const isHSide = (side) => side === 'left' || side === 'right';

/** Punto di attacco sul lato (at = coordinata lungo il lato) */
function sidePoint(g, side, at) {
  if (side === 'right') return { x: g.x + g.w, y: at };
  if (side === 'left') return { x: g.x, y: at };
  if (side === 'bottom') return { x: at, y: g.y + g.h };
  return { x: at, y: g.y };
}

/**
 * Più linee sullo stesso lato di un'entità: ognuna vicino al punto che vorrebbe,
 * ma ad almeno `gap` dalle altre e dentro il lato (lasciando un margine).
 */
function spreadAlongSide(ends, gap) {
  const free = ends.filter((e) => !e.fixed);
  if (!free.length) return;
  const { g, side } = ends[0];
  const m = 10;
  const lo = isHSide(side) ? g.y + m : g.x + m;
  const hi = isHSide(side) ? g.y + g.h - m : g.x + g.w - m;
  const all = ends.slice().sort((a, b) => a.want - b.want || (a.fixed ? -1 : 1));
  for (const e of all) if (e.fixed) e.at = e.want;
  const n = all.length;
  if (hi <= lo || hi - lo < gap * (n - 1)) {
    // non c'è posto per tutte: quelle a squadra distribuite in modo uniforme
    free.sort((a, b) => a.want - b.want);
    free.forEach((e, i) => { e.at = free.length === 1 || hi <= lo ? (lo + hi) / 2 : lo + ((hi - lo) * i) / (free.length - 1); });
    return;
  }
  // le linee dritte (fixed) restano dove sono, le altre si scostano
  let prev = -Infinity;
  for (const e of all) {
    if (e.fixed) { prev = e.at; continue; }
    e.at = Math.max(clampN(e.want, lo, hi), prev + gap);
    prev = e.at;
  }
  let next = Infinity;
  for (let i = n - 1; i >= 0; i--) {
    const e = all[i];
    if (e.fixed) { next = e.at; continue; }
    e.at = Math.min(e.at, next - gap, hi);
    next = e.at;
  }
  for (const e of free) e.at = clampN(e.at, lo, hi);
}

/** Lato dell'entità su cui sta il punto E (null se E non è su un lato) */
function sideOf(g, E) {
  const tol = 0.6;
  if (Math.abs(E.x - (g.x + g.w)) < tol) return 'right';
  if (Math.abs(E.x - g.x) < tol) return 'left';
  if (Math.abs(E.y - (g.y + g.h)) < tol) return 'bottom';
  if (Math.abs(E.y - g.y) < tol) return 'top';
  return null;
}

/** Percorso a squadra da E (sul lato) a P: esce perpendicolare al lato e gira una volta */
function squarePath(E, side, P) {
  if (isHSide(side)) return Math.abs(E.y - P.y) < 0.5 ? [E, P] : [E, { x: P.x, y: E.y }, P];
  return Math.abs(E.x - P.x) < 0.5 ? [E, P] : [E, { x: E.x, y: P.y }, P];
}

/** Toglie dal percorso (che finisce al centro del rombo) il tratto dentro il rombo */
function trimToDiamond(path, D) {
  const inside = (q) => Math.abs(q.x - D.cx) / (D.w / 2) + Math.abs(q.y - D.cy) / (D.h / 2) < 1;
  let i = path.length - 2;
  while (i > 0 && inside(path[i])) i--;
  const q = path[i];
  return [...path.slice(0, i + 1), diamondBorder(D, q.x, q.y)];
}

function angleDiff(a, b) {
  let d = Math.abs(a - b) % (Math.PI * 2);
  return d > Math.PI ? Math.PI * 2 - d : d;
}

// ---------------------------------------------------------------------
// Etichette degli attributi
// ---------------------------------------------------------------------
export function attrTags(a) {
  const tags = [];
  if (a.pk) tags.push('PK');
  if (a.unique && !a.pk) tags.push('UQ');
  if (a.multi) tags.push('MV');
  return tags.length ? '{' + tags.join(', ') + '}' : '';
}

function boxRows(attrs, showTypes) {
  const S = SIZES.box;
  let maxW = 0;
  const rows = attrs.map((a) => {
    const text = a.name || '—';
    const tag = attrTags(a);
    const type = showTypes ? (a.type || '') : '';
    const w = measure(text, S.attrSize, a.pk ? 700 : 400)
      + (tag ? measure(tag, S.tagSize) + 22 : 0)
      + (type ? measure(type, S.tagSize) + 16 : 0);
    maxW = Math.max(maxW, w);
    return { attr: a, text, tag, type };
  });
  return { rows, maxW };
}

// ---------------------------------------------------------------------
// Layout completo
// ---------------------------------------------------------------------
export function computeLayout(model) {
  const notation = ['chen', 'crow'].includes(model.notation) ? model.notation : 'box';
  const showTypes = !!(model.settings && model.settings.showTypes);
  const L = { notation, entities: new Map(), rels: new Map(), attrs: new Map(), notes: new Map(), gens: new Map(), obstacles: [] };

  if (notation === 'crow') layoutCrow(model, L);
  else layoutClassic(model, L, notation, showTypes);
  if (!L.gensDone) layoutGeneralizations(model, L);

  // Commenti
  for (const nt of model.notes) {
    const S = SIZES.note;
    const lines = wrapText(nt.text || '', nt.w - S.pad * 2, S.size);
    const h = Math.max(36, lines.length * S.line + S.pad * 2 - 2);
    const g = { id: nt.id, x: nt.x, y: nt.y, w: nt.w, h, cx: nt.x + nt.w / 2, cy: nt.y + h / 2, lines, target: null };
    const anchor = targetAnchor(L, nt.target, g);
    if (anchor) {
      g.target = anchor;
      g.start = rectBorder(g, anchor.x, anchor.y);
    }
    L.notes.set(nt.id, g);
  }

  L.bounds = computeBounds(L);
  return L;
}

/** Notazione a riquadri e notazione di Chen */
function layoutClassic(model, L, notation, showTypes) {
  // Entità
  for (const e of model.entities) {
    const name = e.name || '—';
    let g;
    if (notation === 'box') {
      const S = SIZES.box;
      const { rows, maxW } = boxRows(e.attributes, showTypes);
      const w = Math.ceil(Math.max(S.minW, measure(name, S.nameSize, 700) + 40, maxW + 28));
      const bodyH = rows.length ? rows.length * S.row + S.padY * 2 : 24;
      const h = S.header + bodyH;
      g = { id: e.id, cx: e.x, cy: e.y, w, h, x: e.x - w / 2, y: e.y - h / 2, name, rows: [] };
      rows.forEach((r, i) => {
        const ry = g.y + S.header + S.padY + i * S.row + S.row / 2;
        g.rows.push({ ...r, y: ry });
        L.attrs.set(r.attr.id, { kind: 'row', ownerKind: 'entity', ownerId: e.id, x: g.x, y: ry - S.row / 2, w, h: S.row, cy: ry, cx: e.x });
      });
    } else {
      const S = SIZES.chen;
      const w = Math.ceil(Math.max(S.minEntityW, measure(name, 15, 700) + 44));
      const h = S.entityH;
      g = { id: e.id, cx: e.x, cy: e.y, w, h, x: e.x - w / 2, y: e.y - h / 2, name };
    }
    g.weak = false;
    L.entities.set(e.id, g);
    L.obstacles.push({ x: g.x, y: g.y, w: g.w, h: g.h });
  }

  // Indice delle associazioni tra la stessa coppia di entità
  const pairs = new Map();
  for (const r of model.relationships) {
    const k = [r.ends[0].entity, r.ends[1].entity].sort().join('|');
    if (!pairs.has(k)) pairs.set(k, []);
    pairs.get(k).push(r.id);
  }

  // Direzioni delle altre associazioni di ogni entità (per posizionare gli anelli ricorsivi)
  const neighborAngles = new Map();
  for (const r of model.relationships) {
    const [a, b] = r.ends;
    if (a.entity === b.entity) continue;
    const ga = L.entities.get(a.entity);
    const gb = L.entities.get(b.entity);
    if (!ga || !gb) continue;
    if (!neighborAngles.has(ga.id)) neighborAngles.set(ga.id, []);
    if (!neighborAngles.has(gb.id)) neighborAngles.set(gb.id, []);
    neighborAngles.get(ga.id).push(Math.atan2(gb.cy - ga.cy, gb.cx - ga.cx));
    neighborAngles.get(gb.id).push(Math.atan2(ga.cy - gb.cy, ga.cx - gb.cx));
  }

  // Associazioni: prima i percorsi delle linee, poi etichette, rombi e riquadri
  const routes = new Map();
  const elbows = [];
  const fixedEnds = [];
  for (const r of model.relationships) {
    const ga = L.entities.get(r.ends[0].entity);
    const gb = L.entities.get(r.ends[1].entity);
    if (!ga || !gb) continue;
    r.ends.forEach((en) => { if (en.identifying) L.entities.get(en.entity).weak = true; });
    const recursive = r.ends[0].entity === r.ends[1].entity;
    const group = pairs.get([r.ends[0].entity, r.ends[1].entity].sort().join('|'));
    const k = group.indexOf(r.id);
    const n = group.length;
    let P = null;
    let Ea = null;
    let Eb = null;
    const auto = r.x === null || r.x === undefined || r.y === null || r.y === undefined;
    if (!auto) P = { x: r.x, y: r.y };

    const name = r.name || '';
    const labelW = measure(name || ' ', SIZES.rel.labelSize, 700);
    const diamondW = Math.ceil(Math.max(SIZES.chen.minDiamondW, labelW + 60));
    let pathA = null;
    let pathB = null;
    let recSide = null;

    if (recursive) {
      // Anello a ponte su un lato dell'entità (quello più libero)
      const sides = [['top', -Math.PI / 2], ['right', 0], ['bottom', Math.PI / 2], ['left', Math.PI]];
      let side = 'top';
      if (P) {
        const dx = (P.x - ga.cx) / ga.w;
        const dy = (P.y - ga.cy) / ga.h;
        side = Math.abs(dy) >= Math.abs(dx) ? (dy < 0 ? 'top' : 'bottom') : (dx > 0 ? 'right' : 'left');
      } else {
        const others = neighborAngles.get(ga.id) || [];
        let bestScore = -1;
        for (const [name, ang] of sides) {
          const score = others.length ? Math.min(...others.map((o) => angleDiff(o, ang))) : Math.PI;
          if (score > bestScore + 0.01) { bestScore = score; side = name; }
        }
      }
      const vertical = side === 'top' || side === 'bottom';
      const dh = SIZES.chen.diamondH;
      const gap = notation === 'chen' ? (vertical ? dh / 2 + 34 : diamondW / 2 + 34) : 46;
      const sgn = side === 'top' || side === 'left' ? -1 : 1;
      if (vertical) {
        const edgeY = side === 'top' ? ga.y : ga.y + ga.h;
        const py = P ? (sgn < 0 ? Math.min(P.y, edgeY - gap) : Math.max(P.y, edgeY + gap)) : edgeY + sgn * (gap + k * 40);
        const px = P ? Math.max(ga.x, Math.min(ga.x + ga.w, P.x)) : ga.cx;
        P = { x: px, y: py };
        Ea = { x: ga.cx - ga.w / 4, y: edgeY };
        Eb = { x: ga.cx + ga.w / 4, y: edgeY };
        const endA = notation === 'chen' ? { x: P.x - diamondW / 2, y: P.y } : P;
        const endB = notation === 'chen' ? { x: P.x + diamondW / 2, y: P.y } : P;
        pathA = [Ea, { x: Ea.x, y: P.y }, endA];
        pathB = [Eb, { x: Eb.x, y: P.y }, endB];
      } else {
        const edgeX = side === 'left' ? ga.x : ga.x + ga.w;
        const px = P ? (sgn < 0 ? Math.min(P.x, edgeX - gap) : Math.max(P.x, edgeX + gap)) : edgeX + sgn * (gap + k * 50);
        const py = P ? Math.max(ga.y, Math.min(ga.y + ga.h, P.y)) : ga.cy;
        P = { x: px, y: py };
        Ea = { x: edgeX, y: ga.cy - ga.h / 4 };
        Eb = { x: edgeX, y: ga.cy + ga.h / 4 };
        const endA = notation === 'chen' ? { x: P.x, y: P.y - dh / 2 } : P;
        const endB = notation === 'chen' ? { x: P.x, y: P.y + dh / 2 } : P;
        pathA = [Ea, { x: P.x, y: Ea.y }, endA];
        pathB = [Eb, { x: P.x, y: Eb.y }, endB];
      }
      recSide = side;
    } else {
      // Linee dritte (orizzontali o verticali) quando le entità sono allineate,
      // come nei disegni dei libri di testo.
      const oy0 = Math.max(ga.y, gb.y) + 8;
      const oy1 = Math.min(ga.y + ga.h, gb.y + gb.h) - 8;
      const ox0 = Math.max(ga.x, gb.x) + 8;
      const ox1 = Math.min(ga.x + ga.w, gb.x + gb.w) - 8;
      const sepX = ga.x + ga.w + 20 < gb.x || gb.x + gb.w + 20 < ga.x;
      const sepY = ga.y + ga.h + 20 < gb.y || gb.y + gb.h + 20 < ga.y;
      const step = notation === 'chen' ? 74 : 26;
      const off = (k - (n - 1) / 2) * step;
      if (sepX && oy1 >= oy0) {
        const y = P ? P.y : (oy0 + oy1) / 2 + off;
        if (y >= oy0 && y <= oy1) {
          const aLeft = ga.cx < gb.cx;
          Ea = { x: aLeft ? ga.x + ga.w : ga.x, y };
          Eb = { x: aLeft ? gb.x : gb.x + gb.w, y };
          if (!P) P = { x: (Ea.x + Eb.x) / 2, y };
          else if ((P.x - Ea.x) * (P.x - Eb.x) > 0) { Ea = null; Eb = null; }
        }
      } else if (sepY && ox1 >= ox0) {
        const x = P ? P.x : (ox0 + ox1) / 2 + off;
        if (x >= ox0 && x <= ox1) {
          const aTop = ga.cy < gb.cy;
          Ea = { x, y: aTop ? ga.y + ga.h : ga.y };
          Eb = { x, y: aTop ? gb.y : gb.y + gb.h };
          if (!P) P = { x, y: (Ea.y + Eb.y) / 2 };
          else if ((P.y - Ea.y) * (P.y - Eb.y) > 0) { Ea = null; Eb = null; }
        }
      }
      if (!Ea || !Eb) {
        // Entità non allineate: linee a squadra che escono dal lato rivolto
        // verso l'altra entità (mai dirette verso il centro). Il punto di
        // attacco si decide dopo, quando si conoscono tutte le linee di quel lato.
        const sx = Math.sign(gb.cx - ga.cx) || 1;
        const sy = Math.sign(gb.cy - ga.cy) || 1;
        let mode;
        let sa;
        let sb;
        if (auto && (sepX || sepY)) {
          // Il tratto centrale (con l'associazione) passa nello spazio libero tra
          // le due entità: verticale se sono affiancate, orizzontale se una sta
          // sopra l'altra; in diagonale dove c'è più spazio.
          const gapX = Math.max(gb.x - (ga.x + ga.w), ga.x - (gb.x + gb.w));
          const gapY = Math.max(gb.y - (ga.y + ga.h), ga.y - (gb.y + gb.h));
          if (notation === 'chen') {
            // il rombo deve stare tutto nello spazio libero
            const dh = SIZES.chen.diamondH;
            const zh = sepX ? Math.min(gapX - diamondW - 16, Math.abs(gb.cy - ga.cy) - dh) : -Infinity;
            const zv = sepY ? Math.min(gapY - dh - 16, Math.abs(gb.cx - ga.cx) - diamondW) : -Infinity;
            if (Math.max(zh, zv) >= 0) mode = zh >= zv ? 'zh' : 'zv';
          } else {
            mode = sepX && (!sepY || gapX >= gapY) ? 'zh' : 'zv';
          }
          if (mode === 'zh') { sa = sideToward(ga, gb, true); sb = sideToward(gb, ga, true); }
          else if (mode === 'zv') { sa = sideToward(ga, gb, false); sb = sideToward(gb, ga, false); }
        }
        if (!mode) {
          // spostata a mano, o rombo che non entra tra le entità: si passa dal punto P
          if (!P) {
            const u = unit(gb.cx - ga.cx, gb.cy - ga.cy);
            const o2 = (k - (n - 1) / 2) * (notation === 'chen' ? 90 : 70);
            P = { x: (ga.cx + gb.cx) / 2 - u.y * o2, y: (ga.cy + gb.cy) / 2 + u.x * o2 };
          }
          mode = 'manual';
          sa = facingSide(ga, P);
          sb = facingSide(gb, P);
        }
        if (mode && sa && sb) {
          // più associazioni tra le stesse due entità: linee annidate, senza incroci
          const t = off;
          // a metà del lato; a parità, prima la linea che va dalla parte dell'altra
          // entità (chi sale sta sopra a chi scende): così le linee non si incrociano
          const want = (g, o, side) => (isHSide(side) ? g.cy + (o.cy - g.cy) * 0.01 : g.cx + (o.cx - g.cx) * 0.01) + t;
          let wa;
          let wb;
          if (mode === 'manual') { wa = isHSide(sa) ? P.y : P.x; wb = isHSide(sb) ? P.y : P.x; }
          else { wa = want(ga, gb, sa); wb = want(gb, ga, sb); }
          const el = { id: r.id, mode, P: mode === 'manual' ? P : null, t, sx, sy,
            a: { g: ga, side: sa, want: wa }, b: { g: gb, side: sb, want: wb } };
          elbows.push(el);
          routes.set(r.id, { r, ga, gb, recursive, P, Ea: null, Eb: null, pathA: null, pathB: null, recSide, auto, name, labelW, diamondW, elbow: el });
          continue;
        }
        if (!P) {
          const mx = (ga.cx + gb.cx) / 2;
          const my = (ga.cy + gb.cy) / 2;
          const u = unit(gb.cx - ga.cx, gb.cy - ga.cy);
          const o2 = (k - (n - 1) / 2) * (notation === 'chen' ? 90 : 70);
          P = { x: mx - u.y * o2, y: my + u.x * o2 };
        }
        // entità sovrapposte: linea diretta
        Ea = rectBorder(ga, P.x, P.y);
        Eb = rectBorder(gb, P.x, P.y);
      }
      pathA = [Ea, P];
      pathB = [Eb, P];
    }
    routes.set(r.id, { r, ga, gb, recursive, P, Ea, Eb, pathA, pathB, recSide, auto, name, labelW, diamondW, elbow: null });
    for (const [g, E] of [[ga, Ea], [gb, Eb]]) {
      const side = sideOf(g, E);
      if (side) fixedEnds.push({ g, side, want: isHSide(side) ? E.y : E.x, fixed: true });
    }
  }

  // Linee a squadra: punti di attacco distribuiti lato per lato, poi i percorsi
  {
    const slots = new Map();
    for (const el of [...elbows, { a: null, b: null, fixed: fixedEnds }]) {
      for (const end of el.fixed || [el.a, el.b]) {
        const key = end.g.id + '|' + end.side;
        if (!slots.has(key)) slots.set(key, []);
        slots.get(key).push(end);
      }
    }
    // con i rombi le cardinalità sono più larghe: sopra e sotto serve più distanza
    for (const ends of slots.values()) {
      const horizontalSide = ends[0].side === 'top' || ends[0].side === 'bottom';
      spreadAlongSide(ends, notation === 'chen' ? (horizontalSide ? 46 : 26) : (horizontalSide ? 26 : 22));
    }
    for (const el of elbows) {
      const pre = routes.get(el.id);
      const Ea = sidePoint(el.a.g, el.a.side, el.a.at);
      const Eb = sidePoint(el.b.g, el.b.side, el.b.at);
      let P = el.P;
      let pathA;
      let pathB;
      if (el.mode === 'manual') {
        pathA = squarePath(Ea, el.a.side, P);
        pathB = squarePath(Eb, el.b.side, P);
      } else {
        // tratto centrale a metà strada, con l'associazione nel mezzo
        if (el.mode === 'zh') {
          const mx = (Ea.x + Eb.x) / 2 - el.sx * el.sy * el.t;
          P = { x: mx, y: (Ea.y + Eb.y) / 2 };
          pathA = Math.abs(Ea.y - Eb.y) < 0.5 ? [Ea, P] : [Ea, { x: mx, y: Ea.y }, P];
          pathB = Math.abs(Ea.y - Eb.y) < 0.5 ? [Eb, P] : [Eb, { x: mx, y: Eb.y }, P];
        } else {
          const my = (Ea.y + Eb.y) / 2 - el.sx * el.sy * el.t;
          P = { x: (Ea.x + Eb.x) / 2, y: my };
          pathA = Math.abs(Ea.x - Eb.x) < 0.5 ? [Ea, P] : [Ea, { x: Ea.x, y: my }, P];
          pathB = Math.abs(Ea.x - Eb.x) < 0.5 ? [Eb, P] : [Eb, { x: Eb.x, y: my }, P];
        }
      }
      Object.assign(pre, { P, Ea, Eb, pathA, pathB });
    }
  }

  for (const r of model.relationships) {
    const pre = routes.get(r.id);
    if (!pre) continue;
    const { ga, gb, recursive, P, Ea, Eb, pathA, pathB, recSide, auto, name, labelW, diamondW, elbow } = pre;
    const da = unit(pathA[1].x - Ea.x, pathA[1].y - Ea.y);
    const db = unit(pathB[1].x - Eb.x, pathB[1].y - Eb.y);
    const overall = recursive ? { x: 0, y: 1 } : unit(Eb.x - Ea.x, Eb.y - Ea.y);
    // linee a squadra: conta il tratto su cui sta l'associazione
    const lastA = pathA[pathA.length - 2];
    const horizontal = elbow ? Math.abs(P.x - lastA.x) >= Math.abs(P.y - lastA.y) : Math.abs(overall.x) >= Math.abs(overall.y);
    const horizA = Math.abs(da.x) >= Math.abs(da.y);
    const horizB = Math.abs(db.x) >= Math.abs(db.y);

    const rg = { id: r.id, P, auto, Ea, Eb, da, db, horizontal, recursive, pathA, pathB, label: null, diamond: null, attrBox: null };

    // Etichette di cardinalità
    {
      const [ea, eb] = r.ends;
      const minmax = !model.settings || model.settings.cardinality !== 'simple';
      const chen = notation === 'chen';
      let va = chen && minmax ? `(${ea.min},${ea.max})` : eb.max;
      let vb = chen && minmax ? `(${eb.min},${eb.max})` : ea.max;
      if (ea.role) va += ' ' + ea.role;
      if (eb.role) vb += ' ' + eb.role;
      const size = chen ? 13 : SIZES.rel.cardSize;
      const along = chen ? (minmax ? 26 : 20) : 24;
      rg.cards = [
        { ...cardPosition(Ea, da, recursive || elbow ? horizA : horizontal, along, measure(va, size, 700), recNormal(recSide, 0)), value: va, size },
        { ...cardPosition(Eb, db, recursive || elbow ? horizB : horizontal, along, measure(vb, size, 700), recNormal(recSide, 1)), value: vb, size },
      ];
    }

    // Direzione di lettura: dal soggetto all'oggetto
    const subj = r.direction === 1 ? gb : ga;
    const obj = r.direction === 1 ? ga : gb;
    if (recursive) {
      // dal primo lato verso il secondo lungo l'anello
      const toward = r.direction === 1 ? pathA[1] : pathB[1];
      rg.arrow = unit(toward.x - P.x, toward.y - P.y);
      if (Math.abs(rg.arrow.x) < 1e-6 && Math.abs(rg.arrow.y) < 1e-6) rg.arrow = { x: 1, y: 0 };
    } else if (elbow) {
      // lungo il tratto dell'associazione, verso l'oggetto
      const fromSubj = r.direction === 1 ? pathB : pathA;
      const q = fromSubj[fromSubj.length - 2];
      rg.arrow = unit(P.x - q.x, P.y - q.y);
    } else {
      rg.arrow = unit(obj.cx - subj.cx, obj.cy - subj.cy);
    }

    if (notation === 'chen') {
      const S = SIZES.chen;
      const w = diamondW;
      const h = S.diamondH;
      rg.diamond = { cx: P.x, cy: P.y, w, h, x: P.x - w / 2, y: P.y - h / 2 };
      // Le linee arrivano al bordo del rombo
      if (!recursive) {
        rg.pathA = trimToDiamond(pathA, rg.diamond);
        rg.pathB = trimToDiamond(pathB, rg.diamond);
      }
      rg.bbox = { x: rg.diamond.x, y: rg.diamond.y, w, h };
      L.obstacles.push({ ...rg.bbox });
      // Le linee e le cardinalità non devono essere coperte dagli attributi
      for (const path of [rg.pathA, rg.pathB]) {
        for (let i = 0; i < path.length - 1; i++) {
          const p0 = path[i];
          const p1 = path[i + 1];
          const len = Math.hypot(p1.x - p0.x, p1.y - p0.y);
          for (let t = 0; t <= len; t += 12) {
            const q = { x: p0.x + ((p1.x - p0.x) * t) / (len || 1), y: p0.y + ((p1.y - p0.y) * t) / (len || 1) };
            L.obstacles.push({ x: q.x - 3, y: q.y - 3, w: 6, h: 6 });
          }
        }
      }
      for (const c of rg.cards) L.obstacles.push({ ...c.box });
    } else {
      // Etichetta: sotto la linea (orizzontale) o a destra (verticale);
      // sopra se l'associazione ha attributi, per lasciare spazio al riquadro.
      const arrowW = 16;
      const tw = labelW + (name ? arrowW : 0);
      const hasAttrs = r.attributes.length > 0;
      let lx;
      let ly;
      if (recursive) {
        if (recSide === 'top') { lx = P.x - tw / 2; ly = P.y - 9; }
        else if (recSide === 'bottom') { lx = P.x - tw / 2; ly = P.y + 21; }
        else if (recSide === 'left') { lx = P.x - 10 - tw; ly = P.y + 5; }
        else { lx = P.x + 10; ly = P.y + 5; }
      } else if (horizontal) {
        lx = P.x - tw / 2;
        ly = hasAttrs ? P.y - 12 : P.y + 22;
      } else {
        lx = P.x + 12;
        ly = P.y + 5;
      }
      rg.label = { x: lx, y: ly, w: tw, textW: labelW, h: 18 };
      rg.bbox = { x: lx - 4, y: ly - 15, w: tw + 8, h: 22 };
    }

    // Riquadro degli attributi (notazione a riquadri)
    if (notation === 'box' && r.attributes.length) {
      const S = SIZES.box;
      const { rows, maxW } = boxRows(r.attributes, showTypes);
      const w = Math.ceil(Math.max(110, maxW + 28));
      const h = 14 + rows.length * S.row + S.padY * 2;
      let dx;
      let dy;
      if (r.attrBox) ({ dx, dy } = r.attrBox);
      else if (horizontal) { dx = 0; dy = 36 + h / 2; }
      else { dx = -(36 + w / 2); dy = 0; }
      const cx = P.x + dx;
      const cy = P.y + dy;
      const box = { cx, cy, w, h, x: cx - w / 2, y: cy - h / 2, rows: [] };
      rows.forEach((row, i) => {
        const ry = box.y + 14 + S.padY + i * S.row + S.row / 2;
        box.rows.push({ ...row, y: ry });
        L.attrs.set(row.attr.id, { kind: 'row', ownerKind: 'relationship', ownerId: r.id, x: box.x, y: ry - S.row / 2, w, h: S.row, cy: ry, cx });
      });
      box.anchor = rectBorder(box, P.x, P.y);
      rg.attrBox = box;
    }

    L.rels.set(r.id, rg);
  }

  // Le gerarchie servono prima degli attributi: le ellissi non devono coprirle
  layoutGeneralizations(model, L);
  if (notation === 'chen') {
    for (const gg of L.gens.values()) {
      for (const path of [gg.stem, gg.bar, ...gg.branches.map((b) => b.path)].filter(Boolean)) {
        for (let i = 0; i < path.length - 1; i++) {
          const p0 = path[i];
          const p1 = path[i + 1];
          const len = Math.hypot(p1.x - p0.x, p1.y - p0.y);
          for (let t = 0; t <= len; t += 12) {
            const q = { x: p0.x + ((p1.x - p0.x) * t) / (len || 1), y: p0.y + ((p1.y - p0.y) * t) / (len || 1) };
            L.obstacles.push({ x: q.x - 3, y: q.y - 3, w: 6, h: 6 });
          }
        }
      }
      L.obstacles.push({ x: gg.hub.x - 14, y: gg.hub.y - 14, w: 28, h: 28 });
    }
  }

  // Attributi come ellissi (notazione di Chen)
  if (notation === 'chen') {
    const placed = L.obstacles.slice();
    const blockedFor = new Map();
    const block = (id, ang) => {
      if (!blockedFor.has(id)) blockedFor.set(id, []);
      blockedFor.get(id).push(ang);
    };
    for (const r of model.relationships) {
      const rg = L.rels.get(r.id);
      if (!rg) continue;
      const ga = L.entities.get(r.ends[0].entity);
      const gb = L.entities.get(r.ends[1].entity);
      block(ga.id, Math.atan2(rg.Ea.y - ga.cy, rg.Ea.x - ga.cx));
      block(gb.id, Math.atan2(rg.Eb.y - gb.cy, rg.Eb.x - gb.cx));
      block(r.id, Math.atan2(rg.Ea.y - rg.P.y, rg.Ea.x - rg.P.x));
      block(r.id, Math.atan2(rg.Eb.y - rg.P.y, rg.Eb.x - rg.P.x));
    }
    for (const gen of model.generalizations || []) {
      const gg = L.gens.get(gen.id);
      if (!gg) continue;
      const pg = L.entities.get(gen.parent);
      block(pg.id, Math.atan2(gg.stem[0].y - pg.cy, gg.stem[0].x - pg.cx));
      for (const b of gg.branches) {
        const k = L.entities.get(b.id);
        const end = b.path[b.path.length - 1];
        block(k.id, Math.atan2(end.y - k.cy, end.x - k.cx));
      }
    }
    const prefs = [];
    for (let s = 0; s <= 180; s += 15) {
      prefs.push(-90 + s);
      if (s && s < 180) prefs.push(-90 - s);
    }
    const prefRad = prefs.map((d) => (d * Math.PI) / 180);

    const place = (owner, ownerKind, ownerShape, attrs) => {
      const blocked = blockedFor.get(owner.id) || [];
      for (const a of attrs) {
        const text = a.name || '—';
        const rx = Math.ceil(Math.max(34, measure(text, 13, a.pk ? 700 : 400) / 2 + 14));
        const ry = SIZES.chen.attrRy;
        let cx;
        let cy;
        if (a.dx !== null && a.dx !== undefined && a.dy !== null && a.dy !== undefined) {
          cx = owner.cx + a.dx;
          cy = owner.cy + a.dy;
        } else {
          let found = null;
          for (let ring = 0; ring < 6 && !found; ring++) {
            for (const th of prefRad) {
              if (blocked.some((b) => angleDiff(b, th) < 0.3)) continue;
              const c = Math.cos(th);
              const s = Math.sin(th);
              const border = ownerShape === 'diamond'
                ? (owner.w / 2 * owner.h / 2) / (owner.h / 2 * Math.abs(c) + owner.w / 2 * Math.abs(s))
                : Math.min(Math.abs(c) > 1e-6 ? owner.w / 2 / Math.abs(c) : Infinity, Math.abs(s) > 1e-6 ? owner.h / 2 / Math.abs(s) : Infinity);
              const er = (rx * ry) / Math.sqrt((ry * c) ** 2 + (rx * s) ** 2);
              const d = border + 26 + ring * 34 + er;
              const px = owner.cx + c * d;
              const py = owner.cy + s * d;
              const bb = { x: px - rx, y: py - ry, w: rx * 2, h: ry * 2 };
              if (!placed.some((p) => boxOverlap(p, bb, 6))) {
                found = { x: px, y: py };
                break;
              }
            }
          }
          if (!found) found = { x: owner.cx, y: owner.cy - owner.h / 2 - 40 };
          cx = found.x;
          cy = found.y;
        }
        const geom = { kind: 'ellipse', ownerKind, ownerId: owner.id, cx, cy, rx, ry, text, x: cx - rx, y: cy - ry, w: rx * 2, h: ry * 2 };
        const ownerGeom = ownerShape === 'diamond' ? owner : owner;
        geom.anchor = ownerShape === 'diamond' ? diamondBorder(ownerGeom, cx, cy) : rectBorder(ownerGeom, cx, cy);
        geom.end = ellipseBorder(geom, owner.cx, owner.cy);
        geom.dx = cx - owner.cx;
        geom.dy = cy - owner.cy;
        L.attrs.set(a.id, geom);
        placed.push({ x: geom.x, y: geom.y, w: geom.w, h: geom.h });
      }
    };
    // prima gli attributi già posizionati a mano, poi quelli automatici
    for (const e of model.entities) {
      const g = L.entities.get(e.id);
      place(g, 'entity', 'rect', e.attributes.filter((a) => a.dx !== null && a.dx !== undefined));
    }
    for (const r of model.relationships) {
      const rg = L.rels.get(r.id);
      if (rg) place({ ...rg.diamond, id: r.id }, 'relationship', 'diamond', r.attributes.filter((a) => a.dx !== null && a.dx !== undefined));
    }
    for (const e of model.entities) {
      const g = L.entities.get(e.id);
      place(g, 'entity', 'rect', e.attributes.filter((a) => a.dx === null || a.dx === undefined));
    }
    for (const r of model.relationships) {
      const rg = L.rels.get(r.id);
      if (rg) place({ ...rg.diamond, id: r.id }, 'relationship', 'diamond', r.attributes.filter((a) => a.dx === null || a.dx === undefined));
    }
  }

}

// ---------------------------------------------------------------------
// Generalizzazioni (gerarchie): un "albero" che parte dal genitore, scende
// fino al punto di raccordo e si dirama verso le figlie. Il punto di
// raccordo si può spostare a mano (gen.x, gen.y).
// ---------------------------------------------------------------------
export function genLabel(gen) {
  return '(' + t('editor.gen_letter_' + (gen.total ? 'total' : 'partial')) + ','
    + t('editor.gen_letter_' + (gen.exclusive ? 'exclusive' : 'overlapping')) + ')';
}

function layoutGeneralizations(model, L) {
  L.gensDone = true;
  for (const gen of model.generalizations || []) {
    const pg = L.entities.get(gen.parent);
    if (!pg) continue;
    const kids = gen.children.map((id) => L.entities.get(id)).filter(Boolean);
    const manual = gen.x !== null && gen.x !== undefined && gen.y !== null && gen.y !== undefined;

    // Direzione principale: dove stanno le figlie rispetto al genitore
    let avg = { x: pg.cx, y: pg.y + pg.h + 120 };
    if (kids.length) avg = { x: kids.reduce((a, k) => a + k.cx, 0) / kids.length, y: kids.reduce((a, k) => a + k.cy, 0) / kids.length };
    const vertical = Math.abs(avg.y - pg.cy) >= Math.abs(avg.x - pg.cx) * 0.8;
    // Si lavora su due assi: m (principale, verso le figlie) e c (trasversale)
    const M = vertical ? 'y' : 'x';
    const C = vertical ? 'x' : 'y';
    const SZ = vertical ? 'h' : 'w';
    const CZ = vertical ? 'w' : 'h';
    const sgn = avg[M] >= pg['c' + M] ? 1 : -1;
    const pt = (m, c) => (vertical ? { x: c, y: m } : { x: m, y: c });
    const parentEdge = sgn > 0 ? pg[M] + pg[SZ] : pg[M];
    const childEdge = (k) => (sgn > 0 ? k[M] : k[M] + k[SZ]);

    let hubM;
    let hubC;
    if (manual) {
      hubM = vertical ? gen.y : gen.x;
      hubC = vertical ? gen.x : gen.y;
    } else {
      const gaps = kids.map((k) => sgn * (childEdge(k) - parentEdge)).filter((d) => d > 0);
      const gap = gaps.length ? Math.min(...gaps) : 90;
      hubM = parentEdge + sgn * Math.max(18, Math.min(gap * 0.45, 60));
      hubC = pg['c' + C];
    }
    // Gambo dal genitore al livello del raccordo
    const lo = pg[C] + 14;
    const hi = pg[C] + pg[CZ] - 14;
    const stemC = Math.max(lo, Math.min(hi, hubC));
    // Il raccordo spostato a mano resta sulla barra, tra il gambo e le figlie:
    // spostandolo di lato la barra non si allunga verso il vuoto
    if (manual) {
      const span = [stemC, ...kids.map((k) => k['c' + C])];
      hubC = Math.max(Math.min(...span), Math.min(Math.max(...span), hubC));
    }
    const hub = pt(hubM, hubC);
    const reaches = sgn * (hubM - parentEdge) > 8;
    const stem = reaches ? [pt(parentEdge, stemC), pt(hubM, stemC)] : [rectBorder(pg, hub.x, hub.y), hub];
    const branches = [];
    const crossPoints = [stemC, hubC];
    for (const k of kids) {
      const kc = k['c' + C];
      if (reaches && sgn * (childEdge(k) - hubM) > 8) {
        branches.push({ id: k.id, path: [pt(hubM, kc), pt(childEdge(k), kc)] });
        crossPoints.push(kc);
      } else {
        branches.push({ id: k.id, path: [hub, rectBorder(k, hub.x, hub.y)] });
      }
    }
    const bar = reaches ? [pt(hubM, Math.min(...crossPoints)), pt(hubM, Math.max(...crossPoints))] : null;
    const label = genLabel(gen);
    const lw = measure(label, 12, 700);
    // L'etichetta (t,e) accanto al gambo, dal lato opposto al raccordo spostato
    const mid = { x: (stem[0].x + stem[1].x) / 2, y: (stem[0].y + stem[1].y) / 2 };
    const labelPos = vertical ? { x: mid.x + 9, y: mid.y + 4 } : { x: mid.x - lw / 2, y: mid.y - 8 };
    const dir = unit(stem[0].x - stem[1].x, stem[0].y - stem[1].y);
    L.gens.set(gen.id, {
      id: gen.id, hub, stem, bar, branches, vertical, dir, manual,
      parentPoint: stem[0], total: !!gen.total, exclusive: !!gen.exclusive,
      label: { text: label, x: labelPos.x, y: labelPos.y, w: lw },
    });
  }
}

function targetAnchor(L, target, noteG) {
  if (!target) return null;
  if (target.kind === 'generalization') {
    const gg = L.gens.get(target.id);
    return gg ? { ...gg.hub } : null;
  }
  if (target.kind === 'entity') {
    const g = L.entities.get(target.id);
    return g ? rectBorder(g, noteG.cx, noteG.cy) : null;
  }
  if (target.kind === 'relationship') {
    const rg = L.rels.get(target.id);
    if (!rg) return null;
    if (rg.diamond) return diamondBorder(rg.diamond, noteG.cx, noteG.cy);
    const c = { x: noteG.cx, y: noteG.cy };
    let best = null;
    for (const path of [rg.pathA, rg.pathB]) {
      for (let i = 0; i < path.length - 1; i++) {
        const q = closestOnSegment(c, path[i], path[i + 1]);
        if (!best || Math.hypot(q.x - c.x, q.y - c.y) < Math.hypot(best.x - c.x, best.y - c.y)) best = q;
      }
    }
    // il punto resta vicino al centro dell'associazione, come nei libri
    const dx = best.x - rg.P.x;
    const dy = best.y - rg.P.y;
    const d = Math.hypot(dx, dy);
    const max = 46;
    return d <= max ? best : { x: rg.P.x + (dx / d) * max, y: rg.P.y + (dy / d) * max };
  }
  if (target.kind === 'attribute') {
    const ag = L.attrs.get(target.id);
    if (!ag) return null;
    if (ag.kind === 'ellipse') return ellipseBorder(ag, noteG.cx, noteG.cy);
    const left = Math.abs(noteG.cx - ag.x) < Math.abs(noteG.cx - (ag.x + ag.w));
    return { x: left ? ag.x : ag.x + ag.w, y: ag.cy };
  }
  return null;
}

export function closestOnSegment(p, a, b) {
  const dx = b.x - a.x;
  const dy = b.y - a.y;
  const l2 = dx * dx + dy * dy;
  if (l2 < 1e-9) return { x: a.x, y: a.y };
  let t = ((p.x - a.x) * dx + (p.y - a.y) * dy) / l2;
  t = Math.max(0, Math.min(1, t));
  return { x: a.x + dx * t, y: a.y + dy * t };
}

/** Va a capo rispettando la larghezza massima */
export function wrapText(text, maxW, size) {
  const out = [];
  for (const para of String(text).split(/\n/)) {
    const words = para.split(/\s+/).filter(Boolean);
    if (!words.length) { out.push(''); continue; }
    let line = '';
    for (const w of words) {
      const test = line ? line + ' ' + w : w;
      if (measure(test, size) <= maxW || !line) line = test;
      else { out.push(line); line = w; }
    }
    if (line) out.push(line);
  }
  while (out.length > 1 && out[out.length - 1] === '') out.pop();
  return out.length ? out : [''];
}

export function computeBounds(L) {
  let minX = Infinity;
  let minY = Infinity;
  let maxX = -Infinity;
  let maxY = -Infinity;
  const add = (x, y, w = 0, h = 0) => {
    minX = Math.min(minX, x); minY = Math.min(minY, y);
    maxX = Math.max(maxX, x + w); maxY = Math.max(maxY, y + h);
  };
  for (const g of L.entities.values()) add(g.x, g.y - 6, g.w, g.h + 12);
  for (const rg of L.rels.values()) {
    add(rg.P.x - 10, rg.P.y - 10, 20, 20);
    if (rg.bbox) add(rg.bbox.x, rg.bbox.y, rg.bbox.w, rg.bbox.h);
    if (rg.attrBox) add(rg.attrBox.x, rg.attrBox.y, rg.attrBox.w, rg.attrBox.h);
    add(rg.Ea.x - 30, rg.Ea.y - 30, 60, 60);
    add(rg.Eb.x - 30, rg.Eb.y - 30, 60, 60);
    for (const pt of [...rg.pathA, ...rg.pathB]) add(pt.x - 4, pt.y - 4, 8, 8);
    if (rg.label) add(rg.label.x, rg.label.y - 15, rg.label.w, 20);
  }
  for (const a of L.attrs.values()) if (a.kind === 'ellipse') add(a.x, a.y, a.w, a.h);
  for (const gg of (L.gens || new Map()).values()) {
    for (const p of [...gg.stem, ...(gg.bar || []), ...gg.branches.flatMap((b) => b.path)]) add(p.x - 12, p.y - 12, 24, 24);
    add(gg.label.x, gg.label.y - 13, gg.label.w, 18);
  }
  for (const n of L.notes.values()) add(n.x, n.y, n.w, n.h);
  if (minX === Infinity) return { x: 0, y: 0, w: 0, h: 0, empty: true };
  return { x: minX, y: minY, w: maxX - minX, h: maxY - minY, empty: false };
}

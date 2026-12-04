// Disegno SVG del diagramma nelle due notazioni.
// Usa solo attributi di presentazione (niente CSS esterno) così lo stesso
// SVG funziona nell'editor, nelle anteprime e nei file esportati.

import { FONT, SIZES, measure, unit } from './geometry.js';
import { ENTITY_PALETTE, renderCrowEntity, renderCrowRelationship } from './crow.js';
import { t } from '../core/i18n.js';

function entityColors(e) {
  if (e.color && ENTITY_PALETTE[e.color] && e.color !== 'blue') {
    const [header, body] = ENTITY_PALETTE[e.color];
    return { header, body };
  }
  return { header: THEME.header, body: THEME.body };
}

export const THEME = {
  ink: '#1c2333',
  line: '#1c2333',
  header: '#a9c2e9',
  body: '#e8eef9',
  stroke: '#26344d',
  shadow: '#c3cbd9',
  diamond: '#ffffff',
  attrFill: '#ffffff',
  select: '#1f5fd6',
  muted: '#566079',
  notes: {
    yellow: ['#fff3a8', '#d3382c'],
    blue: ['#dce9ff', '#1f5fd6'],
    green: ['#ddf5e3', '#1d7a43'],
    pink: ['#fde4ef', '#b8336a'],
  },
};

export function esc(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
const f = (n) => Math.round(n * 10) / 10;

function text(x, y, str, { size = 14, weight = 400, anchor = 'start', fill = THEME.ink, style = 'normal', extra = '' } = {}) {
  return `<text x="${f(x)}" y="${f(y)}" font-family="${esc(FONT)}" font-size="${size}" font-weight="${weight}"${style !== 'normal' ? ` font-style="${style}"` : ''} text-anchor="${anchor}" fill="${fill}"${extra}>${esc(str)}</text>`;
}

function polyline(points, { stroke = THEME.line, width = 1.4, dash = '' } = {}) {
  const pts = points.map((p) => f(p.x) + ',' + f(p.y)).join(' ');
  return `<polyline points="${pts}" fill="none" stroke="${stroke}" stroke-width="${width}"${dash ? ` stroke-dasharray="${dash}"` : ''} stroke-linecap="round" stroke-linejoin="round"/>`;
}

function hitPath(rg) {
  const pts = [...rg.pathA, ...rg.pathB.slice().reverse()];
  return `<path d="M${pts.map((p) => f(p.x) + ',' + f(p.y)).join(' L')}" fill="none" stroke="transparent" stroke-width="14"/>`;
}

function line(a, b, { stroke = THEME.line, width = 1.4, dash = '' } = {}) {
  return `<line x1="${f(a.x)}" y1="${f(a.y)}" x2="${f(b.x)}" y2="${f(b.y)}" stroke="${stroke}" stroke-width="${width}"${dash ? ` stroke-dasharray="${dash}"` : ''} stroke-linecap="round"/>`;
}

function cards(rg) {
  return rg.cards.map((c) => text(c.x, c.y, c.value, { size: c.size, weight: 700, anchor: c.anchor })).join('');
}

// ---------------------------------------------------------------------
// Notazione a riquadri
// ---------------------------------------------------------------------
function boxEntity(e, g, opts) {
  const S = SIZES.box;
  const col = entityColors(e);
  let s = `<g data-kind="entity" data-id="${esc(e.id)}">`;
  s += `<rect x="${f(g.x + 3)}" y="${f(g.y + 3)}" width="${g.w}" height="${g.h}" fill="${THEME.shadow}"/>`;
  s += `<rect x="${f(g.x)}" y="${f(g.y)}" width="${g.w}" height="${g.h}" fill="${col.body}" stroke="${THEME.stroke}" stroke-width="1.2"/>`;
  s += `<rect x="${f(g.x)}" y="${f(g.y)}" width="${g.w}" height="${S.header}" fill="${col.header}" stroke="${THEME.stroke}" stroke-width="1.2"/>`;
  if (g.weak) s += `<rect x="${f(g.x + 3)}" y="${f(g.y + 3)}" width="${g.w - 6}" height="${g.h - 6}" fill="none" stroke="${THEME.stroke}" stroke-width="1"/>`;
  s += text(g.cx, g.y + S.header / 2 + 5.5, g.name, { size: S.nameSize, weight: 700, anchor: 'middle' });
  for (const row of g.rows) {
    s += boxRow(row, g.x, g.w, e.id, opts);
  }
  s += '</g>';
  return s;
}

function boxRow(row, x, w, ownerId, opts) {
  const S = SIZES.box;
  const a = row.attr;
  let s = `<g data-kind="attribute" data-id="${esc(a.id)}" data-owner="${esc(ownerId)}">`;
  if (opts.interactive) s += `<rect x="${f(x + 1)}" y="${f(row.y - S.row / 2)}" width="${w - 2}" height="${S.row}" fill="transparent"/>`;
  s += text(x + 12, row.y + 5, row.text, { size: S.attrSize, weight: a.pk ? 700 : 400, style: a.multi ? 'italic' : 'normal' });
  let right = x + w - 10;
  if (row.tag) {
    s += text(right, row.y + 4.5, row.tag, { size: S.tagSize, anchor: 'end', fill: THEME.muted });
    right -= measure(row.tag, S.tagSize) + 10;
  }
  if (row.type) s += text(right, row.y + 4.5, row.type, { size: S.tagSize, anchor: 'end', fill: THEME.muted });
  s += '</g>';
  return s;
}

function crowFoot(E, d) {
  const n = { x: -d.y, y: d.x };
  const T = { x: E.x + d.x * 16, y: E.y + d.y * 16 };
  const p1 = { x: E.x + n.x * 9, y: E.y + n.y * 9 };
  const p2 = { x: E.x - n.x * 9, y: E.y - n.y * 9 };
  return line(T, p1, { width: 1.3 }) + line(T, E, { width: 1.3 }) + line(T, p2, { width: 1.3 });
}

function triangle(cx, cy, dir, size = 6) {
  const n = { x: -dir.y, y: dir.x };
  const tip = { x: cx + dir.x * size, y: cy + dir.y * size };
  const b1 = { x: cx - dir.x * size * 0.8 + n.x * size * 0.85, y: cy - dir.y * size * 0.8 + n.y * size * 0.85 };
  const b2 = { x: cx - dir.x * size * 0.8 - n.x * size * 0.85, y: cy - dir.y * size * 0.8 - n.y * size * 0.85 };
  return `<polygon points="${f(tip.x)},${f(tip.y)} ${f(b1.x)},${f(b1.y)} ${f(b2.x)},${f(b2.y)}" fill="${THEME.ink}"/>`;
}

function boxRelationship(r, rg, opts) {
  const [a, b] = r.ends;
  let s = `<g data-kind="relationship" data-id="${esc(r.id)}">`;
  if (opts.interactive) s += hitPath(rg);
  s += polyline(rg.pathA, { dash: a.min === 1 ? '' : '7 5' });
  s += polyline(rg.pathB, { dash: b.min === 1 ? '' : '7 5' });
  if (b.max === 'N') s += crowFoot(rg.Ea, rg.da);
  if (a.max === 'N') s += crowFoot(rg.Eb, rg.db);

  // Cardinalità vicino a ogni entità: quante istanze di quell'entità per l'altra
  s += cards(rg);

  // Riquadro degli attributi dell'associazione
  if (rg.attrBox) {
    const box = rg.attrBox;
    s += line(rg.P, box.anchor, { width: 1.2 });
    s += `<circle cx="${f(rg.P.x)}" cy="${f(rg.P.y)}" r="3.6" fill="${THEME.ink}"/>`;
    s += `<g data-kind="relbox" data-id="${esc(r.id)}">`;
    s += `<rect x="${f(box.x + 3)}" y="${f(box.y + 3)}" width="${box.w}" height="${box.h}" fill="${THEME.shadow}"/>`;
    s += `<rect x="${f(box.x)}" y="${f(box.y)}" width="${box.w}" height="${box.h}" fill="${THEME.body}" stroke="${THEME.stroke}" stroke-width="1.2"/>`;
    s += `<rect x="${f(box.x)}" y="${f(box.y)}" width="${box.w}" height="14" fill="${THEME.header}" stroke="${THEME.stroke}" stroke-width="1.2"/>`;
    s += '</g>';
    for (const row of box.rows) s += boxRow(row, box.x, box.w, r.id, opts);
  }

  // Nome e freccia del verso di lettura
  if (r.name) {
    const L = rg.label;
    if (opts.interactive) s += `<rect x="${f(L.x - 4)}" y="${f(L.y - 15)}" width="${f(L.w + 8)}" height="21" fill="transparent"/>`;
    s += text(L.x, L.y, r.name, { size: SIZES.rel.labelSize, weight: 700 });
    s += triangle(L.x + L.textW + 10, L.y - 5, rg.arrow, 5.5);
  }
  s += '</g>';
  return s;
}

// ---------------------------------------------------------------------
// Notazione classica di Chen (rombi ed ellissi)
// ---------------------------------------------------------------------
function chenEntity(e, g) {
  const col = entityColors(e);
  let s = `<g data-kind="entity" data-id="${esc(e.id)}">`;
  s += `<rect x="${f(g.x)}" y="${f(g.y)}" width="${g.w}" height="${g.h}" fill="${col.body}" stroke="${THEME.stroke}" stroke-width="1.5"/>`;
  if (g.weak) s += `<rect x="${f(g.x + 4)}" y="${f(g.y + 4)}" width="${g.w - 8}" height="${g.h - 8}" fill="none" stroke="${THEME.stroke}" stroke-width="1.2"/>`;
  s += text(g.cx, g.cy + 5.5, g.name, { size: 15, weight: 700, anchor: 'middle' });
  s += '</g>';
  return s;
}

function chenRelationship(r, rg, model, opts) {
  const [a, b] = r.ends;
  const D = rg.diamond;
  let s = `<g data-kind="relationship" data-id="${esc(r.id)}">`;
  if (opts.interactive) s += hitPath(rg);
  s += polyline(rg.pathA, { width: 1.5 });
  s += polyline(rg.pathB, { width: 1.5 });

  s += cards(rg);

  const pts = (inset) => `${f(D.cx)},${f(D.y + inset)} ${f(D.x + D.w - inset * 1.6)},${f(D.cy)} ${f(D.cx)},${f(D.y + D.h - inset)} ${f(D.x + inset * 1.6)},${f(D.cy)}`;
  s += `<polygon points="${pts(0)}" fill="${THEME.diamond}" stroke="${THEME.stroke}" stroke-width="1.5"/>`;
  if (a.identifying || b.identifying) s += `<polygon points="${pts(5)}" fill="none" stroke="${THEME.stroke}" stroke-width="1.2"/>`;
  s += text(D.cx, D.cy + 5, r.name || '', { size: 13.5, weight: 700, anchor: 'middle' });
  s += '</g>';
  return s;
}

function chenAttribute(a, g) {
  let s = `<g data-kind="attribute" data-id="${esc(a.id)}" data-owner="${esc(g.ownerId)}">`;
  s += line(g.anchor, g.end, { width: 1.2 });
  s += `<ellipse cx="${f(g.cx)}" cy="${f(g.cy)}" rx="${g.rx}" ry="${g.ry}" fill="${THEME.attrFill}" stroke="${THEME.stroke}" stroke-width="1.3"/>`;
  if (a.multi) s += `<ellipse cx="${f(g.cx)}" cy="${f(g.cy)}" rx="${g.rx - 4}" ry="${g.ry - 4}" fill="none" stroke="${THEME.stroke}" stroke-width="1"/>`;
  s += text(g.cx, g.cy + 4.5, g.text, { size: 13, weight: a.pk ? 700 : 400, anchor: 'middle' });
  if (a.pk) {
    const w = measure(g.text, 13, 700);
    s += line({ x: g.cx - w / 2, y: g.cy + 7.5 }, { x: g.cx + w / 2, y: g.cy + 7.5 }, { width: 1.2 });
  }
  s += '</g>';
  return s;
}

// ---------------------------------------------------------------------
// Generalizzazioni
// ---------------------------------------------------------------------
function genSegments(gg) {
  return [gg.stem, gg.bar, ...gg.branches.map((b) => b.path)].filter(Boolean);
}

function generalization(gen, gg, notation, opts) {
  let s = `<g data-kind="generalization" data-id="${esc(gen.id)}">`;
  if (opts.interactive) {
    for (const seg of genSegments(gg)) s += `<path d="M${seg.map((p) => f(p.x) + ',' + f(p.y)).join(' L')}" fill="none" stroke="transparent" stroke-width="14"/>`;
  }
  const [P, H] = gg.stem;
  if (notation === 'chen') {
    // Cerchio con la lettera (d = disgiunta, o = sovrapposta), doppia linea se totale,
    // simbolo di sottoinsieme su ogni ramo verso le figlie
    if (gg.total) {
      const d = unit(H.x - P.x, H.y - P.y);
      const n = { x: -d.y * 2.2, y: d.x * 2.2 };
      s += line({ x: P.x + n.x, y: P.y + n.y }, { x: H.x + n.x, y: H.y + n.y }, { width: 1.3 });
      s += line({ x: P.x - n.x, y: P.y - n.y }, { x: H.x - n.x, y: H.y - n.y }, { width: 1.3 });
    } else {
      s += polyline(gg.stem, { width: 1.5 });
    }
    if (gg.bar) s += polyline(gg.bar, { width: 1.5 });
    for (const b of gg.branches) {
      s += polyline(b.path, { width: 1.5 });
      const [a, z] = b.path;
      const d = unit(z.x - a.x, z.y - a.y);
      const n = { x: -d.y, y: d.x };
      const m = { x: (a.x + z.x) / 2, y: (a.y + z.y) / 2 };
      const A = { x: m.x - d.x * 4 + n.x * 6, y: m.y - d.y * 4 + n.y * 6 };
      const B = { x: m.x - d.x * 4 - n.x * 6, y: m.y - d.y * 4 - n.y * 6 };
      const Q = { x: m.x + d.x * 9, y: m.y + d.y * 9 };
      s += `<path d="M${f(A.x)},${f(A.y)} Q${f(Q.x)},${f(Q.y)} ${f(B.x)},${f(B.y)}" fill="none" stroke="${THEME.line}" stroke-width="1.5" stroke-linecap="round"/>`;
    }
    const letter = t('editor.gen_letter_' + (gg.exclusive ? 'exclusive' : 'overlapping'));
    s += `<circle cx="${f(gg.hub.x)}" cy="${f(gg.hub.y)}" r="11" fill="${THEME.diamond}" stroke="${THEME.stroke}" stroke-width="1.5"/>`;
    s += text(gg.hub.x, gg.hub.y + 4.5, letter, { size: 13, weight: 700, anchor: 'middle' });
  } else {
    // Freccia verso il genitore: piena se la gerarchia è totale, vuota se parziale
    for (const seg of genSegments(gg)) s += polyline(seg, { width: 1.5 });
    const d = gg.dir;
    const n = { x: -d.y, y: d.x };
    const tip = P;
    const base = { x: tip.x - d.x * 14, y: tip.y - d.y * 14 };
    const b1 = { x: base.x + n.x * 7.5, y: base.y + n.y * 7.5 };
    const b2 = { x: base.x - n.x * 7.5, y: base.y - n.y * 7.5 };
    s += `<polygon points="${f(tip.x)},${f(tip.y)} ${f(b1.x)},${f(b1.y)} ${f(b2.x)},${f(b2.y)}" fill="${gg.total ? THEME.ink : '#ffffff'}" stroke="${THEME.ink}" stroke-width="1.4" stroke-linejoin="round"/>`;
    s += text(gg.label.x, gg.label.y, gg.label.text, { size: 12, weight: 700, fill: THEME.muted });
  }
  s += '</g>';
  return s;
}

// ---------------------------------------------------------------------
// Commenti
// ---------------------------------------------------------------------
function note(nt, g) {
  const [fill, stroke] = THEME.notes[nt.color] || THEME.notes.yellow;
  const S = SIZES.note;
  let s = `<g data-kind="note" data-id="${esc(nt.id)}">`;
  if (g.target && g.start) s += line(g.start, g.target, { stroke, width: 1.4 });
  s += `<rect x="${f(g.x)}" y="${f(g.y)}" width="${g.w}" height="${f(g.h)}" rx="7" fill="${fill}" stroke="${stroke}" stroke-width="1.5"/>`;
  s += `<text x="${f(g.x + S.pad)}" y="${f(g.y + S.pad + 11)}" font-family="${esc(FONT)}" font-size="${S.size}" fill="${THEME.ink}">`;
  g.lines.forEach((ln, i) => {
    s += `<tspan x="${f(g.x + S.pad)}" dy="${i === 0 ? 0 : S.line}">${esc(ln || ' ')}</tspan>`;
  });
  s += '</text></g>';
  return s;
}

// ---------------------------------------------------------------------
// Diagramma completo
// ---------------------------------------------------------------------
export function renderDiagram(model, L, opts = {}) {
  const o = { interactive: false, ...opts };
  let rels = '';
  let ents = '';
  let attrs = '';
  let notes = '';
  for (const r of model.relationships) {
    const rg = L.rels.get(r.id);
    if (!rg) continue;
    if (L.notation === 'crow') rels += renderCrowRelationship(r, rg, o);
    else rels += L.notation === 'chen' ? chenRelationship(r, rg, model, o) : boxRelationship(r, rg, o);
  }
  for (const e of model.entities) {
    const g = L.entities.get(e.id);
    if (!g) continue;
    if (L.notation === 'crow') ents += renderCrowEntity(e, g, o);
    else ents += L.notation === 'chen' ? chenEntity(e, g) : boxEntity(e, g, o);
  }
  if (L.notation === 'chen') {
    const all = [...model.entities.flatMap((e) => e.attributes), ...model.relationships.flatMap((r) => r.attributes)];
    for (const a of all) {
      const g = L.attrs.get(a.id);
      if (g && g.kind === 'ellipse') attrs += chenAttribute(a, g);
    }
  }
  let gens = '';
  for (const gen of model.generalizations || []) {
    const gg = L.gens && L.gens.get(gen.id);
    if (gg) gens += generalization(gen, gg, L.notation, o);
  }
  for (const nt of model.notes) {
    const g = L.notes.get(nt.id);
    if (g) notes += note(nt, g);
  }
  return `<g class="layer-attrs">${attrs}</g><g class="layer-rels">${rels}</g><g class="layer-gens">${gens}</g><g class="layer-entities">${ents}</g><g class="layer-notes">${notes}</g>`;
}

/** Bordo di selezione attorno agli elementi selezionati */
export function renderSelection(model, L, selection) {
  let s = '';
  const outline = (x, y, w, h, r = 4) => `<rect x="${f(x - 5)}" y="${f(y - 5)}" width="${f(w + 10)}" height="${f(h + 10)}" rx="${r}" fill="none" stroke="${THEME.select}" stroke-width="1.6" stroke-dasharray="5 4" pointer-events="none"/>`;
  for (const key of selection) {
    const [kind, id] = key.split(':');
    if (kind === 'entity') {
      const g = L.entities.get(id);
      if (g) s += outline(g.x, g.y, g.w, g.h);
    } else if (kind === 'relationship') {
      const rg = L.rels.get(id);
      if (!rg) continue;
      if (rg.bbox) s += outline(rg.bbox.x, rg.bbox.y, rg.bbox.w, rg.bbox.h);
      if (!rg.diamond && !rg.junction) s += `<circle data-kind="rel-handle" data-id="${esc(id)}" cx="${f(rg.P.x)}" cy="${f(rg.P.y)}" r="6" fill="#fff" stroke="${THEME.select}" stroke-width="2" style="cursor:move"/>`;
      if (rg.attrBox) s += outline(rg.attrBox.x, rg.attrBox.y, rg.attrBox.w, rg.attrBox.h, 2);
    } else if (kind === 'attribute') {
      const g = L.attrs.get(id);
      if (g) s += outline(g.x, g.y, g.w, g.h, g.kind === 'ellipse' ? 16 : 2);
    } else if (kind === 'generalization') {
      const gg = L.gens && L.gens.get(id);
      if (!gg) continue;
      for (const seg of genSegments(gg)) {
        s += `<polyline points="${seg.map((p) => f(p.x) + ',' + f(p.y)).join(' ')}" fill="none" stroke="${THEME.select}" stroke-width="5" stroke-opacity="0.25" stroke-linecap="round" pointer-events="none"/>`;
      }
      s += `<circle data-kind="gen-handle" data-id="${esc(id)}" cx="${f(gg.hub.x)}" cy="${f(gg.hub.y)}" r="6.5" fill="#fff" stroke="${THEME.select}" stroke-width="2" style="cursor:move"/>`;
    } else if (kind === 'note') {
      const g = L.notes.get(id);
      if (g) {
        s += outline(g.x, g.y, g.w, g.h, 8);
        s += `<rect data-kind="note-resize" data-id="${esc(id)}" x="${f(g.x + g.w - 2)}" y="${f(g.y + g.h / 2 - 9)}" width="8" height="18" rx="2" fill="#fff" stroke="${THEME.select}" stroke-width="1.6" style="cursor:ew-resize"/>`;
      }
    }
  }
  return s;
}

/** SVG completo e autonomo (esportazione e anteprime) */
/**
 * Disegno come SVG autonomo (esportazioni, anteprime).
 * signature: { text, url } aggiunge in basso a destra la firma "Creato con ERtoSQL.com"
 * (nell'SVG è anche un link).
 */
export function standaloneSVG(model, L, { padding = 30, background = '#ffffff', fontCss = '', maxWidth = 0, signature = null } = {}) {
  const b = L.bounds.empty ? { x: 0, y: 0, w: 400, h: 200 } : L.bounds;
  const x = Math.floor(b.x - padding);
  const y = Math.floor(b.y - padding);
  const sigH = signature ? 20 : 0;
  const w = Math.ceil(b.w + padding * 2);
  const h = Math.ceil(b.h + padding * 2) + sigH;
  let width = w;
  let height = h;
  if (maxWidth && w > maxWidth) {
    width = maxWidth;
    height = Math.round((h * maxWidth) / w);
  }
  const style = fontCss ? `<defs><style>${fontCss}</style></defs>` : '';
  return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="${x} ${y} ${w} ${h}">${style}`
    + (background ? `<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="${background}"/>` : '')
    + renderDiagram(model, L, { interactive: false })
    + (signature ? signatureSVG(signature, x + w - 12, y + h - 10) : '')
    + '</svg>';
}

function signatureSVG({ text, url }, x, y) {
  const label = `<text x="${x}" y="${y}" text-anchor="end" font-family="${esc(FONT)}" font-size="11" fill="#7d879b">${esc(text)}</text>`;
  return url ? `<a href="${esc(url)}" target="_blank">${label}</a>` : label;
}

export { unit };

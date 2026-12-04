// Area di disegno: rendering, zoom, spostamento e strumenti.

import { computeLayout } from '../render/geometry.js';
import { renderDiagram, renderSelection, THEME } from '../render/svg.js';
import {
  newEntity, newRelationship, newAttribute, newNote, newGeneralization, nextName,
  findEntity, findRelationship, findNote, findAttribute, findGeneralization, renameEntity, defaultKeyName,
  parentGeneralization, childGeneralizations, isAncestor,
} from '../core/model.js';
import { guessType } from '../core/types.js';
import { t } from '../core/i18n.js';
import { toast } from '../ui/dom.js';

const SVGNS = 'http://www.w3.org/2000/svg';
const GRID = 20;

export class Canvas {
  constructor({ wrap, store, readOnly = false, pageScroll = false, onToolChange, onCreated }) {
    this.wrap = wrap;
    this.store = store;
    this.readOnly = readOnly;
    // incorporato in un'altra pagina: la rotella senza Ctrl fa scorrere quella pagina
    this.pageScroll = pageScroll;
    this.onToolChange = onToolChange || (() => {});
    this.onCreated = onCreated || (() => {});
    this.view = { x: 0, y: 0, k: 1 };
    this.tool = 'select';
    this.snap = true;
    this.layout = null;
    this.drag = null;
    this.pending = null; // origine dell'associazione (o genitore della gerarchia) in creazione
    this.pointerWorld = null;
    this.pointers = new Map();
    this.pinch = null;
    this.frame = 0;

    this.svg = document.createElementNS(SVGNS, 'svg');
    this.svg.setAttribute('class', 'canvas-svg');
    this.svg.setAttribute('role', 'img');
    this.viewport = document.createElementNS(SVGNS, 'g');
    this.diagram = document.createElementNS(SVGNS, 'g');
    this.overlay = document.createElementNS(SVGNS, 'g');
    this.viewport.append(this.diagram, this.overlay);
    this.svg.append(this.viewport);
    wrap.append(this.svg);

    this.bindEvents();
    this.applyView();

    // Finché l'utente non sposta la vista, il diagramma resta adattato all'area visibile
    this.userMoved = false;
    this.fitted = false;
    if (typeof ResizeObserver !== 'undefined') {
      let last = '';
      new ResizeObserver(() => {
        const r = this.wrap.getBoundingClientRect();
        const key = Math.round(r.width) + 'x' + Math.round(r.height);
        if (key === last) return;
        last = key;
        // Tastiera aperta per scrivere nel pannello: il foglio si restringe solo per poco, il disegno non cambia zoom
        const typing = document.activeElement && document.activeElement.matches && document.activeElement.matches('input, textarea, select')
          && !this.wrap.contains(document.activeElement);
        if (typing) return;
        if (this.fitted && !this.userMoved) this.fit(this.lastFitMax || 1.2);
      }).observe(this.wrap);
    }
  }

  // ---------------------------------------------------------------
  // Disegno
  // ---------------------------------------------------------------
  render() {
    const model = this.store.model;
    this.layout = computeLayout(model);
    this.diagram.innerHTML = renderDiagram(model, this.layout, { interactive: !this.readOnly });
    this.renderOverlay();
  }

  scheduleRender() {
    if (this.frame) return;
    this.frame = requestAnimationFrame(() => {
      this.frame = 0;
      this.render();
    });
  }

  renderOverlay() {
    if (!this.layout) return;
    let s = this.readOnly ? '' : renderSelection(this.store.model, this.layout, this.store.selection);
    if (this.pending && this.pointerWorld) {
      const g = this.layout.entities.get(this.pending);
      if (g) {
        s += `<line x1="${g.cx}" y1="${g.cy}" x2="${this.pointerWorld.x}" y2="${this.pointerWorld.y}" stroke="${THEME.select}" stroke-width="2" stroke-dasharray="6 5" pointer-events="none"/>`;
        s += `<rect x="${g.x - 5}" y="${g.y - 5}" width="${g.w + 10}" height="${g.h + 10}" rx="4" fill="none" stroke="${THEME.select}" stroke-width="2" pointer-events="none"/>`;
      }
    }
    if (this.drag && this.drag.type === 'marquee' && this.drag.rect) {
      const r = this.drag.rect;
      s += `<rect x="${r.x}" y="${r.y}" width="${r.w}" height="${r.h}" fill="rgba(31,95,214,0.08)" stroke="${THEME.select}" stroke-width="${1 / this.view.k}" pointer-events="none"/>`;
    }
    this.overlay.innerHTML = s;
  }

  applyView() {
    const { x, y, k } = this.view;
    this.viewport.setAttribute('transform', `translate(${x},${y}) scale(${k})`);
    const size = GRID * k;
    this.wrap.style.backgroundSize = `${size}px ${size}px, ${size}px ${size}px, ${size * 5}px ${size * 5}px, ${size * 5}px ${size * 5}px`;
    this.wrap.style.backgroundPosition = `${x}px ${y}px, ${x}px ${y}px, ${x}px ${y}px, ${x}px ${y}px`;
    this.wrap.dispatchEvent(new CustomEvent('viewchange', { detail: { ...this.view } }));
  }

  toWorld(clientX, clientY) {
    const r = this.svg.getBoundingClientRect();
    return { x: (clientX - r.left - this.view.x) / this.view.k, y: (clientY - r.top - this.view.y) / this.view.k };
  }

  toScreen(x, y) {
    return { x: x * this.view.k + this.view.x, y: y * this.view.k + this.view.y };
  }

  zoomAt(clientX, clientY, factor) {
    const r = this.svg.getBoundingClientRect();
    const px = clientX - r.left;
    const py = clientY - r.top;
    const k = Math.min(3, Math.max(0.2, this.view.k * factor));
    const f = k / this.view.k;
    this.view.x = px - (px - this.view.x) * f;
    this.view.y = py - (py - this.view.y) * f;
    this.view.k = k;
    this.applyView();
  }

  zoomBy(factor) {
    this.userMoved = true;
    const r = this.svg.getBoundingClientRect();
    this.zoomAt(r.left + r.width / 2, r.top + r.height / 2, factor);
  }

  fit(maxK = 1.2) {
    this.fitted = true;
    this.lastFitMax = maxK;
    if (!this.layout) this.render();
    const b = this.layout.bounds;
    const r = this.svg.getBoundingClientRect();
    if (b.empty || !r.width) {
      this.view = { x: r.width / 2, y: r.height / 3, k: 1 };
      this.applyView();
      return;
    }
    const pad = 50;
    const k = Math.max(0.2, Math.min(maxK, (r.width - pad * 2) / b.w, (r.height - pad * 2) / b.h));
    this.view.k = k;
    this.view.x = (r.width - b.w * k) / 2 - b.x * k;
    this.view.y = (r.height - b.h * k) / 2 - b.y * k;
    this.applyView();
  }

  /** Centro della vista in coordinate del disegno */
  viewCenter() {
    const r = this.svg.getBoundingClientRect();
    return this.toWorld(r.left + r.width / 2, r.top + r.height / 2);
  }

  setTool(tool) {
    this.tool = tool;
    this.pending = null;
    this.wrap.dataset.tool = tool;
    this.renderOverlay();
    this.onToolChange(tool);
  }

  snapV(v) {
    return this.snap ? Math.round(v / 10) * 10 : Math.round(v);
  }

  // ---------------------------------------------------------------
  // Eventi
  // ---------------------------------------------------------------
  bindEvents() {
    const svg = this.svg;
    svg.addEventListener('pointerdown', (ev) => this.onPointerDown(ev));
    svg.addEventListener('pointermove', (ev) => this.onPointerMove(ev));
    svg.addEventListener('pointerup', (ev) => this.onPointerUp(ev));
    svg.addEventListener('pointercancel', (ev) => this.onPointerUp(ev));
    svg.addEventListener('dblclick', (ev) => this.onDoubleClick(ev));
    svg.addEventListener('wheel', (ev) => this.onWheel(ev), { passive: false });
    svg.addEventListener('contextmenu', (ev) => { if (this.pending) { ev.preventDefault(); this.pending = null; this.renderOverlay(); } });
    window.addEventListener('resize', () => this.applyView());
  }

  hit(ev) {
    const el = ev.target && ev.target.closest ? ev.target.closest('[data-kind]') : null;
    if (!el) return null;
    return { kind: el.dataset.kind, id: el.dataset.id, owner: el.dataset.owner || null, entity: el.dataset.entity || null };
  }

  onWheel(ev) {
    if (this.pageScroll && !(ev.ctrlKey || ev.metaKey)) return;
    ev.preventDefault();
    this.userMoved = true;
    if (ev.ctrlKey || ev.metaKey) {
      this.zoomAt(ev.clientX, ev.clientY, Math.exp(-ev.deltaY * 0.01));
    } else {
      const mult = ev.deltaMode === 1 ? 16 : 1;
      const dx = ev.shiftKey && !ev.deltaX ? ev.deltaY : ev.deltaX;
      const dy = ev.shiftKey && !ev.deltaX ? 0 : ev.deltaY;
      this.view.x -= dx * mult;
      this.view.y -= dy * mult;
      this.applyView();
    }
  }

  onPointerDown(ev) {
    if (ev.button === 2) return;
    this.pointers.set(ev.pointerId, { x: ev.clientX, y: ev.clientY });
    if (this.pointers.size === 2) {
      const [a, b] = [...this.pointers.values()];
      this.pinch = { dist: Math.hypot(a.x - b.x, a.y - b.y), k: this.view.k };
      this.drag = null;
      return;
    }
    const world = this.toWorld(ev.clientX, ev.clientY);
    const hit = this.hit(ev);
    const middle = ev.button === 1;

    if (this.readOnly || middle) {
      this.startDrag(ev, { type: 'pan', vx: this.view.x, vy: this.view.y });
      return;
    }

    const store = this.store;
    const model = store.model;
    this.userMoved = true;

    // Strumenti di creazione
    if (this.tool === 'entity') {
      if (hit && hit.kind === 'entity' || this.insideShape(world)) {
        // clic su un'entità che c'è già: la si seleziona invece di crearne un'altra sopra
        this.setTool('select');
      } else {
        const e = newEntity(nextName(model.entities, t('editor.default_entity')), this.snapV(world.x), this.snapV(world.y));
        model.entities.push(e);
        store.select('entity:' + e.id);
        store.commit();
        this.setTool('select');
        this.onCreated('entity', e.id);
        return;
      }
    }
    if (this.tool === 'note') {
      let target = null;
      let x = world.x;
      let y = world.y;
      if (hit && ['entity', 'relationship', 'attribute', 'relbox', 'generalization'].includes(hit.kind)) {
        target = { kind: hit.kind === 'relbox' ? 'relationship' : hit.kind, id: hit.id };
        x = world.x - 260;
        y = world.y - 130;
      }
      const n = newNote(t('editor.default_note'), this.snapV(x), this.snapV(y), target);
      model.notes.push(n);
      store.select('note:' + n.id);
      store.commit();
      this.setTool('select');
      this.onCreated('note', n.id);
      return;
    }
    if (this.tool === 'relationship') {
      if (hit && (hit.kind === 'entity' || (hit.kind === 'attribute' && (hit.entity || findEntity(model, hit.owner))))) {
        const entityId = hit.kind === 'entity' ? hit.id : (hit.entity || hit.owner);
        if (!this.pending) {
          this.pending = entityId;
          this.pointerWorld = world;
          this.renderOverlay();
          this.onToolChange(this.tool, { pending: true });
        } else {
          const r = newRelationship(nextName(model.relationships, t('editor.default_relationship')), this.pending, entityId);
          // In un'associazione ricorsiva nessun lato è obbligatorio per default
          if (this.pending === entityId) r.ends[1].min = 0;
          model.relationships.push(r);
          this.pending = null;
          store.select('relationship:' + r.id);
          store.commit();
          this.setTool('select');
          this.onCreated('relationship', r.id);
        }
      } else {
        this.pending = null;
        this.renderOverlay();
        this.onToolChange(this.tool, { pending: false });
      }
      return;
    }
    if (this.tool === 'generalization') {
      const entityId = hit && (hit.kind === 'entity' ? hit.id : (hit.kind === 'attribute' ? (hit.entity || (findEntity(model, hit.owner) && hit.owner)) : null));
      if (!entityId) {
        this.pending = null;
        this.renderOverlay();
        this.onToolChange(this.tool, { pending: false });
        return;
      }
      if (!this.pending) {
        this.pending = entityId;
        this.pointerWorld = world;
        this.renderOverlay();
        this.onToolChange(this.tool, { pending: true });
        return;
      }
      const parentId = this.pending;
      const name = (id) => { const e = findEntity(model, id); return (e && e.name) || '?'; };
      if (entityId === parentId) return;
      const up = parentGeneralization(model, entityId);
      if (up) {
        if (up.parent !== parentId) toast(t('editor.gen_already_child', { child: name(entityId), parent: name(up.parent) }), 'error');
        return;
      }
      if (isAncestor(model, entityId, parentId)) {
        toast(t('editor.gen_cycle', { child: name(entityId), parent: name(parentId) }), 'error');
        return;
      }
      let gen = childGeneralizations(model, parentId)[0];
      if (gen) gen.children.push(entityId);
      else {
        gen = newGeneralization(parentId, [entityId]);
        model.generalizations.push(gen);
      }
      store.select('generalization:' + gen.id);
      store.commit();
      // si resta nello strumento: altri clic aggiungono altre figlie allo stesso genitore
      this.renderOverlay();
      this.onToolChange(this.tool, { pending: true, more: true });
      return;
    }
    if (this.tool === 'attribute') {
      let owner = null;
      let ownerKind = null;
      if (hit) {
        if (hit.kind === 'entity') { owner = findEntity(model, hit.id); ownerKind = 'entity'; }
        else if (hit.kind === 'relationship' || hit.kind === 'relbox') { owner = findRelationship(model, hit.id); ownerKind = 'relationship'; }
        else if (hit.kind === 'attribute') {
          const f = findAttribute(model, hit.id);
          if (f) { owner = f.owner; ownerKind = f.ownerKind; }
        }
      }
      if (owner) {
        const a = this.addAttribute(owner, ownerKind);
        store.select('attribute:' + a.id);
        store.commit();
        this.onCreated('attribute', a.id);
      }
      return;
    }

    // Strumento di selezione
    if (!hit) {
      if (ev.shiftKey) {
        this.startDrag(ev, { type: 'marquee', start: world, rect: null, base: [...store.selection] });
      } else {
        this.startDrag(ev, { type: 'pan', vx: this.view.x, vy: this.view.y, clickClears: true });
      }
      return;
    }

    const add = ev.shiftKey || ev.ctrlKey || ev.metaKey;
    const key = (kind, id) => kind + ':' + id;

    switch (hit.kind) {
      case 'rel-handle': {
        const r = findRelationship(model, hit.id);
        if (r) this.startDrag(ev, { type: 'relP', rel: r, start: world });
        return;
      }
      case 'gen-handle': {
        const g = findGeneralization(model, hit.id);
        if (g) this.startDrag(ev, { type: 'genP', gen: g });
        return;
      }
      case 'generalization': {
        const g = findGeneralization(model, hit.id);
        if (!g) return;
        store.select(key('generalization', hit.id), { toggle: add });
        this.startDrag(ev, { type: 'genP', gen: g });
        return;
      }
      case 'note-resize': {
        const n = findNote(model, hit.id);
        if (n) this.startDrag(ev, { type: 'noteResize', note: n });
        return;
      }
      case 'entity':
      case 'note': {
        const k = key(hit.kind, hit.id);
        if (add) store.select(k, { toggle: true });
        else if (!store.isSelected(k)) store.select(k);
        this.startMove(ev, world);
        return;
      }
      case 'attribute': {
        const f = findAttribute(model, hit.id);
        if (!f) return;
        store.select(key('attribute', hit.id), { toggle: add });
        if (hit.entity) {
          // notazione a zampa di gallina: la riga appartiene alla tabella dell'entità
          const ent = findEntity(model, hit.entity);
          if (ent) this.startMove(ev, world, [{ kind: 'entity', ref: ent }]);
        } else if (this.layout.notation === 'chen') {
          this.startDrag(ev, { type: 'attr', attr: f.attr, ownerKind: f.ownerKind, owner: f.owner, start: world });
        } else if (f.ownerKind === 'entity') {
          this.startMove(ev, world, [{ kind: 'entity', ref: f.owner }]);
        } else {
          this.startRelBoxDrag(ev, f.owner, world);
        }
        return;
      }
      case 'relationship': {
        const r = findRelationship(model, hit.id);
        if (!r) return;
        store.select(key('relationship', hit.id), { toggle: add });
        this.startDrag(ev, { type: 'relP', rel: r, start: world });
        return;
      }
      case 'relbox': {
        const r = findRelationship(model, hit.id);
        if (!r) return;
        store.select(key('relationship', hit.id), { toggle: add });
        this.startRelBoxDrag(ev, r, world);
        return;
      }
      default:
    }
  }

  addAttribute(owner, ownerKind) {
    let name;
    let pk = false;
    if (ownerKind === 'entity' && !owner.attributes.length) {
      name = defaultKeyName(t('editor.default_pk'), owner.name);
      pk = true;
    } else {
      name = nextName(owner.attributes, t('editor.default_attribute'));
    }
    const a = newAttribute(name, { pk });
    a.type = guessType(name, pk);
    owner.attributes.push(a);
    return a;
  }

  startDrag(ev, drag) {
    this.drag = { ...drag, pointerId: ev.pointerId, sx: ev.clientX, sy: ev.clientY, moved: false };
    try { this.svg.setPointerCapture(ev.pointerId); } catch (e) { /* ignorato */ }
  }

  startMove(ev, world, explicit) {
    const model = this.store.model;
    const items = [];
    if (explicit) items.push(...explicit);
    else {
      for (const k of this.store.selection) {
        const [kind, id] = k.split(':');
        if (kind === 'entity') { const e = findEntity(model, id); if (e) items.push({ kind, ref: e }); }
        if (kind === 'note') { const n = findNote(model, id); if (n) items.push({ kind, ref: n }); }
      }
    }
    const moving = new Set(items.filter((i) => i.kind === 'entity').map((i) => i.ref.id));
    // le associazioni posizionate a mano seguono le entità spostate
    for (const r of model.relationships) {
      if (r.x === null || r.x === undefined) continue;
      if (moving.has(r.ends[0].entity) && moving.has(r.ends[1].entity)) items.push({ kind: 'relationship', ref: r });
    }
    for (const g of model.generalizations || []) {
      if (g.x === null || g.x === undefined) continue;
      if (moving.has(g.parent) && g.children.every((c) => moving.has(c))) items.push({ kind: 'generalization', ref: g });
    }
    for (const it of items) {
      it.x0 = it.ref.x;
      it.y0 = it.ref.y;
    }
    this.startDrag(ev, { type: 'move', items, start: world });
  }

  startRelBoxDrag(ev, rel, world) {
    const rg = this.layout.rels.get(rel.id);
    if (!rg || !rg.attrBox) return;
    this.startDrag(ev, {
      type: 'relbox', rel, start: world,
      dx0: rg.attrBox.cx - rg.P.x, dy0: rg.attrBox.cy - rg.P.y, P: { ...rg.P },
    });
  }

  onPointerMove(ev) {
    if (this.pointers.has(ev.pointerId)) this.pointers.set(ev.pointerId, { x: ev.clientX, y: ev.clientY });
    if (this.pinch && this.pointers.size === 2) {
      const [a, b] = [...this.pointers.values()];
      const dist = Math.hypot(a.x - b.x, a.y - b.y);
      const target = this.pinch.k * (dist / (this.pinch.dist || 1));
      this.zoomAt((a.x + b.x) / 2, (a.y + b.y) / 2, target / this.view.k);
      return;
    }
    const world = this.toWorld(ev.clientX, ev.clientY);
    this.pointerWorld = world;
    if (this.pending) this.renderOverlay();
    const d = this.drag;
    if (!d || d.pointerId !== ev.pointerId) return;
    const dist = Math.hypot(ev.clientX - d.sx, ev.clientY - d.sy);
    if (!d.moved && dist < 4) return;
    d.moved = true;

    switch (d.type) {
      case 'pan':
        this.userMoved = true;
        this.view.x = d.vx + (ev.clientX - d.sx);
        this.view.y = d.vy + (ev.clientY - d.sy);
        this.applyView();
        return;
      case 'marquee': {
        const x = Math.min(d.start.x, world.x);
        const y = Math.min(d.start.y, world.y);
        d.rect = { x, y, w: Math.abs(world.x - d.start.x), h: Math.abs(world.y - d.start.y) };
        const keys = new Set(d.base);
        const inside = (g) => g.x < x + d.rect.w && g.x + g.w > x && g.y < y + d.rect.h && g.y + g.h > y;
        for (const [id, g] of this.layout.entities) if (inside(g)) keys.add('entity:' + id);
        for (const [id, g] of this.layout.notes) if (inside(g)) keys.add('note:' + id);
        this.store.selection = keys;
        this.store.primary = [...keys].pop() || null;
        this.renderOverlay();
        return;
      }
      case 'move': {
        const dx = world.x - d.start.x;
        const dy = world.y - d.start.y;
        for (const it of d.items) {
          it.ref.x = this.snapV(it.x0 + dx);
          it.ref.y = this.snapV(it.y0 + dy);
        }
        this.store.preview({ source: 'canvas', drag: true });
        return;
      }
      case 'relP':
        d.rel.x = this.snapV(world.x);
        d.rel.y = this.snapV(world.y);
        this.store.preview({ source: 'canvas', drag: true });
        return;
      case 'genP':
        d.gen.x = this.snapV(world.x);
        d.gen.y = this.snapV(world.y);
        this.store.preview({ source: 'canvas', drag: true });
        return;
      case 'attr': {
        const rg = d.ownerKind === 'entity' ? this.layout.entities.get(d.owner.id) : this.layout.rels.get(d.owner.id);
        const c = d.ownerKind === 'entity' ? { x: rg.cx, y: rg.cy } : rg.P;
        d.attr.dx = Math.round(world.x - c.x);
        d.attr.dy = Math.round(world.y - c.y);
        this.store.preview({ source: 'canvas', drag: true });
        return;
      }
      case 'relbox':
        d.rel.attrBox = {
          dx: Math.round(d.dx0 + world.x - d.start.x),
          dy: Math.round(d.dy0 + world.y - d.start.y),
        };
        this.store.preview({ source: 'canvas', drag: true });
        return;
      case 'noteResize':
        d.note.w = Math.max(120, Math.min(600, Math.round(world.x - d.note.x)));
        this.store.preview({ source: 'canvas', drag: true });
        return;
      default:
    }
  }

  onPointerUp(ev) {
    this.pointers.delete(ev.pointerId);
    if (this.pinch) {
      if (this.pointers.size < 2) this.pinch = null;
      return;
    }
    const d = this.drag;
    if (!d || d.pointerId !== ev.pointerId) return;
    this.drag = null;
    try { this.svg.releasePointerCapture(ev.pointerId); } catch (e) { /* ignorato */ }
    if (d.type === 'pan') {
      if (!d.moved && d.clickClears) this.store.clearSelection();
      return;
    }
    if (d.type === 'marquee') {
      this.store.emit('selection', {});
      this.renderOverlay();
      return;
    }
    if (d.moved) this.store.commit({ source: 'canvas' });
  }

  /**
   * Elemento sotto il puntatore. Durante un trascinamento il foglio "cattura"
   * il puntatore, quindi click e doppio clic arrivano al foglio intero e non
   * all'entità: in quel caso si guarda che cosa c'è davvero in quel punto.
   */
  hitAt(ev) {
    const direct = this.hit(ev);
    if (direct) return direct;
    const under = typeof document.elementFromPoint === 'function' ? document.elementFromPoint(ev.clientX, ev.clientY) : null;
    if (!under || !this.svg.contains(under)) return null;
    return this.hit({ target: under });
  }

  /** Vero se il punto (coordinate del foglio) cade dentro un'entità o un commento */
  insideShape(world) {
    const L = this.layout;
    if (!L) return false;
    const inside = (g) => g && world.x >= g.x && world.x <= g.x + g.w && world.y >= g.y && world.y <= g.y + g.h;
    for (const g of L.entities.values()) if (inside(g)) return true;
    for (const g of L.notes.values()) if (inside(g)) return true;
    return false;
  }

  onDoubleClick(ev) {
    if (this.readOnly) return;
    const hit = this.hitAt(ev);
    const model = this.store.model;
    if (!hit) {
      if (this.tool !== 'select') return;
      const world = this.toWorld(ev.clientX, ev.clientY);
      // il doppio clic su uno spazio vuoto crea un'entità, mai sopra a una che c'è già
      if (this.insideShape(world)) return;
      const e = newEntity(nextName(model.entities, t('editor.default_entity')), this.snapV(world.x), this.snapV(world.y));
      model.entities.push(e);
      this.store.select('entity:' + e.id);
      this.store.commit();
      this.onCreated('entity', e.id);
      return;
    }
    // Riquadri e tabelle: doppio clic nella parte degli attributi, dove non c'è
    // un attributo, = nuovo attributo da scrivere subito (sul titolo resta il nome)
    if (hit.kind === 'entity' && this.layout && this.layout.notation !== 'chen') {
      const g = this.layout.entities.get(hit.id);
      const world = this.toWorld(ev.clientX, ev.clientY);
      const head = this.layout.notation === 'crow' ? 26 : 34;
      const ent = findEntity(model, hit.id);
      if (g && ent && world.y > g.y + head) {
        const a = this.addAttribute(ent, 'entity');
        this.store.select('attribute:' + a.id);
        this.inlineEdit('attribute', a.id, { fresh: true });
        return;
      }
    }
    const kind = hit.kind === 'relbox' ? 'relationship' : hit.kind;
    if (['entity', 'relationship', 'attribute', 'note'].includes(kind)) this.inlineEdit(kind, hit.id);
  }

  // ---------------------------------------------------------------
  // Modifica del testo direttamente sul foglio
  // ---------------------------------------------------------------
  /**
   * @param {{fresh?: boolean}} opts fresh: attributo appena aggiunto e non ancora
   *   salvato; con Esc (o nome vuoto) sparisce senza lasciare traccia nella cronologia
   */
  inlineEdit(kind, id, opts = {}) {
    this.render();
    const L = this.layout;
    const model = this.store.model;
    let rect = null;
    let target = null;
    let value = '';
    let multiline = false;
    if (kind === 'entity') {
      target = findEntity(model, id);
      const g = L.entities.get(id);
      if (!target || !g) return;
      rect = L.notation === 'chen' ? { x: g.x, y: g.y, w: g.w, h: g.h } : { x: g.x, y: g.y, w: g.w, h: L.notation === 'crow' ? 26 : 34 };
      value = target.name;
    } else if (kind === 'relationship') {
      target = findRelationship(model, id);
      const rg = L.rels.get(id);
      if (!target || !rg) return;
      if (rg.diamond) rect = { x: rg.diamond.x + 10, y: rg.P.y - 15, w: rg.diamond.w - 20, h: 30 };
      else if (rg.junction) rect = { x: rg.junction.x, y: rg.junction.y, w: rg.junction.w, h: 26 };
      else rect = { x: rg.P.x - 80, y: rg.label ? rg.label.y - 19 : rg.P.y - 15, w: 160, h: 28 };
      value = target.name;
    } else if (kind === 'attribute') {
      const f = findAttribute(model, id);
      const g = L.attrs.get(id);
      if (!f || !g) return;
      target = f.attr;
      rect = { x: g.x, y: g.y, w: Math.max(g.w, 140), h: g.h };
      value = target.name;
    } else if (kind === 'note') {
      target = findNote(model, id);
      const g = L.notes.get(id);
      if (!target || !g) return;
      rect = { x: g.x, y: g.y, w: g.w, h: Math.max(g.h, 70) };
      value = target.text;
      multiline = true;
    }
    if (!rect || !target) return;
    const p = this.toScreen(rect.x, rect.y);
    const input = document.createElement(multiline ? 'textarea' : 'input');
    input.className = 'inline-edit' + (multiline ? ' inline-edit-note' : '');
    input.value = value;
    input.setAttribute('aria-label', t('editor.inline_edit'));
    Object.assign(input.style, {
      left: p.x + 'px', top: p.y + 'px',
      width: rect.w * this.view.k + 'px', height: rect.h * this.view.k + 'px',
      fontSize: Math.max(12, 14 * this.view.k) + 'px',
    });
    let done = false;
    const finish = (save) => {
      if (done) return;
      done = true;
      const v = input.value;
      input.remove();
      if (opts.fresh && kind === 'attribute' && (!save || !v.trim())) {
        const f = findAttribute(this.store.model, id);
        if (f) {
          f.owner.attributes = f.owner.attributes.filter((a) => a.id !== id);
          this.store.select(f.ownerKind + ':' + f.owner.id);
          this.render();
        }
        return;
      }
      if (!save) return;
      if (kind === 'note') target.text = v.slice(0, 2000);
      else if (kind === 'entity') renameEntity(target, v.trim().slice(0, 100), t('editor.default_pk'));
      else {
        target.name = v.trim().slice(0, 100);
        if (kind === 'attribute' && target.typeAuto) target.type = guessType(target.name, target.pk);
      }
      this.store.commit({ source: 'inline' });
      this.svg.focus && this.wrap.focus();
    };
    input.addEventListener('keydown', (ev) => {
      ev.stopPropagation();
      if (ev.key === 'Escape') finish(false);
      else if (ev.key === 'Enter' && (!multiline || ev.ctrlKey || ev.metaKey)) { ev.preventDefault(); finish(true); }
      else if (ev.key === 'Tab' && kind === 'attribute') {
        // Tab: conferma e passa al prossimo attributo (o ne crea uno nuovo)
        ev.preventDefault();
        finish(true);
        const f = findAttribute(this.store.model, id);
        if (!f) return;
        const list = f.owner.attributes;
        const idx = list.findIndex((a) => a.id === id);
        let next = list[idx + 1];
        if (!next && !ev.shiftKey) {
          next = this.addAttribute(f.owner, f.ownerKind);
          this.store.commit();
        }
        if (next) {
          this.store.select('attribute:' + next.id);
          setTimeout(() => this.inlineEdit('attribute', next.id), 0);
        }
      }
    });
    input.addEventListener('blur', () => finish(true));
    this.wrap.append(input);
    input.focus();
    input.select();
  }
}

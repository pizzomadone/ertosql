// Avvio dell'editor: collega area di disegno, pannelli, salvataggio.

import { readPageConfig, t } from '../core/i18n.js';
import { emptyModel, normalize, findEntity, findNote, findRelationship } from '../core/model.js';
import { loadExample, exampleList, sampleModel } from '../core/examples.js';
import { computeLayout, clearMeasureCache } from '../render/geometry.js';
import { standaloneSVG } from '../render/svg.js';
import { OutputPanel } from '../ui/outputs.js';
import { h, toast, api, modal, confirmDialog, copyText, downloadBlob, downloadText, fileName, trackEvent } from '../ui/dom.js';
import { Store } from './store.js';
import { Canvas } from './canvas.js';
import { Panel } from './panel.js';
import { importSQL, SAMPLE_SQL, MAX_SQL_LENGTH, IMPORT_STORAGE_KEY } from '../core/sqlimport.js';
import { autoLayout } from '../render/autolayout.js';
import { EXPORT_FORMATS } from '../core/exports.js';

const cfg = readPageConfig();
const $ = (id) => document.getElementById(id);
let currentTool = 'select'; // strumento attivo (aggiornato da updateTools)
let bannerClosed = false;   // l'utente ha chiuso l'avviso per gli ospiti
const base = (cfg.base || '/').replace(/\/?$/, '/');
const home = (cfg.home || cfg.base || '/').replace(/\/?$/, '/');
const DRAFT_KEY = 'ertosql_draft';

const state = {
  project: cfg.project && cfg.project.id ? cfg.project : null,
  forkedFrom: cfg.project && cfg.project.forkedFrom ? cfg.project.forkedFrom : null,
  title: (cfg.project && cfg.project.title) || '',
  titleRev: 0,
  savedKey: null,
  saving: false,
  saveAgain: false,
  lastSave: 0,
  autosaveTimer: null,
  draftTimer: null,
};

// ---------------------------------------------------------------------
// Modello iniziale
// ---------------------------------------------------------------------
let initialModel;
let needsStartDialog = false;
if (cfg.project && cfg.project.data) {
  initialModel = normalize({ ...cfg.project.data, notation: cfg.project.data.notation || cfg.project.notation });
} else if (cfg.example && loadExample(cfg.example)) {
  const ex = loadExample(cfg.example);
  initialModel = ex.model;
  state.title = ex.title;
  trackEvent(cfg, 'example_opened', cfg.example);
} else {
  initialModel = emptyModel(cfg.notation || (cfg.import ? 'crow' : 'box'));
  needsStartDialog = !cfg.notation && !cfg.import;
}

const store = new Store(initialModel);
const wrap = $('canvas-wrap');
const canvas = new Canvas({
  wrap,
  store,
  onToolChange: (tool, info) => updateTools(tool, info),
  onCreated: (kind, id) => afterCreate(kind, id),
});
try { canvas.snap = localStorage.getItem('ertosql_snap') !== '0'; } catch (e) { /* ignorato */ }

const panel = new Panel($('panel'), {
  store,
  canvas,
  onLoadExample: (key) => openExample(key),
  onNotation: (n) => setNotation(n),
});

const output = new OutputPanel($('output-body'), {
  getTitle: () => state.title || t('editor.untitled'),
  onSelect: (target) => selectTarget(target),
  onEvent: (name, meta) => trackEvent(cfg, name, meta),
  initialTab: 'sql',
});

state.savedKey = state.project ? dirtyKey() : null;

// ---------------------------------------------------------------------
// Aggiornamenti
// ---------------------------------------------------------------------
let outputTimer = null;
function scheduleOutput() {
  clearTimeout(outputTimer);
  outputTimer = setTimeout(() => output.update(store.model), 140);
}

store.subscribe((type, info) => {
  if (type === 'model' || type === 'preview') {
    canvas.scheduleRender();
    scheduleOutput();
    if (type === 'model') {
      if (info.source !== 'panel') panel.render();
      updateUndo();
      updateNotationButtons();
      updateEmpty();
      onChanged();
    } else if (info.source === 'panel') {
      onChanged(true);
    }
  } else if (type === 'selection') {
    canvas.renderOverlay();
    panel.render();
    const opening = store.selection.size > 0 && !document.body.classList.contains('has-selection');
    document.body.classList.toggle('has-selection', store.selection.size > 0);
    if (opening) restoreSheet();
    keepAboveSheet();
  }
});

function dirtyKey() {
  return store.revision + ':' + state.titleRev;
}
function isDirty() {
  return state.savedKey !== dirtyKey();
}

function onChanged(previewOnly = false) {
  if (previewOnly) return;
  setStatus(state.project ? (isDirty() ? 'dirty' : 'saved') : 'local');
  if (state.project) scheduleAutosave();
  else scheduleDraft();
}

// ---------------------------------------------------------------------
// Barra superiore
// ---------------------------------------------------------------------
const titleInput = $('ed-title');
titleInput.value = state.title;
titleInput.placeholder = t('editor.untitled');
titleInput.addEventListener('input', () => {
  state.title = titleInput.value.slice(0, 150);
  state.titleRev++;
  document.title = (state.title || t('editor.untitled')) + ' — ERtoSQL';
  onChanged();
});
titleInput.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') titleInput.blur(); });
document.title = (state.title || t('editor.untitled')) + ' — ERtoSQL';

document.querySelectorAll('[data-notation]').forEach((btn) => {
  btn.addEventListener('click', () => setNotation(btn.dataset.notation));
});
function updateNotationButtons() {
  document.querySelectorAll('[data-notation]').forEach((btn) => {
    const on = btn.dataset.notation === store.model.notation ? 'true' : 'false';
    btn.setAttribute(btn.getAttribute('role') === 'menuitemradio' ? 'aria-checked' : 'aria-pressed', on);
  });
}
function setNotation(n) {
  if (store.model.notation === n) return;
  store.model.notation = n;
  store.commit({ source: 'notation' });
  panel.render();
  requestAnimationFrame(() => canvas.fit());
  trackEvent(cfg, 'notation_switch', n);
}

$('btn-undo').addEventListener('click', () => store.undo());
$('btn-redo').addEventListener('click', () => store.redo());
function updateUndo() {
  $('btn-undo').disabled = !store.canUndo();
  $('btn-redo').disabled = !store.canRedo();
}

$('btn-zoom-in').addEventListener('click', () => canvas.zoomBy(1.2));
$('btn-zoom-out').addEventListener('click', () => canvas.zoomBy(1 / 1.2));
$('btn-fit').addEventListener('click', () => canvas.fit());
$('zoom-label').addEventListener('click', () => {
  const r = canvas.svg.getBoundingClientRect();
  canvas.zoomAt(r.left + r.width / 2, r.top + r.height / 2, 1 / canvas.view.k);
});
wrap.addEventListener('viewchange', (ev) => {
  $('zoom-label').textContent = Math.round(ev.detail.k * 100) + '%';
});

// Menu File
const fileBtn = $('btn-file');
const fileMenu = $('file-menu');
fileBtn.addEventListener('click', (ev) => {
  ev.stopPropagation();
  const open = fileMenu.hidden;
  fileMenu.hidden = !open;
  fileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  if (open) { const first = fileMenu.querySelector('button, a'); if (first) first.focus(); }
});
document.addEventListener('click', (ev) => {
  if (!fileMenu.hidden && !fileMenu.contains(ev.target)) {
    fileMenu.hidden = true;
    fileBtn.setAttribute('aria-expanded', 'false');
  }
});
fileMenu.addEventListener('keydown', (ev) => {
  if (ev.key === 'Escape') { fileMenu.hidden = true; fileBtn.focus(); }
});
fileMenu.addEventListener('click', (ev) => {
  const btn = ev.target.closest('[data-action]');
  if (!btn) return;
  fileMenu.hidden = true;
  fileBtn.setAttribute('aria-expanded', 'false');
  const action = btn.dataset.action;
  if (action === 'png') exportPNG();
  else if (action === 'svg') exportSVG();
  else if (action === 'sql') { downloadText(output.sqlText(), fileName(state.title, 'sql'), 'application/sql'); trackEvent(cfg, 'sql_download', output.sqlOptions.dialect); }
  else if (action === 'mermaid' || action === 'dbml') {
    const f = EXPORT_FORMATS[action];
    downloadText(output.formatText(action), fileName(state.title, f.ext), f.mime);
    trackEvent(cfg, 'format_download', action);
  }
  else if (action === 'json') exportJSON();
  else if (action === 'import') $('import-file').click();
  else if (action === 'import-sql') importSQLDialog();
  else if (action === 'examples') chooseExample();
  else if (action === 'share') share();
  else if (action === 'fullscreen') toggleFullscreen();
  // 'notation': la cambia già il gestore comune dei pulsanti [data-notation]
});
$('import-file').addEventListener('change', (ev) => importJSON(ev.target.files && ev.target.files[0]));

$('btn-save').addEventListener('click', () => save());
document.querySelectorAll('[data-banner-close]').forEach((btn) => btn.addEventListener('click', () => {
  bannerClosed = true;
  $('guest-banner').hidden = true;
  canvas.applyView();
}));
$('btn-share').addEventListener('click', () => share());

// ---------------------------------------------------------------------
// Strumenti
// ---------------------------------------------------------------------
const toolButtons = document.querySelectorAll('.tool-btn[data-tool]');
toolButtons.forEach((btn) => btn.addEventListener('click', () => canvas.setTool(btn.dataset.tool)));
$('btn-delete').addEventListener('click', () => deleteSelection());

// ---------------------------------------------------------------------
// Barra superiore: se non entra nella finestra si nascondono, una alla
// volta, le parti meno importanti (stato del salvataggio, Accedi, zoom...)
// ---------------------------------------------------------------------
const topBar = document.querySelector('.ed-top');
const FIT_LEVELS = ['fit-1', 'fit-2', 'fit-3', 'fit-4', 'fit-5'];
function fitTopBar() {
  if (!topBar) return;
  topBar.classList.remove(...FIT_LEVELS);
  // sotto gli 860 px la barra va a capo (vedi editor.css)
  if (window.innerWidth <= 860) return;
  for (const level of FIT_LEVELS) {
    if (topBar.scrollWidth <= topBar.clientWidth + 1) break;
    topBar.classList.add(level);
  }
}
window.addEventListener('resize', fitTopBar);
if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitTopBar);
if (typeof MutationObserver !== 'undefined' && $('save-status')) {
  new MutationObserver(fitTopBar).observe($('save-status'), { childList: true, characterData: true, subtree: true });
}
fitTopBar();

function updateTools(tool, info = {}) {
  currentTool = tool;
  updateEmpty();
  toolButtons.forEach((btn) => btn.setAttribute('aria-pressed', btn.dataset.tool === tool ? 'true' : 'false'));
  let key = 'hint_' + tool;
  if (tool === 'relationship' && info.pending) key = 'hint_relationship_pending';
  if (tool === 'generalization' && info.pending) key = info.more ? 'hint_generalization_more' : 'hint_generalization_pending';
  const hint = $('canvas-hint');
  hint.textContent = t('editor.' + key);
  hint.hidden = tool === 'select';
}

function afterCreate(kind, id) {
  updateEmpty();
  if (kind === 'entity' || kind === 'relationship' || kind === 'attribute' || kind === 'note') {
    setTimeout(() => canvas.inlineEdit(kind, id), 30);
  }
}

function deleteSelection() {
  if (!store.selection.size) return;
  panel.deleteSelection();
}

function selectTarget(target) {
  if (!target || !target.id) return;
  const key = target.kind + ':' + target.id;
  store.select(key);
  // porta l'elemento al centro se è fuori vista
  const L = canvas.layout;
  let g = null;
  if (target.kind === 'entity') g = L.entities.get(target.id);
  else if (target.kind === 'relationship') { const rg = L.rels.get(target.id); g = rg ? { cx: rg.P.x, cy: rg.P.y } : null; }
  else if (target.kind === 'note') g = L.notes.get(target.id);
  else if (target.kind === 'generalization') { const gg = L.gens.get(target.id); g = gg ? { cx: gg.hub.x, cy: gg.hub.y } : null; }
  if (g) {
    const p = canvas.toScreen(g.cx, g.cy);
    const r = canvas.svg.getBoundingClientRect();
    if (p.x < 40 || p.y < 40 || p.x > r.width - 40 || p.y > r.height - 40) {
      canvas.view.x += r.width / 2 - p.x;
      canvas.view.y += r.height / 2 - p.y;
      canvas.applyView();
    }
  }
}

/**
 * Su telefono le proprietà salgono dal basso e coprono metà del foglio:
 * se l'elemento selezionato finisce sotto, il foglio scorre per mostrarlo.
 */
function keepAboveSheet() {
  if (!window.matchMedia('(max-width: 860px)').matches || !store.primary || !canvas.layout) return;
  const [kind, id] = store.primary.split(':');
  const centerOf = (L) => {
    if (kind === 'entity' && L.entities.get(id)) { const g = L.entities.get(id); return { x: g.cx, y: g.cy }; }
    if (kind === 'relationship' && L.rels.get(id)) return { ...L.rels.get(id).P };
    if (kind === 'note' && L.notes.get(id)) { const g = L.notes.get(id); return { x: g.cx, y: g.cy }; }
    if (kind === 'generalization' && L.gens.get(id)) return { ...L.gens.get(id).hub };
    if (kind === 'attribute' && L.attrs.get(id)) { const g = L.attrs.get(id); return { x: g.cx, y: g.cy }; }
    return null;
  };
  let c = centerOf(canvas.layout);
  if (!c) {
    // elemento appena creato: il disegno non è ancora aggiornato
    canvas.render();
    c = centerOf(canvas.layout);
  }
  if (!c) return;
  const wrapRect = canvas.svg.getBoundingClientRect();
  const panelRect = $('sheet').getBoundingClientRect();
  const visibleBottom = Math.min(wrapRect.bottom, panelRect.height ? panelRect.top : wrapRect.bottom) - wrapRect.top;
  const p = canvas.toScreen(c.x, c.y);
  const margin = 60;
  if (p.y > visibleBottom - margin || p.y < margin) {
    canvas.view.y += Math.round(Math.max(margin, visibleBottom / 2) - p.y);
    canvas.userMoved = true;
    canvas.applyView();
  }
}

// ---------------------------------------------------------------------
// Telefono: altezza del pannello che sale dal basso
// ---------------------------------------------------------------------
// Si apre basso (circa un terzo dello schermo) per lasciare vedere il disegno.
// La maniglia in alto: trascinata cambia l'altezza (e il sito la ricorda),
// toccata ingrandisce il pannello o lo riporta all'altezza scelta.
const sheet = $('sheet');
const sheetHandle = $('sheet-handle');
const SHEET_KEY = 'ertosql_sheet_h';
const SHEET_DEFAULT = 0.34;
const SHEET_BIG = 0.8;
const SHEET_MIN = 64; // resta visibile solo il titolo

function sheetMax() {
  return Math.max(SHEET_MIN, window.innerHeight - 96);
}
function setSheetHeight(px, remember) {
  const hgt = Math.round(Math.min(sheetMax(), Math.max(SHEET_MIN, px < SHEET_MIN + 30 ? SHEET_MIN : px)));
  sheet.style.setProperty('--sheet-h', hgt + 'px');
  if (remember) {
    try { localStorage.setItem(SHEET_KEY, String(Math.round((hgt / window.innerHeight) * 1000) / 1000)); } catch (e) { /* ignorato */ }
  }
}
function savedSheetFraction() {
  try {
    const f = parseFloat(localStorage.getItem(SHEET_KEY) || '');
    if (f > 0 && f < 1) return f;
  } catch (e) { /* ignorato */ }
  return SHEET_DEFAULT;
}
function restoreSheet() {
  setSheetHeight(savedSheetFraction() * window.innerHeight, false);
}
restoreSheet();

let sheetDrag = null;
let sheetDragged = false;
sheetHandle.addEventListener('pointerdown', (ev) => {
  if (!narrow()) return;
  sheetDrag = { y: ev.clientY, h: sheet.getBoundingClientRect().height, moved: false };
  sheetDragged = false;
  try { sheetHandle.setPointerCapture(ev.pointerId); } catch (e) { /* ignorato */ }
});
sheetHandle.addEventListener('pointermove', (ev) => {
  if (!sheetDrag) return;
  const dy = ev.clientY - sheetDrag.y;
  if (Math.abs(dy) > 6) sheetDrag.moved = true;
  if (sheetDrag.moved) setSheetHeight(sheetDrag.h - dy, false);
});
const endSheetDrag = () => {
  if (!sheetDrag) return;
  if (sheetDrag.moved) {
    sheetDragged = true;
    setSheetHeight(sheet.getBoundingClientRect().height, true);
    keepAboveSheet();
  }
  sheetDrag = null;
};
sheetHandle.addEventListener('pointerup', endSheetDrag);
sheetHandle.addEventListener('pointercancel', endSheetDrag);
sheetHandle.addEventListener('click', () => {
  if (sheetDragged) { sheetDragged = false; return; }
  const f = sheet.getBoundingClientRect().height / window.innerHeight;
  const saved = savedSheetFraction();
  setSheetHeight((f < Math.max(0.6, saved + 0.1) ? SHEET_BIG : saved) * window.innerHeight, false);
  keepAboveSheet();
});
sheetHandle.addEventListener('keydown', (ev) => {
  if (ev.key !== 'ArrowUp' && ev.key !== 'ArrowDown') return;
  ev.preventDefault();
  setSheetHeight(sheet.getBoundingClientRect().height + (ev.key === 'ArrowUp' ? 48 : -48), true);
  keepAboveSheet();
});
// Rotazione dello schermo o tastiera aperta/chiusa: la stessa proporzione
let sheetResizeTimer = 0;
window.addEventListener('resize', () => {
  clearTimeout(sheetResizeTimer);
  sheetResizeTimer = setTimeout(() => {
    if (!sheetDrag) restoreSheet();
  }, 60);
});

// ---------------------------------------------------------------------
// Computer: pannello delle proprietà che si può nascondere
// ---------------------------------------------------------------------
// Si chiude con » in alto nel pannello (o il pulsante nella barra, o il tasto P):
// resta una striscia sottile "« Proprietà" sul bordo destro per riaprirlo, che
// si colora quando c'è qualcosa di selezionato. La scelta resta salvata. Senza una scelta salvata, nelle finestre strette (meno di
// 1200 px) parte nascosto.
const PANEL_KEY = 'ertosql_panel_hidden';
function setPanelHidden(hidden, remember) {
  document.body.classList.toggle('panel-hidden', hidden);
  $('btn-panel').setAttribute('aria-pressed', hidden ? 'false' : 'true');
  if (remember) {
    try { localStorage.setItem(PANEL_KEY, hidden ? '1' : '0'); } catch (e) { /* ignorato */ }
  }
}
function togglePanel() {
  if (narrow()) return;
  setPanelHidden(!document.body.classList.contains('panel-hidden'), true);
}
(() => {
  let saved = null;
  try { saved = localStorage.getItem(PANEL_KEY); } catch (e) { /* ignorato */ }
  setPanelHidden(saved === null ? window.innerWidth < 1200 : saved === '1', false);
})();
$('btn-panel').addEventListener('click', togglePanel);
$('sheet-collapse').addEventListener('click', () => setPanelHidden(true, true));
$('sheet-expand').addEventListener('click', () => setPanelHidden(false, true));

// Schermo intero (telefoni Android, tablet e computer): via la barra del browser, più spazio per il disegno
const fsBtn = document.querySelector('[data-action="fullscreen"]');
if (fsBtn && document.fullscreenEnabled && document.documentElement.requestFullscreen) {
  fsBtn.hidden = false;
  document.addEventListener('fullscreenchange', () => {
    fsBtn.textContent = document.fullscreenElement ? fsBtn.dataset.off : fsBtn.dataset.on;
  });
}
function toggleFullscreen() {
  if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
  else document.documentElement.requestFullscreen({ navigationUI: 'hide' }).catch(() => {});
}

function updateEmpty() {
  const empty = !store.model.entities.length && !store.model.notes.length;
  // con uno strumento attivo il riquadro sparisce: il foglio deve restare libero per il clic
  $('canvas-empty').hidden = !empty || currentTool !== 'select';
}
$('empty-entity').addEventListener('click', () => canvas.setTool('entity'));
$('empty-example').addEventListener('click', () => chooseExample());
$('empty-sql').addEventListener('click', () => importSQLDialog());

// ---------------------------------------------------------------------
// Tastiera
// ---------------------------------------------------------------------
function isTyping(el) {
  return el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT' || el.isContentEditable);
}
document.addEventListener('keydown', (ev) => {
  const mod = ev.ctrlKey || ev.metaKey;
  if (mod && ev.key.toLowerCase() === 's') {
    ev.preventDefault();
    save();
    return;
  }
  if (isTyping(ev.target) || document.querySelector('.modal-overlay')) return;
  const k = ev.key.toLowerCase();
  if (mod && k === 'z') { ev.preventDefault(); if (ev.shiftKey) store.redo(); else store.undo(); return; }
  if (mod && k === 'y') { ev.preventDefault(); store.redo(); return; }
  if (mod && k === 'd') {
    ev.preventDefault();
    if (store.primary && store.primary.startsWith('entity:')) panel.duplicateEntity(findEntity(store.model, store.primary.slice(7)));
    return;
  }
  if (mod && k === 'a') {
    ev.preventDefault();
    store.setSelection([...store.model.entities.map((e) => 'entity:' + e.id), ...store.model.notes.map((n) => 'note:' + n.id)]);
    return;
  }
  if (mod) return;
  if (ev.key === 'Delete' || ev.key === 'Backspace') { ev.preventDefault(); deleteSelection(); return; }
  if (ev.key === 'Escape') {
    if (canvas.tool !== 'select' || canvas.pending) canvas.setTool('select');
    else store.clearSelection();
    return;
  }
  if (ev.key === 'Enter' && store.primary) {
    ev.preventDefault();
    const [kind, id] = store.primary.split(':');
    canvas.inlineEdit(kind, id);
    return;
  }
  const tools = { v: 'select', e: 'entity', a: 'relationship', g: 'generalization', t: 'attribute', c: 'note' };
  if (tools[k]) { canvas.setTool(tools[k]); return; }
  if (k === 'f') { canvas.fit(); return; }
  if (k === 'p') { togglePanel(); return; }
  if (k === '+' || k === '=') { canvas.zoomBy(1.2); return; }
  if (k === '-') { canvas.zoomBy(1 / 1.2); return; }
  if (ev.key.startsWith('Arrow') && store.selection.size) {
    ev.preventDefault();
    const step = ev.shiftKey ? 50 : 10;
    const dx = ev.key === 'ArrowLeft' ? -step : ev.key === 'ArrowRight' ? step : 0;
    const dy = ev.key === 'ArrowUp' ? -step : ev.key === 'ArrowDown' ? step : 0;
    for (const key of store.selection) {
      const [kind, id] = key.split(':');
      const obj = kind === 'entity' ? findEntity(store.model, id) : kind === 'note' ? findNote(store.model, id) : null;
      if (obj) { obj.x += dx; obj.y += dy; }
      if (kind === 'relationship') {
        const r = findRelationship(store.model, id);
        const rg = canvas.layout.rels.get(id);
        if (r && rg) { r.x = Math.round(rg.P.x + dx); r.y = Math.round(rg.P.y + dy); }
      }
      if (kind === 'generalization') {
        const g = (store.model.generalizations || []).find((x) => x.id === id);
        const gg = canvas.layout.gens.get(id);
        if (g && gg) { g.x = Math.round(gg.hub.x + dx); g.y = Math.round(gg.hub.y + dy); }
      }
    }
    store.commit({ source: 'keyboard' });
  }
});

// ---------------------------------------------------------------------
// Pannello dei risultati: ridimensionamento
// ---------------------------------------------------------------------
const outputEl = $('output');
const narrow = () => window.matchMedia('(max-width: 860px)').matches;
try {
  if (narrow()) {
    // su telefono il foglio ha bisogno di tutto lo spazio: i risultati si aprono toccando una scheda
    document.body.classList.add('output-collapsed');
  } else {
    const hgt = parseInt(localStorage.getItem('ertosql_output_h') || '', 10);
    if (hgt > 80) outputEl.style.height = Math.min(hgt, Math.round(window.innerHeight * 0.45)) + 'px';
    const collapsed = localStorage.getItem('ertosql_output_collapsed');
    // finestra bassa e nessuna scelta salvata: si parte con i risultati chiusi (si aprono toccando una scheda)
    if (collapsed === '1' || (collapsed === null && window.innerHeight < 760)) document.body.classList.add('output-collapsed');
  }
} catch (e) { /* ignorato */ }
$('btn-output-toggle').setAttribute('aria-expanded', document.body.classList.contains('output-collapsed') ? 'false' : 'true');
// Toccare una scheda quando il pannello è chiuso lo riapre
outputEl.addEventListener('click', (ev) => {
  if (!document.body.classList.contains('output-collapsed') || !ev.target.closest('.out-tab')) return;
  document.body.classList.remove('output-collapsed');
  $('btn-output-toggle').setAttribute('aria-expanded', 'true');
  if (!narrow()) { try { localStorage.setItem('ertosql_output_collapsed', '0'); } catch (e) { /* ignorato */ } }
});
$('output-resize').addEventListener('pointerdown', (ev) => {
  ev.preventDefault();
  const startY = ev.clientY;
  const startH = outputEl.getBoundingClientRect().height;
  document.body.classList.remove('output-collapsed');
  const move = (e) => {
    const hgt = Math.max(120, Math.min(window.innerHeight - 220, startH + (startY - e.clientY)));
    outputEl.style.height = hgt + 'px';
  };
  const up = () => {
    window.removeEventListener('pointermove', move);
    window.removeEventListener('pointerup', up);
    try { localStorage.setItem('ertosql_output_h', String(Math.round(outputEl.getBoundingClientRect().height))); } catch (e) { /* ignorato */ }
  };
  window.addEventListener('pointermove', move);
  window.addEventListener('pointerup', up);
});
$('btn-output-toggle').addEventListener('click', () => {
  const collapsed = document.body.classList.toggle('output-collapsed');
  $('btn-output-toggle').setAttribute('aria-expanded', collapsed ? 'false' : 'true');
  if (narrow()) return;
  try { localStorage.setItem('ertosql_output_collapsed', collapsed ? '1' : '0'); } catch (e) { /* ignorato */ }
});

// ---------------------------------------------------------------------
// Salvataggio
// ---------------------------------------------------------------------
function setStatus(s) {
  const el = $('save-status');
  el.dataset.state = s;
  el.textContent = t('editor.status_' + s);
}

function thumbnail() {
  try {
    const L = computeLayout(store.model);
    if (L.bounds.empty) return null;
    const svg = standaloneSVG(store.model, L, { padding: 16, maxWidth: 480 });
    return svg.length < 380000 ? svg : null;
  } catch (e) {
    return null;
  }
}

async function save({ silent = false } = {}) {
  if (state.saving) { state.saveAgain = true; return; }
  state.saving = true;
  setStatus('saving');
  const key = dirtyKey();
  const payload = {
    title: state.title || t('editor.untitled'),
    notation: store.model.notation,
    data: store.model,
    thumb: thumbnail(),
  };
  try {
    let res;
    if (state.project) {
      res = await api(base + 'api/projects/' + state.project.id, { method: 'POST', body: payload, csrf: cfg.csrf });
    } else {
      res = await api(base + 'api/projects', { method: 'POST', body: { ...payload, forkedFrom: state.forkedFrom }, csrf: cfg.csrf });
      history.replaceState(null, '', res.project.editUrl);
      clearDraft();
    }
    state.project = res.project;
    state.savedKey = key;
    state.lastSave = Date.now();
    setStatus(isDirty() ? 'dirty' : 'saved');
    updateGuestBanner();
    if (!silent) toast(t('editor.saved_toast'));
  } catch (e) {
    setStatus('error');
    toast(e.status === 419 ? t('editor.session_expired') : e.message, 'error');
  } finally {
    state.saving = false;
    if (state.saveAgain) {
      state.saveAgain = false;
      if (isDirty()) save({ silent: true });
    }
  }
}

function scheduleAutosave() {
  clearTimeout(state.autosaveTimer);
  if (!isDirty()) return;
  const wait = Math.max(3000, 12000 - (Date.now() - state.lastSave));
  state.autosaveTimer = setTimeout(() => { if (isDirty()) save({ silent: true }); }, wait);
}

function scheduleDraft() {
  clearTimeout(state.draftTimer);
  state.draftTimer = setTimeout(() => {
    try {
      if (!store.model.entities.length && !store.model.notes.length) { localStorage.removeItem(DRAFT_KEY); return; }
      localStorage.setItem(DRAFT_KEY, JSON.stringify({ title: state.title, model: store.model, ts: Date.now() }));
    } catch (e) { /* spazio esaurito o storage disattivato */ }
  }, 800);
}
function clearDraft() {
  try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* ignorato */ }
}
function readDraft() {
  try {
    const d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
    return d && d.model && Array.isArray(d.model.entities) && (d.model.entities.length || (d.model.notes || []).length) ? d : null;
  } catch (e) { return null; }
}

window.addEventListener('beforeunload', (ev) => {
  const unsaved = state.project ? isDirty() : (store.model.entities.length > 0 && !readDraft());
  if (unsaved) { ev.preventDefault(); ev.returnValue = ''; }
});

function updateGuestBanner() {
  const banner = $('guest-banner');
  if (!banner) return;
  if (cfg.user || bannerClosed) { banner.hidden = true; return; }
  const p = state.project;
  banner.hidden = false;
  banner.querySelector('[data-text]').textContent = p && p.expiresLabel
    ? t('editor.guest_saved', { date: p.expiresLabel })
    : t('editor.guest_unsaved', { days: cfg.guestDays });
  banner.querySelector('[data-text-short]').textContent = p && p.expiresLabel
    ? t('editor.guest_saved_short', { date: p.expiresLabel })
    : t('editor.guest_unsaved_short', { days: cfg.guestDays });
}

// ---------------------------------------------------------------------
// Condivisione
// ---------------------------------------------------------------------
async function share() {
  // se un salvataggio automatico è in corso (per esempio il primo, che crea il
  // progetto) si aspetta che finisca, altrimenti il link non c'è ancora
  for (let i = 0; i < 150 && state.saving; i++) await new Promise((r) => setTimeout(r, 100));
  if (!state.project || isDirty()) await save({ silent: true });
  const p = state.project;
  if (!p) return; // il salvataggio non è riuscito: l'errore è già stato mostrato
  const link = h('input', { type: 'text', class: 'input', readonly: true, value: p.shareUrl, 'aria-label': t('share.title'), onfocus: (ev) => ev.target.select() });
  const copyBtn = h('button', {
    type: 'button', class: 'btn btn-primary',
    onclick: async () => { if (await copyText(link.value)) toast(t('common.copied')); },
  }, t('share.copy_link'));
  const body = [h('p', {}, t('share.link_label')), h('div', { class: 'input-row' }, link, copyBtn)];
  // Sul telefono: il pannello di condivisione del sistema (WhatsApp, email, Telegram…)
  const nativeBtn = typeof navigator.share === 'function' ? h('button', {
    type: 'button', class: 'btn btn-primary share-native',
    onclick: async () => {
      const title = (state.title || '').trim() || t('editor.untitled');
      try {
        await navigator.share({ title, text: t('share.native_text', { title }), url: link.value });
      } catch (e) {
        if (!e || e.name !== 'AbortError') {
          // il sistema non ha potuto aprire il pannello: almeno il link va negli appunti
          if (await copyText(link.value)) toast(t('common.copied'));
        }
      }
    },
  }, t('share.native')) : null;
  if (nativeBtn) {
    body.push(nativeBtn);
    copyBtn.className = 'btn btn-ghost'; // un solo pulsante principale
  }
  // Codice per incorporare il diagramma (blog, Moodle, siti dei corsi): l'iframe
  // più una riga di testo con i link, che resta nella pagina che ospita il diagramma
  const embed = h('textarea', {
    class: 'input embed-code', readonly: true, rows: 4, spellcheck: 'false', 'aria-label': t('share.embed_title'),
    onfocus: (ev) => ev.target.select(),
  });
  embed.value = embedCode(p);
  const embedBtn = h('button', {
    type: 'button', class: 'btn btn-ghost btn-small',
    onclick: async () => { if (await copyText(embed.value)) { toast(t('common.copied')); trackEvent(cfg, 'embed_copy'); } },
  }, t('share.embed_copy'));
  // con il link disattivato non si può né copiare né inviare
  const syncEmbed = () => {
    const off = p.isGuest ? false : !state.project.shareEnabled;
    embed.disabled = off; embedBtn.disabled = off; link.disabled = off; copyBtn.disabled = off;
    if (nativeBtn) nativeBtn.disabled = off;
  };
  const embedSection = h('div', { class: 'embed-share' },
    h('h3', {}, t('share.embed_title')),
    h('p', { class: 'field-hint' }, t('share.embed_hint')),
    embed,
    p.isGuest && p.expiresLabel ? h('p', { class: 'field-hint' }, t('share.embed_guest', { date: p.expiresLabel })) : null,
    h('div', { class: 'embed-actions' }, embedBtn));
  if (p.isGuest && p.expiresLabel) {
    body.push(h('p', { class: 'notice' }, t('share.guest_expiry', { date: p.expiresLabel }), ' ',
      h('a', { href: home + 'register' }, t('editor.register_cta'))));
  } else {
    body.push(h('label', { class: 'check' }, h('input', {
      type: 'checkbox', checked: p.shareEnabled,
      onchange: async (ev) => {
        try {
          const res = await api(base + 'api/projects/' + p.id + '/share', { method: 'POST', body: { enabled: ev.target.checked }, csrf: cfg.csrf });
          state.project = res.project;
          syncEmbed();
        } catch (e) { toast(e.message, 'error'); }
      },
    }), ' ', t('share.enabled')));
  }
  body.push(embedSection);
  syncEmbed();
  body.push(h('p', {}, h('button', {
    type: 'button', class: 'linkish',
    onclick: async () => {
      if (!(await confirmDialog(t('share.regenerate_confirm')))) return;
      try {
        const res = await api(base + 'api/projects/' + p.id + '/share', { method: 'POST', body: { regenerate: true }, csrf: cfg.csrf });
        state.project = res.project;
        link.value = res.project.shareUrl;
        embed.value = embedCode(res.project);
        toast(t('editor.link_regenerated'));
      } catch (e) { toast(e.message, 'error'); }
    },
  }, t('share.regenerate'))));
  modal({ title: t('share.title'), body });
  trackEvent(cfg, 'project_shared');
}

/** Codice da incollare in un altro sito: il riquadro con il diagramma e, sotto, i link */
function embedCode(p) {
  const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  const title = (state.title || '').trim() || t('editor.untitled');
  const frame = `<iframe src="${esc(p.embedUrl)}" width="100%" height="500" style="border:1px solid #d5dbe5;border-radius:8px;max-width:100%" loading="lazy" title="${esc(title)}" allowfullscreen></iframe>`;
  // il testo tradotto ha due segnaposto: {diagram} (link al diagramma) e {site} (link al sito)
  const credit = esc(t('share.embed_credit', { diagram: '\u0001', site: '\u0002' }))
    .replace('\u0001', `<a href="${esc(p.shareUrl)}">${esc(title)}</a>`)
    .replace('\u0002', `<a href="${esc(cfg.siteUrl || '')}">ERtoSQL</a>`);
  return `${frame}\n<p style="font-size:14px;margin:6px 0 0">${credit}</p>`;
}

// ---------------------------------------------------------------------
// Esportazione e importazione
// ---------------------------------------------------------------------
let fontCssCache = null;
async function fontCss() {
  if (fontCssCache !== null) return fontCssCache;
  const toB64 = async (url) => {
    const buf = await (await fetch(url)).arrayBuffer();
    let bin = '';
    const bytes = new Uint8Array(buf);
    for (let i = 0; i < bytes.length; i += 0x8000) bin += String.fromCharCode.apply(null, bytes.subarray(i, i + 0x8000));
    return btoa(bin);
  };
  try {
    const f = cfg.fonts || {};
    const [r, b, i] = await Promise.all([toB64(f.regular), toB64(f.bold), toB64(f.italic)]);
    fontCssCache = `@font-face{font-family:'Atkinson Hyperlegible';font-weight:400;src:url(data:font/woff2;base64,${r}) format('woff2')}`
      + `@font-face{font-family:'Atkinson Hyperlegible';font-weight:700;src:url(data:font/woff2;base64,${b}) format('woff2')}`
      + `@font-face{font-family:'Atkinson Hyperlegible';font-style:italic;src:url(data:font/woff2;base64,${i}) format('woff2')}`;
  } catch (e) {
    fontCssCache = '';
  }
  return fontCssCache;
}

/** Firma in basso a destra sulle immagini esportate (si spegne con branding.signature) */
function exportSignature() {
  return cfg.signature === false ? null : { text: t('editor.signature'), url: cfg.siteUrl || '' };
}

async function exportSVG() {
  const L = computeLayout(store.model);
  const svg = standaloneSVG(store.model, L, { fontCss: await fontCss(), signature: exportSignature() });
  downloadBlob(new Blob([svg], { type: 'image/svg+xml' }), fileName(state.title, 'svg'));
  trackEvent(cfg, 'export_svg');
}

async function exportPNG() {
  const L = computeLayout(store.model);
  const svg = standaloneSVG(store.model, L, { fontCss: await fontCss(), signature: exportSignature() });
  const scale = 2;
  const m = svg.match(/width="(\d+)" height="(\d+)"/);
  const w = m ? +m[1] : 1000;
  const hh = m ? +m[2] : 700;
  const img = new Image();
  const url = URL.createObjectURL(new Blob([svg], { type: 'image/svg+xml' }));
  img.onload = () => {
    const c = document.createElement('canvas');
    c.width = w * scale;
    c.height = hh * scale;
    const ctx = c.getContext('2d');
    ctx.scale(scale, scale);
    ctx.drawImage(img, 0, 0, w, hh);
    URL.revokeObjectURL(url);
    c.toBlob((blob) => {
      if (blob) downloadBlob(blob, fileName(state.title, 'png'));
      else toast(t('common.error'), 'error');
    }, 'image/png');
  };
  img.onerror = () => { URL.revokeObjectURL(url); toast(t('common.error'), 'error'); };
  img.src = url;
  trackEvent(cfg, 'export_png');
}

function exportJSON() {
  const data = { app: 'ERtoSQL', version: 1, title: state.title, model: store.model };
  downloadText(JSON.stringify(data, null, 2), fileName(state.title, 'ertosql.json'), 'application/json');
  trackEvent(cfg, 'export_json');
}

async function importJSON(file) {
  if (!file) return;
  $('import-file').value = '';
  try {
    const text = await file.text();
    const data = JSON.parse(text);
    const model = data && data.model ? data.model : data;
    if (!model || !Array.isArray(model.entities)) throw new Error('formato');
    if (store.model.entities.length && !(await confirmDialog(t('editor.replace_confirm')))) return;
    store.replace(normalize(model), { keepHistory: true });
    if (data.title) { state.title = String(data.title).slice(0, 150); titleInput.value = state.title; state.titleRev++; }
    requestAnimationFrame(() => canvas.fit());
    onChanged();
    trackEvent(cfg, 'import_json');
  } catch (e) {
    toast(t('editor.import_error'), 'error');
  }
}

async function openExample(key) {
  const ex = loadExample(key);
  if (!ex) return;
  if (store.model.entities.length && !(await confirmDialog(t('editor.replace_confirm')))) return;
  store.replace(ex.model, { keepHistory: true });
  if (!state.title || !state.project) { state.title = ex.title; titleInput.value = ex.title; state.titleRev++; }
  requestAnimationFrame(() => canvas.fit());
  onChanged();
  trackEvent(cfg, 'example_opened', key);
}

function chooseExample() {
  const list = h('div', { class: 'example-picks' }, exampleList().map((ex) => h('button', {
    type: 'button', class: 'example-pick',
    onclick: () => { m.close(); openExample(ex.key); },
  }, h('strong', {}, ex.title), h('span', {}, ex.description), h('em', {}, t('editor.notation_short_' + ex.notation)))));
  const m = modal({ title: t('editor.examples'), body: list });
}

// ---------------------------------------------------------------------
// Importazione da SQL (CREATE TABLE → diagramma)
// ---------------------------------------------------------------------
function importNoteText(w) {
  const text = t('sqlimport.' + w.code, w.params || {});
  return w.line ? t('sqlimport.line', { line: w.line }) + ': ' + text : text;
}

/** Applica lo script al foglio; restituisce il risultato o null se non c'è nessuna tabella */
function applySQLImport(text, notation) {
  const res = importSQL(text, { notation });
  if (!res.stats.tables) return null;
  autoLayout(res.model);
  store.replace(res.model, { keepHistory: true });
  if (!state.title) { state.title = t('sqlimport.default_title'); titleInput.value = state.title; state.titleRev++; }
  canvas.setTool('select');
  requestAnimationFrame(() => canvas.fit());
  onChanged();
  trackEvent(cfg, 'import_sql', String(res.stats.tables));
  // resoconto: numeri e cose da controllare
  const s = res.stats;
  if (res.warnings.length) {
    modal({
      title: t('sqlimport.report_title', { tables: s.tables }),
      body: [
        h('p', {}, t('sqlimport.report_counts', { entities: s.entities, relationships: s.relationships, hierarchies: s.generalizations })),
        h('p', { class: 'import-notes-title' }, t('sqlimport.report_notes')),
        h('ul', { class: 'import-notes' }, res.warnings.slice(0, 40).map((w) => h('li', {}, importNoteText(w)))),
      ],
      actions: [{ label: t('common.close'), primary: true }],
    });
  } else {
    toast(t('sqlimport.done', { tables: s.tables }));
  }
  return res;
}

function importSQLDialog(initial = '') {
  const area = h('textarea', {
    class: 'textarea sql-input', id: 'sql-import-text', rows: '12', spellcheck: 'false', autocapitalize: 'off',
    autocomplete: 'off', placeholder: 'CREATE TABLE customers (\n  id INT PRIMARY KEY,\n  name VARCHAR(100) NOT NULL\n);',
  });
  area.value = initial;
  const error = h('p', { class: 'field-error', role: 'alert', hidden: true });
  const showError = (msg) => { error.textContent = msg; error.hidden = !msg; };
  const file = h('input', {
    type: 'file', accept: '.sql,.ddl,.txt,text/plain,application/sql', hidden: true,
    onchange: async () => {
      const f = file.files && file.files[0];
      file.value = '';
      if (!f) return;
      if (f.size > MAX_SQL_LENGTH) { showError(t('sqlimport.too_long')); return; }
      try { area.value = await f.text(); showError(''); } catch (e) { showError(t('sqlimport.file_error')); }
    },
  });
  let notation = store.model.entities.length ? store.model.notation : 'crow';
  const seg = h('div', { class: 'seg seg-small', role: 'radiogroup', 'aria-label': t('sqlimport.notation') });
  const segBtns = ['crow', 'box', 'chen'].map((n) => h('button', {
    type: 'button', class: 'seg-btn', role: 'radio', 'aria-checked': n === notation ? 'true' : 'false',
    onclick: () => { notation = n; segBtns.forEach((b, i) => b.setAttribute('aria-checked', ['crow', 'box', 'chen'][i] === n ? 'true' : 'false')); },
  }, t('editor.notation_short_' + n)));
  seg.append(...segBtns);
  const body = [
    h('p', { class: 'import-intro' }, t('sqlimport.intro')),
    h('label', { class: 'field-label', for: 'sql-import-text' }, t('sqlimport.label')),
    area,
    error,
    h('div', { class: 'import-tools' },
      h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => file.click() }, t('sqlimport.open_file')),
      h('button', { type: 'button', class: 'linkish', onclick: () => { area.value = SAMPLE_SQL; showError(''); area.focus(); } }, t('sqlimport.sample')),
      h('span', { class: 'spacer' }),
      h('span', { class: 'import-notation' }, h('span', {}, t('sqlimport.notation')), seg)),
    file,
    store.model.entities.length ? h('p', { class: 'field-hint' }, t('sqlimport.replace_note')) : null,
  ];
  modal({
    title: t('sqlimport.title'),
    body,
    wide: true,
    actions: [
      { label: t('common.cancel') },
      {
        label: t('sqlimport.submit'),
        primary: true,
        onClick: () => {
          const text = area.value;
          if (text.length > MAX_SQL_LENGTH) { showError(t('sqlimport.too_long')); return false; }
          let res = null;
          try { res = applySQLImport(text, notation); } catch (e) { res = null; }
          if (!res) { showError(t('sqlimport.none_found')); area.focus(); return false; }
          return true;
        },
      },
    ],
  });
  setTimeout(() => area.focus(), 30);
}

// ---------------------------------------------------------------------
// Avvio: scelta della notazione e bozze non salvate
// ---------------------------------------------------------------------
function previewSVG(notation) {
  const mdl = sampleModel(notation);
  return standaloneSVG(mdl, computeLayout(mdl), { padding: 14, background: '' });
}

function startDialog() {
  return new Promise((resolve) => {
    let chosen = false;
    const option = (n) => h('button', {
      type: 'button', class: 'start-option',
      onclick: () => { chosen = true; m.close(); resolve(n); },
    }, h('span', { class: 'start-preview', html: previewSVG(n) }),
    h('strong', {}, t('editor.notation_' + n)),
    h('span', { class: 'fit-for' }, t('editor.notation_' + n + '_for')),
    h('span', {}, t('editor.notation_' + n + '_desc')));
    const body = [
      h('div', { class: 'start-options' }, option('box'), option('chen'), option('crow')),
      h('p', { class: 'start-foot' }, t('editor.start_switch_hint'), ' ',
        h('button', { type: 'button', class: 'linkish', onclick: () => { chosen = true; m.close(); resolve(null); chooseExample(); } }, t('editor.start_examples'))),
      h('p', { class: 'start-foot' }, t('sqlimport.start_have_db'), ' ',
        h('button', { type: 'button', class: 'linkish', onclick: () => { chosen = true; m.close(); resolve(null); importSQLDialog(); } }, t('sqlimport.start_link'))),
    ];
    const m = modal({ title: t('editor.start_title'), body, wide: true, onClose: () => { if (!chosen) resolve('box'); } });
  });
}

async function boot() {
  try { await document.fonts.ready; } catch (e) { /* ignorato */ }
  clearMeasureCache();
  canvas.render();
  canvas.fit();
  panel.render();
  output.update(store.model);
  updateUndo();
  updateNotationButtons();
  updateTools('select');
  updateEmpty();
  updateGuestBanner();
  setStatus(state.project ? 'saved' : 'local');

  if (cfg.import && !state.project) {
    let pending = null;
    try {
      pending = JSON.parse(sessionStorage.getItem(IMPORT_STORAGE_KEY) || 'null');
      sessionStorage.removeItem(IMPORT_STORAGE_KEY);
    } catch (e) { pending = null; }
    // l'indirizzo torna quello normale dell'editor (ricaricando non si reimporta)
    try { history.replaceState(null, '', location.pathname); } catch (e) { /* ignorato */ }
    const text = pending && typeof pending.sql === 'string' ? pending.sql : '';
    const notation = pending && ['box', 'chen', 'crow'].includes(pending.notation) ? pending.notation : 'crow';
    if (!text || !applySQLImport(text, notation)) importSQLDialog(text);
    return;
  }
  if (!state.project && !cfg.example && !(cfg.project && cfg.project.data)) {
    const draft = readDraft();
    if (draft) {
      const when = new Date(draft.ts).toLocaleString(cfg.lang || 'en');
      const resume = await confirmDialog(t('editor.draft_found', { date: when }), { okLabel: t('editor.draft_resume') });
      if (resume) {
        store.replace(normalize(draft.model));
        state.title = draft.title || '';
        titleInput.value = state.title;
        requestAnimationFrame(() => canvas.fit());
        return;
      }
      clearDraft();
    }
    if (needsStartDialog) {
      const n = await startDialog();
      if (n && n !== store.model.notation) {
        store.model.notation = n;
        store.replace(store.model);
      }
      updateNotationButtons();
      panel.render();
    }
  }
}

boot();

// Accesso per il debug dalla console del browser
window.ERtoSQL = { store, canvas, output };

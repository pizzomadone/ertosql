// Pagina "Da SQL a diagramma E/R": anteprima mentre si incolla, poi apre
// l'editor passando lo script nel sessionStorage (non arriva mai al server).

import { readPageConfig, t } from '../core/i18n.js';
import { importSQL, SAMPLE_SQL, MAX_SQL_LENGTH, IMPORT_STORAGE_KEY } from '../core/sqlimport.js';
import { autoLayout } from '../render/autolayout.js';
import { computeLayout, clearMeasureCache } from '../render/geometry.js';
import { standaloneSVG } from '../render/svg.js';
import { trackEvent } from '../ui/dom.js';

const cfg = readPageConfig();
const $ = (id) => document.getElementById(id);
const tool = document.querySelector('.sqlp-tool');
const area = $('sqlp-text');
const preview = $('sqlp-preview');
const svgBox = $('sqlp-svg');
const count = $('sqlp-count');
const errorEl = $('sqlp-error');
const fileInput = $('sqlp-file');
let notation = 'crow';
let timer = null;
let last = null; // ultimo risultato dell'anteprima

function showError(msg) {
  errorEl.textContent = msg || '';
  errorEl.hidden = !msg;
}

function draw() {
  const text = area.value;
  last = null;
  if (!text.trim() || text.length > MAX_SQL_LENGTH) {
    svgBox.innerHTML = '';
    count.textContent = '';
    preview.classList.remove('has-diagram');
    return;
  }
  let res;
  try { res = importSQL(text, { notation }); } catch (e) { res = null; }
  if (!res || !res.stats.tables) {
    svgBox.innerHTML = '';
    count.textContent = '';
    preview.classList.remove('has-diagram');
    return;
  }
  autoLayout(res.model);
  last = res;
  svgBox.innerHTML = standaloneSVG(res.model, computeLayout(res.model), { padding: 24, background: '' });
  const svg = svgBox.querySelector('svg');
  if (svg) {
    svg.removeAttribute('width');
    svg.removeAttribute('height');
    svg.setAttribute('aria-hidden', 'true');
  }
  const s = res.stats;
  count.textContent = t('sqlimport.report_counts', { entities: s.entities, relationships: s.relationships, hierarchies: s.generalizations });
  preview.classList.add('has-diagram');
}

function schedule() {
  clearTimeout(timer);
  // con script lunghi si aspetta un po' di più prima di ridisegnare
  timer = setTimeout(draw, area.value.length > 200000 ? 700 : 250);
}

area.addEventListener('input', () => { showError(''); schedule(); });

$('sqlp-sample').addEventListener('click', () => {
  area.value = SAMPLE_SQL;
  showError('');
  draw();
  area.focus();
});

$('sqlp-file-btn').addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', async () => {
  const f = fileInput.files && fileInput.files[0];
  fileInput.value = '';
  if (!f) return;
  if (f.size > MAX_SQL_LENGTH) { showError(t('sqlimport.too_long')); return; }
  try {
    area.value = await f.text();
    showError('');
    draw();
  } catch (e) {
    showError(t('sqlimport.file_error'));
  }
});

const segButtons = [...document.querySelectorAll('.sqlp-notation [data-notation]')];
segButtons.forEach((btn) => btn.addEventListener('click', () => {
  notation = btn.dataset.notation;
  segButtons.forEach((b) => b.setAttribute('aria-checked', b === btn ? 'true' : 'false'));
  draw();
}));

$('sqlp-go').addEventListener('click', () => {
  clearTimeout(timer);
  const text = area.value;
  if (text.length > MAX_SQL_LENGTH) { showError(t('sqlimport.too_long')); return; }
  if (!last) draw();
  if (!text.trim()) { showError(tool.dataset.emptyError); area.focus(); return; }
  if (!last) { showError(t('sqlimport.none_found')); area.focus(); return; }
  try {
    sessionStorage.setItem(IMPORT_STORAGE_KEY, JSON.stringify({ sql: text, notation }));
  } catch (e) {
    showError(tool.dataset.storageError);
    return;
  }
  trackEvent(cfg, 'sqlpage_submit', String(last.stats.tables));
  window.location.href = cfg.editorUrl;
});

(async () => {
  try { await document.fonts.ready; } catch (e) { /* ignorato */ }
  clearMeasureCache();
  // il browser può aver ricordato il testo (pagina indietro)
  if (area.value.trim()) draw();
})();

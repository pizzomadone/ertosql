// Home: la demo cambia le cardinalità e mostra subito il codice SQL.

import { readPageConfig, t } from '../core/i18n.js';
import { sampleModel } from '../core/examples.js';
import { convert } from '../core/convert.js';
import { generateSQL } from '../core/sql.js';
import { computeLayout, clearMeasureCache } from '../render/geometry.js';
import { standaloneSVG } from '../render/svg.js';
import { highlightSQL } from '../ui/outputs.js';
import { h } from '../ui/dom.js';

readPageConfig();

const model = sampleModel('box');

const canvasEl = document.getElementById('demo-canvas');
const sqlEl = document.querySelector('#demo-sql code');
const controls = document.getElementById('demo-controls');

function draw() {
  const L = computeLayout(model);
  canvasEl.innerHTML = standaloneSVG(model, L, { padding: 26, background: '' });
  const svg = canvasEl.querySelector('svg');
  if (svg) { svg.removeAttribute('width'); svg.removeAttribute('height'); svg.setAttribute('aria-hidden', 'true'); }
  const sql = generateSQL(convert(model), 'Demo', { dialect: 'mysql', comments: false, asciiNames: true });
  sqlEl.innerHTML = highlightSQL(sql.trim());
}

function flash() {
  const pre = document.getElementById('demo-sql');
  pre.classList.remove('demo-flash');
  void pre.offsetWidth;
  pre.classList.add('demo-flash');
}

const [citta, museo] = model.relationships[0].ends;

function select(options, current, onChange, label) {
  return h('select', { class: 'select', 'aria-label': label, onchange: (ev) => { onChange(ev.target.value); draw(); flash(); } },
    options.map(([v, text]) => h('option', { value: v, selected: v === current ? 'selected' : null }, text)));
}

// Le frasi seguono il modello della lingua ({subject} {modal} {verb} {quantity}),
// così in tedesco il verbo può andare in fondo.
function line(templateKey, parts) {
  return h('p', {}, ...t(templateKey).split(/(\{\w+\})/).filter(Boolean).map((piece) => {
    const m = piece.match(/^\{(\w+)\}$/);
    return m && parts[m[1]] !== undefined ? parts[m[1]] : piece;
  }));
}

controls.append(
  line('home.demo_line_museum', {
    subject: t('home.demo_museum'),
    modal: select([['1', t('reading.must')], ['0', t('reading.may')]], String(museo.min), (v) => { museo.min = Number(v); }, t('editor.participation')),
    verb: t('home.demo_museum_verb'),
    quantity: select([['1', t('home.demo_one_city')], ['N', t('home.demo_many_cities')]], museo.max, (v) => { museo.max = v; }, t('editor.max_cardinality')),
  }),
  line('home.demo_line_city', {
    subject: t('home.demo_city'),
    modal: select([['0', t('reading.may')], ['1', t('reading.must')]], String(citta.min), (v) => { citta.min = Number(v); }, t('editor.participation')),
    verb: t('home.demo_city_verb'),
    quantity: select([['N', t('home.demo_many_museums')], ['1', t('home.demo_one_museum')]], citta.max, (v) => { citta.max = v; }, t('editor.max_cardinality')),
  }),
);

function previews() {
  document.querySelectorAll('[data-preview]').forEach((el) => {
    const m = sampleModel(el.dataset.preview);
    el.innerHTML = standaloneSVG(m, computeLayout(m), { padding: 16, background: '' });
    const svg = el.querySelector('svg');
    if (svg) { svg.removeAttribute('width'); svg.removeAttribute('height'); svg.setAttribute('aria-hidden', 'true'); }
  });
}

(async () => {
  try { await document.fonts.ready; } catch (e) { /* ignorato */ }
  clearMeasureCache();
  draw();
  previews();
})();

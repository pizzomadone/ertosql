// Home: la demo cambia le cardinalità e mostra subito il codice SQL.

import { readPageConfig, t } from '../core/i18n.js';
import { normalize } from '../core/model.js';
import { convert } from '../core/convert.js';
import { generateSQL } from '../core/sql.js';
import { computeLayout, clearMeasureCache } from '../render/geometry.js';
import { standaloneSVG } from '../render/svg.js';
import { highlightSQL } from '../ui/outputs.js';
import { h } from '../ui/dom.js';

readPageConfig();

const model = normalize({
  notation: 'box',
  entities: [
    { id: 'citta', name: 'Città', x: 0, y: 0, attributes: [{ id: 'c1', name: 'CodiceCittà', pk: true }, { id: 'c2', name: 'Nome', required: true }] },
    { id: 'museo', name: 'Museo', x: 360, y: 0, attributes: [{ id: 'm1', name: 'CodiceMuseo', pk: true }, { id: 'm2', name: 'Denominazione' }] },
  ],
  relationships: [{
    id: 'osp', name: 'Ospitare', direction: 0,
    ends: [{ entity: 'citta', min: 0, max: 'N' }, { entity: 'museo', min: 1, max: '1' }],
  }],
});

const canvasEl = document.getElementById('demo-canvas');
const sqlEl = document.querySelector('#demo-sql code');
const controls = document.getElementById('demo-controls');

function draw() {
  const L = computeLayout(model);
  canvasEl.innerHTML = standaloneSVG(model, L, { padding: 26, background: '' });
  const svg = canvasEl.querySelector('svg');
  if (svg) { svg.removeAttribute('width'); svg.removeAttribute('height'); svg.setAttribute('aria-hidden', 'true'); }
  const sql = generateSQL(convert(model), 'Demo', { dialect: 'mysql', comments: false });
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

controls.append(
  h('p', {}, t('home.demo_museum'), ' ',
    select([['1', t('reading.must')], ['0', t('reading.may')]], String(museo.min), (v) => { museo.min = Number(v); }, t('editor.participation')), ' ',
    t('home.demo_museum_verb'), ' ',
    select([['1', t('home.demo_one_city')], ['N', t('home.demo_many_cities')]], museo.max, (v) => { museo.max = v; }, t('editor.max_cardinality'))),
  h('p', {}, t('home.demo_city'), ' ',
    select([['0', t('reading.may')], ['1', t('reading.must')]], String(citta.min), (v) => { citta.min = Number(v); }, t('editor.participation')), ' ',
    t('home.demo_city_verb'), ' ',
    select([['N', t('home.demo_many_museums')], ['1', t('home.demo_one_museum')]], citta.max, (v) => { citta.max = v; }, t('editor.max_cardinality'))),
);

function previews() {
  document.querySelectorAll('[data-preview]').forEach((el) => {
    const m = normalize({ ...JSON.parse(JSON.stringify(model)), notation: el.dataset.preview });
    m.relationships[0].ends = [{ entity: 'citta', min: 0, max: 'N' }, { entity: 'museo', min: 1, max: '1' }];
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

// Disegna i diagrammi statici delle pagine (guida, esempi) a partire dal JSON
// contenuto nell'attributo data-diagram oppure da un esempio (data-example).

import { readPageConfig } from '../core/i18n.js';
import { normalize } from '../core/model.js';
import { loadExample } from '../core/examples.js';
import { computeLayout, clearMeasureCache } from '../render/geometry.js';
import { standaloneSVG } from '../render/svg.js';

readPageConfig();

function draw(el, model) {
  el.innerHTML = standaloneSVG(model, computeLayout(model), { padding: 22, background: '' });
  const svg = el.querySelector('svg');
  if (!svg) return;
  const w = svg.getAttribute('width');
  svg.removeAttribute('height');
  svg.setAttribute('width', w);
  svg.style.maxWidth = '100%';
  svg.style.height = 'auto';
  svg.setAttribute('role', 'img');
}

(async () => {
  try { await document.fonts.ready; } catch (e) { /* ignorato */ }
  clearMeasureCache();
  document.querySelectorAll('[data-diagram]').forEach((el) => {
    try { draw(el, normalize(JSON.parse(el.dataset.diagram))); } catch (e) { /* JSON non valido */ }
  });
  document.querySelectorAll('[data-example]').forEach((el) => {
    const ex = loadExample(el.dataset.example);
    if (ex) draw(el, ex.model);
  });
})();

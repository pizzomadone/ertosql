// Diagramma incorporato in un altro sito: solo il disegno, in sola lettura.

import { readPageConfig } from '../core/i18n.js';
import { normalize } from '../core/model.js';
import { clearMeasureCache } from '../render/geometry.js';
import { Store } from '../editor/store.js';
import { Canvas } from '../editor/canvas.js';

const cfg = readPageConfig();
const project = cfg.project;
const store = new Store(normalize({ ...project.data, notation: (project.data && project.data.notation) || project.notation }));
const viewer = document.getElementById('viewer');
viewer.classList.add('canvas-wrap');
// la rotella del mouse fa scorrere la pagina che ospita il diagramma (lo zoom è con Ctrl o i pulsanti)
const canvas = new Canvas({ wrap: viewer, store, readOnly: true, pageScroll: true });

document.getElementById('v-zoom-in').addEventListener('click', () => canvas.zoomBy(1.2));
document.getElementById('v-zoom-out').addEventListener('click', () => canvas.zoomBy(1 / 1.2));
document.getElementById('v-fit').addEventListener('click', () => canvas.fit());

(async () => {
  try { await document.fonts.ready; } catch (e) { /* ignorato */ }
  clearMeasureCache();
  canvas.render();
  canvas.fit(1);
})();

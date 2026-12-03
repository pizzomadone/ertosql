// Pagina di un progetto condiviso: diagramma in sola lettura + risultati.

import { readPageConfig, t } from '../core/i18n.js';
import { normalize } from '../core/model.js';
import { clearMeasureCache } from '../render/geometry.js';
import { OutputPanel } from '../ui/outputs.js';
import { trackEvent } from '../ui/dom.js';
import { Store } from '../editor/store.js';
import { Canvas } from '../editor/canvas.js';

const cfg = readPageConfig();
const project = cfg.project;
const store = new Store(normalize({ ...project.data, notation: (project.data && project.data.notation) || project.notation }));
const viewer = document.getElementById('viewer');
viewer.classList.add('canvas-wrap');
const canvas = new Canvas({ wrap: viewer, store, readOnly: true });

const output = new OutputPanel(document.getElementById('share-output'), {
  getTitle: () => project.title || t('editor.untitled'),
  tabs: ['sql', 'model', 'formats', 'reading'],
  initialTab: 'sql',
  onEvent: (name, meta) => trackEvent(cfg, name, meta),
});

document.getElementById('v-zoom-in').addEventListener('click', () => canvas.zoomBy(1.2));
document.getElementById('v-zoom-out').addEventListener('click', () => canvas.zoomBy(1 / 1.2));
document.getElementById('v-fit').addEventListener('click', () => canvas.fit());

(async () => {
  try { await document.fonts.ready; } catch (e) { /* ignorato */ }
  clearMeasureCache();
  canvas.render();
  canvas.fit(1);
  output.update(store.model);
})();

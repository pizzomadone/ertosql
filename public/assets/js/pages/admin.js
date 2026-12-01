// Statistiche: mirino con tooltip sul grafico a linee, tooltip sulle colonne.

const SVGNS = 'http://www.w3.org/2000/svg';
const fmt = (n) => Number(n).toLocaleString('it-IT');

function showTip(tip, chart, clientX, clientY, rows, title) {
  tip.textContent = '';
  const head = document.createElement('div');
  head.className = 'chart-tip-title';
  head.textContent = title;
  tip.append(head);
  for (const r of rows) {
    const row = document.createElement('div');
    row.className = 'chart-tip-row';
    const key = document.createElement('span');
    key.className = 'chart-tip-key';
    key.style.background = r.color || '#257de0';
    const val = document.createElement('strong');
    val.textContent = fmt(r.value);
    const name = document.createElement('span');
    name.textContent = r.name;
    row.append(key, val, name);
    tip.append(row);
  }
  tip.hidden = false;
  const box = chart.getBoundingClientRect();
  const tw = tip.offsetWidth;
  let left = clientX - box.left + 14;
  if (left + tw > box.width) left = clientX - box.left - tw - 14;
  tip.style.left = Math.max(0, left) + 'px';
  tip.style.top = Math.max(0, clientY - box.top - 20) + 'px';
}

document.querySelectorAll('[data-line-chart]').forEach((chart) => {
  const data = JSON.parse(chart.dataset.lineChart);
  const svg = chart.querySelector('svg');
  const layer = svg.querySelector('.hover-layer');
  const hit = svg.querySelector('.hit');
  const tip = chart.querySelector('.chart-tip');
  const g = data.geom;
  const n = data.labels.length;
  const xOf = (i) => (n <= 1 ? g.ml + g.pw / 2 : g.ml + (g.pw * i) / (n - 1));
  const yOf = (v) => g.mt + g.ph - (g.ph * v) / g.top;

  const showAt = (i, clientX, clientY) => {
    layer.textContent = '';
    const x = xOf(i);
    const ln = document.createElementNS(SVGNS, 'line');
    ln.setAttribute('x1', x); ln.setAttribute('x2', x);
    ln.setAttribute('y1', g.mt); ln.setAttribute('y2', g.mt + g.ph);
    ln.setAttribute('stroke', '#8a94a8'); ln.setAttribute('stroke-width', '1');
    layer.append(ln);
    for (const s of data.series) {
      const c = document.createElementNS(SVGNS, 'circle');
      c.setAttribute('cx', x); c.setAttribute('cy', yOf(s.values[i]));
      c.setAttribute('r', '4.5'); c.setAttribute('fill', s.color);
      c.setAttribute('stroke', '#fff'); c.setAttribute('stroke-width', '2');
      layer.append(c);
    }
    showTip(tip, chart, clientX, clientY, data.series.map((s) => ({ name: s.name, value: s.values[i], color: s.color })), data.labels[i]);
  };

  hit.addEventListener('pointermove', (ev) => {
    const r = svg.getBoundingClientRect();
    const px = ((ev.clientX - r.left) / r.width) * g.W;
    const i = Math.max(0, Math.min(n - 1, Math.round(((px - g.ml) / g.pw) * (n - 1))));
    showAt(i, ev.clientX, ev.clientY);
  });
  hit.addEventListener('pointerleave', () => { layer.textContent = ''; tip.hidden = true; });
});

document.querySelectorAll('.chart-columns').forEach((chart) => {
  const tip = chart.querySelector('.chart-tip');
  chart.querySelectorAll('.col').forEach((col) => {
    const show = (x, y) => {
      tip.textContent = col.dataset.tip;
      tip.hidden = false;
      const box = chart.getBoundingClientRect();
      tip.style.left = Math.min(box.width - tip.offsetWidth, Math.max(0, x - box.left + 10)) + 'px';
      tip.style.top = Math.max(0, y - box.top - 34) + 'px';
      col.classList.add('is-hover');
    };
    col.addEventListener('pointermove', (ev) => show(ev.clientX, ev.clientY));
    col.addEventListener('focus', () => { const r = col.getBoundingClientRect(); show(r.left + r.width / 2, r.top); });
    const hide = () => { tip.hidden = true; col.classList.remove('is-hover'); };
    col.addEventListener('pointerleave', hide);
    col.addEventListener('blur', hide);
  });
});

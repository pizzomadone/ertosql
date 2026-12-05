// Editor a blocchi degli articoli (pannello di amministrazione).
//
// Ogni blocco è un oggetto { type, ... } come quelli che il server salva
// (app/src/ArticleRenderer.php). Il testo con formattazione vive nei campi
// modificabili della pagina e viene letto solo quando si salva o si apre
// l'anteprima: il JSON finisce nel campo nascosto "blocks".

import { readPageConfig, t } from '../core/i18n.js';
import { h, toast, modal, confirmDialog } from '../ui/dom.js';
import { normalize } from '../core/model.js';
import { computeLayout, clearMeasureCache } from '../render/geometry.js';
import { standaloneSVG } from '../render/svg.js';

const cfg = readPageConfig();
const A = cfg.article || {};
const form = document.getElementById('article-form');
const root = document.getElementById('block-editor');
const hidden = document.getElementById('blocks-json');
const media = new Map((A.media || []).map((m) => [m.id, m]));

const TYPES = ['p', 'h', 'list', 'image', 'table', 'code', 'note', 'html', 'diagram'];
const ICONS = {
  p: '¶', h: 'H', list: '•', image: '▣', table: '▦', code: '{ }', note: '!', html: '</>', diagram: '◇',
};

/** @type {Array<{data: object, el: HTMLElement, read: () => object}>} */
let items = [];
let dirty = false;
let submitting = false;
const markDirty = () => { dirty = true; };
try { document.execCommand('styleWithCSS', false, false); } catch (e) { /* non supportato */ }

// ------------------------------------------------------------------
// Testo con formattazione (grassetto, corsivo, link, codice, tasti)
// ------------------------------------------------------------------

/** Stessa pulizia del server: solo strong, em, code, kbd, a[href], br */
function cleanInline(html) {
  const doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
  const walk = (node) => {
    let out = '';
    for (const c of node.childNodes) {
      if (c.nodeType === 3) { out += escText(c.nodeValue.replace(/ /g, ' ')); continue; }
      if (c.nodeType !== 1) continue;
      const tag = c.tagName.toLowerCase();
      if (['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math'].includes(tag)) continue;
      if (tag === 'br') { out += '<br>'; continue; }
      const inner = walk(c);
      const hasText = inner.replace(/<[^>]*>/g, '').trim() !== '';
      if (tag === 'b' || tag === 'strong') out += hasText ? '<strong>' + inner + '</strong>' : inner;
      else if (tag === 'i' || tag === 'em') out += hasText ? '<em>' + inner + '</em>' : inner;
      else if (tag === 'code' || tag === 'tt') out += c.textContent ? '<code>' + escText(c.textContent) + '</code>' : '';
      else if (tag === 'kbd') out += c.textContent.trim() ? '<kbd>' + escText(c.textContent) + '</kbd>' : '';
      else if (tag === 'a') {
        const href = safeHref(c.getAttribute('href') || '');
        out += href && hasText ? '<a href="' + escAttr(href) + '">' + inner + '</a>' : inner;
      } else if (['div', 'p', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'tr'].includes(tag)) {
        if (inner !== '') out += (out !== '' && !out.endsWith('<br>') ? '<br>' : '') + inner;
      } else out += inner;
    }
    return out;
  };
  return walk(doc.body.firstChild || doc.body).replace(/^(?:\s|<br>)+|(?:\s|<br>)+$/g, '');
}

function escText(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
function escAttr(s) { return escText(s).replace(/"/g, '&quot;'); }

function safeHref(v) {
  const s = String(v || '').trim();
  if (!s) return '';
  if (/^(https?:\/\/|mailto:)/i.test(s) || /^(\/(?!\/)|#|\?)/.test(s)) return s;
  if (/^[a-z0-9-]+(\.[a-z0-9-]+)+(\/|$)/i.test(s)) return 'https://' + s;
  return '';
}

/**
 * Campo modificabile con formattazione.
 * opts.onEnter(el, ev): gestione di Invio (se manca: va a capo)
 */
function rich(html, { placeholder = '', className = '', onEnter = null, onBackspaceEmpty = null, label = '' } = {}) {
  const el = h('div', {
    class: 'rt ' + className, contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true',
    'data-placeholder': placeholder, 'aria-label': label || placeholder,
  });
  el.innerHTML = html || '';
  el.addEventListener('input', markDirty);
  el.addEventListener('paste', (ev) => {
    ev.preventDefault();
    const text = (ev.clipboardData || window.clipboardData).getData('text/plain');
    if (onEnter && /\n\s*\n/.test(text) && el.closest('.blk-p')) {
      // più paragrafi incollati: il primo qui, gli altri in nuovi blocchi
      const parts = text.split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean);
      document.execCommand('insertText', false, parts.shift() || '');
      let after = items.findIndex((it) => it.el.contains(el));
      for (const p of parts) {
        after += 1;
        insertAt(after, { type: 'p', html: escText(p).replace(/\n/g, '<br>') }, false);
      }
      return;
    }
    document.execCommand('insertText', false, text);
  });
  el.addEventListener('keydown', (ev) => {
    if ((ev.ctrlKey || ev.metaKey) && !ev.altKey) {
      const k = ev.key.toLowerCase();
      if (k === 'k') { ev.preventDefault(); editLink(); return; }
      if (k === 'e') { ev.preventDefault(); toggleTag('code'); return; }
    }
    if (ev.key === 'Enter' && !ev.shiftKey && onEnter) { onEnter(el, ev); return; }
    if (ev.key === 'Enter') {
      ev.preventDefault();
      document.execCommand('insertLineBreak');
      return;
    }
    if (ev.key === 'Backspace' && onBackspaceEmpty && el.textContent === '' && !el.querySelector('img')) {
      ev.preventDefault();
      onBackspaceEmpty(el);
    }
  });
  return el;
}

const readRich = (el) => cleanInline(el.innerHTML);

// Barra che compare sopra il testo selezionato
const bar = h('div', { class: 'rt-bar', role: 'toolbar', 'aria-label': t('article_admin.format_bar'), hidden: true },
  barBtn('bold', '<strong>B</strong>', t('article_admin.fmt_bold') + ' (Ctrl+B)', () => document.execCommand('bold')),
  barBtn('italic', '<em>I</em>', t('article_admin.fmt_italic') + ' (Ctrl+I)', () => document.execCommand('italic')),
  barBtn('link', t('article_admin.fmt_link'), t('article_admin.fmt_link') + ' (Ctrl+K)', editLink),
  barBtn('code', '<code>&lt;/&gt;</code>', t('article_admin.fmt_code') + ' (Ctrl+E)', () => toggleTag('code')),
  barBtn('kbd', '<kbd>' + escText(t('article_admin.fmt_kbd_short')) + '</kbd>', t('article_admin.fmt_kbd'), () => toggleTag('kbd')),
  barBtn('clear', '⌫', t('article_admin.fmt_clear'), () => { document.execCommand('removeFormat'); document.execCommand('unlink'); unwrapTag('code'); unwrapTag('kbd'); }),
);
document.body.append(bar);

function barBtn(name, html, title, fn) {
  const b = h('button', { type: 'button', class: 'rt-bar-btn', title, 'aria-label': title, 'data-cmd': name });
  b.innerHTML = html;
  b.addEventListener('mousedown', (ev) => ev.preventDefault()); // la selezione resta dov'è
  b.addEventListener('click', () => { fn(); markDirty(); placeBar(); });
  return b;
}

function currentRich() {
  const sel = window.getSelection();
  if (!sel || !sel.rangeCount) return null;
  const node = sel.anchorNode;
  const el = node && (node.nodeType === 1 ? node : node.parentElement);
  return el ? el.closest('.rt') : null;
}

function placeBar() {
  const sel = window.getSelection();
  const host = currentRich();
  if (!host || !sel || sel.isCollapsed) { bar.hidden = true; return; }
  const r = sel.getRangeAt(0).getBoundingClientRect();
  if (!r.width && !r.height) { bar.hidden = true; return; }
  bar.hidden = false;
  const top = window.scrollY + r.top - bar.offsetHeight - 8;
  const left = Math.max(8, Math.min(window.scrollX + r.left + r.width / 2 - bar.offsetWidth / 2, window.scrollX + document.documentElement.clientWidth - bar.offsetWidth - 8));
  bar.style.top = Math.max(window.scrollY + 4, top) + 'px';
  bar.style.left = left + 'px';
  const inLink = closestInSelection('a');
  bar.querySelector('[data-cmd="link"]').setAttribute('aria-pressed', inLink ? 'true' : 'false');
  bar.querySelector('[data-cmd="code"]').setAttribute('aria-pressed', closestInSelection('code') ? 'true' : 'false');
  bar.querySelector('[data-cmd="kbd"]').setAttribute('aria-pressed', closestInSelection('kbd') ? 'true' : 'false');
}
document.addEventListener('selectionchange', () => requestAnimationFrame(placeBar));
window.addEventListener('scroll', () => { if (!bar.hidden) placeBar(); }, { passive: true });

function closestInSelection(tag) {
  const sel = window.getSelection();
  if (!sel || !sel.rangeCount) return null;
  let n = sel.anchorNode;
  n = n && (n.nodeType === 1 ? n : n.parentElement);
  const found = n ? n.closest(tag) : null;
  return found && found.closest('.rt') ? found : null;
}

function editLink() {
  const host = currentRich();
  if (!host) return;
  const sel = window.getSelection();
  const saved = sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
  const existing = closestInSelection('a');
  if (!existing && (!saved || saved.collapsed)) { toast(t('article_admin.link_select_text')); return; }
  const input = h('input', { class: 'input', type: 'text', value: existing ? existing.getAttribute('href') : '', placeholder: 'https://…', autofocus: true, spellcheck: 'false' });
  const restore = () => {
    host.focus();
    if (saved) { sel.removeAllRanges(); sel.addRange(saved); }
  };
  const apply = () => {
    const href = safeHref(input.value);
    if (input.value.trim() && !href) { toast(t('article_admin.link_invalid'), 'error'); return false; }
    restore();
    if (!href) { if (existing) existing.replaceWith(...existing.childNodes); }
    else if (existing) existing.setAttribute('href', href);
    else document.execCommand('createLink', false, href);
    markDirty();
    return true;
  };
  const m = modal({
    title: t('article_admin.fmt_link'),
    body: [h('label', { class: 'field' }, h('span', { class: 'field-label' }, t('article_admin.link_address')), input),
      h('p', { class: 'field-hint' }, t('article_admin.link_hint'))],
    actions: [
      ...(existing ? [{ label: t('article_admin.link_remove'), onClick: () => { restore(); existing.replaceWith(...existing.childNodes); markDirty(); } }] : []),
      { label: t('common.cancel'), onClick: restore },
      { label: t('common.save'), primary: true, onClick: apply },
    ],
  });
  input.addEventListener('keydown', (ev) => {
    if (ev.key === 'Enter') { ev.preventDefault(); if (apply() !== false) m.close(); }
  });
}

function unwrapTag(tag) {
  const found = closestInSelection(tag);
  if (found) found.replaceWith(document.createTextNode(found.textContent));
}

/** Codice (<code>) o tasto (<kbd>): avvolge il testo selezionato, o lo libera se lo è già */
function toggleTag(tag) {
  const found = closestInSelection(tag);
  if (found) { found.replaceWith(document.createTextNode(found.textContent)); markDirty(); return; }
  const sel = window.getSelection();
  if (!sel.rangeCount || sel.isCollapsed || !currentRich()) return;
  const range = sel.getRangeAt(0);
  const el = document.createElement(tag);
  el.textContent = range.toString();
  range.deleteContents();
  range.insertNode(el);
  sel.removeAllRanges();
  const after = document.createRange();
  after.setStartAfter(el);
  sel.addRange(after);
  markDirty();
}

function caretToEnd(el) {
  el.focus();
  const r = document.createRange();
  r.selectNodeContents(el);
  r.collapse(false);
  const sel = window.getSelection();
  sel.removeAllRanges();
  sel.addRange(r);
}

function caretAtStart(el) {
  const sel = window.getSelection();
  if (!sel.rangeCount || !sel.isCollapsed) return false;
  const r = document.createRange();
  r.selectNodeContents(el);
  r.setEnd(sel.anchorNode, sel.anchorOffset);
  return r.toString() === '' && !r.cloneContents().querySelector('img');
}

// ------------------------------------------------------------------
// Blocchi
// ------------------------------------------------------------------

function blank(type) {
  switch (type) {
    case 'h': return { type, level: 2, text: '' };
    case 'list': return { type, ordered: false, items: [''] };
    case 'image': return { type, media: 0, alt: '', caption: '' };
    case 'table': return { type, header: true, rows: [['', ''], ['', '']] };
    case 'code': return { type, lang: 'sql', text: '' };
    case 'note': return { type, tone: 'info', html: '' };
    case 'html': return { type, html: '' };
    case 'diagram': return { type, project: 0, title: '', token: '', link: true, caption: '', model: null };
    default: return { type: 'p', html: '' };
  }
}

/** Costruisce il riquadro di un blocco: { el, read } */
function build(data) {
  const body = h('div', { class: 'blk-body' });
  const el = h('div', { class: 'blk blk-' + data.type, 'data-type': data.type });
  const item = { data, el, read: () => data, focus: null };
  const tools = h('div', { class: 'blk-tools' },
    h('span', { class: 'blk-type', title: t('article_admin.block_' + data.type) }, ICONS[data.type] + ' ' + t('article_admin.block_' + data.type)),
    h('span', { class: 'blk-spacer' }),
    toolBtn('↑', t('article_admin.move_up'), () => move(item, -1)),
    toolBtn('↓', t('article_admin.move_down'), () => move(item, 1)),
    toolBtn('+', t('article_admin.add_below'), (ev) => typeMenu(ev.currentTarget, (type) => insertAt(items.indexOf(item) + 1, blank(type)))),
    toolBtn('×', t('article_admin.remove_block'), () => removeItem(item)),
  );
  el.append(tools, body);
  BUILDERS[data.type](item, body);
  return item;
}

function toolBtn(text, label, fn) {
  return h('button', { type: 'button', class: 'blk-btn', title: label, 'aria-label': label, onclick: fn }, text);
}

const BUILDERS = {
  p(item, body) {
    const ed = rich(item.data.html, {
      placeholder: t('article_admin.ph_paragraph'), className: 'rt-p',
      onEnter: (el, ev) => { ev.preventDefault(); splitParagraph(item, el); },
      onBackspaceEmpty: () => removeItem(item, true),
    });
    body.append(ed);
    item.read = () => ({ type: 'p', html: readRich(ed) });
    item.focus = () => caretToEnd(ed);
  },

  h(item, body) {
    const level = h('select', { class: 'select select-small', 'aria-label': t('article_admin.heading_level'), onchange: markDirty },
      h('option', { value: '2' }, t('article_admin.heading_2')),
      h('option', { value: '3' }, t('article_admin.heading_3')));
    level.value = String(item.data.level === 3 ? 3 : 2);
    const input = h('input', { class: 'input heading-input', value: item.data.text || '', maxlength: 200, placeholder: t('article_admin.ph_heading'), 'aria-label': t('article_admin.block_h'), oninput: markDirty });
    const sync = () => { input.classList.toggle('is-h3', level.value === '3'); };
    level.addEventListener('change', sync);
    sync();
    input.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter') { ev.preventDefault(); insertAt(items.indexOf(item) + 1, blank('p')); }
    });
    // facoltativi: ancora (link diretto alla sezione) e nome più corto nell'indice
    const anchor = h('input', { class: 'input input-small', value: item.data.anchor || '', maxlength: 60, spellcheck: 'false', autocapitalize: 'off', oninput: markDirty });
    anchor.addEventListener('blur', () => { if (anchor.value.trim()) anchor.value = slugify(anchor.value); });
    const toc = h('input', { class: 'input input-small', value: item.data.toc || '', maxlength: 120, oninput: markDirty });
    const tocField = h('label', { class: 'field' }, h('span', { class: 'field-label' }, t('article_admin.heading_toc')), toc,
      h('span', { class: 'field-hint' }, t('article_admin.heading_toc_hint')));
    const summary = h('summary', {}, t('article_admin.heading_more'));
    const more = h('details', { class: 'heading-more' },
      summary,
      h('div', { class: 'heading-more-fields' },
        h('label', { class: 'field' }, h('span', { class: 'field-label' }, t('article_admin.heading_anchor')), anchor,
          h('span', { class: 'field-hint' }, t('article_admin.heading_anchor_hint'))),
        tocField));
    // chiuso: il riassunto mostra l'ancora scelta
    const syncMore = () => {
      anchor.placeholder = slugify(input.value);
      toc.placeholder = input.value;
      tocField.hidden = level.value === '3';
      const a = anchor.value.trim() ? slugify(anchor.value) : '';
      summary.textContent = t('article_admin.heading_more') + (a ? ' (#' + a + ')' : '');
    };
    input.addEventListener('input', syncMore);
    level.addEventListener('change', syncMore);
    anchor.addEventListener('input', syncMore);
    syncMore();
    body.append(h('div', { class: 'heading-row' }, level, input), more);
    item.read = () => ({
      type: 'h', level: Number(level.value), text: input.value.trim(),
      anchor: anchor.value.trim() ? slugify(anchor.value) : '',
      toc: level.value === '3' ? '' : toc.value.trim(),
    });
    item.focus = () => input.focus();
  },

  list(item, body) {
    let ordered = !!item.data.ordered;
    let list = makeList(ordered, item.data.items && item.data.items.length ? item.data.items : ['']);
    const kind = h('select', { class: 'select select-small', 'aria-label': t('article_admin.list_kind') },
      h('option', { value: 'ul' }, t('article_admin.list_bullets')),
      h('option', { value: 'ol' }, t('article_admin.list_numbers')));
    kind.value = ordered ? 'ol' : 'ul';
    kind.addEventListener('change', () => {
      ordered = kind.value === 'ol';
      const next = makeList(ordered, [...list.children].map((li) => li.innerHTML));
      list.replaceWith(next);
      list = next;
      markDirty();
    });
    function makeList(ord, values) {
      const l = h(ord ? 'ol' : 'ul', { class: 'rt rt-list', contenteditable: 'true', 'aria-label': t('article_admin.block_list') });
      for (const v of values) { const li = document.createElement('li'); li.innerHTML = v || ''; l.append(li); }
      l.addEventListener('input', () => {
        if (!l.querySelector('li')) l.innerHTML = '<li><br></li>';
        markDirty();
      });
      l.addEventListener('paste', (ev) => { ev.preventDefault(); document.execCommand('insertText', false, (ev.clipboardData || window.clipboardData).getData('text/plain')); });
      l.addEventListener('keydown', (ev) => {
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'k') { ev.preventDefault(); editLink(); return; }
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'e') { ev.preventDefault(); toggleTag('code'); return; }
        if (ev.key !== 'Enter' || ev.shiftKey) return;
        const sel = window.getSelection();
        const node = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement);
        const li = node && node.closest('li');
        if (li && li.textContent.trim() === '' && li === l.lastElementChild && l.children.length > 1) {
          // Invio su una voce vuota in fondo: l'elenco finisce, si continua con un paragrafo
          ev.preventDefault();
          li.remove();
          insertAt(items.indexOf(item) + 1, blank('p'));
        }
      });
      return l;
    }
    body.append(h('div', { class: 'blk-options' }, kind), list);
    item.read = () => ({ type: 'list', ordered, items: [...list.querySelectorAll(':scope > li')].map((li) => cleanInline(li.innerHTML)) });
    item.focus = () => caretToEnd(list.lastElementChild || list);
  },

  image(item, body) {
    const d = item.data;
    const draw = () => {
      body.textContent = '';
      const m = media.get(Number(d.media));
      if (!m) {
        const file = h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif', class: 'visually-hidden' });
        file.addEventListener('change', () => { if (file.files[0]) upload(file.files[0]); });
        const drop = h('div', { class: 'image-empty' },
          h('p', {}, t('article_admin.image_empty')),
          h('div', { class: 'blk-options' },
            h('button', { type: 'button', class: 'btn btn-primary btn-small', onclick: () => file.click() }, t('article_admin.image_upload')),
            h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => pickMedia((mm) => { d.media = mm.id; markDirty(); draw(); }) }, t('article_admin.image_library'))),
          h('p', { class: 'field-hint' }, t('article_admin.image_hint', { mb: A.maxMb })),
          file);
        drop.addEventListener('dragover', (ev) => { ev.preventDefault(); drop.classList.add('is-over'); });
        drop.addEventListener('dragleave', () => drop.classList.remove('is-over'));
        drop.addEventListener('drop', (ev) => {
          ev.preventDefault();
          drop.classList.remove('is-over');
          const f = ev.dataTransfer.files && ev.dataTransfer.files[0];
          if (f) upload(f);
        });
        body.append(drop);
        return;
      }
      const alt = h('input', { class: 'input', value: d.alt || '', maxlength: 300, placeholder: t('article_admin.ph_alt'), oninput: (ev) => { d.alt = ev.target.value; markDirty(); alt.classList.toggle('is-missing', !ev.target.value.trim()); } });
      alt.classList.toggle('is-missing', !(d.alt || '').trim());
      const caption = rich(d.caption, { placeholder: t('article_admin.ph_caption'), className: 'rt-caption', label: t('article_admin.caption') });
      caption.addEventListener('input', () => { d.caption = readRich(caption); });
      body.append(
        h('figure', { class: 'image-preview' }, h('img', { src: m.url, alt: '', width: m.width, height: m.height })),
        h('label', { class: 'field' }, h('span', { class: 'field-label' }, t('article_admin.alt'), ' ', h('span', { class: 'field-hint' }, t('article_admin.alt_hint'))), alt),
        h('div', { class: 'field' }, h('span', { class: 'field-label' }, t('article_admin.caption')), caption),
        h('div', { class: 'blk-options' },
          h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => pickMedia((mm) => { d.media = mm.id; markDirty(); draw(); }) }, t('article_admin.image_replace')),
          h('span', { class: 'field-hint' }, m.name + ' — ' + m.width + '×' + m.height + ' px')),
      );
      item.read = () => ({ type: 'image', media: Number(d.media) || 0, alt: (d.alt || '').trim(), caption: readRich(caption) });
    };
    async function upload(file) {
      if (file.size > A.maxMb * 1048576) { toast(t('article_admin.media_too_big', { mb: A.maxMb }), 'error'); return; }
      body.classList.add('is-busy');
      try {
        const m = await uploadFile(file);
        d.media = m.id;
        markDirty();
        draw();
      } catch (e) {
        toast(e.message, 'error');
      } finally {
        body.classList.remove('is-busy');
      }
    }
    item.read = () => ({ type: 'image', media: Number(d.media) || 0, alt: (d.alt || '').trim(), caption: d.caption || '' });
    draw();
  },

  table(item, body) {
    const d = item.data;
    let rows = (d.rows && d.rows.length ? d.rows : [['', ''], ['', '']]).map((r) => r.slice());
    let header = d.header !== false;
    const grid = h('div', { class: 'table-edit' });
    const headerBox = h('input', { type: 'checkbox', checked: header, onchange: () => { header = headerBox.checked; collect(); draw(); markDirty(); } });
    let focusCell = [0, 0];
    const collect = () => {
      rows = [...grid.querySelectorAll('tr')].map((tr) => [...tr.children].map((td) => cleanInline(td.firstChild.innerHTML)));
    };
    const draw = () => {
      const table = h('table', {});
      rows.forEach((r, ri) => {
        const tr = h('tr', { class: header && ri === 0 ? 'is-head' : '' });
        r.forEach((c, ci) => {
          const cell = rich(c, { className: 'rt-cell', label: t('article_admin.cell', { row: ri + 1, col: ci + 1 }) });
          cell.addEventListener('focus', () => { focusCell = [ri, ci]; });
          tr.append(h('td', {}, cell));
        });
        table.append(tr);
      });
      grid.textContent = '';
      grid.append(table);
    };
    const act = (fn) => () => { collect(); fn(); draw(); markDirty(); };
    const cols = () => (rows[0] || []).length;
    body.append(
      h('div', { class: 'blk-options' },
        h('label', { class: 'check' }, headerBox, ' ', t('article_admin.table_header')),
        h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: act(() => { rows.push(new Array(cols()).fill('')); }) }, t('article_admin.table_add_row')),
        h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: act(() => { if (cols() < 20) rows.forEach((r) => r.push('')); }) }, t('article_admin.table_add_col')),
        h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: act(() => { if (rows.length > 1) rows.splice(Math.min(focusCell[0], rows.length - 1), 1); }) }, t('article_admin.table_del_row')),
        h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: act(() => { if (cols() > 1) { const c = Math.min(focusCell[1], cols() - 1); rows.forEach((r) => r.splice(c, 1)); } }) }, t('article_admin.table_del_col'))),
      grid,
      h('p', { class: 'field-hint' }, t('article_admin.table_hint')));
    draw();
    item.read = () => { collect(); return { type: 'table', header, rows }; };
  },

  code(item, body) {
    const lang = h('select', { class: 'select select-small', 'aria-label': t('article_admin.code_lang'), onchange: markDirty },
      h('option', { value: 'sql' }, 'SQL'), h('option', { value: 'text' }, t('article_admin.code_text')));
    lang.value = item.data.lang === 'text' ? 'text' : 'sql';
    const ta = h('textarea', { class: 'textarea code-input', rows: 6, spellcheck: 'false', 'aria-label': t('article_admin.block_code'), placeholder: 'CREATE TABLE …' });
    ta.value = item.data.text || '';
    const fit = () => { ta.style.height = 'auto'; ta.style.height = Math.min(600, ta.scrollHeight + 4) + 'px'; };
    ta.addEventListener('input', () => { fit(); markDirty(); });
    ta.addEventListener('keydown', (ev) => {
      if (ev.key === 'Tab' && !ev.shiftKey) { ev.preventDefault(); document.execCommand('insertText', false, '  '); }
    });
    body.append(h('div', { class: 'blk-options' }, lang), ta);
    requestAnimationFrame(fit);
    item.read = () => ({ type: 'code', lang: lang.value, text: ta.value.replace(/\s+$/, '') });
    item.focus = () => ta.focus();
  },

  note(item, body) {
    const tone = h('select', { class: 'select select-small', 'aria-label': t('article_admin.note_tone'), onchange: () => { sync(); markDirty(); } },
      h('option', { value: 'info' }, t('article_admin.note_info')), h('option', { value: 'warn' }, t('article_admin.note_warn')),
      h('option', { value: 'mark' }, t('article_admin.note_mark')));
    tone.value = ['warn', 'mark'].includes(item.data.tone) ? item.data.tone : 'info';
    const ed = rich(item.data.html, { placeholder: t('article_admin.ph_note'), className: 'rt-note' });
    const sync = () => { ed.classList.toggle('is-warn', tone.value === 'warn'); ed.classList.toggle('is-mark', tone.value === 'mark'); };
    sync();
    body.append(h('div', { class: 'blk-options' }, tone), ed);
    item.read = () => ({ type: 'note', tone: tone.value, html: readRich(ed) });
    item.focus = () => caretToEnd(ed);
  },

  html(item, body) {
    const ta = h('textarea', { class: 'textarea code-input', rows: 5, spellcheck: 'false', 'aria-label': t('article_admin.block_html'), placeholder: '<iframe src="…"></iframe>' });
    ta.value = item.data.html || '';
    ta.addEventListener('input', markDirty);
    body.append(ta, h('p', { class: 'field-hint' }, t('article_admin.html_hint')));
    item.read = () => ({ type: 'html', html: ta.value.trim() });
    item.focus = () => ta.focus();
  },

  diagram(item, body) {
    const d = item.data;
    const draw = () => {
      body.textContent = '';
      if (!d.model) {
        body.append(h('div', { class: 'image-empty' },
          h('p', {}, t('article_admin.diagram_empty')),
          h('button', { type: 'button', class: 'btn btn-primary btn-small', onclick: choose }, t('article_admin.diagram_choose'))));
        return;
      }
      const preview = h('div', { class: 'diagram-preview squared' });
      try {
        clearMeasureCache();
        const model = normalize(d.model);
        preview.innerHTML = standaloneSVG(model, computeLayout(model), { padding: 22, background: '' });
        const svg = preview.querySelector('svg');
        if (svg) { svg.removeAttribute('height'); svg.style.maxWidth = '100%'; svg.style.height = 'auto'; }
      } catch (e) {
        preview.textContent = t('article_admin.diagram_error');
      }
      const caption = rich(d.caption, { placeholder: t('article_admin.ph_caption'), className: 'rt-caption', label: t('article_admin.caption') });
      caption.addEventListener('input', () => { d.caption = readRich(caption); });
      const link = h('input', { type: 'checkbox', checked: !!d.link && !!d.token, disabled: !d.token, onchange: (ev) => { d.link = ev.target.checked; markDirty(); } });
      // disegno salvato nella pagina senza un progetto di origine (come quelli della guida):
      // niente link e niente aggiornamento, si può solo sostituire con un progetto
      const fromProject = !!d.project;
      body.append(...[
        h('p', { class: 'diagram-title' }, h('strong', {}, d.title || (fromProject ? '#' + d.project : t('article_admin.diagram_embedded')))),
        preview,
        h('div', { class: 'field' }, h('span', { class: 'field-label' }, t('article_admin.caption')), caption),
        fromProject ? h('label', { class: 'check' }, link, ' ', t('article_admin.diagram_link')) : null,
        fromProject && !d.token ? h('p', { class: 'field-hint' }, t('article_admin.diagram_not_shared')) : null,
        h('div', { class: 'blk-options' },
          fromProject ? h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: () => load(d.project) }, t('article_admin.diagram_refresh')) : null,
          h('button', { type: 'button', class: 'btn btn-ghost btn-small', onclick: choose }, t('article_admin.diagram_change'))),
        h('p', { class: 'field-hint' }, t(fromProject ? 'article_admin.diagram_hint' : 'article_admin.diagram_embedded_hint')),
      ].filter(Boolean));
      item.read = () => ({ type: 'diagram', project: d.project, title: d.title, token: d.token, link: !!d.link && !!d.token, caption: readRich(caption), model: d.model });
    };
    async function load(id) {
      body.classList.add('is-busy');
      try {
        const res = await getJson(A.urls.project + id + '.json');
        Object.assign(d, { project: res.project, title: res.title, token: res.token, model: res.model });
        if (!res.token) d.link = false;
        markDirty();
        draw();
        toast(t('article_admin.diagram_loaded'));
      } catch (e) {
        toast(e.message, 'error');
      } finally {
        body.classList.remove('is-busy');
      }
    }
    async function choose() {
      let list;
      try { list = (await getJson(A.urls.projects)).projects; } catch (e) { toast(e.message, 'error'); return; }
      if (!list.length) { toast(t('article_admin.diagram_no_projects'), 'error'); return; }
      const m = modal({
        title: t('article_admin.diagram_choose'),
        wide: true,
        body: h('ul', { class: 'pick-list' }, list.map((p) => h('li', {},
          h('button', { type: 'button', class: 'pick-item', onclick: () => { m.close(); load(p.id); } },
            h('strong', {}, p.title), h('span', {}, t('editor.notation_short_' + p.notation) + ', ' + p.updated))))),
      });
    }
    item.read = () => ({ ...d });
    draw();
  },
};

// ------------------------------------------------------------------
// Elenco dei blocchi
// ------------------------------------------------------------------

function render() {
  root.textContent = '';
  for (const it of items) root.append(it.el);
  root.append(addBar);
}

function insertAt(index, data, focus = true) {
  const it = build(data);
  index = Math.max(0, Math.min(index, items.length));
  items.splice(index, 0, it);
  root.insertBefore(it.el, items[index + 1] ? items[index + 1].el : addBar);
  markDirty();
  // il cursore passa subito al nuovo blocco (non resta sul pulsante appena premuto)
  if (focus && it.focus) it.focus();
  else if (focus) {
    const first = it.el.querySelector('.blk-body button, .blk-body input, .blk-body textarea, .blk-body [contenteditable]');
    if (first) first.focus();
    it.el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
  return it;
}

function move(item, dir) {
  const i = items.indexOf(item);
  const j = i + dir;
  if (j < 0 || j >= items.length) return;
  items.splice(i, 1);
  items.splice(j, 0, item);
  root.insertBefore(item.el, items[j + 1] ? items[j + 1].el : addBar);
  item.el.scrollIntoView({ block: 'nearest' });
  markDirty();
}

async function removeItem(item, quiet = false) {
  const data = item.read();
  const empty = JSON.stringify(data) === JSON.stringify(blank(data.type)) || (data.type === 'p' && !data.html);
  if (!quiet && !empty && !(await confirmDialog(t('article_admin.remove_confirm'), { danger: true, okLabel: t('common.delete') }))) return;
  const i = items.indexOf(item);
  items.splice(i, 1);
  item.el.remove();
  if (!items.length) insertAt(0, blank('p'));
  else if (quiet) {
    const prev = items[Math.max(0, i - 1)];
    if (prev && prev.focus) prev.focus();
  }
  markDirty();
}

function splitParagraph(item, el) {
  const sel = window.getSelection();
  if (!sel.rangeCount) return;
  const range = sel.getRangeAt(0);
  range.deleteContents();
  const tail = document.createRange();
  tail.setStart(range.endContainer, range.endOffset);
  tail.setEnd(el, el.childNodes.length);
  const box = document.createElement('div');
  box.append(tail.extractContents());
  const rest = cleanInline(box.innerHTML);
  const next = insertAt(items.indexOf(item) + 1, { type: 'p', html: rest }, false);
  const ed = next.el.querySelector('.rt');
  ed.focus();
  const r = document.createRange();
  r.setStart(ed, 0);
  r.collapse(true);
  sel.removeAllRanges();
  sel.addRange(r);
}

function typeMenu(anchor, onPick) {
  document.querySelectorAll('.type-menu').forEach((m) => m.remove());
  const menu = h('div', { class: 'type-menu', role: 'menu' },
    TYPES.map((type) => h('button', {
      type: 'button', role: 'menuitem', class: 'type-menu-item',
      onclick: () => { menu.remove(); onPick(type); },
    }, h('span', { class: 'type-icon', 'aria-hidden': 'true' }, ICONS[type]), t('article_admin.block_' + type))));
  document.body.append(menu);
  const r = anchor.getBoundingClientRect();
  menu.style.top = (window.scrollY + r.bottom + 4) + 'px';
  menu.style.left = Math.max(8, Math.min(window.scrollX + r.right - menu.offsetWidth, window.scrollX + document.documentElement.clientWidth - menu.offsetWidth - 8)) + 'px';
  menu.querySelector('button').focus();
  const close = (ev) => {
    if (ev.type === 'keydown' && ev.key !== 'Escape') return;
    if (ev.type === 'mousedown' && menu.contains(ev.target)) return;
    menu.remove();
    document.removeEventListener('mousedown', close, true);
    document.removeEventListener('keydown', close, true);
  };
  setTimeout(() => {
    document.addEventListener('mousedown', close, true);
    document.addEventListener('keydown', close, true);
  }, 0);
}

const addBar = h('div', { class: 'add-bar' },
  h('span', { class: 'add-bar-label' }, t('article_admin.add_block')),
  TYPES.map((type) => h('button', {
    type: 'button', class: 'btn btn-ghost btn-small', onclick: () => insertAt(items.length, blank(type)),
  }, h('span', { class: 'type-icon', 'aria-hidden': 'true' }, ICONS[type]), ' ', t('article_admin.block_' + type))));

// ------------------------------------------------------------------
// Immagini e progetti dal server
// ------------------------------------------------------------------

async function getJson(url) {
  const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
  let data = null;
  try { data = await res.json(); } catch (e) { data = null; }
  if (!res.ok || !data || data.ok === false) throw new Error((data && data.error) || t('article_admin.network_error'));
  return data;
}

async function uploadFile(file) {
  const fd = new FormData();
  fd.append('file', file);
  fd.append('_token', cfg.csrf);
  const res = await fetch(A.urls.upload, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-Token': cfg.csrf }, credentials: 'same-origin' });
  let data = null;
  try { data = await res.json(); } catch (e) { data = null; }
  if (!res.ok || !data || !data.ok) throw new Error((data && data.error) || t('article_admin.network_error'));
  media.set(data.media.id, data.media);
  toast(t('article_admin.image_uploaded'));
  return data.media;
}

async function pickMedia(onPick) {
  let list;
  try { list = (await getJson(A.urls.media)).media; } catch (e) { toast(e.message, 'error'); return; }
  const file = h('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp,image/gif', class: 'visually-hidden' });
  const m = modal({
    title: t('article_admin.image_library'),
    wide: true,
    body: [
      h('div', { class: 'blk-options' },
        h('button', { type: 'button', class: 'btn btn-primary btn-small', onclick: () => file.click() }, t('article_admin.image_upload')),
        file),
      list.length
        ? h('ul', { class: 'media-pick' }, list.map((mm) => h('li', {},
          h('button', { type: 'button', class: 'media-pick-item', title: mm.name, onclick: () => { media.set(mm.id, mm); m.close(); onPick(mm); } },
            h('img', { src: mm.thumb, alt: '', loading: 'lazy' }), h('span', {}, mm.name)))))
        : h('p', { class: 'muted' }, t('article_admin.media_none')),
    ],
  });
  file.addEventListener('change', async () => {
    if (!file.files[0]) return;
    try {
      const mm = await uploadFile(file.files[0]);
      m.close();
      onPick(mm);
    } catch (e) { toast(e.message, 'error'); }
  });
}

// ------------------------------------------------------------------
// Avvio, salvataggio, campi laterali
// ------------------------------------------------------------------

function collect() {
  return items.map((it) => it.read());
}

items = (Array.isArray(A.blocks) && A.blocks.length ? A.blocks : [blank('p')])
  .filter((b) => b && TYPES.includes(b.type))
  .map((b) => build(JSON.parse(JSON.stringify(b))));
render();

form.addEventListener('submit', (ev) => {
  hidden.value = JSON.stringify(collect());
  const preview = ev.submitter && ev.submitter.hasAttribute('data-preview');
  if (!preview) submitting = true;
});

window.addEventListener('beforeunload', (ev) => {
  if (dirty && !submitting) { ev.preventDefault(); ev.returnValue = ''; }
});

for (const id of ['art-title', 'art-slug', 'art-desc', 'art-seo-title', 'art-seo-desc', 'art-position', 'art-category', 'art-status', 'art-lang']) {
  const f = document.getElementById(id);
  if (f) f.addEventListener('input', markDirty);
}

// indirizzo: se il campo è vuoto si mostra quello che verrà creato dal titolo
const title = document.getElementById('art-title');
const slug = document.getElementById('art-slug');
function slugify(s) {
  return String(s || '').replace(/[äÄ]/g, 'ae').replace(/[öÖ]/g, 'oe').replace(/[üÜ]/g, 'ue').replace(/ß/g, 'ss')
    .normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120).replace(/-+$/, '');
}
const syncSlug = () => { slug.placeholder = slugify(title.value) || ''; };
title.addEventListener('input', syncSlug);
syncSlug();
slug.addEventListener('blur', () => { if (slug.value.trim()) slug.value = slugify(slug.value); });

// l'indirizzo inizia con la lingua e la categoria: /it/esercizi-svolti/...
const langSel = document.getElementById('art-lang');
const catSel = document.getElementById('art-category');
const prefix = document.getElementById('slug-prefix');
const pageWarning = document.getElementById('page-warning');
const positionField = document.getElementById('position-field');
function syncPrefix() {
  // senza categoria è una pagina a sé: indirizzo subito dopo la lingua, fuori dagli elenchi
  const isPage = !catSel || catSel.value === '0';
  if (pageWarning) pageWarning.hidden = !isPage;
  if (positionField) positionField.hidden = isPage;
  if (!prefix) return;
  const base = cfg.base.replace(/\/$/, '');
  const lang = langSel ? langSel.value : A.lang;
  const slugs = (A.catSlugs || {})[catSel ? catSel.value : ''] || null;
  const cat = isPage ? '' : (slugs && slugs[lang] ? slugs[lang] : '…') + '/';
  prefix.textContent = base + (lang === A.defaultLang ? '' : '/' + lang) + '/' + cat;
  prefix.title = prefix.textContent;
}
if (langSel) langSel.addEventListener('change', syncPrefix);
if (catSel) catSel.addEventListener('change', syncPrefix);

// descrizioni e titolo per Google: caratteri usati
for (const [fieldId, countId] of [['art-desc', 'desc-count'], ['art-seo-title', 'seo-title-count'], ['art-seo-desc', 'seo-desc-count']]) {
  const field = document.getElementById(fieldId);
  const count = document.getElementById(countId);
  if (!field || !count) continue;
  const hint = count.textContent;
  const upd = () => { count.textContent = hint + ' ' + t('article_admin.chars', { n: field.value.length }); };
  field.addEventListener('input', upd);
  upd();
}

// Piccole utilità per costruire l'interfaccia senza librerie esterne.

import { t, getLang } from '../core/i18n.js';

/**
 * h('button', { class: 'btn', onclick: fn }, 'Testo')
 * Gli attributi che iniziano con "on" diventano gestori di eventi.
 */
export function h(tag, attrs = {}, ...children) {
  const el = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs || {})) {
    if (v === null || v === undefined || v === false) continue;
    if (k.startsWith('on') && typeof v === 'function') el.addEventListener(k.slice(2).toLowerCase(), v);
    else if (k === 'class') el.className = v;
    else if (k === 'dataset') Object.assign(el.dataset, v);
    else if (k === 'value') el.value = v;
    else if (k === 'checked') el.checked = !!v;
    else if (k === 'html') el.innerHTML = v;
    else if (v === true) el.setAttribute(k, '');
    else el.setAttribute(k, String(v));
  }
  for (const c of children.flat(Infinity)) {
    if (c === null || c === undefined || c === false) continue;
    el.append(c instanceof Node ? c : document.createTextNode(String(c)));
  }
  return el;
}

export function esc(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

let toastTimer = null;
export function toast(message, type = 'info') {
  let box = document.getElementById('toast');
  if (!box) {
    box = h('div', { id: 'toast', class: 'toast', role: 'status', 'aria-live': 'polite' });
    document.body.append(box);
  }
  box.textContent = message;
  box.className = 'toast is-visible toast-' + type;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { box.className = 'toast'; }, type === 'error' ? 6000 : 2600);
}

export async function copyText(text) {
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch (e) {
    const ta = h('textarea', { style: 'position:fixed;left:-9999px;top:0' });
    ta.value = text;
    document.body.append(ta);
    ta.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
    ta.remove();
    return ok;
  }
}

export function downloadBlob(blob, filename) {
  const url = URL.createObjectURL(blob);
  const a = h('a', { href: url, download: filename });
  document.body.append(a);
  a.click();
  a.remove();
  setTimeout(() => URL.revokeObjectURL(url), 2000);
}

export function downloadText(text, filename, mime = 'text/plain') {
  downloadBlob(new Blob([text], { type: mime + ';charset=utf-8' }), filename);
}

/** Nome di file sicuro a partire dal titolo del progetto */
export function fileName(title, ext) {
  const base = String(title || 'diagramma').normalize('NFD').replace(/[̀-ͯ]/g, '')
    .replace(/[^A-Za-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60) || 'diagramma';
  return base + '.' + ext;
}

/** Finestra modale accessibile: restituisce { el, close } */
export function modal({ title, body, actions = [], onClose, wide = false }) {
  const prev = document.activeElement;
  const close = () => {
    overlay.remove();
    document.removeEventListener('keydown', onKey, true);
    if (prev && prev.focus) prev.focus();
    if (onClose) onClose();
  };
  const onKey = (ev) => {
    if (ev.key === 'Escape') { ev.stopPropagation(); close(); }
  };
  const titleId = 'm' + Math.random().toString(36).slice(2, 8);
  const dialog = h('div', { class: 'modal' + (wide ? ' modal-wide' : ''), role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': titleId },
    h('div', { class: 'modal-head' },
      h('h2', { id: titleId }, title),
      h('button', { class: 'icon-btn', type: 'button', 'aria-label': t('common.close'), onclick: close }, '×')),
    h('div', { class: 'modal-body' }, body),
    actions.length ? h('div', { class: 'modal-actions' }, actions.map((a) => h('button', {
      type: 'button',
      class: 'btn ' + (a.primary ? 'btn-primary' : 'btn-ghost'),
      onclick: () => { if (a.onClick && a.onClick() === false) return; close(); },
    }, a.label))) : null);
  const overlay = h('div', { class: 'modal-overlay', onmousedown: (ev) => { if (ev.target === overlay) close(); } }, dialog);
  document.body.append(overlay);
  document.addEventListener('keydown', onKey, true);
  setTimeout(() => {
    const first = dialog.querySelector('.modal-body [autofocus]')
      || dialog.querySelector('.modal-body input, .modal-body select, .modal-body textarea, .modal-body button')
      || dialog.querySelector('.modal-actions .btn-primary')
      || dialog.querySelector('button');
    if (first) first.focus();
  }, 20);
  return { el: dialog, close };
}

export function confirmDialog(message, { okLabel, danger = false } = {}) {
  return new Promise((resolve) => {
    let done = false;
    const m = modal({
      title: message,
      body: '',
      actions: [
        { label: t('common.cancel'), onClick: () => { done = true; resolve(false); } },
        { label: okLabel || t('common.yes'), primary: true, onClick: () => { done = true; resolve(true); } },
      ],
      onClose: () => { if (!done) resolve(false); },
    });
    if (danger) m.el.classList.add('modal-danger');
  });
}

/** Richiesta JSON al server con il token CSRF */
export async function api(url, { method = 'GET', body = null, csrf = '' } = {}) {
  const opts = { method, headers: { Accept: 'application/json', 'X-Lang': getLang() }, credentials: 'same-origin' };
  if (body !== null) {
    opts.headers['Content-Type'] = 'application/json';
    opts.body = JSON.stringify(body);
  }
  if (csrf) opts.headers['X-CSRF-Token'] = csrf;
  let res;
  try {
    res = await fetch(url, opts);
  } catch (e) {
    throw new Error(t('common.network_error'));
  }
  let data = null;
  try { data = await res.json(); } catch (e) { data = null; }
  if (!res.ok || !data || data.ok === false) {
    const err = new Error((data && data.error) || t('common.error'));
    err.status = res.status;
    err.code = data && data.code;
    throw err;
  }
  return data;
}

/** Invia un evento statistico senza attendere la risposta */
export function trackEvent(cfg, name, meta) {
  if (!cfg || !cfg.csrf) return;
  try {
    fetch(cfg.base.replace(/\/$/, '') + '/api/event', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrf, 'X-Lang': getLang() },
      body: JSON.stringify({ name, meta }),
      keepalive: true,
    }).catch(() => {});
  } catch (e) { /* ignorato */ }
}

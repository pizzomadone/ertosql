// Traduzioni lato client. Le stringhe arrivano dal server (lang/<codice>.php)
// dentro il JSON di configurazione della pagina.

let STRINGS = {};
let LANG = 'en';

export function setI18n(lang, strings) {
  LANG = lang || 'en';
  STRINGS = strings || {};
}

export function getLang() {
  return LANG;
}

export function t(key, params) {
  let node = STRINGS;
  for (const part of key.split('.')) {
    if (node && typeof node === 'object' && part in node) node = node[part];
    else { node = null; break; }
  }
  let s = typeof node === 'string' ? node : key;
  if (params) {
    for (const k of Object.keys(params)) s = s.split('{' + k + '}').join(String(params[k]));
  }
  return s;
}

/** Legge la configurazione JSON inserita nella pagina e inizializza le traduzioni */
export function readPageConfig(id = 'app-config') {
  const el = document.getElementById(id);
  if (!el) return {};
  let cfg = {};
  try { cfg = JSON.parse(el.textContent || '{}'); } catch (e) { cfg = {}; }
  setI18n(cfg.lang, cfg.i18n);
  return cfg;
}

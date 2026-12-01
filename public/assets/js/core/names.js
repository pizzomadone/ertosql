// Utilità per i nomi: confronti senza accenti, identificatori SQL validi.

export function stripAccents(s) {
  return String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '');
}

/** Chiave di confronto: minuscole, senza accenti, senza spazi né simboli */
export function nameKey(s) {
  return stripAccents(s).toLowerCase().replace(/[^a-z0-9]/g, '');
}

/** Prima lettera maiuscola, il resto invariato */
export function capitalize(s) {
  s = String(s || '').trim();
  return s ? s.charAt(0).toUpperCase() + s.slice(1) : s;
}

/** Unisce più parole in CamelCase: "sala operatoria" → "SalaOperatoria" */
export function camel(s) {
  return String(s || '').trim().split(/[\s_-]+/).filter(Boolean).map(capitalize).join('');
}

/**
 * Trasforma un nome in identificatore SQL: spazi → _, toglie simboli,
 * opzionalmente gli accenti (Città → Citta). Non aggiunge virgolette.
 */
export function toIdentifier(name, ascii = true) {
  let s = String(name || '').trim();
  if (ascii) s = stripAccents(s);
  s = s.replace(/\s+/g, '_');
  s = ascii ? s.replace(/[^A-Za-z0-9_]/g, '') : s.replace(/[^\p{L}\p{N}_]/gu, '');
  s = s.replace(/_+/g, '_');
  if (!s) s = 'x';
  if (/^[0-9]/.test(s)) s = '_' + s;
  return s;
}

/** Restituisce il primo candidato non presente in `taken` (Set di nameKey) */
export function firstFree(candidates, taken) {
  for (const c of candidates) {
    if (c && !taken.has(nameKey(c))) return c;
  }
  const base = candidates.find(Boolean) || 'Colonna';
  for (let i = 2; i < 1000; i++) {
    const c = base + i;
    if (!taken.has(nameKey(c))) return c;
  }
  return base + Date.now();
}

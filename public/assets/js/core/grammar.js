// Regole grammaticali per le frasi di "Lettura del modello".
// Ogni lingua può avere le sue (plurale, genere). Per aggiungere una lingua
// basta registrare un oggetto con le stesse funzioni.

const italian = {
  /** Genere probabile di un nome italiano: 'f' oppure 'm' */
  gender(word) {
    const w = String(word || '').trim().toLowerCase();
    if (!w || /\s/.test(w)) return 'm';
    const masculineA = ['problema', 'sistema', 'tema', 'programma', 'schema', 'clima', 'cinema', 'pianeta', 'poeta', 'papa', 'diploma', 'dramma', 'teorema'];
    if (masculineA.includes(w)) return 'm';
    if (/ista$/.test(w)) return 'm';
    if (/(a|à|zione|sione|tà|tù|ie)$/.test(w)) return 'f';
    return 'm';
  },
  /** Plurale di un nome singolo; i nomi composti restano invariati */
  plural(word) {
    const w = String(word || '').trim();
    if (!w || /\s/.test(w)) return w;
    const lower = w.toLowerCase();
    if (/[àèéìòù]$/.test(lower) || /[^aeiou]$/.test(lower)) return w; // città, bar, film
    if (/ista$/.test(lower)) return w.slice(0, -1) + 'i';           // artista → artisti
    if (/(c|g)a$/.test(lower)) return w.slice(0, -1) + 'he';          // banca → banche
    if (/ico$/.test(lower)) return w.slice(0, -1) + 'i';              // medico → medici
    if (/(c|g)o$/.test(lower) && lower.length > 4) return w.slice(0, -1) + 'hi'; // chirurgo → chirurghi
    if (/io$/.test(lower)) return w.slice(0, -1);                     // negozio → negozi
    if (/cia$|gia$/.test(lower)) return w.slice(0, -1) + 'e';
    if (/a$/.test(lower)) return w.slice(0, -1) + (this.gender(w) === 'm' ? 'i' : 'e');
    if (/[oe]$/.test(lower)) return w.slice(0, -1) + 'i';             // museo → musei, paziente → pazienti
    return w;
  },
};

const neutral = {
  gender() { return 'm'; },
  plural(word) { return word; },
};

const REGISTRY = { it: italian };

export function grammarFor(lang) {
  return REGISTRY[lang] || neutral;
}

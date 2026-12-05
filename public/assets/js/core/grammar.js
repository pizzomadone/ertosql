// Regole grammaticali per le frasi di "Lettura del modello" e del pannello
// delle associazioni: genere e plurale dei nomi delle entità.
// Ogni lingua registra un oggetto { gender(word), plural(word), lowerNouns }.
// Le regole sono euristiche: coprono i casi comuni dei nomi di entità.

const single = (w) => !/\s/.test(String(w || '').trim());

const italian = {
  lowerNouns: true,
  gender(word) {
    const w = String(word || '').trim().toLowerCase();
    if (!w || !single(w)) return 'm';
    const masculineA = ['problema', 'sistema', 'tema', 'programma', 'schema', 'clima', 'cinema', 'pianeta', 'poeta', 'papa', 'diploma', 'dramma', 'teorema'];
    if (masculineA.includes(w)) return 'm';
    if (/ista$/.test(w)) return 'm';
    if (/(a|à|zione|sione|tà|tù|ie)$/.test(w)) return 'f';
    return 'm';
  },
  plural(word) {
    const w = String(word || '').trim();
    if (!w || !single(w)) return w;
    const lower = w.toLowerCase();
    if (/[àèéìòù]$/.test(lower) || /[^aeiou]$/.test(lower)) return w;
    if (/ista$/.test(lower)) return w.slice(0, -1) + 'i';
    if (/(c|g)a$/.test(lower)) return w.slice(0, -1) + 'he';
    if (/ico$/.test(lower)) return w.slice(0, -1) + 'i';
    if (/(c|g)o$/.test(lower) && lower.length > 4) return w.slice(0, -1) + 'hi';
    if (/io$/.test(lower)) return w.slice(0, -1);
    if (/cia$|gia$/.test(lower)) return w.slice(0, -1) + 'e';
    if (/a$/.test(lower)) return w.slice(0, -1) + (this.gender(w) === 'm' ? 'i' : 'e');
    if (/[oe]$/.test(lower)) return w.slice(0, -1) + 'i';
    return w;
  },
};

const english = {
  lowerNouns: true,
  gender() { return 'm'; },
  plural(word) {
    const w = String(word || '').trim();
    if (!w || !single(w)) return w;
    const lower = w.toLowerCase();
    const irregular = { person: 'people', child: 'children', man: 'men', woman: 'women', mouse: 'mice', staff: 'staff', data: 'data', equipment: 'equipment', information: 'information', series: 'series', species: 'species' };
    if (irregular[lower]) {
      const p = irregular[lower];
      return w.charAt(0) === w.charAt(0).toUpperCase() ? p.charAt(0).toUpperCase() + p.slice(1) : p;
    }
    if (/[^aeiou]y$/.test(lower)) return w.slice(0, -1) + 'ies';
    // "customers", "order_items": nomi di tabella già al plurale
    if (/[^su]s$/.test(lower)) return w;
    if (/(s|x|z|ch|sh)$/.test(lower)) return w + 'es';
    if (/[^f]fe$/.test(lower)) return w.slice(0, -2) + 'ves';
    return w + 's';
  },
};

const spanish = {
  lowerNouns: true,
  gender(word) {
    const w = String(word || '').trim().toLowerCase();
    if (!w || !single(w)) return 'm';
    if (['mapa', 'día', 'dia', 'problema', 'sistema', 'tema', 'programa', 'idioma', 'clima', 'planeta'].includes(w)) return 'm';
    if (['artista', 'dentista', 'periodista', 'deportista', 'turista', 'tenista', 'pianista', 'atleta', 'poeta', 'astronauta'].includes(w)) return 'm';
    if (/(a|ción|sión|dad|tad|tud|umbre)$/.test(w)) return 'f';
    return 'm';
  },
  plural(word) {
    const w = String(word || '').trim();
    if (!w || !single(w)) return w;
    const lower = w.toLowerCase();
    if (/[aeiouáéó]$/.test(lower)) return w + 's';
    if (/z$/.test(lower)) return w.slice(0, -1) + 'ces';
    if (/ión$/.test(lower)) return w.slice(0, -3) + 'iones';
    if (/[^aeiou]s$/.test(lower) || /[aeiou]s$/.test(lower) && lower.length > 4 && !/[áéíóú]s$/.test(lower)) return w;
    return w + 'es';
  },
};

const french = {
  lowerNouns: true,
  gender(word) {
    const w = String(word || '').trim().toLowerCase();
    if (!w || !single(w)) return 'm';
    if (['musée', 'lycée', 'modèle', 'groupe', 'service', 'stade', 'compte', 'membre', 'article', 'exemple', 'véhicule', 'élève', 'cours', 'livre', 'rôle', 'fichier', 'vétérinaire', 'veterinaire', 'dentiste', 'pédiatre', 'libraire'].includes(w)) return 'm';
    if (/(tion|sion|té|ure|ette|ance|ence|ie|ée|ise|elle|ine|ité)$/.test(w)) return 'f';
    if (/e$/.test(w) && !/(age|isme|ème|ste|é)$/.test(w)) return 'f';
    return 'm';
  },
  plural(word) {
    const w = String(word || '').trim();
    if (!w || !single(w)) return w;
    const lower = w.toLowerCase();
    if (/(s|x|z)$/.test(lower)) return w;
    if (/(eau|au|eu)$/.test(lower)) return w + 'x';
    if (/al$/.test(lower) && !['bal', 'festival', 'carnaval', 'récital'].includes(lower)) return w.slice(0, -2) + 'aux';
    return w + 's';
  },
};

const portuguese = {
  lowerNouns: true,
  gender(word) {
    const w = String(word || '').trim().toLowerCase();
    if (!w || !single(w)) return 'm';
    if (['dia', 'mapa', 'problema', 'sistema', 'tema', 'programa', 'idioma', 'clima', 'planeta', 'artista', 'dentista', 'jornalista', 'motorista', 'turista', 'atleta', 'poeta', 'astronauta', 'pianista'].includes(w)) return 'm';
    if (/(a|ção|são|dade|gem|tude)$/.test(w)) return 'f';
    return 'm';
  },
  plural(word) {
    const w = String(word || '').trim();
    if (!w || !single(w)) return w;
    const lower = w.toLowerCase();
    if (/ão$/.test(lower)) return w.slice(0, -2) + 'ões';
    if (/m$/.test(lower)) return w.slice(0, -1) + 'ns';
    if (/(al|el|ol|ul)$/.test(lower)) return w.slice(0, -1) + 'is';
    if (/il$/.test(lower)) return w.slice(0, -1) + 's';
    if (/(r|z)$/.test(lower)) return w + 'es';
    if (/s$/.test(lower)) return w;
    return w + 's';
  },
};

// Tedesco: le frasi usano "Instanz/Instanzen von", così genere e caso dei
// nomi non contano; i nomi mantengono l'iniziale maiuscola.
const german = {
  lowerNouns: false,
  gender() { return 'm'; },
  plural(word) { return word; },
};

const neutral = { lowerNouns: false, gender() { return 'm'; }, plural(word) { return word; } };

const REGISTRY = { it: italian, en: english, es: spanish, fr: french, pt: portuguese, de: german };

export function grammarFor(lang) {
  return REGISTRY[lang] || neutral;
}

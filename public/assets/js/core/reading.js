// "Lettura del modello": frasi in linguaggio naturale per ogni associazione,
// come nei riquadri dei libri di testo.
//   Ogni città può ospitare uno o più musei.
//   Ogni museo deve essere ospitato in una sola città.

import { t, getLang } from './i18n.js';
import { grammarFor } from './grammar.js';

export function noun(name, plural, g) {
  let n = String(name || '?').trim() || '?';
  if (plural) n = g.plural(n);
  // "Museo" → "museo" solo per i nomi di una parola con iniziale maiuscola
  // (non in tedesco, dove i nomi hanno sempre la maiuscola)
  if (g.lowerNouns && /^[A-ZÀ-Ý][a-zà-ÿ]+$/.test(n)) n = n.charAt(0).toLowerCase() + n.slice(1);
  return n;
}

function verb(name) {
  const v = String(name || '').trim();
  if (!v) return '';
  return v.charAt(0).toLowerCase() + v.slice(1);
}

/** Frase per un lato dell'associazione (i = indice del soggetto). */
export function sentenceFor(model, rel, i) {
  const g = grammarFor(getLang());
  const ent = (id) => model.entities.find((e) => e.id === id);
  const subjEnd = rel.ends[i];
  const objEnd = rel.ends[1 - i];
  const subj = ent(subjEnd.entity);
  const obj = ent(objEnd.entity);
  const many = subjEnd.max === 'N';
  const objGender = g.gender(obj ? obj.name : '');
  const subjGender = g.gender(subj ? subj.name : '');
  const quantity = t('reading.' + (many ? 'many' : 'one') + '_' + objGender);
  const linkQuantity = t('reading.link_' + (many ? 'many' : 'one') + '_' + objGender);
  const modal = t(subjEnd.min === 1 ? 'reading.must' : 'reading.may');
  const params = {
    subject: noun(subj && subj.name, false, g),
    object: noun(obj && obj.name, many, g),
    modal,
    quantity,
    rel: rel.name || '?',
  };
  const recursiveRole = subjEnd.role && subj === obj;
  if (recursiveRole) params.subject = noun(subj.name, false, g) + ' (' + subjEnd.role + ')';

  const isSubject = (rel.direction === 1 ? 1 : 0) === i;
  if (isSubject && rel.name.trim()) {
    return t('reading.sentence', { ...params, verb: verb(rel.name) });
  }
  if (!isSubject && rel.inverse.trim()) {
    return t('reading.sentence', { ...params, verb: verb(rel.inverse) });
  }
  const generic = t('reading.sentence_generic_' + subjGender, { ...params, quantity: linkQuantity, rel: rel.name.trim() });
  // associazione senza nome: niente parentesi vuote
  return rel.name.trim() ? generic : generic.replace(/\s*[(（]\s*[)）]/g, '');
}

/** Tutte le frasi del modello: [{ rel, sentences: [s0, s1] }] */
export function readModel(model) {
  return model.relationships.map((rel) => {
    const first = rel.direction === 1 ? 1 : 0;
    return { rel, sentences: [sentenceFor(model, rel, first), sentenceFor(model, rel, 1 - first)] };
  });
}

/**
 * Frasi di una generalizzazione: una per figlia ("Ogni studente è un tipo di
 * persona") e una sulla copertura (totale/parziale, esclusiva/sovrapposta).
 */
export function generalizationSentences(model, gen) {
  const lang = getLang();
  const g = grammarFor(lang);
  const ent = (id) => model.entities.find((e) => e.id === id);
  const parent = noun(ent(gen.parent) && ent(gen.parent).name, false, g);
  const kids = gen.children.map((id) => noun(ent(id) && ent(id).name, false, g));
  // in francese "de" davanti a vocale diventa "d'"
  const fix = (s) => (lang === 'fr' ? s.replace(/\bde ([aeiouyhàâéèêëîïôûü])/gi, 'd’$1') : s);
  const out = kids.map((child) => fix(t('reading.gen_isa', { child, parent })));
  if (kids.length) {
    const code = (gen.total ? 't' : 'p') + (gen.exclusive ? 'e' : 'o');
    out.push(fix(t('reading.gen_cover_' + code, { parent, children: kids.join(', ') })));
  }
  return out;
}

/** Frasi di tutte le gerarchie: [{ gen, sentences }] */
export function readHierarchies(model) {
  return (model.generalizations || []).filter((gen) => gen.children.length).map((gen) => ({ gen, sentences: generalizationSentences(model, gen) }));
}

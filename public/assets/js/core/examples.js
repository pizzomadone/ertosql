// Progetti di esempio, apribili dall'editor e dalla pagina /esempi.

import { normalize } from './model.js';

const A = (id, name, extra = {}) => ({ id, name, ...extra });

const EXAMPLES = {
  musei: {
    title: 'Musei e opere',
    notation: 'box',
    description: 'Tre associazioni uno a molti con partecipazioni obbligatorie e facoltative.',
    model: {
      notation: 'box',
      entities: [
        { id: 'museo', name: 'Museo', x: 190, y: 90, attributes: [
          A('m1', 'CodiceMuseo', { pk: true }), A('m2', 'Denominazione', { required: true }),
        ] },
        { id: 'opera', name: 'Opera', x: 620, y: 110, attributes: [
          A('o1', 'NumeroCatalogo', { pk: true }), A('o2', 'Titolo', { required: true }), A('o3', 'Tipo'), A('o4', 'Anno'),
        ] },
        { id: 'citta', name: 'Città', x: 190, y: 440, attributes: [
          A('c1', 'CodiceCittà', { pk: true }), A('c2', 'Descrizione'), A('c3', 'Nazione'),
        ] },
        { id: 'artista', name: 'Artista', x: 620, y: 470, attributes: [
          A('ar1', 'CodiceArtista', { pk: true }), A('ar2', 'Cognome', { required: true }), A('ar3', 'Nome'),
          A('ar4', 'Nascita'), A('ar5', 'Morte'), A('ar6', 'Nazionalità'),
        ] },
      ],
      relationships: [
        { id: 'esporre', name: 'Esporre', inverse: 'essere esposta in', direction: 0,
          ends: [{ entity: 'museo', min: 0, max: 'N' }, { entity: 'opera', min: 1, max: '1' }], attributes: [] },
        { id: 'ospitare', name: 'Ospitare', inverse: 'essere ospitato in', direction: 0,
          ends: [{ entity: 'citta', min: 0, max: 'N' }, { entity: 'museo', min: 1, max: '1' }], attributes: [] },
        { id: 'eseguire', name: 'Eseguire', inverse: 'essere eseguita da', direction: 0,
          ends: [{ entity: 'artista', min: 0, max: 'N' }, { entity: 'opera', min: 1, max: '1' }], attributes: [] },
      ],
      notes: [
        { id: 'n1', x: -150, y: 215, w: 190, target: { kind: 'relationship', id: 'ospitare' },
          text: 'Uno a molti: in una città possono esserci più musei, ma ogni museo si trova in una sola città.' },
        { id: 'n2', x: 790, y: 230, w: 220, target: { kind: 'relationship', id: 'eseguire' },
          text: 'Ogni opera ha un solo autore. Nel modello rientrano anche gli artisti senza opere esposte.' },
      ],
    },
  },

  ospedale: {
    title: 'Reparto ospedaliero',
    notation: 'box',
    description: 'Associazioni con attributi propri: date del ricovero e dati dell\'intervento.',
    model: {
      notation: 'box',
      entities: [
        { id: 'stanza', name: 'Stanza', x: 120, y: 160, attributes: [
          A('s1', 'Numero', { pk: true }), A('s2', 'Telefono'), A('s3', 'Televisore'), A('s4', 'AriaCond'),
        ] },
        { id: 'paziente', name: 'Paziente', x: 520, y: 170, attributes: [
          A('p1', 'Codice', { pk: true }), A('p2', 'Cognome', { required: true }), A('p3', 'Nome', { required: true }),
          A('p4', 'Indirizzo'), A('p5', 'NumTelef'),
        ] },
        { id: 'chirurgo', name: 'Chirurgo', x: 920, y: 160, attributes: [
          A('h1', 'Codice', { pk: true }), A('h2', 'Cognome', { required: true }), A('h3', 'Nome'), A('h4', 'Specialità'),
        ] },
      ],
      relationships: [
        { id: 'accogliere', name: 'Accogliere', inverse: 'essere accolto in', direction: 0,
          ends: [{ entity: 'stanza', min: 0, max: 'N' }, { entity: 'paziente', min: 1, max: '1' }],
          attributes: [A('ra1', 'InizioRicovero', { required: true }), A('ra2', 'FineRicovero')] },
        { id: 'operare', name: 'Operare', inverse: 'essere operato da', direction: 1,
          ends: [{ entity: 'paziente', min: 0, max: '1' }, { entity: 'chirurgo', min: 0, max: 'N' }],
          attributes: [A('ro1', 'DataIntervento'), A('ro2', 'OraIntervento'), A('ro3', 'SalaOperatoria')] },
      ],
      notes: [
        { id: 'n1', x: 300, y: -80, w: 250, target: { kind: 'relationship', id: 'accogliere' },
          text: 'Gli attributi InizioRicovero e FineRicovero appartengono all\'associazione, non al paziente.' },
        { id: 'n2', x: 380, y: 400, w: 330, target: null,
          text: 'Ipotesi: un paziente può essere dimesso senza intervento e alcuni chirurghi possono non operare nessuno.' },
      ],
    },
  },

  scuola: {
    title: 'Scuola: studenti e corsi',
    notation: 'chen',
    description: 'Associazione molti a molti con attributi, associazione ricorsiva con ruoli e attributo multivalore.',
    model: {
      notation: 'chen',
      settings: { cardinality: 'minmax' },
      entities: [
        { id: 'studente', name: 'Studente', x: 150, y: 330, attributes: [
          A('st1', 'Matricola', { pk: true, type: 'CHAR(6)' }), A('st2', 'Cognome', { required: true }),
          A('st3', 'Nome', { required: true }), A('st4', 'Email', { unique: true }), A('st5', 'Telefono', { multi: true }),
        ] },
        { id: 'corso', name: 'Corso', x: 640, y: 330, attributes: [
          A('co1', 'CodiceCorso', { pk: true }), A('co2', 'Titolo', { required: true }), A('co3', 'Ore', { type: 'INT' }),
        ] },
        { id: 'docente', name: 'Docente', x: 1040, y: 330, attributes: [
          A('d1', 'CodiceDocente', { pk: true }), A('d2', 'Cognome', { required: true }), A('d3', 'Nome'),
        ] },
      ],
      relationships: [
        { id: 'frequentare', name: 'Frequentare', direction: 0,
          ends: [{ entity: 'studente', min: 0, max: 'N' }, { entity: 'corso', min: 0, max: 'N' }],
          attributes: [A('f1', 'Voto', { type: 'INT' }), A('f2', 'DataEsame')] },
        { id: 'insegnare', name: 'Insegnare', inverse: 'essere tenuto da', direction: 0,
          ends: [{ entity: 'docente', min: 0, max: 'N' }, { entity: 'corso', min: 1, max: '1' }], attributes: [] },
        { id: 'precedere', name: 'Precedere', direction: 0,
          ends: [{ entity: 'corso', min: 0, max: 'N', role: 'Propedeutico' }, { entity: 'corso', min: 0, max: 'N', role: 'Successivo' }],
          attributes: [] },
      ],
      notes: [
        { id: 'n1', x: 160, y: 560, w: 260, target: { kind: 'relationship', id: 'frequentare' },
          text: 'Molti a molti: diventa una tabella con la chiave dello studente e quella del corso.' },
        { id: 'n2', x: 820, y: 60, w: 230, target: { kind: 'relationship', id: 'precedere' },
          text: 'Associazione ricorsiva: i ruoli distinguono il corso propedeutico da quello successivo.' },
      ],
    },
  },
};

export function exampleList() {
  return Object.entries(EXAMPLES).map(([key, ex]) => ({ key, title: ex.title, notation: ex.notation, description: ex.description }));
}

export function loadExample(key) {
  const ex = EXAMPLES[key];
  if (!ex) return null;
  return { title: ex.title, model: normalize(JSON.parse(JSON.stringify(ex.model))) };
}

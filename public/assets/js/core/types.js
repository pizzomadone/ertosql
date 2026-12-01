// Tipi di dato: suggerimento automatico dal nome dell'attributo e
// conversione per i diversi dialetti SQL.

import { nameKey } from './names.js';

export const COMMON_TYPES = [
  'INT', 'BIGINT', 'SMALLINT', 'DECIMAL(10,2)', 'FLOAT', 'BOOLEAN',
  'CHAR(1)', 'CHAR(5)', 'CHAR(16)', 'VARCHAR(20)', 'VARCHAR(50)', 'VARCHAR(100)', 'VARCHAR(255)', 'TEXT',
  'DATE', 'TIME', 'DATETIME', 'TIMESTAMP', 'BLOB',
];

// Parole chiave in italiano, inglese, spagnolo, francese, tedesco e portoghese
// (confrontate senza accenti e in minuscolo).
const RULES = [
  [/^(codicefiscale|codfiscale|codfisc|cf|ssn|nif|dni|cpf|steuerid)$/, 'CHAR(16)'],
  [/^(partitaiva|piva|vatnumber|vat|cif|siret|ustid|cnpj)$/, 'CHAR(11)'],
  [/^(cep)$/, 'CHAR(8)'],
  [/^(postcode)$/, 'VARCHAR(10)'],
  [/^(cap|codicepostale|zip|zipcode|postalcode|codigopostal|cp|codepostal|plz|postleitzahl)$/, 'CHAR(5)'],
  [/^(sigla)?provincia$|^sigla|^(state|countrycode|iso)$/, 'CHAR(2)'],
  [/email|mail|correo|courriel/, 'VARCHAR(100)'],
  [/^(url|website|sito|sitoweb|web|homepage)$/, 'VARCHAR(255)'],
  [/telefon|telephon|^tel$|^tel[^e]|numtel|cellulare|phone|fax|movil|celular|mobile|portable|handy/, 'VARCHAR(20)'],
  [/^(is|has|ha|flag)[a-z]|attiv|disponibil|televisore|ariacond|climatizz|wifi|parcheggio|pagato|completat|abilitat|^(active|activo|actif|aktiv|ativo|enabled|available|paid|deleted|visible|tv|television|televisao|fernseher)$|airconditioning|aireacondicionado|climatisation|klimaanlage|arcondicionado|parking/, 'BOOLEAN'],
  [/^(hours|horas|heures|stunden|ore|horasemana)$/, 'INT'],
  [/^(data|date|dt|fecha|datum|inizio|fine)|(date|datum|fecha)$|nascita|morte|scadenza|assunzione|birth|death|naissance|deces|geburt|nacimiento|muerte|nascimento|admission|discharge|ingreso|alta$|entree|sortie|aufnahme|entlassung|internacao/, 'DATE'],
  [/^(ora|orario|time|hora|heure|uhrzeit)|(time|uhrzeit|hora|heure)$/, 'TIME'],
  [/^(timestamp|createdat|updatedat|modifiedat)$|^(created|updated|modified)/, 'DATETIME'],
  [/prezzo|importo|costo|totale|stipendio|salario|price|amount|cost|saldo|tariffa|retribuzione|budget|valore|precio|importe|coste|sueldo|prix|cout|montant|salaire|preis|kosten|betrag|gehalt|preco|custo|valor|total|fee|rate$|tarifa|tarif|gebuehr/, 'DECIMAL(10,2)'],
  [/^(anno|year|ano|annee|jahr)$|anno$|year$|jahr$/, 'INT'],
  [/descrizione|note$|^note|testo|commento|description|descripcion|descricao|beschreibung|biografia|biography|trama|plot|comment|comentario|kommentar|^text$|texto|texte/, 'VARCHAR(255)'],
  [/^(quantita|qta|eta|age(?!n)|count(?!r)|posti|pagine|durata|peso|altezza|superficie|piano|capienza|numposti|voto|punteggio|punti|crediti|cfu|quantity|qty|amountof|seats|pages|length|duration|weight|height|area|floor|capacity|grade|score|points|credits|cantidad|edad|plazas|paginas|duracion|peso|altura|planta|capacidad|puntos|creditos|quantite|places|duree|poids|hauteur|etage|capacite|menge|anzahl|alter|seiten|dauer|gewicht|hoehe|flaeche|stock|stockwerk|punkte|quantidade|idade|lugares|paginas|duracao|altura|andar|capacidade|pontos|laenge)/, 'INT'],
];

const PK_INT = /^(id|cod|codice|codigo|code|numero|number|nummer|num|nr|no)|(id|nr|nummer|number|numero|no)$/;

/** Suggerisce un tipo SQL generico partendo dal nome dell'attributo. */
export function guessType(name, isPk = false) {
  const k = nameKey(name);
  if (!k) return isPk ? 'INT' : 'VARCHAR(50)';
  for (const [re, type] of RULES) {
    if (re.test(k)) return type;
  }
  if (/matricol|matricul|matrikel|studentnumber/.test(k)) return isPk ? 'VARCHAR(10)' : 'VARCHAR(10)';
  if (isPk && PK_INT.test(k)) return 'INT';
  if (!isPk && /^(cod|codice|codigo|code)/.test(k)) return 'VARCHAR(20)';
  if (/^(numero|number|nummer|num|nr)/.test(k)) return 'INT';
  return isPk ? 'VARCHAR(20)' : 'VARCHAR(50)';
}

/** Scompone "DECIMAL(10, 2)" in { base: 'DECIMAL', args: ['10','2'] } */
export function parseType(type) {
  const s = String(type || '').trim();
  const m = s.match(/^([A-Za-z][A-Za-z0-9 _]*?)\s*(?:\(\s*([^)]*)\))?\s*(UNSIGNED)?\s*$/i);
  if (!m) return { base: s.toUpperCase(), args: [], raw: s, unsigned: false };
  const args = m[2] ? m[2].split(',').map((x) => x.trim()).filter(Boolean) : [];
  return { base: m[1].toUpperCase().replace(/\s+/g, ' '), args, raw: s, unsigned: !!m[3] };
}

export function isIntegerType(type) {
  const { base } = parseType(type);
  return ['INT', 'INTEGER', 'BIGINT', 'SMALLINT', 'TINYINT', 'MEDIUMINT', 'SERIAL'].includes(base);
}

function withArgs(base, args) {
  return args.length ? `${base}(${args.join(',')})` : base;
}

/**
 * Converte un tipo generico nel tipo del dialetto scelto.
 * auto = chiave con incremento automatico (gestita a parte da sql.js).
 */
export function mapType(type, dialect) {
  const p = parseType(type || 'VARCHAR(50)');
  const { base, args } = p;
  const D = dialect;
  switch (base) {
    case 'INT':
    case 'INTEGER':
    case 'MEDIUMINT':
      return D === 'mysql' ? 'INT' : D === 'sqlserver' ? 'INT' : 'INTEGER';
    case 'TINYINT':
      return D === 'postgresql' ? 'SMALLINT' : D === 'sqlite' ? 'INTEGER' : 'TINYINT';
    case 'SMALLINT':
      return D === 'sqlite' ? 'INTEGER' : 'SMALLINT';
    case 'BIGINT':
      return D === 'sqlite' ? 'INTEGER' : 'BIGINT';
    case 'SERIAL':
      return D === 'sqlite' ? 'INTEGER' : 'INT';
    case 'BOOL':
    case 'BOOLEAN':
    case 'BIT':
      return D === 'sqlserver' ? 'BIT' : D === 'sqlite' ? 'INTEGER' : 'BOOLEAN';
    case 'DECIMAL':
    case 'NUMERIC':
    case 'NUMBER':
      return withArgs(D === 'sqlite' ? 'NUMERIC' : 'DECIMAL', args.length ? args : ['10', '2']);
    case 'MONEY':
    case 'CURRENCY':
      return D === 'sqlite' ? 'NUMERIC(10,2)' : 'DECIMAL(10,2)';
    case 'FLOAT':
    case 'REAL':
      return D === 'sqlite' ? 'REAL' : D === 'postgresql' ? 'REAL' : 'FLOAT';
    case 'DOUBLE':
    case 'DOUBLE PRECISION':
      return D === 'postgresql' ? 'DOUBLE PRECISION' : D === 'sqlserver' ? 'FLOAT' : D === 'sqlite' ? 'REAL' : 'DOUBLE';
    case 'STRING':
    case 'VARCHAR':
    case 'VARCHAR2':
    case 'NVARCHAR':
    case 'CHARACTER VARYING':
      if (D === 'sqlserver' && base === 'NVARCHAR') return withArgs('NVARCHAR', args.length ? args : ['255']);
      return withArgs('VARCHAR', args.length ? args : ['255']);
    case 'CHAR':
    case 'CHARACTER':
    case 'NCHAR':
      return withArgs('CHAR', args.length ? args : ['1']);
    case 'TEXT':
    case 'LONGTEXT':
    case 'MEDIUMTEXT':
    case 'CLOB':
      return D === 'sqlserver' ? 'NVARCHAR(MAX)' : D === 'mysql' && base !== 'CLOB' ? base : 'TEXT';
    case 'DATE':
      return 'DATE';
    case 'TIME':
      return 'TIME';
    case 'DATETIME':
      return D === 'postgresql' ? 'TIMESTAMP' : D === 'sqlserver' ? 'DATETIME2' : 'DATETIME';
    case 'TIMESTAMP':
      return D === 'sqlserver' ? 'DATETIME2' : 'TIMESTAMP';
    case 'YEAR':
      return D === 'mysql' ? 'YEAR' : 'INTEGER';
    case 'BLOB':
    case 'BINARY':
    case 'VARBINARY':
    case 'BYTEA':
      return D === 'postgresql' ? 'BYTEA' : D === 'sqlserver' ? 'VARBINARY(MAX)' : 'BLOB';
    case 'UUID':
      return D === 'postgresql' ? 'UUID' : D === 'sqlserver' ? 'UNIQUEIDENTIFIER' : 'CHAR(36)';
    case 'JSON':
      return D === 'postgresql' ? 'JSONB' : D === 'mysql' ? 'JSON' : D === 'sqlserver' ? 'NVARCHAR(MAX)' : 'TEXT';
    default:
      return p.raw.toUpperCase();
  }
}

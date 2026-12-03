// Progetti di esempio, apribili dall'editor e dalla pagina /examples.
// Ogni esempio ha la stessa struttura in tutte le lingue: cambiano solo i
// nomi di entità, attributi, associazioni e i testi dei commenti.

import { normalize } from './model.js';
import { getLang } from './i18n.js';

const T = {
  en: {
    museums: ['Museums and artworks', 'Three one-to-many relationships with mandatory and optional participation.'],
    hospital: ['Hospital ward', 'Relationships with their own attributes: admission dates, date, time and room of the surgery.'],
    school: ['School: students and courses', 'Many-to-many with attributes, a recursive relationship with roles and a multivalued attribute.'],
    n: {
      museum: 'Museum', museumId: 'MuseumID', name: 'Name', artwork: 'Artwork', catalog: 'CatalogNumber', title: 'Title', type: 'Type', year: 'Year',
      city: 'City', cityId: 'CityID', description: 'Description', country: 'Country', artist: 'Artist', artistId: 'ArtistID',
      lastName: 'LastName', firstName: 'FirstName', birth: 'BirthDate', death: 'DeathDate', nationality: 'Nationality',
      exhibit: 'Exhibit', exhibitInv: 'be exhibited in', host: 'Host', hostInv: 'be hosted in', create: 'Create', createInv: 'be created by',
      noteHost: 'One to many: a city can have several museums, but each museum is in exactly one city.',
      noteCreate: 'Each artwork has a single author. Artists with no exhibited works are part of the model too.',
      room: 'Room', number: 'Number', phone: 'Phone', tv: 'TV', aircon: 'AirConditioning', patient: 'Patient', code: 'ID', address: 'Address',
      phoneNumber: 'PhoneNumber', surgeon: 'Surgeon', specialty: 'Specialty', admit: 'Admit', admitInv: 'be admitted to',
      admission: 'AdmissionDate', discharge: 'DischargeDate', operate: 'Operate on', operateInv: 'be operated on by',
      surgeryDate: 'SurgeryDate', surgeryTime: 'SurgeryTime', theatre: 'OperatingRoom',
      noteAdmit: 'AdmissionDate and DischargeDate belong to the relationship, not to the patient.',
      noteAssume: 'Assumption: a patient can be discharged without surgery and some surgeons may not operate on anyone.',
      student: 'Student', studentNo: 'StudentNumber', email: 'Email', course: 'Course', courseId: 'CourseID', hours: 'Hours',
      teacher: 'Teacher', teacherId: 'TeacherID', attend: 'Attend', grade: 'Grade', examDate: 'ExamDate', teach: 'Teach', teachInv: 'be taught by',
      precede: 'Precede', prereq: 'Prerequisite', next: 'Following',
      noteAttend: 'Many to many: it becomes a table with the student key and the course key.',
      notePrecede: 'Recursive relationship: the roles tell the prerequisite course apart from the following one.',
    },
  },
  it: {
    museums: ['Musei e opere', 'Tre associazioni uno a molti con partecipazione obbligatoria e facoltativa.'],
    hospital: ['Reparto ospedaliero', 'Associazioni con attributi propri: date del ricovero, data, ora e sala dell\'intervento.'],
    school: ['Scuola: studenti e corsi', 'Molti a molti con attributi, associazione ricorsiva con ruoli e attributo multivalore.'],
    n: {
      museum: 'Museo', museumId: 'CodiceMuseo', name: 'Denominazione', artwork: 'Opera', catalog: 'NumeroCatalogo', title: 'Titolo', type: 'Tipo', year: 'Anno',
      city: 'Città', cityId: 'CodiceCittà', description: 'Descrizione', country: 'Nazione', artist: 'Artista', artistId: 'CodiceArtista',
      lastName: 'Cognome', firstName: 'Nome', birth: 'Nascita', death: 'Morte', nationality: 'Nazionalità',
      exhibit: 'Esporre', exhibitInv: 'essere esposta in', host: 'Ospitare', hostInv: 'essere ospitato in', create: 'Eseguire', createInv: 'essere eseguita da',
      noteHost: 'Uno a molti: in una città possono esserci più musei, ma ogni museo si trova in una sola città.',
      noteCreate: 'Ogni opera ha un solo autore. Nel modello rientrano anche gli artisti senza opere esposte.',
      room: 'Stanza', number: 'Numero', phone: 'Telefono', tv: 'Televisore', aircon: 'AriaCond', patient: 'Paziente', code: 'Codice', address: 'Indirizzo',
      phoneNumber: 'NumTelef', surgeon: 'Chirurgo', specialty: 'Specialità', admit: 'Accogliere', admitInv: 'essere accolto in',
      admission: 'InizioRicovero', discharge: 'FineRicovero', operate: 'Operare', operateInv: 'essere operato da',
      surgeryDate: 'DataIntervento', surgeryTime: 'OraIntervento', theatre: 'SalaOperatoria',
      noteAdmit: 'Gli attributi InizioRicovero e FineRicovero appartengono all\'associazione, non al paziente.',
      noteAssume: 'Ipotesi: un paziente può essere dimesso senza intervento e alcuni chirurghi possono non operare nessuno.',
      student: 'Studente', studentNo: 'Matricola', email: 'Email', course: 'Corso', courseId: 'CodiceCorso', hours: 'Ore',
      teacher: 'Docente', teacherId: 'CodiceDocente', attend: 'Frequentare', grade: 'Voto', examDate: 'DataEsame', teach: 'Insegnare', teachInv: 'essere tenuto da',
      precede: 'Precedere', prereq: 'Propedeutico', next: 'Successivo',
      noteAttend: 'Molti a molti: diventa una tabella con la chiave dello studente e quella del corso.',
      notePrecede: 'Associazione ricorsiva: i ruoli distinguono il corso propedeutico da quello successivo.',
    },
  },
  es: {
    museums: ['Museos y obras', 'Tres relaciones uno a muchos con participación obligatoria y opcional.'],
    hospital: ['Planta de hospital', 'Relaciones con atributos propios: fechas de ingreso, fecha, hora y quirófano de la operación.'],
    school: ['Escuela: alumnos y cursos', 'Muchos a muchos con atributos, relación recursiva con roles y atributo multivaluado.'],
    n: {
      museum: 'Museo', museumId: 'IdMuseo', name: 'Nombre', artwork: 'Obra', catalog: 'NumeroCatalogo', title: 'Titulo', type: 'Tipo', year: 'Año',
      city: 'Ciudad', cityId: 'IdCiudad', description: 'Descripcion', country: 'Pais', artist: 'Artista', artistId: 'IdArtista',
      lastName: 'Apellido', firstName: 'Nombre', birth: 'FechaNacimiento', death: 'FechaMuerte', nationality: 'Nacionalidad',
      exhibit: 'Exponer', exhibitInv: 'estar expuesta en', host: 'Albergar', hostInv: 'estar albergado en', create: 'Realizar', createInv: 'ser realizada por',
      noteHost: 'Uno a muchos: en una ciudad puede haber varios museos, pero cada museo está en una sola ciudad.',
      noteCreate: 'Cada obra tiene un solo autor. El modelo incluye también a los artistas sin obras expuestas.',
      room: 'Habitacion', number: 'Numero', phone: 'Telefono', tv: 'Television', aircon: 'AireAcondicionado', patient: 'Paciente', code: 'Codigo', address: 'Direccion',
      phoneNumber: 'NumTelefono', surgeon: 'Cirujano', specialty: 'Especialidad', admit: 'Alojar', admitInv: 'estar alojado en',
      admission: 'FechaIngreso', discharge: 'FechaAlta', operate: 'Operar', operateInv: 'ser operado por',
      surgeryDate: 'FechaOperacion', surgeryTime: 'HoraOperacion', theatre: 'Quirofano',
      noteAdmit: 'FechaIngreso y FechaAlta pertenecen a la relación, no al paciente.',
      noteAssume: 'Hipótesis: un paciente puede recibir el alta sin ser operado y algunos cirujanos pueden no operar a nadie.',
      student: 'Alumno', studentNo: 'Matricula', email: 'Email', course: 'Curso', courseId: 'IdCurso', hours: 'Horas',
      teacher: 'Profesor', teacherId: 'IdProfesor', attend: 'Asistir', grade: 'Nota', examDate: 'FechaExamen', teach: 'Impartir', teachInv: 'ser impartido por',
      precede: 'Preceder', prereq: 'Previo', next: 'Siguiente',
      noteAttend: 'Muchos a muchos: se convierte en una tabla con la clave del alumno y la del curso.',
      notePrecede: 'Relación recursiva: los roles distinguen el curso previo del siguiente.',
    },
  },
  fr: {
    museums: ['Musées et œuvres', 'Trois associations un à plusieurs avec participation obligatoire et facultative.'],
    hospital: ['Service hospitalier', 'Associations avec leurs propres attributs : dates du séjour, date, heure et salle de l\'opération.'],
    school: ['École : élèves et cours', 'Plusieurs à plusieurs avec attributs, association réflexive avec rôles et attribut multivalué.'],
    n: {
      museum: 'Musée', museumId: 'IdMusee', name: 'Nom', artwork: 'Oeuvre', catalog: 'NumeroCatalogue', title: 'Titre', type: 'Type', year: 'Annee',
      city: 'Ville', cityId: 'IdVille', description: 'Description', country: 'Pays', artist: 'Artiste', artistId: 'IdArtiste',
      lastName: 'NomFamille', firstName: 'Prenom', birth: 'DateNaissance', death: 'DateDeces', nationality: 'Nationalite',
      exhibit: 'Exposer', exhibitInv: 'être exposée dans', host: 'Accueillir', hostInv: 'être accueilli dans', create: 'Réaliser', createInv: 'être réalisée par',
      noteHost: 'Un à plusieurs : une ville peut avoir plusieurs musées, mais chaque musée se trouve dans une seule ville.',
      noteCreate: 'Chaque œuvre a un seul auteur. Les artistes sans œuvre exposée font aussi partie du modèle.',
      room: 'Chambre', number: 'Numero', phone: 'Telephone', tv: 'Television', aircon: 'Climatisation', patient: 'Patient', code: 'Code', address: 'Adresse',
      phoneNumber: 'NumTelephone', surgeon: 'Chirurgien', specialty: 'Specialite', admit: 'Héberger', admitInv: 'être hébergé dans',
      admission: 'DateEntree', discharge: 'DateSortie', operate: 'Opérer', operateInv: 'être opéré par',
      surgeryDate: 'DateOperation', surgeryTime: 'HeureOperation', theatre: 'SalleOperation',
      noteAdmit: 'DateEntree et DateSortie appartiennent à l\'association, pas au patient.',
      noteAssume: 'Hypothèse : un patient peut sortir sans être opéré et certains chirurgiens peuvent n\'opérer personne.',
      student: 'Élève', studentNo: 'Matricule', email: 'Email', course: 'Cours', courseId: 'IdCours', hours: 'Heures',
      teacher: 'Enseignant', teacherId: 'IdEnseignant', attend: 'Suivre', grade: 'Note', examDate: 'DateExamen', teach: 'Enseigner', teachInv: 'être enseigné par',
      precede: 'Précéder', prereq: 'Prerequis', next: 'Suivant',
      noteAttend: 'Plusieurs à plusieurs : elle devient une table avec la clé de l\'élève et celle du cours.',
      notePrecede: 'Association réflexive : les rôles distinguent le cours prérequis du cours suivant.',
    },
  },
  de: {
    museums: ['Museen und Kunstwerke', 'Drei Eins-zu-viele-Beziehungen mit verpflichtender und optionaler Teilnahme.'],
    hospital: ['Krankenhausstation', 'Beziehungen mit eigenen Attributen: Aufenthaltsdaten sowie Datum, Uhrzeit und Saal der Operation.'],
    school: ['Schule: Schüler und Kurse', 'Viele-zu-viele mit Attributen, rekursive Beziehung mit Rollen und ein mehrwertiges Attribut.'],
    n: {
      museum: 'Museum', museumId: 'MuseumID', name: 'Name', artwork: 'Kunstwerk', catalog: 'Katalognummer', title: 'Titel', type: 'Typ', year: 'Jahr',
      city: 'Stadt', cityId: 'StadtID', description: 'Beschreibung', country: 'Land', artist: 'Künstler', artistId: 'KünstlerID',
      lastName: 'Nachname', firstName: 'Vorname', birth: 'Geburtsdatum', death: 'Todesdatum', nationality: 'Nationalität',
      exhibit: 'Ausstellen', exhibitInv: '', host: 'Beherbergen', hostInv: '', create: 'Erschaffen', createInv: '',
      noteHost: 'Eins zu viele: Eine Stadt kann mehrere Museen haben, aber jedes Museum liegt in genau einer Stadt.',
      noteCreate: 'Jedes Kunstwerk hat genau einen Urheber. Auch Künstler ohne ausgestellte Werke gehören zum Modell.',
      room: 'Zimmer', number: 'Nummer', phone: 'Telefon', tv: 'Fernseher', aircon: 'Klimaanlage', patient: 'Patient', code: 'ID', address: 'Adresse',
      phoneNumber: 'Telefonnummer', surgeon: 'Chirurg', specialty: 'Fachgebiet', admit: 'Aufnehmen', admitInv: '',
      admission: 'Aufnahmedatum', discharge: 'Entlassungsdatum', operate: 'Operieren', operateInv: '',
      surgeryDate: 'OPDatum', surgeryTime: 'OPUhrzeit', theatre: 'OPSaal',
      noteAdmit: 'Aufnahmedatum und Entlassungsdatum gehören zur Beziehung, nicht zum Patienten.',
      noteAssume: 'Annahme: Ein Patient kann ohne Operation entlassen werden, und manche Chirurgen operieren niemanden.',
      student: 'Schüler', studentNo: 'Schülernummer', email: 'Email', course: 'Kurs', courseId: 'KursID', hours: 'Stunden',
      teacher: 'Lehrer', teacherId: 'LehrerID', attend: 'Besuchen', grade: 'Note', examDate: 'Prüfungsdatum', teach: 'Unterrichten', teachInv: '',
      precede: 'Voraussetzen', prereq: 'Voraussetzung', next: 'Folge',
      noteAttend: 'Viele zu viele: Daraus wird eine Tabelle mit dem Schlüssel des Schülers und dem des Kurses.',
      notePrecede: 'Rekursive Beziehung: Die Rollen unterscheiden den vorausgesetzten Kurs vom Folgekurs.',
    },
  },
  pt: {
    museums: ['Museus e obras', 'Três relacionamentos um para muitos com participação obrigatória e opcional.'],
    hospital: ['Ala hospitalar', 'Relacionamentos com atributos próprios: datas da internação, data, hora e sala da cirurgia.'],
    school: ['Escola: alunos e cursos', 'Muitos para muitos com atributos, relacionamento recursivo com papéis e atributo multivalorado.'],
    n: {
      museum: 'Museu', museumId: 'IdMuseu', name: 'Nome', artwork: 'Obra', catalog: 'NumeroCatalogo', title: 'Titulo', type: 'Tipo', year: 'Ano',
      city: 'Cidade', cityId: 'IdCidade', description: 'Descricao', country: 'Pais', artist: 'Artista', artistId: 'IdArtista',
      lastName: 'Sobrenome', firstName: 'Nome', birth: 'DataNascimento', death: 'DataMorte', nationality: 'Nacionalidade',
      exhibit: 'Expor', exhibitInv: 'estar exposta em', host: 'Abrigar', hostInv: 'estar abrigado em', create: 'Realizar', createInv: 'ser realizada por',
      noteHost: 'Um para muitos: uma cidade pode ter vários museus, mas cada museu fica em uma única cidade.',
      noteCreate: 'Cada obra tem um único autor. O modelo inclui também os artistas sem obras expostas.',
      room: 'Quarto', number: 'Numero', phone: 'Telefone', tv: 'Televisao', aircon: 'ArCondicionado', patient: 'Paciente', code: 'Codigo', address: 'Endereco',
      phoneNumber: 'NumTelefone', surgeon: 'Cirurgiao', specialty: 'Especialidade', admit: 'Acolher', admitInv: 'ser acolhido em',
      admission: 'DataInternacao', discharge: 'DataAlta', operate: 'Operar', operateInv: 'ser operado por',
      surgeryDate: 'DataCirurgia', surgeryTime: 'HoraCirurgia', theatre: 'SalaCirurgica',
      noteAdmit: 'DataInternacao e DataAlta pertencem ao relacionamento, não ao paciente.',
      noteAssume: 'Hipótese: um paciente pode receber alta sem cirurgia e alguns cirurgiões podem não operar ninguém.',
      student: 'Aluno', studentNo: 'Matricula', email: 'Email', course: 'Curso', courseId: 'IdCurso', hours: 'Horas',
      teacher: 'Professor', teacherId: 'IdProfessor', attend: 'Frequentar', grade: 'Nota', examDate: 'DataExame', teach: 'Lecionar', teachInv: 'ser lecionado por',
      precede: 'Preceder', prereq: 'Anterior', next: 'Seguinte',
      noteAttend: 'Muitos para muitos: vira uma tabela com a chave do aluno e a do curso.',
      notePrecede: 'Relacionamento recursivo: os papéis distinguem o curso anterior do seguinte.',
    },
  },
};

const A = (id, name, extra = {}) => ({ id, name, ...extra });

const BUILDERS = {
  museums: (n) => ({
    notation: 'box',
    entities: [
      { id: 'museum', name: n.museum, x: 190, y: 90, attributes: [A('m1', n.museumId, { pk: true, type: 'INT' }), A('m2', n.name, { required: true })] },
      { id: 'artwork', name: n.artwork, x: 620, y: 110, attributes: [
        A('o1', n.catalog, { pk: true, type: 'INT' }), A('o2', n.title, { required: true }), A('o3', n.type), A('o4', n.year, { type: 'INT' })] },
      { id: 'city', name: n.city, x: 190, y: 440, attributes: [A('c1', n.cityId, { pk: true, type: 'INT' }), A('c2', n.description, { type: 'VARCHAR(255)' }), A('c3', n.country)] },
      { id: 'artist', name: n.artist, x: 620, y: 470, attributes: [
        A('ar1', n.artistId, { pk: true, type: 'INT' }), A('ar2', n.lastName, { required: true }), A('ar3', n.firstName),
        A('ar4', n.birth, { type: 'DATE' }), A('ar5', n.death, { type: 'DATE' }), A('ar6', n.nationality)] },
    ],
    relationships: [
      { id: 'exhibit', name: n.exhibit, inverse: n.exhibitInv, direction: 0,
        ends: [{ entity: 'museum', min: 0, max: 'N' }, { entity: 'artwork', min: 1, max: '1' }], attributes: [] },
      { id: 'host', name: n.host, inverse: n.hostInv, direction: 0,
        ends: [{ entity: 'city', min: 0, max: 'N' }, { entity: 'museum', min: 1, max: '1' }], attributes: [] },
      { id: 'create', name: n.create, inverse: n.createInv, direction: 0,
        ends: [{ entity: 'artist', min: 0, max: 'N' }, { entity: 'artwork', min: 1, max: '1' }], attributes: [] },
    ],
    notes: [
      { id: 'n1', x: -150, y: 215, w: 190, target: { kind: 'relationship', id: 'host' }, text: n.noteHost },
      { id: 'n2', x: 790, y: 230, w: 220, target: { kind: 'relationship', id: 'create' }, text: n.noteCreate },
    ],
  }),
  hospital: (n) => ({
    notation: 'box',
    entities: [
      { id: 'room', name: n.room, x: 120, y: 160, attributes: [
        A('s1', n.number, { pk: true, type: 'INT' }), A('s2', n.phone, { type: 'VARCHAR(20)' }), A('s3', n.tv, { type: 'BOOLEAN' }), A('s4', n.aircon, { type: 'BOOLEAN' })] },
      { id: 'patient', name: n.patient, x: 520, y: 170, attributes: [
        A('p1', n.code, { pk: true, type: 'INT' }), A('p2', n.lastName, { required: true }), A('p3', n.firstName, { required: true }),
        A('p4', n.address), A('p5', n.phoneNumber, { type: 'VARCHAR(20)' })] },
      { id: 'surgeon', name: n.surgeon, x: 920, y: 160, attributes: [
        A('h1', n.code, { pk: true, type: 'INT' }), A('h2', n.lastName, { required: true }), A('h3', n.firstName), A('h4', n.specialty)] },
    ],
    relationships: [
      { id: 'admit', name: n.admit, inverse: n.admitInv, direction: 0,
        ends: [{ entity: 'room', min: 0, max: 'N' }, { entity: 'patient', min: 1, max: '1' }],
        attributes: [A('ra1', n.admission, { required: true, type: 'DATE' }), A('ra2', n.discharge, { type: 'DATE' })] },
      { id: 'operate', name: n.operate, inverse: n.operateInv, direction: 1,
        ends: [{ entity: 'patient', min: 0, max: '1' }, { entity: 'surgeon', min: 0, max: 'N' }],
        attributes: [A('ro1', n.surgeryDate, { type: 'DATE' }), A('ro2', n.surgeryTime, { type: 'TIME' }), A('ro3', n.theatre, { type: 'VARCHAR(20)' })] },
    ],
    notes: [
      { id: 'n1', x: 300, y: -80, w: 250, target: { kind: 'relationship', id: 'admit' }, text: n.noteAdmit },
      { id: 'n2', x: 380, y: 400, w: 330, target: null, text: n.noteAssume },
    ],
  }),
  school: (n) => ({
    notation: 'chen',
    settings: { cardinality: 'minmax' },
    entities: [
      { id: 'student', name: n.student, x: 150, y: 330, attributes: [
        A('st1', n.studentNo, { pk: true, type: 'CHAR(6)' }), A('st2', n.lastName, { required: true }),
        A('st3', n.firstName, { required: true }), A('st4', n.email, { unique: true, type: 'VARCHAR(100)' }), A('st5', n.phone, { multi: true, type: 'VARCHAR(20)' })] },
      { id: 'course', name: n.course, x: 640, y: 330, attributes: [
        A('co1', n.courseId, { pk: true, type: 'INT' }), A('co2', n.title, { required: true }), A('co3', n.hours, { type: 'INT' })] },
      { id: 'teacher', name: n.teacher, x: 1040, y: 330, attributes: [
        A('d1', n.teacherId, { pk: true, type: 'INT' }), A('d2', n.lastName, { required: true }), A('d3', n.firstName)] },
    ],
    relationships: [
      { id: 'attend', name: n.attend, direction: 0,
        ends: [{ entity: 'student', min: 0, max: 'N' }, { entity: 'course', min: 0, max: 'N' }],
        attributes: [A('f1', n.grade, { type: 'INT' }), A('f2', n.examDate, { type: 'DATE' })] },
      { id: 'teach', name: n.teach, inverse: n.teachInv, direction: 0,
        ends: [{ entity: 'teacher', min: 0, max: 'N' }, { entity: 'course', min: 1, max: '1' }], attributes: [] },
      { id: 'precede', name: n.precede, direction: 0,
        ends: [{ entity: 'course', min: 0, max: 'N', role: n.prereq }, { entity: 'course', min: 0, max: 'N', role: n.next }],
        attributes: [] },
    ],
    notes: [
      { id: 'n1', x: 160, y: 560, w: 260, target: { kind: 'relationship', id: 'attend' }, text: n.noteAttend },
      { id: 'n2', x: 820, y: 60, w: 230, target: { kind: 'relationship', id: 'precede' }, text: n.notePrecede },
    ],
  }),
};

// Esempio "noleggio film" nella notazione a zampa di gallina (IE)
const MOVIES = {
  en: ['Movie rental', 'Physical-style diagram in crow\'s foot notation: tables, keys, types and identifying relationships.',
    { film: 'Film', title: 'Title', release: 'ReleaseYear', rate: 'RentalRate', length: 'Length', category: 'Category', name: 'Name',
      inventory: 'Inventory', rental: 'Rental', rentalDate: 'RentalDate', returnDate: 'ReturnDate', customer: 'Customer', first: 'FirstName',
      last: 'LastName', email: 'Email', active: 'Active', payment: 'Payment', amount: 'Amount', payDate: 'PaymentDate', classify: 'Classify', stock: 'Stock',
      concern: 'Concern', make: 'Make', settle: 'Settle', id: 'ID' }],
  it: ['Noleggio film', 'Diagramma in stile fisico con la notazione a zampa di gallina: tabelle, chiavi, tipi e associazioni identificanti.',
    { film: 'Film', title: 'Titolo', release: 'AnnoUscita', rate: 'TariffaNoleggio', length: 'Durata', category: 'Categoria', name: 'Nome',
      inventory: 'Inventario', rental: 'Noleggio', rentalDate: 'DataNoleggio', returnDate: 'DataRestituzione', customer: 'Cliente', first: 'Nome',
      last: 'Cognome', email: 'Email', active: 'Attivo', payment: 'Pagamento', amount: 'Importo', payDate: 'DataPagamento', classify: 'Classificare', stock: 'Contenere',
      concern: 'Riguardare', make: 'Effettuare', settle: 'Saldare', id: 'ID' }],
  es: ['Alquiler de películas', 'Diagrama de estilo físico con notación pata de gallo: tablas, claves, tipos y relaciones identificadoras.',
    { film: 'Pelicula', title: 'Titulo', release: 'AñoEstreno', rate: 'TarifaAlquiler', length: 'Duracion', category: 'Categoria', name: 'Nombre',
      inventory: 'Inventario', rental: 'Alquiler', rentalDate: 'FechaAlquiler', returnDate: 'FechaDevolucion', customer: 'Cliente', first: 'Nombre',
      last: 'Apellido', email: 'Email', active: 'Activo', payment: 'Pago', amount: 'Importe', payDate: 'FechaPago', classify: 'Clasificar', stock: 'Contener',
      concern: 'Referirse', make: 'Realizar', settle: 'Saldar', id: 'Id' }],
  fr: ['Location de films', 'Diagramme de style physique en notation patte de corbeau : tables, clés, types et associations identifiantes.',
    { film: 'Film', title: 'Titre', release: 'AnneeSortie', rate: 'TarifLocation', length: 'Duree', category: 'Categorie', name: 'Nom',
      inventory: 'Inventaire', rental: 'Location', rentalDate: 'DateLocation', returnDate: 'DateRetour', customer: 'Client', first: 'Prenom',
      last: 'Nom', email: 'Email', active: 'Actif', payment: 'Paiement', amount: 'Montant', payDate: 'DatePaiement', classify: 'Classer', stock: 'Contenir',
      concern: 'Concerner', make: 'Effectuer', settle: 'Regler', id: 'Id' }],
  de: ['Filmverleih', 'Physisches Diagramm in Krähenfuß-Notation: Tabellen, Schlüssel, Datentypen und identifizierende Beziehungen.',
    { film: 'Film', title: 'Titel', release: 'Erscheinungsjahr', rate: 'Leihgebuehr', length: 'Laenge', category: 'Kategorie', name: 'Name',
      inventory: 'Bestand', rental: 'Ausleihe', rentalDate: 'Ausleihdatum', returnDate: 'Rueckgabedatum', customer: 'Kunde', first: 'Vorname',
      last: 'Nachname', email: 'Email', active: 'Aktiv', payment: 'Zahlung', amount: 'Betrag', payDate: 'Zahlungsdatum', classify: 'Einordnen', stock: 'Enthalten',
      concern: 'Betreffen', make: 'Taetigen', settle: 'Begleichen', id: 'ID' }],
  pt: ['Locação de filmes', 'Diagrama de estilo físico com notação pé de galinha: tabelas, chaves, tipos e relacionamentos identificadores.',
    { film: 'Filme', title: 'Titulo', release: 'AnoLancamento', rate: 'TaxaLocacao', length: 'Duracao', category: 'Categoria', name: 'Nome',
      inventory: 'Inventario', rental: 'Locacao', rentalDate: 'DataLocacao', returnDate: 'DataDevolucao', customer: 'Cliente', first: 'Nome',
      last: 'Sobrenome', email: 'Email', active: 'Ativo', payment: 'Pagamento', amount: 'Valor', payDate: 'DataPagamento', classify: 'Classificar', stock: 'Conter',
      concern: 'Referir', make: 'Efetuar', settle: 'Quitar', id: 'Id' }],
};

BUILDERS.movies = (n, lang) => {
  const m = (MOVIES[lang] || MOVIES.en)[2];
  const key = (ent) => (['en', 'de'].includes(lang) ? ent + m.id : m.id + ent);
  return {
    notation: 'crow',
    settings: { showTypes: true },
    entities: [
      { id: 'category', name: m.category, x: 120, y: 120, color: 'yellow', attributes: [A('c1', key(m.category), { pk: true, type: 'INT' }), A('c2', m.name, { type: 'VARCHAR(25)', required: true })] },
      { id: 'film', name: m.film, x: 120, y: 420, color: 'yellow', attributes: [
        A('f1', key(m.film), { pk: true, type: 'INT', auto: true }), A('f2', m.title, { type: 'VARCHAR(255)', required: true }),
        A('f3', m.release, { type: 'INT' }), A('f4', m.rate, { type: 'DECIMAL(4,2)' }), A('f5', m.length, { type: 'SMALLINT' })] },
      { id: 'inventory', name: m.inventory, x: 520, y: 120, color: 'orange', attributes: [A('i1', key(m.inventory), { pk: true, type: 'INT', auto: true })] },
      { id: 'rental', name: m.rental, x: 520, y: 400, color: 'orange', attributes: [
        A('r1', key(m.rental), { pk: true, type: 'INT', auto: true }), A('r2', m.rentalDate, { type: 'DATETIME', required: true }), A('r3', m.returnDate, { type: 'DATETIME' })] },
      { id: 'customer', name: m.customer, x: 900, y: 120, color: 'cyan', attributes: [
        A('u1', key(m.customer), { pk: true, type: 'INT', auto: true }), A('u2', m.first, { type: 'VARCHAR(45)', required: true }),
        A('u3', m.last, { type: 'VARCHAR(45)', required: true }), A('u4', m.email, { type: 'VARCHAR(50)', unique: true }), A('u5', m.active, { type: 'BOOLEAN' })] },
      { id: 'payment', name: m.payment, x: 900, y: 440, color: 'cyan', attributes: [
        A('p1', key(m.payment), { pk: true, type: 'INT', auto: true }), A('p2', m.amount, { type: 'DECIMAL(5,2)', required: true }), A('p3', m.payDate, { type: 'DATETIME', required: true })] },
    ],
    relationships: [
      { id: 'classify', name: m.classify, direction: 0, ends: [{ entity: 'category', min: 0, max: 'N' }, { entity: 'film', min: 0, max: 'N' }], attributes: [] },
      { id: 'stock', name: m.stock, direction: 0, ends: [{ entity: 'film', min: 0, max: 'N' }, { entity: 'inventory', min: 1, max: '1' }], attributes: [] },
      { id: 'concern', name: m.concern, direction: 1, ends: [{ entity: 'inventory', min: 0, max: 'N' }, { entity: 'rental', min: 1, max: '1' }], attributes: [] },
      { id: 'make', name: m.make, direction: 0, ends: [{ entity: 'customer', min: 0, max: 'N' }, { entity: 'rental', min: 1, max: '1' }], attributes: [] },
      { id: 'settle', name: m.settle, direction: 1, ends: [{ entity: 'rental', min: 0, max: 'N' }, { entity: 'payment', min: 1, max: '1' }], attributes: [] },
    ],
    notes: [],
  };
};

// Esempio "università" con una gerarchia (generalizzazione)
const UNI = {
  en: ['University: people, students and professors', 'A hierarchy: students and professors are types of person. Select it to choose how it becomes tables.',
    { person: 'Person', personId: 'PersonID', lastName: 'LastName', firstName: 'FirstName', birth: 'BirthDate', student: 'Student', studentNo: 'StudentNumber',
      year: 'EnrollmentYear', professor: 'Professor', office: 'Office', course: 'Course', courseId: 'CourseID', title: 'Title', credits: 'Credits',
      department: 'Department', deptId: 'DepartmentID', name: 'Name', attend: 'Attend', grade: 'Grade', teach: 'Teach', teachInv: 'be taught by',
      include: 'Include', includeInv: 'belong to',
      note: 'Hierarchy: every student and every professor is a person, so they share its key and its attributes. Select the arrow to choose how it becomes tables.' }],
  it: ['Università: persone, studenti e docenti', 'Una gerarchia: studenti e docenti sono tipi di persona. Selezionala per scegliere come diventa tabelle.',
    { person: 'Persona', personId: 'CodicePersona', lastName: 'Cognome', firstName: 'Nome', birth: 'DataNascita', student: 'Studente', studentNo: 'Matricola',
      year: 'AnnoIscrizione', professor: 'Docente', office: 'Studio', course: 'Corso', courseId: 'CodiceCorso', title: 'Titolo', credits: 'Crediti',
      department: 'Dipartimento', deptId: 'CodiceDipartimento', name: 'Denominazione', attend: 'Frequentare', grade: 'Voto', teach: 'Insegnare', teachInv: 'essere tenuto da',
      include: 'Comprendere', includeInv: 'afferire a',
      note: 'Gerarchia: ogni studente e ogni docente è una persona, quindi ne condivide la chiave e gli attributi. Seleziona la freccia per scegliere come diventa tabelle.' }],
  es: ['Universidad: personas, estudiantes y profesores', 'Una jerarquía: estudiantes y profesores son tipos de persona. Selecciónala para elegir cómo se convierte en tablas.',
    { person: 'Persona', personId: 'IdPersona', lastName: 'Apellido', firstName: 'Nombre', birth: 'FechaNacimiento', student: 'Estudiante', studentNo: 'Matricula',
      year: 'AñoIngreso', professor: 'Profesor', office: 'Despacho', course: 'Asignatura', courseId: 'IdAsignatura', title: 'Titulo', credits: 'Creditos',
      department: 'Departamento', deptId: 'IdDepartamento', name: 'Nombre', attend: 'Cursar', grade: 'Nota', teach: 'Impartir', teachInv: 'ser impartida por',
      include: 'Incluir', includeInv: 'pertenecer a',
      note: 'Jerarquía: cada estudiante y cada profesor es una persona, así que comparten su clave y sus atributos. Selecciona la flecha para elegir cómo se convierte en tablas.' }],
  fr: ['Université : personnes, étudiants et enseignants', 'Une hiérarchie : étudiants et enseignants sont des types de personne. Sélectionnez-la pour choisir comment elle devient des tables.',
    { person: 'Personne', personId: 'IdPersonne', lastName: 'NomFamille', firstName: 'Prenom', birth: 'DateNaissance', student: 'Étudiant', studentNo: 'NumeroEtudiant',
      year: 'AnneeInscription', professor: 'Enseignant', office: 'Bureau', course: 'Cours', courseId: 'IdCours', title: 'Intitule', credits: 'Credits',
      department: 'Departement', deptId: 'IdDepartement', name: 'Nom', attend: 'Suivre', grade: 'Note', teach: 'Enseigner', teachInv: 'être enseigné par',
      include: 'Regrouper', includeInv: 'appartenir à',
      note: 'Hiérarchie : chaque étudiant et chaque enseignant est une personne, ils en partagent donc la clé et les attributs. Sélectionnez la flèche pour choisir comment elle devient des tables.' }],
  de: ['Universität: Personen, Studenten und Dozenten', 'Eine Hierarchie: Studenten und Dozenten sind Arten von Personen. Wähle sie aus, um festzulegen, wie daraus Tabellen werden.',
    { person: 'Person', personId: 'PersonID', lastName: 'Nachname', firstName: 'Vorname', birth: 'Geburtsdatum', student: 'Student', studentNo: 'Matrikelnummer',
      year: 'Immatrikulationsjahr', professor: 'Dozent', office: 'Buero', course: 'Kurs', courseId: 'KursID', title: 'Titel', credits: 'Leistungspunkte',
      department: 'Fakultaet', deptId: 'FakultaetID', name: 'Name', attend: 'Besuchen', grade: 'Note', teach: 'Unterrichten', teachInv: '',
      include: 'Umfassen', includeInv: '',
      note: 'Hierarchie: Jeder Student und jeder Dozent ist eine Person und übernimmt deshalb deren Schlüssel und Attribute. Wähle den Pfeil aus, um festzulegen, wie daraus Tabellen werden.' }],
  pt: ['Universidade: pessoas, estudantes e professores', 'Uma hierarquia: estudantes e professores são tipos de pessoa. Selecione-a para escolher como ela vira tabelas.',
    { person: 'Pessoa', personId: 'IdPessoa', lastName: 'Sobrenome', firstName: 'Nome', birth: 'DataNascimento', student: 'Estudante', studentNo: 'Matricula',
      year: 'AnoIngresso', professor: 'Professor', office: 'Sala', course: 'Disciplina', courseId: 'IdDisciplina', title: 'Titulo', credits: 'Creditos',
      department: 'Departamento', deptId: 'IdDepartamento', name: 'Nome', attend: 'Cursar', grade: 'Nota', teach: 'Lecionar', teachInv: 'ser lecionada por',
      include: 'Reunir', includeInv: 'pertencer a',
      note: 'Hierarquia: cada estudante e cada professor é uma pessoa, por isso compartilham a sua chave e os seus atributos. Selecione a seta para escolher como ela vira tabelas.' }],
};

BUILDERS.university = (n, lang) => {
  const u = (UNI[lang] || UNI.en)[2];
  return {
    notation: 'box',
    entities: [
      { id: 'person', name: u.person, x: 430, y: 100, attributes: [
        A('pe1', u.personId, { pk: true, type: 'INT' }), A('pe2', u.lastName, { required: true }), A('pe3', u.firstName, { required: true }), A('pe4', u.birth, { type: 'DATE' })] },
      { id: 'student', name: u.student, x: 180, y: 400, attributes: [
        A('st1', u.studentNo, { required: true, unique: true, type: 'CHAR(8)' }), A('st2', u.year, { type: 'INT' })] },
      { id: 'professor', name: u.professor, x: 680, y: 400, attributes: [A('pr1', u.office, { type: 'VARCHAR(20)' })] },
      { id: 'course', name: u.course, x: 430, y: 690, attributes: [
        A('co1', u.courseId, { pk: true, type: 'INT' }), A('co2', u.title, { required: true }), A('co3', u.credits, { type: 'INT' })] },
      { id: 'department', name: u.department, x: 1090, y: 400, attributes: [
        A('de1', u.deptId, { pk: true, type: 'INT' }), A('de2', u.name, { required: true })] },
    ],
    relationships: [
      { id: 'attend', name: u.attend, direction: 0,
        ends: [{ entity: 'student', min: 0, max: 'N' }, { entity: 'course', min: 0, max: 'N' }], attributes: [A('at1', u.grade, { type: 'INT' })] },
      { id: 'teach', name: u.teach, inverse: u.teachInv, direction: 0,
        ends: [{ entity: 'professor', min: 0, max: 'N' }, { entity: 'course', min: 1, max: '1' }], attributes: [] },
      { id: 'include', name: u.include, inverse: u.includeInv, direction: 0,
        ends: [{ entity: 'department', min: 0, max: 'N' }, { entity: 'professor', min: 1, max: '1' }], attributes: [] },
    ],
    generalizations: [
      { id: 'isa', parent: 'person', children: ['student', 'professor'], total: true, exclusive: true, strategy: 'tables' },
    ],
    notes: [
      { id: 'n1', x: 720, y: 40, w: 260, target: { kind: 'generalization', id: 'isa' }, text: u.note },
    ],
  };
};

// Vecchi nomi italiani degli esempi
const ALIASES = { musei: 'museums', ospedale: 'hospital', scuola: 'school', film: 'movies', universita: 'university' };

function texts(lang) {
  return T[lang] || T.en;
}

function titleOf(key, lang) {
  if (key === 'movies') return (MOVIES[lang] || MOVIES.en).slice(0, 2);
  if (key === 'university') return (UNI[lang] || UNI.en).slice(0, 2);
  return texts(lang)[key];
}

export function exampleList(lang) {
  lang = lang || getLang();
  const L = texts(lang);
  return Object.keys(BUILDERS).map((key) => {
    const [title, description] = titleOf(key, lang);
    return { key, title, description, notation: BUILDERS[key](L.n, lang).notation };
  });
}

export function loadExample(key, lang) {
  lang = lang || getLang();
  key = ALIASES[key] || key;
  const build = BUILDERS[key];
  if (!build) return null;
  return { title: titleOf(key, lang)[0], model: normalize(build(texts(lang).n, lang)) };
}

/** Piccolo modello Città–Museo per le anteprime (home, scelta della notazione) */
export function sampleModel(notation, lang) {
  lang = lang || getLang();
  const n = texts(lang).n;
  return normalize({
    notation,
    settings: { showTypes: notation === 'crow' },
    entities: [
      { id: 'c', name: n.city, x: 0, y: 0, attributes: [{ id: 'c1', name: n.cityId, pk: true, type: 'INT' }, { id: 'c2', name: n.name, required: true, type: 'VARCHAR(50)' }] },
      { id: 'm', name: n.museum, x: 380, y: 0, attributes: [{ id: 'm1', name: n.museumId, pk: true, type: 'INT' }, { id: 'm2', name: n.description, type: 'VARCHAR(255)' }] },
    ],
    relationships: [{
      id: 'r', name: n.host, inverse: n.hostInv, direction: 0,
      ends: [{ entity: 'c', min: 0, max: 'N' }, { entity: 'm', min: 1, max: '1' }],
    }],
  });
}

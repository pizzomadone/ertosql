// Progetti di esempio, apribili dall'editor e dalla pagina /examples.
// Ogni esempio ha la stessa struttura in tutte le lingue: cambiano solo i
// nomi di entità, attributi, associazioni e i testi dei commenti.

import { normalize } from './model.js';
import { getLang } from './i18n.js';

const T = {
  en: {
    music: ['Record labels and albums', 'Three one-to-many relationships with mandatory and optional participation.'],
    kennel: ['Dog boarding kennel', 'Relationships with their own attributes: stay dates, and the date, time and room of the vet check.'],
    school: ['School: students and courses', 'Many-to-many with attributes, a recursive relationship with roles and a multivalued attribute.'],
    n: {
      student: 'Student', studentNo: 'StudentNumber', lastName: 'LastName', firstName: 'FirstName', email: 'Email', phone: 'Phone', course: 'Course', courseId: 'CourseID', title: 'Title', hours: 'Hours',
      teacher: 'Teacher', teacherId: 'TeacherID', attend: 'Attend', grade: 'Grade', examDate: 'ExamDate', teach: 'Teach', teachInv: 'be taught by', precede: 'Precede', prereq: 'Prerequisite', next: 'Following',
      noteAttend: 'Many to many: it becomes a table with the student key and the course key.',
      notePrecede: 'Recursive relationship: the roles tell the prerequisite course apart from the following one.',
      city: 'City', cityId: 'CityID', name: 'Name', museum: 'Museum', museumId: 'MuseumID', description: 'Description', host: 'Host', hostInv: 'be hosted in',
      label: 'Label', labelId: 'LabelID', album: 'Album', albumId: 'AlbumID', genre: 'Genre', releaseYear: 'ReleaseYear', country: 'Country', countryCode: 'CountryCode', countryName: 'Name', continent: 'Continent',
      artist: 'Artist', artistId: 'ArtistID', stageName: 'StageName', birth: 'BirthDate', debut: 'DebutYear', publish: 'Publish', publishInv: 'be published by', basedInv: 'be based in', record: 'Record', recordInv: 'be recorded by',
      noteBased: 'One to many: a country can be home to several labels, but each label is based in exactly one country.',
      noteRecord: 'Each album belongs to a single artist. Artists who haven\'t recorded an album yet are part of the model too.',
      kennel: 'Kennel', number: 'Number', area: 'SquareMeters', heated: 'Heated', outdoor: 'Outdoor', dog: 'Dog', microchip: 'Microchip', dogName: 'Name', breed: 'Breed', ownerPhone: 'OwnerPhone',
      vet: 'Veterinarian', code: 'ID', specialty: 'Specialty', house: 'House', houseInv: 'be housed in', arrival: 'ArrivalDate', departure: 'DepartureDate', examine: 'Examine', examineInv: 'be examined by',
      visitDate: 'VisitDate', visitTime: 'VisitTime', examRoom: 'ExamRoom',
      noteStay: 'ArrivalDate and DepartureDate belong to the relationship, not to the dog.',
      noteAssume: 'Assumption: a dog can go home without a vet check, and some vets may not examine any dog.',
    },
  },
  it: {
    music: ['Etichette e album', 'Tre associazioni uno a molti con partecipazione obbligatoria e facoltativa.'],
    kennel: ['Pensione per cani', 'Associazioni con attributi propri: date del soggiorno, data, ora e ambulatorio della visita.'],
    school: ['Scuola: studenti e corsi', 'Molti a molti con attributi, associazione ricorsiva con ruoli e attributo multivalore.'],
    n: {
      student: 'Studente', studentNo: 'Matricola', lastName: 'Cognome', firstName: 'Nome', email: 'Email', phone: 'Telefono', course: 'Corso', courseId: 'CodiceCorso', title: 'Titolo', hours: 'Ore',
      teacher: 'Docente', teacherId: 'CodiceDocente', attend: 'Frequentare', grade: 'Voto', examDate: 'DataEsame', teach: 'Insegnare', teachInv: 'essere tenuto da', precede: 'Precedere', prereq: 'Propedeutico', next: 'Successivo',
      noteAttend: 'Molti a molti: diventa una tabella con la chiave dello studente e quella del corso.',
      notePrecede: 'Associazione ricorsiva: i ruoli distinguono il corso propedeutico da quello successivo.',
      city: 'Città', cityId: 'CodiceCittà', name: 'Denominazione', museum: 'Museo', museumId: 'CodiceMuseo', description: 'Descrizione', host: 'Ospitare', hostInv: 'essere ospitato in',
      label: 'Etichetta', labelId: 'CodiceEtichetta', album: 'Album', albumId: 'CodiceAlbum', genre: 'Genere', releaseYear: 'AnnoUscita', country: 'Paese', countryCode: 'CodicePaese', countryName: 'Nome', continent: 'Continente',
      artist: 'Artista', artistId: 'CodiceArtista', stageName: 'NomeDArte', birth: 'Nascita', debut: 'AnnoEsordio', publish: 'Pubblicare', publishInv: 'essere pubblicato da', basedInv: 'avere sede in', record: 'Incidere', recordInv: 'essere inciso da',
      noteBased: 'Uno a molti: in un paese possono avere sede più etichette, ma ogni etichetta ha sede in un solo paese.',
      noteRecord: 'Ogni album è di un solo artista. Nel modello rientrano anche gli artisti che non hanno ancora inciso album.',
      kennel: 'Box', number: 'Numero', area: 'MetriQuadri', heated: 'Riscaldato', outdoor: 'Esterno', dog: 'Cane', microchip: 'Microchip', dogName: 'Nome', breed: 'Razza', ownerPhone: 'TelefonoProprietario',
      vet: 'Veterinario', code: 'Codice', specialty: 'Specialità', house: 'Ospitare', houseInv: 'essere ospitato in', arrival: 'DataArrivo', departure: 'DataPartenza', examine: 'Visitare', examineInv: 'essere visitato da',
      visitDate: 'DataVisita', visitTime: 'OraVisita', examRoom: 'Ambulatorio',
      noteStay: 'Gli attributi DataArrivo e DataPartenza appartengono all\'associazione, non al cane.',
      noteAssume: 'Ipotesi: un cane può lasciare la pensione senza essere visitato e alcuni veterinari possono non visitare nessuno.',
    },
  },
  es: {
    music: ['Discográficas y álbumes', 'Tres relaciones uno a muchos con participación obligatoria y opcional.'],
    kennel: ['Residencia canina', 'Relaciones con atributos propios: fechas de la estancia y fecha, hora y consultorio de la revisión.'],
    school: ['Escuela: alumnos y cursos', 'Muchos a muchos con atributos, relación recursiva con roles y atributo multivaluado.'],
    n: {
      student: 'Alumno', studentNo: 'Matricula', lastName: 'Apellido', firstName: 'Nombre', email: 'Email', phone: 'Telefono', course: 'Curso', courseId: 'IdCurso', title: 'Titulo', hours: 'Horas',
      teacher: 'Profesor', teacherId: 'IdProfesor', attend: 'Asistir', grade: 'Nota', examDate: 'FechaExamen', teach: 'Impartir', teachInv: 'ser impartido por', precede: 'Preceder', prereq: 'Previo', next: 'Siguiente',
      noteAttend: 'Muchos a muchos: se convierte en una tabla con la clave del alumno y la del curso.',
      notePrecede: 'Relación recursiva: los roles distinguen el curso previo del siguiente.',
      city: 'Ciudad', cityId: 'IdCiudad', name: 'Nombre', museum: 'Museo', museumId: 'IdMuseo', description: 'Descripcion', host: 'Albergar', hostInv: 'estar albergado en',
      label: 'Discográfica', labelId: 'IdDiscografica', album: 'Álbum', albumId: 'IdAlbum', genre: 'Genero', releaseYear: 'AñoLanzamiento', country: 'País', countryCode: 'CodigoPais', countryName: 'Nombre', continent: 'Continente',
      artist: 'Artista', artistId: 'IdArtista', stageName: 'NombreArtistico', birth: 'FechaNacimiento', debut: 'AñoDebut', publish: 'Publicar', publishInv: 'ser publicado por', basedInv: 'tener sede en', record: 'Grabar', recordInv: 'ser grabado por',
      noteBased: 'Uno a muchos: en un país pueden tener sede varias discográficas, pero cada discográfica tiene sede en un solo país.',
      noteRecord: 'Cada álbum es de un solo artista. El modelo incluye también a los artistas que aún no han grabado ningún álbum.',
      kennel: 'Recinto', number: 'Numero', area: 'MetrosCuadrados', heated: 'Calefaccion', outdoor: 'Exterior', dog: 'Perro', microchip: 'Microchip', dogName: 'Nombre', breed: 'Raza', ownerPhone: 'TelefonoDueño',
      vet: 'Veterinario', code: 'Codigo', specialty: 'Especialidad', house: 'Alojar', houseInv: 'estar alojado en', arrival: 'FechaLlegada', departure: 'FechaSalida', examine: 'Revisar', examineInv: 'ser revisado por',
      visitDate: 'FechaRevision', visitTime: 'HoraRevision', examRoom: 'Consultorio',
      noteStay: 'FechaLlegada y FechaSalida pertenecen a la relación, no al perro.',
      noteAssume: 'Hipótesis: un perro puede irse sin pasar una revisión y algunos veterinarios pueden no revisar a ningún perro.',
    },
  },
  fr: {
    music: ['Labels et albums', 'Trois associations un à plusieurs avec participation obligatoire et facultative.'],
    kennel: ['Pension pour chiens', 'Associations avec leurs propres attributs : dates du séjour, date, heure et salle de l’examen.'],
    school: ['École : élèves et cours', 'Plusieurs à plusieurs avec attributs, association réflexive avec rôles et attribut multivalué.'],
    n: {
      student: 'Élève', studentNo: 'Matricule', lastName: 'NomFamille', firstName: 'Prenom', email: 'Email', phone: 'Telephone', course: 'Cours', courseId: 'IdCours', title: 'Titre', hours: 'Heures',
      teacher: 'Enseignant', teacherId: 'IdEnseignant', attend: 'Suivre', grade: 'Note', examDate: 'DateExamen', teach: 'Enseigner', teachInv: 'être enseigné par', precede: 'Précéder', prereq: 'Prerequis', next: 'Suivant',
      noteAttend: 'Plusieurs à plusieurs : elle devient une table avec la clé de l\'élève et celle du cours.',
      notePrecede: 'Association réflexive : les rôles distinguent le cours prérequis du cours suivant.',
      city: 'Ville', cityId: 'IdVille', name: 'Nom', museum: 'Musée', museumId: 'IdMusee', description: 'Description', host: 'Accueillir', hostInv: 'être accueilli dans',
      label: 'Label', labelId: 'IdLabel', album: 'Album', albumId: 'IdAlbum', genre: 'Genre', releaseYear: 'AnneeSortie', country: 'Pays', countryCode: 'CodePays', countryName: 'Nom', continent: 'Continent',
      artist: 'Artiste', artistId: 'IdArtiste', stageName: 'NomScene', birth: 'DateNaissance', debut: 'AnneeDebut', publish: 'Publier', publishInv: 'être publié par', basedInv: 'avoir son siège dans', record: 'Enregistrer', recordInv: 'être enregistré par',
      noteBased: 'Un à plusieurs : un pays peut accueillir plusieurs labels, mais chaque label a son siège dans un seul pays.',
      noteRecord: 'Chaque album appartient à un seul artiste. Les artistes qui n’ont encore enregistré aucun album font aussi partie du modèle.',
      kennel: 'Box', number: 'Numero', area: 'MetresCarres', heated: 'Chauffe', outdoor: 'Exterieur', dog: 'Chien', microchip: 'Puce', dogName: 'Nom', breed: 'Race', ownerPhone: 'TelephoneProprietaire',
      vet: 'Vétérinaire', code: 'Code', specialty: 'Specialite', house: 'Héberger', houseInv: 'être hébergé dans', arrival: 'DateArrivee', departure: 'DateDepart', examine: 'Examiner', examineInv: 'être examiné par',
      visitDate: 'DateExamen', visitTime: 'HeureExamen', examRoom: 'SalleExamen',
      noteStay: 'DateArrivee et DateDepart appartiennent à l’association, pas au chien.',
      noteAssume: 'Hypothèse : un chien peut repartir sans être examiné et certains vétérinaires peuvent n’examiner aucun chien.',
    },
  },
  de: {
    music: ['Plattenlabels und Alben', 'Drei Eins-zu-viele-Beziehungen mit verpflichtender und optionaler Teilnahme.'],
    kennel: ['Hundepension', 'Beziehungen mit eigenen Attributen: Aufenthaltsdaten sowie Datum, Uhrzeit und Raum der Untersuchung.'],
    school: ['Schule: Schüler und Kurse', 'Viele-zu-viele mit Attributen, rekursive Beziehung mit Rollen und ein mehrwertiges Attribut.'],
    n: {
      student: 'Schüler', studentNo: 'Schülernummer', lastName: 'Nachname', firstName: 'Vorname', email: 'Email', phone: 'Telefon', course: 'Kurs', courseId: 'KursID', title: 'Titel', hours: 'Stunden',
      teacher: 'Lehrer', teacherId: 'LehrerID', attend: 'Besuchen', grade: 'Note', examDate: 'Prüfungsdatum', teach: 'Unterrichten', teachInv: '', precede: 'Voraussetzen', prereq: 'Voraussetzung', next: 'Folge',
      noteAttend: 'Viele zu viele: Daraus wird eine Tabelle mit dem Schlüssel des Schülers und dem des Kurses.',
      notePrecede: 'Rekursive Beziehung: Die Rollen unterscheiden den vorausgesetzten Kurs vom Folgekurs.',
      city: 'Stadt', cityId: 'StadtID', name: 'Name', museum: 'Museum', museumId: 'MuseumID', description: 'Beschreibung', host: 'Beherbergen', hostInv: '',
      label: 'Label', labelId: 'LabelID', album: 'Album', albumId: 'AlbumID', genre: 'Genre', releaseYear: 'Erscheinungsjahr', country: 'Land', countryCode: 'Laendercode', countryName: 'Name', continent: 'Kontinent',
      artist: 'Künstler', artistId: 'KünstlerID', stageName: 'Kuenstlername', birth: 'Geburtsdatum', debut: 'Debuetjahr', publish: 'Veröffentlichen', publishInv: '', basedInv: '', record: 'Aufnehmen', recordInv: '',
      noteBased: 'Eins zu viele: In einem Land können mehrere Labels ihren Sitz haben, aber jedes Label sitzt in genau einem Land.',
      noteRecord: 'Jedes Album stammt von genau einem Künstler. Auch Künstler, die noch kein Album aufgenommen haben, gehören zum Modell.',
      kennel: 'Zwinger', number: 'Nummer', area: 'Quadratmeter', heated: 'Beheizt', outdoor: 'Aussenbereich', dog: 'Hund', microchip: 'Mikrochip', dogName: 'Name', breed: 'Rasse', ownerPhone: 'TelefonBesitzer',
      vet: 'Tierarzt', code: 'ID', specialty: 'Fachgebiet', house: 'Unterbringen', houseInv: '', arrival: 'Ankunftsdatum', departure: 'Abreisedatum', examine: 'Untersuchen', examineInv: '',
      visitDate: 'Untersuchungsdatum', visitTime: 'Untersuchungszeit', examRoom: 'Behandlungsraum',
      noteStay: 'Ankunftsdatum und Abreisedatum gehören zur Beziehung, nicht zum Hund.',
      noteAssume: 'Annahme: Ein Hund kann ohne Untersuchung nach Hause gehen, und manche Tierärzte untersuchen keinen Hund.',
    },
  },
  pt: {
    music: ['Gravadoras e álbuns', 'Três relacionamentos um para muitos com participação obrigatória e opcional.'],
    kennel: ['Hotel para cães', 'Relacionamentos com atributos próprios: datas da estadia, data, hora e consultório da consulta.'],
    school: ['Escola: alunos e cursos', 'Muitos para muitos com atributos, relacionamento recursivo com papéis e atributo multivalorado.'],
    n: {
      student: 'Aluno', studentNo: 'Matricula', lastName: 'Sobrenome', firstName: 'Nome', email: 'Email', phone: 'Telefone', course: 'Curso', courseId: 'IdCurso', title: 'Titulo', hours: 'Horas',
      teacher: 'Professor', teacherId: 'IdProfessor', attend: 'Frequentar', grade: 'Nota', examDate: 'DataExame', teach: 'Lecionar', teachInv: 'ser lecionado por', precede: 'Preceder', prereq: 'Anterior', next: 'Seguinte',
      noteAttend: 'Muitos para muitos: vira uma tabela com a chave do aluno e a do curso.',
      notePrecede: 'Relacionamento recursivo: os papéis distinguem o curso anterior do seguinte.',
      city: 'Cidade', cityId: 'IdCidade', name: 'Nome', museum: 'Museu', museumId: 'IdMuseu', description: 'Descricao', host: 'Abrigar', hostInv: 'estar abrigado em',
      label: 'Gravadora', labelId: 'IdGravadora', album: 'Álbum', albumId: 'IdAlbum', genre: 'Genero', releaseYear: 'AnoLancamento', country: 'País', countryCode: 'CodigoPais', countryName: 'Nome', continent: 'Continente',
      artist: 'Artista', artistId: 'IdArtista', stageName: 'NomeArtistico', birth: 'DataNascimento', debut: 'AnoEstreia', publish: 'Publicar', publishInv: 'ser publicado por', basedInv: 'ter sede em', record: 'Gravar', recordInv: 'ser gravado por',
      noteBased: 'Um para muitos: um país pode ter várias gravadoras, mas cada gravadora tem sede em um único país.',
      noteRecord: 'Cada álbum é de um único artista. O modelo inclui também os artistas que ainda não gravaram nenhum álbum.',
      kennel: 'Baia', number: 'Numero', area: 'MetrosQuadrados', heated: 'Aquecida', outdoor: 'Externa', dog: 'Cachorro', microchip: 'Microchip', dogName: 'Nome', breed: 'Raca', ownerPhone: 'TelefoneDono',
      vet: 'Veterinário', code: 'Codigo', specialty: 'Especialidade', house: 'Abrigar', houseInv: 'ser abrigado em', arrival: 'DataChegada', departure: 'DataSaida', examine: 'Examinar', examineInv: 'ser examinado por',
      visitDate: 'DataConsulta', visitTime: 'HoraConsulta', examRoom: 'Consultorio',
      noteStay: 'DataChegada e DataSaida pertencem ao relacionamento, não ao cachorro.',
      noteAssume: 'Hipótese: um cachorro pode ir embora sem consulta e alguns veterinários podem não examinar nenhum cachorro.',
    },
  },
};

const A = (id, name, extra = {}) => ({ id, name, ...extra });

const BUILDERS = {
  // Etichette e album: tre associazioni uno a molti, partecipazione obbligatoria e facoltativa
  music: (n) => ({
    notation: 'box',
    entities: [
      { id: 'label', name: n.label, x: 190, y: 90, attributes: [A('l1', n.labelId, { pk: true, type: 'INT' }), A('l2', n.name, { required: true })] },
      { id: 'album', name: n.album, x: 620, y: 110, attributes: [
        A('a1', n.albumId, { pk: true, type: 'INT' }), A('a2', n.title, { required: true }), A('a3', n.genre), A('a4', n.releaseYear, { type: 'INT' })] },
      { id: 'country', name: n.country, x: 190, y: 440, attributes: [
        A('c1', n.countryCode, { pk: true, type: 'CHAR(2)' }), A('c2', n.countryName, { required: true }), A('c3', n.continent)] },
      { id: 'artist', name: n.artist, x: 620, y: 470, attributes: [
        A('ar1', n.artistId, { pk: true, type: 'INT' }), A('ar2', n.stageName, { required: true }), A('ar3', n.lastName), A('ar4', n.firstName),
        A('ar5', n.birth, { type: 'DATE' }), A('ar6', n.debut, { type: 'INT' })] },
    ],
    relationships: [
      { id: 'publish', name: n.publish, inverse: n.publishInv, direction: 0,
        ends: [{ entity: 'label', min: 0, max: 'N' }, { entity: 'album', min: 1, max: '1' }], attributes: [] },
      { id: 'based', name: n.host, inverse: n.basedInv, direction: 0,
        ends: [{ entity: 'country', min: 0, max: 'N' }, { entity: 'label', min: 1, max: '1' }], attributes: [] },
      { id: 'record', name: n.record, inverse: n.recordInv, direction: 0,
        ends: [{ entity: 'artist', min: 0, max: 'N' }, { entity: 'album', min: 1, max: '1' }], attributes: [] },
    ],
    notes: [
      { id: 'n1', x: -150, y: 215, w: 190, target: { kind: 'relationship', id: 'based' }, text: n.noteBased },
      { id: 'n2', x: 790, y: 230, w: 220, target: { kind: 'relationship', id: 'record' }, text: n.noteRecord },
    ],
  }),
  // Pensione per cani: associazioni con attributi propri (date del soggiorno, dati della visita)
  kennel: (n) => ({
    notation: 'box',
    entities: [
      { id: 'kennel', name: n.kennel, x: 120, y: 160, attributes: [
        A('k1', n.number, { pk: true, type: 'INT' }), A('k2', n.area, { type: 'INT' }), A('k3', n.heated, { type: 'BOOLEAN' }), A('k4', n.outdoor, { type: 'BOOLEAN' })] },
      { id: 'dog', name: n.dog, x: 520, y: 170, attributes: [
        A('d1', n.microchip, { pk: true, type: 'CHAR(15)' }), A('d2', n.dogName, { required: true }), A('d3', n.breed, { required: true }),
        A('d4', n.birth, { type: 'DATE' }), A('d5', n.ownerPhone, { type: 'VARCHAR(20)' })] },
      { id: 'vet', name: n.vet, x: 920, y: 160, attributes: [
        A('v1', n.code, { pk: true, type: 'INT' }), A('v2', n.lastName, { required: true }), A('v3', n.firstName), A('v4', n.specialty)] },
    ],
    relationships: [
      { id: 'house', name: n.house, inverse: n.houseInv, direction: 0,
        ends: [{ entity: 'kennel', min: 0, max: 'N' }, { entity: 'dog', min: 1, max: '1' }],
        attributes: [A('ha1', n.arrival, { required: true, type: 'DATE' }), A('ha2', n.departure, { type: 'DATE' })] },
      { id: 'examine', name: n.examine, inverse: n.examineInv, direction: 1,
        ends: [{ entity: 'dog', min: 0, max: '1' }, { entity: 'vet', min: 0, max: 'N' }],
        attributes: [A('ea1', n.visitDate, { type: 'DATE' }), A('ea2', n.visitTime, { type: 'TIME' }), A('ea3', n.examRoom, { type: 'VARCHAR(20)' })] },
    ],
    notes: [
      { id: 'n1', x: 300, y: -80, w: 250, target: { kind: 'relationship', id: 'house' }, text: n.noteStay },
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

// Vecchi nomi degli esempi
// (musei e ospedale sono stati sostituiti: i vecchi link aprono gli esempi che hanno preso il loro posto)
const ALIASES = {
  musei: 'music', museums: 'music', ospedale: 'kennel', hospital: 'kennel',
  scuola: 'school', film: 'movies', universita: 'university',
};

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

// Génère la présentation PowerPoint du projet « Gestion des notes — EST Dakhla ».
// Usage : npm install pptxgenjs && node scripts/build_presentation.js
const pptxgen = require('pptxgenjs');
const path = require('path');

const F = { head: 'Cambria', body: 'Calibri', mono: 'Courier New' };
const C = {
  dark: '0C2A37',
  darkSoft: '14394A',
  ink: '0F2A38',
  muted: '5A7480',
  mist: 'EDF3F5',
  line: 'D7E3E7',
  teal: '0F8B8D',
  tealDeep: '0A6C6E',
  tealTint: 'E2F0F0',
  sand: 'E0A458',
  sandTint: 'FAEFDD',
  clay: 'B4574A',
  clayTint: 'F7E6E1',
  onDark: 'BFD4DC',
  white: 'FFFFFF',
};

const SHADOW = () => ({ type: 'outer', color: '8FA6AE', blur: 8, offset: 2, angle: 90, opacity: 0.18 });
// pptxgenjs impose une épaisseur minimale : un contour de la couleur du fond
// est le seul moyen fiable de dessiner une forme sans trait visible.
const noLine = (fill) => ({ color: fill, width: 1 });

const pres = new pptxgen();
pres.layout = 'LAYOUT_WIDE';
pres.title = 'Gestion des notes — EST Dakhla';
pres.subject = 'Présentation du projet : plateforme pédagogique PHP/MySQL';
pres.author = 'EST Dakhla — Université Ibn Zohr';
pres.company = 'EST Dakhla — Université Ibn Zohr';

pres.defineSlideMaster({
  title: 'CONTENU',
  background: { color: C.white },
  objects: [
    {
      text: {
        text: 'Gestion des notes · EST Dakhla',
        options: {
          x: 0.9, y: 6.98, w: 7, h: 0.28,
          fontFace: F.body, fontSize: 9, color: C.muted, align: 'left',
        },
      },
    },
  ],
  slideNumber: { x: 11.85, y: 6.98, w: 0.6, h: 0.28, fontFace: F.body, fontSize: 9, color: C.muted, align: 'right' },
});

pres.defineSlideMaster({
  title: 'SOMBRE',
  background: { color: C.dark },
  objects: [],
});

// ---------------------------------------------------------------- helpers
function slide(master = 'CONTENU') {
  return pres.addSlide({ masterName: master });
}

function header(s, eyebrow, title, dark = false) {
  s.addText(eyebrow.toUpperCase(), {
    x: 0.9, y: 0.46, w: 10.5, h: 0.26, isTextBox: true,
    fontFace: F.body, fontSize: 11, bold: true, charSpacing: 1.6,
    color: dark ? C.sand : C.teal, margin: 0, valign: 'mid',
  });
  s.addText(title, {
    x: 0.9, y: 0.76, w: 11.53, h: 0.78, isTextBox: true,
    fontFace: F.head, fontSize: 34, bold: true,
    color: dark ? C.white : C.ink, margin: 0, valign: 'mid',
  });
}

function card(s, x, y, w, h, opts = {}) {
  s.addShape(pres.ShapeType.roundRect, {
    x, y, w, h, rectRadius: 0.07,
    fill: { color: opts.fill || C.mist },
    line: opts.line ? { color: opts.line, width: 1 } : noLine(opts.fill || C.mist),
    shadow: opts.shadow ? SHADOW() : undefined,
  });
}

function badge(s, x, y, n, size = 0.46, fill = C.teal) {
  s.addShape(pres.ShapeType.ellipse, { x, y, w: size, h: size, fill: { color: fill }, line: noLine(fill) });
  s.addText(n, {
    x, y, w: size, h: size, isTextBox: true, align: 'center', valign: 'mid',
    fontFace: F.body, fontSize: 12, bold: true, color: C.white, margin: 0,
  });
}

function bullets(s, items, x, y, w, opts = {}) {
  s.addText(
    items.map((t, i) => ({
      text: t,
      options: { bullet: true, breakLine: i < items.length - 1 },
    })),
    {
      x, y, w, h: opts.h || 3.2, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: opts.color || C.ink,
      lineSpacingMultiple: 1.05, paraSpaceAfter: 9, valign: 'top', margin: 0,
    }
  );
}

// ================================================================ 1. COUVERTURE
{
  const s = slide('SOMBRE');
  s.addShape(pres.ShapeType.ellipse, {
    x: 10.35, y: -1.35, w: 5.3, h: 5.3, fill: { color: C.darkSoft }, line: noLine(C.darkSoft),
  });
  s.addShape(pres.ShapeType.ellipse, {
    x: 11.35, y: 1.15, w: 0.5, h: 0.5, fill: { color: C.sand }, line: noLine(C.sand),
  });
  s.addImage({ path: 'assets/img/logo-est.png', x: 0.9, y: 0.78, w: 0.95, h: 0.95 });

  s.addText('Projet académique', {
    x: 0.9, y: 2.35, w: 8, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 11, bold: true, charSpacing: 2.2, color: C.sand, margin: 0,
  });
  s.addText('Gestion des notes', {
    x: 0.9, y: 2.72, w: 9.6, h: 1.05, isTextBox: true,
    fontFace: F.head, fontSize: 54, bold: true, color: C.white, margin: 0, valign: 'mid',
  });
  s.addText('Une plateforme pédagogique pour l’École Supérieure de Technologie de Dakhla', {
    x: 0.9, y: 3.78, w: 8.6, h: 0.95, isTextBox: true,
    fontFace: F.body, fontSize: 19, color: C.onDark, margin: 0, lineSpacingMultiple: 1.15,
  });
  s.addText('Filières  ·  Modules  ·  Étudiants  ·  Notes  ·  Absences  ·  Relevés', {
    x: 0.9, y: 5.3, w: 9.5, h: 0.35, isTextBox: true,
    fontFace: F.body, fontSize: 13, color: C.teal, margin: 0,
  });
  s.addShape(pres.ShapeType.line, {
    x: 0.9, y: 5.95, w: 5.6, h: 0, line: { color: '2C5A6B', width: 1 },
  });
  s.addText('Université Ibn Zohr  ·  PHP 8 / MySQL  ·  2026', {
    x: 0.9, y: 6.15, w: 8, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 12, color: C.onDark, margin: 0,
  });
  s.addNotes(
    "Présentation du projet de gestion des notes de l'EST Dakhla. " +
    "L'objectif : montrer ce que fait l'application, comment elle est construite et où en est la revue de code."
  );
}

// ================================================================ 2. LE BESOIN
{
  const s = slide();
  header(s, 'Contexte', 'Sortir les notes du tableur');

  s.addText(
    'Aujourd’hui, les notes vivent dans des fichiers Excel dispersés : les moyennes sont recalculées à la main, ' +
    'les relevés recopiés, et aucune trace ne subsiste des modifications. L’application remplace ce circuit par un seul outil.',
    {
      x: 0.9, y: 1.72, w: 10.9, h: 0.95, isTextBox: true,
      fontFace: F.body, fontSize: 17, color: C.muted, margin: 0, lineSpacingMultiple: 1.2,
    }
  );

  const items = [
    ['01', 'Centraliser', 'Une base unique pour les filières, les modules, les étudiants, les notes et les absences — plus de doublons entre fichiers.'],
    ['02', 'Automatiser', 'Moyennes pondérées, mentions, rangs et décisions calculés par le système, avec les mêmes règles pour tous.'],
    ['03', 'Sécuriser', 'Trois rôles étanches, un journal d’audit et des connexions protégées : chacun ne voit que ce qui le concerne.'],
  ];
  items.forEach(([n, t, d], i) => {
    const x = 0.9 + i * 3.9433;
    card(s, x, 2.95, 3.6433, 3.35, { fill: C.white, line: C.line, shadow: true });
    badge(s, x + 0.32, 3.25, n);
    s.addText(t, {
      x: x + 0.32, y: 3.95, w: 3.0, h: 0.45, isTextBox: true,
      fontFace: F.head, fontSize: 21, bold: true, color: C.ink, margin: 0,
    });
    s.addText(d, {
      x: x + 0.32, y: 4.45, w: 2.98, h: 1.6, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: C.muted, margin: 0, lineSpacingMultiple: 1.2,
    });
  });
  s.addNotes("Trois promesses : centraliser, automatiser, sécuriser. Elles structurent toute la suite du deck.");
}

// ================================================================ 3. CHIFFRES
{
  const s = slide();
  header(s, 'Vue d’ensemble', 'L’application en chiffres');

  const stats = [
    ['3', 'espaces distincts', 'administrateur, enseignant, étudiant'],
    ['8', 'tables MySQL', 'référentiels, activité, sécurité'],
    ['6', 'semestres gérés', 'DUT S1–S4 · Bachelor S5–S6'],
    ['3', 'formats de relevé', 'écran, CSV, PDF imprimable'],
  ];
  stats.forEach(([n, label, sub], i) => {
    const x = 0.9 + i * 2.9575;
    card(s, x, 1.85, 2.6575, 2.4, { fill: C.mist });
    s.addText(n, {
      x: x + 0.3, y: 1.98, w: 2.0, h: 1.05, isTextBox: true,
      fontFace: F.head, fontSize: 54, bold: true, color: C.teal, margin: 0, valign: 'mid',
    });
    s.addText(label, {
      x: x + 0.3, y: 3.05, w: 2.1, h: 0.32, isTextBox: true,
      fontFace: F.body, fontSize: 15, bold: true, color: C.ink, margin: 0,
    });
    s.addText(sub, {
      x: x + 0.3, y: 3.4, w: 2.1, h: 0.6, isTextBox: true,
      fontFace: F.body, fontSize: 12, color: C.muted, margin: 0, lineSpacingMultiple: 1.15,
    });
  });

  card(s, 0.9, 4.55, 11.53, 1.95);
  s.addText('Le périmètre du code', {
    x: 1.2, y: 4.75, w: 6, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 13, bold: true, charSpacing: 1.2, color: C.teal, margin: 0,
  });
  s.addText('44 fichiers  ·  5 183 lignes', {
    x: 1.2, y: 5.05, w: 5.2, h: 0.45, isTextBox: true,
    fontFace: F.head, fontSize: 23, bold: true, color: C.ink, margin: 0,
  });
  s.addText(
    'hors vendor/ et assets générés, répartis en 4 domaines de revue. Pas de framework : HTML5, CSS3 et JavaScript natif.',
    { x: 1.2, y: 5.55, w: 5.0, h: 0.75, isTextBox: true, fontFace: F.body, fontSize: 14, color: C.muted, margin: 0, lineSpacingMultiple: 1.2 }
  );
  const facts = ['PDO exclusivement, requêtes préparées', 'Interface responsive mobile / tablette', 'Journal d’audit sur les actions sensibles'];
  facts.forEach((t, i) => {
    const y = 4.85 + i * 0.48;
    s.addShape(pres.ShapeType.ellipse, { x: 7.05, y: y + 0.11, w: 0.12, h: 0.12, fill: { color: C.sand }, line: noLine(C.sand) });
    s.addText(t, {
      x: 7.32, y, w: 4.9, h: 0.34, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: C.ink, margin: 0, valign: 'mid',
    });
  });
  s.addNotes("Les quatre chiffres à retenir, puis le volume de code : 44 fichiers, 5 183 lignes hors dépendances.");
}

// ================================================================ 4. TROIS RÔLES
{
  const s = slide();
  header(s, 'Accès', 'Trois espaces, trois périmètres');
  s.addText('Chaque page est protégée par un contrôle de rôle ; l’interface s’adapte au profil connecté.', {
    x: 0.9, y: 1.6, w: 11, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 14, color: C.muted, margin: 0,
  });

  const cols = [
    {
      role: 'Administrateur', tag: 'Pilotage complet', color: C.teal, tint: C.tealTint,
      items: ['CRUD filières, modules, étudiants et comptes', 'Saisie, import et export des notes', 'Absences et relevés de tous les étudiants', 'Réinitialisation des mots de passe'],
    },
    {
      role: 'Enseignant', tag: 'Ses modules uniquement', color: '9A6A20', tint: C.sandTint,
      items: ['Saisie et import des notes de ses modules', 'Absences et retards de ses modules', 'Consultation des étudiants en lecture seule', 'Tableau de bord de ses modules'],
    },
    {
      role: 'Étudiant', tag: 'Son dossier', color: C.tealDeep, tint: 'E6EEF2',
      items: ['Son relevé de notes, et lui seul', 'Ses absences et retards', 'Son profil et son mot de passe', 'Export CSV, PDF et impression', 'Réinitialisation du mot de passe par OTP'],
    },
  ];
  cols.forEach((c, i) => {
    const x = 0.9 + i * 3.9433;
    card(s, x, 2.1, 3.6433, 4.2, { fill: c.tint, line: C.line });
    s.addText(c.role, {
      x: x + 0.32, y: 2.4, w: 3.0, h: 0.45, isTextBox: true,
      fontFace: F.head, fontSize: 21, bold: true, color: C.ink, margin: 0,
    });
    s.addText(c.tag, {
      x: x + 0.32, y: 2.86, w: 3.0, h: 0.3, isTextBox: true,
      fontFace: F.body, fontSize: 12, bold: true, charSpacing: 0.6, color: c.color, margin: 0,
    });
    bullets(s, c.items, x + 0.32, 3.3, 2.98, { h: 2.7 });
  });
  s.addNotes("Admin : tout. Enseignant : ses modules seulement, vérifié côté serveur. Étudiant : son relevé, sans accès à celui d'un autre.");
}

// ================================================================ 5. FONCTIONNALITÉS
{
  const s = slide();
  header(s, 'Fonctionnalités', 'Du référentiel au relevé PDF');

  const tiles = [
    ['01', 'Référentiels', 'Filières DUT / Bachelor, modules avec coefficients et enseignant affecté.'],
    ['02', 'Étudiants', 'Fiche CNE, filière, compte lié ; recherche et filtre par filière.'],
    ['03', 'Saisie des notes', 'Session normale et rattrapage, note retenue, contrôle 0–20 à trois niveaux.'],
    ['04', 'Import / export CSV', 'Import massif et export filtré ; rapport d’import et contrôle des droits.'],
    ['05', 'Absences & retards', 'Saisie par module, semestre et date, avec motif ; consultation filtrée.'],
    ['06', 'Relevés', 'Moyenne, mention, rang et décision ; impression, CSV et PDF.'],
  ];
  tiles.forEach(([n, t, d], i) => {
    const x = 0.9 + (i % 3) * 3.9433;
    const y = 1.8 + Math.floor(i / 3) * 2.47;
    card(s, x, y, 3.6433, 2.25, { fill: C.white, line: C.line, shadow: true });
    badge(s, x + 0.28, y + 0.26, n, 0.42, i % 2 === 0 ? C.teal : C.tealDeep);
    s.addText(t, {
      x: x + 0.28, y: y + 0.8, w: 3.05, h: 0.38, isTextBox: true,
      fontFace: F.head, fontSize: 18, bold: true, color: C.ink, margin: 0,
    });
    s.addText(d, {
      x: x + 0.28, y: y + 1.2, w: 3.05, h: 0.95, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: C.muted, margin: 0, lineSpacingMultiple: 1.18,
    });
  });
  s.addNotes("Six briques fonctionnelles. La saisie est contrôlée en JavaScript, en PHP et en SQL (CHECK 0–20).");
}

// ================================================================ 6. STACK
{
  const s = slide();
  header(s, 'Technique', 'Une stack simple et éprouvée');
  s.addText('Aucune dépendance lourde : PHP, MySQL et trois bibliothèques Composer ciblées.', {
    x: 0.9, y: 1.6, w: 11, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 14, color: C.muted, margin: 0,
  });

  const tech = [
    ['PHP', '8.0+', 'Langage applicatif'],
    ['MySQL / MariaDB', '8.0+ · 10.4+', 'Base relationnelle'],
    ['PDO', 'prepared', 'Accès données, émulation off'],
    ['HTML / CSS / JS', 'vanilla', 'Interface responsive'],
    ['PHPMailer', '7.x', 'Envoi SMTP des codes OTP'],
    ['Dompdf', '3.x', 'Génération des relevés PDF'],
    ['phpdotenv', '5.x', 'Chargement du fichier .env'],
    ['Composer', '2.x', 'Dépendances et autoload'],
  ];
  tech.forEach(([t, v, d], i) => {
    const x = 0.9 + (i % 4) * 2.9575;
    const y = 2.05 + Math.floor(i / 4) * 2.0;
    card(s, x, y, 2.6575, 1.8, { fill: C.mist });
    s.addText(t, {
      x: x + 0.26, y: y + 0.22, w: 2.15, h: 0.36, isTextBox: true,
      fontFace: F.head, fontSize: 16, bold: true, color: C.ink, margin: 0,
    });
    s.addText(v, {
      x: x + 0.26, y: y + 0.6, w: 2.15, h: 0.26, isTextBox: true,
      fontFace: F.body, fontSize: 12, bold: true, color: C.teal, margin: 0,
    });
    s.addText(d, {
      x: x + 0.26, y: y + 0.95, w: 2.15, h: 0.7, isTextBox: true,
      fontFace: F.body, fontSize: 12, color: C.muted, margin: 0, lineSpacingMultiple: 1.15,
    });
  });
  s.addText('Installation : composer install, un schéma SQL unique, un fichier .env à la racine — jamais versionné.', {
    x: 0.9, y: 6.28, w: 11.5, h: 0.4, isTextBox: true,
    fontFace: F.body, fontSize: 14, color: C.muted, margin: 0,
  });
  s.addNotes("Huit briques. Le point notable : pas de framework, donc peu de surface d'attaque et une prise en main immédiate.");
}

// ================================================================ 7. ARCHITECTURE
{
  const s = slide();
  header(s, 'Architecture', 'Trois couches, une seule porte d’entrée');

  const boxes = [
    ['Pages métier', '20+ écrans', ['absences/', 'notes/', 'etudiants/', 'utilisateurs/']],
    ['Noyau partagé', 'helpers', ['auth.php', 'fonctions.php', 'notes_utils.php', 'releve_html.php']],
    ['Données', 'PDO', ['config/connexion.php', 'config.php', 'MySQL 8 — 8 tables']],
  ];
  boxes.forEach(([title, kicker, lines], i) => {
    const x = 0.9 + i * 3.977;
    card(s, x, 1.85, 3.577, 3.1, { fill: C.white, line: C.line, shadow: true });
    s.addText(kicker.toUpperCase(), {
      x: x + 0.3, y: 2.05, w: 2.9, h: 0.26, isTextBox: true,
      fontFace: F.body, fontSize: 11, bold: true, charSpacing: 1.4, color: C.sand, margin: 0,
    });
    s.addText(title, {
      x: x + 0.3, y: 2.4, w: 2.9, h: 0.45, isTextBox: true,
      fontFace: F.head, fontSize: 20, bold: true, color: C.ink, margin: 0,
    });
    lines.forEach((l, j) => {
      s.addText(l, {
        x: x + 0.3, y: 3.05 + j * 0.42, w: 2.9, h: 0.34, isTextBox: true,
        fontFace: F.mono, fontSize: 14, color: C.muted, margin: 0, valign: 'mid',
      });
    });
    if (i < 2) {
      s.addShape(pres.ShapeType.rightArrow, {
        x: x + 3.66, y: 3.28, w: 0.24, h: 0.24, fill: { color: C.teal }, line: noLine(C.teal),
      });
    }
  });

  card(s, 0.9, 5.3, 11.53, 1.25, { fill: C.tealTint });
  s.addText(
    'config.php charge .env via phpdotenv, ouvre la connexion PDO et définit BASE_URL. ' +
    'Toute page protégée passe par includes/auth.php avant d’exécuter la moindre requête.',
    { x: 1.2, y: 5.48, w: 10.9, h: 0.9, isTextBox: true, fontFace: F.body, fontSize: 15, color: C.ink, margin: 0, lineSpacingMultiple: 1.2 }
  );
  s.addNotes("Trois couches : les pages, le noyau de helpers, l'accès données. Une page ne parle jamais directement à MySQL sans passer par le noyau.");
}

// ================================================================ 8. MODÈLE DE DONNÉES
{
  const s = slide();
  header(s, 'Données', 'Huit tables, trois familles');

  const groups = [
    ['Référentiels', '4 tables', ['filieres', 'modules', 'etudiants', 'utilisateurs'], 'DUT/Bachelor, coefficients, CNE, trois rôles'],
    ['Activité pédagogique', '2 tables', ['notes', 'absences'], 'une note par étudiant × module × semestre × session'],
    ['Sécurité & traçabilité', '2 tables', ['password_resets', 'logs_audit'], 'codes OTP, verrouillages, journal des actions'],
  ];
  groups.forEach(([title, count, tables, desc], i) => {
    const x = 0.9 + i * 3.9433;
    card(s, x, 1.8, 3.6433, 2.55, { fill: C.white, line: C.line });
    s.addText(title, {
      x: x + 0.3, y: 1.98, w: 3.05, h: 0.36, isTextBox: true,
      fontFace: F.head, fontSize: 18, bold: true, color: C.ink, margin: 0,
    });
    s.addText(count, {
      x: x + 0.3, y: 2.36, w: 2.0, h: 0.26, isTextBox: true,
      fontFace: F.body, fontSize: 12, bold: true, color: C.teal, margin: 0,
    });
    tables.forEach((t, j) => {
      s.addText(t, {
        x: x + 0.3, y: 2.7 + j * 0.28, w: 3.05, h: 0.26, isTextBox: true,
        fontFace: F.mono, fontSize: 13, color: C.ink, margin: 0, valign: 'mid',
      });
    });
    s.addText(desc, {
      x: x + 0.3, y: 3.72, w: 3.05, h: 0.5, isTextBox: true,
      fontFace: F.body, fontSize: 12, color: C.muted, margin: 0, lineSpacingMultiple: 1.15,
    });
  });

  card(s, 0.9, 4.6, 11.53, 1.9);
  s.addText('Contraintes qui tiennent les calculs', {
    x: 1.2, y: 4.78, w: 8, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 13, bold: true, charSpacing: 1.2, color: C.teal, margin: 0,
  });
  const rules = [
    'CNE et e-mail uniques',
    'CHECK valeur BETWEEN 0 AND 20',
    'Une seule note par étudiant, module, semestre, session',
    'Cascades sur notes et absences',
    'Enseignant supprimé → module conservé (SET NULL)',
    'utf8mb4 / InnoDB partout',
  ];
  rules.forEach((r, i) => {
    const col = i % 2;
    const row = Math.floor(i / 2);
    const x = 1.2 + col * 5.55;
    const y = 5.16 + row * 0.42;
    s.addShape(pres.ShapeType.ellipse, { x, y: y + 0.11, w: 0.1, h: 0.1, fill: { color: C.sand }, line: noLine(C.sand) });
    s.addText(r, {
      x: x + 0.24, y, w: 5.2, h: 0.34, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: C.ink, margin: 0, valign: 'mid',
    });
  });
  s.addNotes("Le schéma tient les règles métier : unicité, bornes 0–20 et cascades cohérentes avec le code.");
}

// ================================================================ 9. CALCUL
{
  const s = slide();
  header(s, 'Règles de gestion', 'Comment une moyenne est calculée');

  card(s, 0.9, 1.8, 11.53, 1.55, { fill: C.dark });
  s.addText('Moyenne = Σ (note retenue × coefficient) ÷ Σ (coefficients)', {
    x: 1.2, y: 1.95, w: 10.9, h: 0.7, isTextBox: true,
    fontFace: F.head, fontSize: 26, bold: true, color: C.white, margin: 0, valign: 'mid',
  });
  s.addText('Note retenue = la meilleure entre session normale et rattrapage  ·  une note à 0 = non évaluée, ignorée', {
    x: 1.2, y: 2.68, w: 10.9, h: 0.35, isTextBox: true,
    fontFace: F.body, fontSize: 14, color: C.onDark, margin: 0,
  });

  s.addText('Décision', {
    x: 0.9, y: 3.62, w: 4, h: 0.28, isTextBox: true,
    fontFace: F.body, fontSize: 12, bold: true, charSpacing: 1.4, color: C.muted, margin: 0,
  });
  const decisions = [
    ['≥ 10', 'Validé', C.tealTint, C.tealDeep],
    ['8 – 10', 'Rattrapage', C.sandTint, '9A6A20'],
    ['< 8', 'Non validé', C.clayTint, C.clay],
  ];
  decisions.forEach(([range, label, fill, color], i) => {
    const x = 0.9 + i * 3.9433;
    card(s, x, 3.92, 3.6433, 1.15, { fill });
    s.addText(range, {
      x: x + 0.3, y: 4.02, w: 1.55, h: 0.5, isTextBox: true,
      fontFace: F.head, fontSize: 24, bold: true, color, margin: 0, valign: 'mid',
    });
    s.addText(label, {
      x: x + 0.3, y: 4.6, w: 3.0, h: 0.32, isTextBox: true,
      fontFace: F.body, fontSize: 14, bold: true, color, margin: 0,
    });
  });

  s.addText('Mentions', {
    x: 0.9, y: 5.28, w: 4, h: 0.28, isTextBox: true,
    fontFace: F.body, fontSize: 12, bold: true, charSpacing: 1.4, color: C.muted, margin: 0,
  });
  const mentions = [['≥ 16', 'Très bien'], ['≥ 14', 'Bien'], ['≥ 12', 'Assez bien'], ['≥ 10', 'Passable']];
  mentions.forEach(([range, label], i) => {
    const x = 0.9 + i * 2.9575;
    card(s, x, 5.58, 2.6575, 0.82, { fill: C.mist });
    s.addText(
      [
        { text: range + '  ', options: { bold: true, fontSize: 17, color: C.teal } },
        { text: label, options: { fontSize: 14, color: C.ink } },
      ],
      { x: x + 0.24, y: 5.58, w: 2.2, h: 0.82, isTextBox: true, fontFace: F.body, margin: 0, valign: 'mid' }
    );
  });
  s.addNotes("Formule pondérée, note retenue, puis barème de décision. Le seuil de rattrapage (8) est isolé dans decision().");
}

// ================================================================ 10. SÉCURITÉ
{
  const s = slide('SOMBRE');
  header(s, 'Sécurité', 'Huit garde-fous, pas un seul', true);

  const items = [
    ['Hachage', 'password_hash() / password_verify() ; aucun mot de passe en clair.'],
    ['Requêtes préparées', 'PDO avec émulation désactivée ; aucune concaténation SQL.'],
    ['CSRF', 'Jeton sur chaque formulaire POST ; suppressions uniquement en POST.'],
    ['Rôles', 'exiger_role() sur chaque page ; un étudiant ne lit que son relevé.'],
    ['Sessions', 'regenerate_id(), cookies HttpOnly + SameSite, version de session.'],
    ['Anti-bruteforce', '3 échecs → 10 min ; OTP : 3 essais, 15 min, usage unique.'],
    ['Audit', 'logs_audit : utilisateur, action, table, IP, horodatage.'],
    ['Configuration', '.env jamais versionné ; APP_DEBUG=0 en production.'],
  ];
  items.forEach(([t, d], i) => {
    const col = i % 2;
    const row = Math.floor(i / 2);
    const x = 0.9 + col * 5.95;
    const y = 1.8 + row * 1.24;
    s.addShape(pres.ShapeType.ellipse, { x, y: y + 0.12, w: 0.18, h: 0.18, fill: { color: C.sand }, line: noLine(C.sand) });
    s.addText(t, {
      x: x + 0.32, y, w: 5.1, h: 0.34, isTextBox: true,
      fontFace: F.body, fontSize: 15, bold: true, color: C.white, margin: 0, valign: 'mid',
    });
    s.addText(d, {
      x: x + 0.32, y: y + 0.36, w: 5.0, h: 0.6, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: C.onDark, margin: 0, lineSpacingMultiple: 1.15,
    });
  });
  s.addNotes("La sécurité est le point fort du projet : huit mécanismes vérifiables, tous côté serveur.");
}

// ================================================================ 11. OTP
{
  const s = slide();
  header(s, 'Mot de passe oublié', 'Un code à six chiffres, en trois étapes');

  const steps = [
    ['01', 'Demande', 'L’utilisateur saisit son e-mail. Un code à 6 chiffres est généré avec random_int().'],
    ['02', 'Vérification', 'Le code est contrôlé : correct, non utilisé, non expiré. Un jeton aléatoire est gardé en session.'],
    ['03', 'Nouveau mot de passe', 'Le mot de passe est haché ; le jeton est détruit et les sessions ouvertes ailleurs sont invalidées.'],
  ];
  s.addShape(pres.ShapeType.line, {
    x: 1.9, y: 2.42, w: 9.5, h: 0, line: { color: C.line, width: 1.5, dashType: 'dash' },
  });
  steps.forEach(([n, t, d], i) => {
    const cx = 2.35 + i * 4.26;
    s.addShape(pres.ShapeType.ellipse, {
      x: cx - 0.34, y: 2.08, w: 0.68, h: 0.68,
      fill: { color: C.white }, line: { color: C.teal, width: 2 },
    });
    s.addText(n, {
      x: cx - 0.34, y: 2.08, w: 0.68, h: 0.68, isTextBox: true,
      fontFace: F.body, fontSize: 14, bold: true, color: C.teal, align: 'center', valign: 'mid', margin: 0,
    });
    s.addText(t, {
      x: cx - 1.5, y: 2.98, w: 3.0, h: 0.4, isTextBox: true, align: 'center',
      fontFace: F.head, fontSize: 19, bold: true, color: C.ink, margin: 0,
    });
    s.addText(d, {
      x: cx - 1.62, y: 3.42, w: 3.24, h: 1.25, isTextBox: true, align: 'center',
      fontFace: F.body, fontSize: 14, color: C.muted, margin: 0, lineSpacingMultiple: 1.2,
    });
  });

  card(s, 0.9, 4.95, 11.53, 1.55, { fill: C.mist });
  s.addText('Garde-fous', {
    x: 1.2, y: 5.12, w: 5, h: 0.28, isTextBox: true,
    fontFace: F.body, fontSize: 12, bold: true, charSpacing: 1.4, color: C.teal, margin: 0,
  });
  const chips = ['1 code actif par e-mail', '3 demandes / e-mail / h', '5 demandes / IP / h', 'Code à usage unique', 'Message identique si inconnu'];
  chips.forEach((c, i) => {
    const x = 1.2 + i * 2.24;
    card(s, x, 5.48, 2.12, 0.78, { fill: C.white, line: C.line });
    s.addText(c, {
      x: x + 0.12, y: 5.48, w: 1.88, h: 0.78, isTextBox: true, align: 'center',
      fontFace: F.body, fontSize: 11.5, color: C.ink, margin: 0, valign: 'mid',
    });
  });
  s.addNotes("Parcours en trois pages : forgot_password, verify_code, reset_password. Le code expire en 15 minutes et ne sert qu'une fois.");
}

// ================================================================ 12. DASHBOARD & RELEVÉ
{
  const s = slide();
  header(s, 'Restitution', 'Tableau de bord et relevés');

  card(s, 0.9, 1.8, 5.6, 3.65, { fill: C.white, line: C.line, shadow: true });
  s.addText('Tableau de bord', {
    x: 1.2, y: 2.0, w: 5.0, h: 0.42, isTextBox: true,
    fontFace: F.head, fontSize: 21, bold: true, color: C.ink, margin: 0,
  });
  s.addText('dashboard.php  ·  dashboard/api.php (JSON)', {
    x: 1.2, y: 2.44, w: 5.0, h: 0.28, isTextBox: true,
    fontFace: F.mono, fontSize: 12, color: C.teal, margin: 0,
  });
  bullets(s, [
    'Effectifs : étudiants, modules, filières, notes',
    'Moyennes par filière et par module',
    'Taux de réussite et répartition des décisions',
    'Classement des étudiants par filière',
    'API JSON pour le rafraîchissement dynamique',
  ], 1.2, 2.88, 5.0, { h: 2.5 });

  card(s, 6.83, 1.8, 5.6, 3.65, { fill: C.white, line: C.line, shadow: true });
  s.addText('Relevé de notes', {
    x: 7.13, y: 2.0, w: 5.0, h: 0.42, isTextBox: true,
    fontFace: F.head, fontSize: 21, bold: true, color: C.ink, margin: 0,
  });
  s.addText('releve.php  ·  écran, CSV, PDF', {
    x: 7.13, y: 2.44, w: 5.0, h: 0.28, isTextBox: true,
    fontFace: F.mono, fontSize: 12, color: C.teal, margin: 0,
  });
  bullets(s, [
    'Semestres DUT S1–S4 et Bachelor S5–S6',
    'Note retenue, moyenne, mention, rang, décision',
    'Mentions aux seuils 10 / 12 / 14 / 16',
    'Impression, export CSV et PDF via Dompdf',
    'Un étudiant ne voit que son propre relevé',
  ], 7.13, 2.88, 5.0, { h: 2.5 });

  card(s, 0.9, 5.7, 11.53, 1.0, { fill: C.tealTint });
  s.addText(
    'Les indicateurs sont calculés côté serveur par calculer_releve(), la même fonction qui alimente le relevé individuel.',
    { x: 1.2, y: 5.7, w: 10.9, h: 1.0, isTextBox: true, fontFace: F.body, fontSize: 15, color: C.ink, margin: 0, valign: 'mid' }
  );
  s.addNotes("Deux écrans de restitution : les indicateurs agrégés pour l'admin et l'enseignant, le relevé individuel pour l'étudiant.");
}

// ================================================================ 13. REVUE DE CODE
{
  const s = slide();
  header(s, 'Qualité', 'La revue de code en quatre domaines');

  const head = {
    fill: { color: C.dark }, color: C.white, bold: true,
    fontFace: F.body, fontSize: 13, valign: 'middle',
  };
  const cell = (fill, color = C.ink, bold = false, align = 'left', font = F.body) => ({
    fill: { color: fill }, color, bold, align, fontFace: font, fontSize: 13, valign: 'middle',
  });
  const rows = [
    [
      { text: 'Domaine', options: head },
      { text: 'Fichiers', options: { ...head, align: 'center' } },
      { text: 'Lignes', options: { ...head, align: 'center' } },
      { text: 'Complexité', options: head },
    ],
  ];
  const data = [
    ['Noyau & authentification', '17', '~1 570', 'Élevée — sécurité'],
    ['Référentiels', '13', '~640', 'Moyenne'],
    ['Notes & absences', '10', '~720', 'Élevée — calculs, CSV'],
    ['Tableau de bord & front-end', '6', '~2 260', 'Élevée — volume'],
  ];
  data.forEach((r, i) => {
    const fill = i % 2 === 0 ? C.white : C.mist;
    rows.push([
      { text: r[0], options: cell(fill, C.ink, true) },
      { text: r[1], options: cell(fill, C.muted, false, 'center') },
      { text: r[2], options: cell(fill, C.muted, false, 'center') },
      { text: r[3], options: cell(fill, C.muted) },
    ]);
  });
  rows.push([
    { text: 'Total', options: cell(C.tealTint, C.tealDeep, true) },
    { text: '44', options: cell(C.tealTint, C.tealDeep, true, 'center') },
    { text: '5 183', options: cell(C.tealTint, C.tealDeep, true, 'center') },
    { text: 'hors vendor/', options: cell(C.tealTint, C.tealDeep) },
  ]);

  s.addTable(rows, {
    x: 0.9, y: 1.8, w: 11.53,
    colW: [4.3, 1.7, 1.9, 3.63],
    rowH: 0.44,
    border: { type: 'solid', pt: 1, color: C.line },
    autoPage: false,
  });

  card(s, 0.9, 4.85, 11.53, 1.7, { fill: C.mist });
  s.addText('Méthode et livrable', {
    x: 1.2, y: 5.02, w: 8, h: 0.3, isTextBox: true,
    fontFace: F.body, fontSize: 13, bold: true, charSpacing: 1.2, color: C.teal, margin: 0,
  });
  s.addText(
    'Découpage par domaine fonctionnel, fichiers partagés confiés à un propriétaire désigné, ordre de revue 1 → 2 → (3 et 4 en parallèle). ' +
    'Chaque relecteur rend un rapport classé CRITIQUE / MAJEUR / MINEUR / COSMÉTIQUE, avec fichier, ligne et correction proposée.',
    { x: 1.2, y: 5.36, w: 10.9, h: 1.05, isTextBox: true, fontFace: F.body, fontSize: 14, color: C.ink, margin: 0, lineSpacingMultiple: 1.25 }
  );
  s.addNotes("La revue couvre 44 fichiers. Le noyau et l'authentification sont relus en premier car tout le reste en dépend.");
}

// ================================================================ 14. CLÔTURE
{
  const s = slide('SOMBRE');
  s.addImage({ path: 'assets/img/logo-est.png', x: 0.9, y: 0.55, w: 0.68, h: 0.68 });
  s.addText('PROCHAINES ÉTAPES', {
    x: 0.9, y: 1.62, w: 8, h: 0.28, isTextBox: true,
    fontFace: F.body, fontSize: 11, bold: true, charSpacing: 2.2, color: C.sand, margin: 0,
  });
  s.addText('Ce qu’il reste à faire', {
    x: 0.9, y: 1.95, w: 10, h: 0.75, isTextBox: true,
    fontFace: F.head, fontSize: 34, bold: true, color: C.white, margin: 0, valign: 'mid',
  });

  const next = [
    ['Durcir la production', 'Supprimer test_mail.php, activer HTTPS, APP_DEBUG=0, SPF et DKIM.'],
    ['Optimiser les agrégations', 'Remplacer les requêtes N+1 du tableau de bord par des jointures.'],
    ['Automatiser les tests', 'Couvrir les 16 cas de recette : notes, cascades, accès, OTP.'],
    ['Compléter le suivi', 'Exploiter le journal d’audit et planifier le nettoyage des OTP.'],
  ];
  next.forEach(([t, d], i) => {
    const x = 0.9 + (i % 2) * 5.95;
    const y = 3.0 + Math.floor(i / 2) * 1.45;
    badge(s, x, y + 0.02, '0' + (i + 1), 0.4, C.teal);
    s.addText(t, {
      x: x + 0.6, y, w: 4.9, h: 0.34, isTextBox: true,
      fontFace: F.body, fontSize: 15, bold: true, color: C.white, margin: 0, valign: 'mid',
    });
    s.addText(d, {
      x: x + 0.6, y: y + 0.38, w: 4.9, h: 0.55, isTextBox: true,
      fontFace: F.body, fontSize: 14, color: C.onDark, margin: 0, lineSpacingMultiple: 1.15,
    });
  });

  s.addShape(pres.ShapeType.line, { x: 0.9, y: 6.1, w: 5.2, h: 0, line: { color: '2C5A6B', width: 1 } });
  s.addText('De la fiche étudiant au relevé PDF, un seul outil — et un socle déjà solide.', {
    x: 0.9, y: 6.25, w: 11.5, h: 0.4, isTextBox: true,
    fontFace: F.head, fontSize: 17, italic: true, color: C.sand, margin: 0,
  });
  s.addNotes("Quatre chantiers avant la mise en ligne, et une conclusion : la logique métier et la sécurité sont en place.");
}

const out = path.join(__dirname, '..', 'Presentation_Gestion_Notes_EST_Dakhla.pptx');
pres.writeFile({ fileName: out }).then(() => console.log('Écrit :', out));

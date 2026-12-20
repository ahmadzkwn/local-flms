// Builds FYP1_Methodology_3.4-3.6.docx from the diagrams and screenshots in this folder.
// Run from this folder: node build_docx.cjs
const fs = require('fs');
const path = require('path');
const {
  Document, Packer, Paragraph, TextRun, ImageRun, Table, TableRow, TableCell, WidthType, ShadingType,
  AlignmentType, HeadingLevel, BorderStyle, LevelFormat, PageOrientation, Footer, PageNumber, PageBreak,
  VerticalAlign,
} = require('docx');

const FONT = 'Times New Roman';
const TEXT_W_DXA = 9026;            // A4 portrait text width (2.54 cm side margins)
const TEXT_W_PX = 601;              // same width in 96-dpi pixels
const OUT = 'FYP1_Methodology_3.4-3.6.docx';

// ------------------------------------------------------------------ image size readers
function imgSize(file) {
  const b = fs.readFileSync(file);
  if (b[0] === 0x89) return { w: b.readUInt32BE(16), h: b.readUInt32BE(20), type: 'png', data: b };
  let i = 2;
  while (i < b.length) {
    const marker = b[i + 1];
    const len = b.readUInt16BE(i + 2);
    if (marker >= 0xc0 && marker <= 0xc3) return { h: b.readUInt16BE(i + 5), w: b.readUInt16BE(i + 7), type: 'jpg', data: b };
    i += 2 + len;
  }
  throw new Error('unknown image ' + file);
}

// ------------------------------------------------------------------ text helpers
function runs(text, base = {}) {
  // **bold** and *italic* inline markup
  return text.split(/(\*\*[^*]+\*\*|\*[^*]+\*)/).filter(Boolean).map((t) => {
    if (t.startsWith('**')) return new TextRun({ text: t.slice(2, -2), bold: true, ...base });
    if (t.startsWith('*')) return new TextRun({ text: t.slice(1, -1), italics: true, ...base });
    return new TextRun({ text: t, ...base });
  });
}
const P = (text, opts = {}) => new Paragraph({
  children: runs(text), alignment: AlignmentType.JUSTIFIED, spacing: { line: 360, after: 120 }, ...opts,
});
const H1 = (text) => new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun(text)] });
const H2 = (text) => new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun(text)] });
const H3 = (text) => new Paragraph({ heading: HeadingLevel.HEADING_3, children: [new TextRun(text)] });
const LEAD = (text) => new Paragraph({
  children: [new TextRun({ text, bold: true })], spacing: { before: 160, after: 80, line: 360 }, keepNext: true,
});
const bullets = (items) => items.map((t) => new Paragraph({
  children: runs(t), numbering: { reference: 'bullets', level: 0 }, alignment: AlignmentType.JUSTIFIED,
  spacing: { line: 360, after: 60 },
}));

let figNo = 0;
let tabNo = 0;
const figures = [];
const tables = [];

function fig(file, caption, { maxW = TEXT_W_PX, maxH = 560 } = {}) {
  const s = imgSize(file);
  let w = maxW;
  let h = (s.h / s.w) * w;
  if (h > maxH) { h = maxH; w = (s.w / s.h) * h; }
  figNo += 1;
  const label = `Figure 3.${figNo}`;
  figures.push(`${label}: ${caption}`);
  return [
    new Paragraph({
      alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 120, after: 60 },
      children: [new ImageRun({ type: s.type, data: s.data, transformation: { width: Math.round(w), height: Math.round(h) },
        altText: { title: label, description: caption, name: path.basename(file) } })],
    }),
    new Paragraph({
      style: 'Caption', alignment: AlignmentType.CENTER, spacing: { after: 240 },
      children: [new TextRun({ text: `${label}: `, bold: true }), new TextRun(caption)],
    }),
  ];
}

const border = { style: BorderStyle.SINGLE, size: 4, color: '808080' };
const borders = { top: border, bottom: border, left: border, right: border };

function cell(text, width, opts = {}) {
  return new TableCell(cellOpts(text, width, opts.shade, opts.header, opts.keep));
}
function cellOpts(text, width, shade, header = false, keep = false) {
  return ({
    borders, width: { size: width, type: WidthType.DXA }, verticalAlign: VerticalAlign.TOP,
    shading: header || shade ? { fill: header ? 'D9E5D0' : shade, type: ShadingType.CLEAR, color: 'auto' } : undefined,
    margins: { top: 50, bottom: 50, left: 90, right: 90 },
    children: String(text).split('\n').map((line) => new Paragraph({
      style: 'TableText', keepNext: keep, children: runs(line, header ? { bold: true } : {}),
    })),
  });
}

function table(caption, headers, rows, widths) {
  tabNo += 1;
  const label = `Table 3.${tabNo}`;
  tables.push(`${label}: ${caption}`);
  const total = widths.reduce((a, b) => a + b, 0);
  const keep = rows.length <= 16; // short tables stay on one page
  return [
    new Paragraph({
      style: 'Caption', alignment: AlignmentType.CENTER, keepNext: true, spacing: { before: 200, after: 80 },
      children: [new TextRun({ text: `${label}: `, bold: true }), new TextRun(caption)],
    }),
    new Table({
      width: { size: total, type: WidthType.DXA }, columnWidths: widths,
      rows: [
        new TableRow({ tableHeader: true, cantSplit: true, children: headers.map((h, i) => cell(h, widths[i], { header: true, keep })) }),
        ...rows.map((r, k) => new TableRow({ cantSplit: true, children: r.length === 1
          ? [new TableCell({ ...cellOpts(r[0], total, 'EEF3EA', false, keep), columnSpan: widths.length })]
          : r.map((c, i) => cell(c, widths[i], { keep: keep && k < rows.length - 1 })) })),
      ],
    }),
    new Paragraph({ spacing: { after: 120 }, children: [] }),
  ];
}

const DD_W = [2050, 2050, 2000, 2926];
const DD_H = ['Column', 'Data type', 'Key / constraint', 'Description'];
const dd = (name, caption, rows) => table(caption, DD_H, rows, DD_W);

const D = 'diagrams/png/';
const S = (process.env.SHOTS || 'screenshots') + '/'; // SHOTS = folder of downscaled copies, to keep the .docx small

// ==================================================================== content
const body = [];
const push = (...xs) => xs.forEach((x) => (Array.isArray(x) ? body.push(...x) : body.push(x)));

push(H1('CHAPTER THREE'), H1('METHODOLOGY (System Development)'));
push(P('*Draft of Sections 3.4 to 3.6. Figure and table numbers start at 3.1 and should be renumbered if figures or tables are added to Sections 3.1 to 3.3.*', { alignment: AlignmentType.CENTER }));

// ------------------------------------------------------------------ 3.4
push(H2('3.4 Logical Design'));
push(P('This section presents the logical design of XI, which was prepared before implementation and refined during the FYP1 sprints. The design is documented with four kinds of diagram: a system architecture diagram, a use case diagram, activity diagrams for the five main multi-actor workflows, and data flow diagrams at the context level and Level 1. The use case and activity diagrams follow UML 2.5 notation, while the data flow diagrams follow the Gane and Sarson notation.'));

push(H3('3.4.1 System Architecture'));
push(P('XI is a web application built on the Laravel 12 framework (PHP 8.3). It follows a three-tier architecture, and its application tier is organised according to the Model-View-Controller (MVC) pattern, as shown in Figure 3.1.'));
push(fig(D + 'architecture.png', 'Three-tier system architecture of XI', { maxH: 470 }));
push(...bullets([
  '**Client tier.** Users access XI through a web browser on a desktop computer or a mobile phone. Pages are rendered on the server and use a small amount of JavaScript for modals, tabs and filters. A mobile application is planned for FYP2; it will use a JSON REST API exposed by the same application tier, so the business rules are written only once.',
  '**Application tier.** Every request passes through the routes and then through middleware that checks authentication, restricts administrator pages, rate-limits invite-code and player-link-code submissions, verifies the CSRF token, and stops the browser from caching logged-in pages. Controllers handle the request and delegate the business rules to service classes. For example, RoundRobinScheduler and KnockoutBracket generate fixtures, LeagueMembership manages registrations and the waitlist, ResultRecorder and StandingsService apply verified results, and RefereeBooking prevents referee double-booking. Eloquent models map each table to a PHP class, and Blade views produce the HTML response.',
  '**Data tier.** All data is stored in a relational database. The schema is defined with Laravel migrations, so the same design runs on MySQL in deployment and on SQLite during development. Uploaded images (avatars, team crests, cover photos and league logos) are kept on the public disk. Referee certificates are kept on a private disk and can only be opened by the referee who uploaded them and by administrators.',
  '**External services.** XI does not call any messaging API. It generates WhatsApp (wa.me) and Telegram (t.me) links, so that managers, organisers and referees can contact each other directly at no cost to the project.',
]));

push(H3('3.4.2 Use Case Diagram'));
push(P('Figure 3.2 shows the overall use case diagram of XI, and Table 3.1 describes its seven actors. Registered User is the base actor. Player, Team Manager, League Organiser, Referee and System Administrator are specialisations of Registered User, because one account can hold several roles at the same time; for example, a team manager can also have a player card and register as a referee. The use cases are grouped into seven functional packages. Two «include» relationships show behaviour that always takes place as part of another use case: creating a team always includes providing a WhatsApp or Telegram contact link, and approving a score report always includes updating the standings.'));
push(fig(D + 'usecase.png', 'Use case diagram of XI', { maxH: 760 }));
push(table('Actors of XI', ['Actor', 'Description'], [
  ['Guest', 'A visitor without an account, who can register a new account or log in.'],
  ['Registered User', 'Any logged-in user. Manages their own profile and privacy settings, searches teams, players, leagues and referees, and views fixtures, standings and knockout brackets.'],
  ['Player', 'A user with a player card. Creates or links a player card using an 8-character link code and requests to join teams.'],
  ['Team Manager', 'The manager of one team. Manages the team profile and squad roster, approves join requests, proposes and answers friendly matches, logs and confirms scores, registers the team in leagues and hires referees.'],
  ['League Organiser', 'The administrator of a league. Creates round-robin or knockout leagues, reviews registrations and the waitlist, generates fixtures, approves or rejects score reports and hires referees for league fixtures.'],
  ['Referee', 'A match official listed in the referee directory. Registers a referee profile with a FAM class and certificate, sets availability and accepts, declines or withdraws from officiating requests.'],
  ['System Administrator', 'A staff user who verifies, rejects or revokes referee certificates.'],
], [2300, 6726]));

push(H3('3.4.3 Activity Diagrams'));
push(P('Activity diagrams with swimlanes were drawn for the five workflows in which several actors must cooperate and the system enforces state rules. Each swimlane shows who performs an action, and the System lane shows validations and status changes. The status values in the diagrams correspond to the status columns described in Section 3.5.2.'));

push(LEAD('a) Friendly match arrangement and score verification'));
push(P('A team manager proposes a friendly to another team, choosing a future date, time and venue (Figure 3.3). The system rejects the proposal if the date has passed or a proposal between the two teams is already waiting; otherwise the fixture is saved as *requested*. The opponent accepts it (*scheduled*) or declines it (*declined*), and the proposer may cancel it while it is still waiting. After kick-off, either manager logs the score and the goalscorers, which are checked against both approved squads, and the fixture becomes *pending_confirmation*. The other manager then confirms the score, which completes the fixture and updates both teams\' win-draw-loss records and the players\' goal tallies, or disputes it, which clears the score so that it can be entered again. A verified result can later be corrected only if both managers agree.'));
push(fig(D + 'act_friendly.png', 'Activity diagram: arranging a friendly match and verifying its score', { maxH: 700 }));

push(LEAD('b) League registration and fixture generation'));
push(P('A team can join a league in two ways (Figure 3.4). With the 10-character invite code shared by the organiser, the team is approved at once if a slot is free, or placed on a waitlist with a queue position if the league is full. Without a code, a manager can send a join request to a public league, and the organiser approves it, if a slot is available, or rejects it. When an approved team withdraws or is removed, the first team on the waitlist is promoted automatically. When the organiser generates the fixtures, the system locks the team list, changes the league status to *ongoing* and creates either a round-robin schedule (one or two legs, at a fixed interval) or a knockout bracket, in which byes are added when the number of teams is not a power of two.'));
push(fig(D + 'act_league_join.png', 'Activity diagram: league registration and fixture generation', { maxH: 700 }));

push(LEAD('c) Three-way verification of league scores'));
push(P('League results are checked by three parties, so that no team can record a result on its own (Figure 3.5). After the match, one team logs the score and goalscorers (*pending_confirmation*). The opposing team confirms it (*pending_approval*) or disputes it with a reason (*disputed*). The league organiser then approves the result, if necessary after editing it, or rejects it, which clears the score and returns the fixture to *scheduled*. On approval, the system updates the standings using the league\'s points system, advances the winner in a knockout bracket, and updates team records and goal tallies. When a knockout match ends level, the reporting team must also choose the winner, for example after a penalty shoot-out.'));
push(fig(D + 'act_league_score.png', 'Activity diagram: three-way verification of a league score', { maxH: 700 }));

push(LEAD('d) Hiring a referee'));
push(P('A team manager (for a friendly) or a league organiser (for a league fixture) searches the referee directory by state, district and minimum FAM class, chooses a scheduled fixture and sends an officiating request with a message and a WhatsApp number (Figure 3.6). The system accepts the request only if the referee is available, is not linked to either team and is not already booked within two hours of the kick-off. If the referee accepts, the system checks again for clashes and assigns the referee to the fixture, after which both parties arrange the details through WhatsApp. If the referee can no longer attend, they withdraw before kick-off, and the fixture becomes free for another booking.'));
push(fig(D + 'act_referee.png', 'Activity diagram: sending and answering an officiating request', { maxH: 700 }));

push(LEAD('e) Referee certificate verification'));
push(P('A referee registers a profile with their FAM class, coverage area, match fee and contact details, and may upload a certificate as a JPG, PNG or PDF file of up to 2 MB (Figure 3.7). If a certificate is uploaded, the verification status becomes *pending* and the profile enters the administrator\'s review queue. Without a certificate, the profile is listed but not marked as verified. The administrator approves the certificate, which gives the profile a "Verified Official" badge, or rejects it with a reason that is shown to the referee. A verified status can be revoked later, and administrators cannot review their own certificates.'));
push(fig(D + 'act_cert.png', 'Activity diagram: verifying a referee certificate', { maxH: 560 }));

push(H3('3.4.4 Data Flow Diagrams'));
push(P('The context diagram in Figure 3.8 treats XI as a single process that exchanges data with five external entities: Player, Team Manager, League Organiser, Referee and System Administrator. WhatsApp and Telegram are not modelled as external entities, because XI only generates links to them and does not exchange data with them.'));
push(fig(D + 'dfd_context.png', 'Context diagram (Level 0 DFD) of XI', { maxH: 420 }));
push(P('Figure 3.9 breaks the system into six processes and seven data stores, which are described in Table 3.2 and Table 3.3. The flows between the external entities and the processes are the same as those in the context diagram, so the two levels are balanced. Team Manager is drawn twice (marked with an asterisk) to avoid crossing lines, and the double-headed arrows to a data store show that a process both reads and writes it. The diagram is shown on a landscape page so that its labels remain readable.'));

const portrait = [...body];
body.length = 0;

// landscape page for the Level 1 DFD
const landscape = fig(D + 'dfd_level1.png', 'Level 1 DFD of XI', { maxW: 930, maxH: 540 });

push(table('Processes of the Level 1 DFD', ['Process', 'Description', 'Data stores'], [
  ['1.0 Manage Accounts & Profiles', 'Registration, login, profile and privacy settings, player cards and search.', 'D1, D2'],
  ['2.0 Manage Teams & Squads', 'Team creation, squad roster, join requests and their decisions.', 'D2, D3'],
  ['3.0 Arrange Friendly Matches', 'Friendly proposals, replies and scheduling.', 'D3, D4'],
  ['4.0 Administer Leagues', 'League set-up, registrations, waitlist, invite code and fixture generation.', 'D4, D5'],
  ['5.0 Verify Results & Update Standings', 'Score logging, confirmation or dispute, organiser approval, standings, team records and goal tallies.', 'D2, D3, D4, D5'],
  ['6.0 Manage Referees & Officiating', 'Referee profiles, certificate verification, officiating requests and bookings.', 'D4, D6, D7'],
], [2900, 4626, 1500]));
push(table('Data stores of the Level 1 DFD and their database tables', ['Data store', 'Contents', 'Tables (Section 3.5)'], [
  ['D1 Users', 'User accounts, profiles and privacy settings', 'users'],
  ['D2 Players & Squads', 'Player cards and squad memberships with per-team statistics', 'players, player_team'],
  ['D3 Teams', 'Team profiles, contact links and win-draw-loss records', 'teams'],
  ['D4 Fixtures & Goals', 'Friendly and league fixtures, scores, statuses and goalscorers', 'fixtures, fixture_goals'],
  ['D5 Leagues & Registrations', 'League settings, registrations, waitlist and standings', 'leagues, league_team'],
  ['D6 Referee Profiles', 'Referee details, FAM class, certificates and verification status', 'referee_profiles'],
  ['D7 Officiating Requests', 'Requests sent to referees and their outcomes', 'officiating_requests'],
], [2600, 4126, 2300]));

// ------------------------------------------------------------------ 3.5
push(H2('3.5 Database Design'));
push(P('XI uses a relational database, which suits the strongly connected data of football competitions (users, teams, squads, leagues, fixtures and officials). The schema is created with Laravel migrations, so the same design runs on MySQL in deployment and SQLite during development. It contains ten domain tables, shown in the entity-relationship diagram (ERD) in Figure 3.10. Laravel\'s framework tables (sessions, cache, cache_locks, jobs, job_batches, failed_jobs and password_reset_tokens) are not shown. Every table has an auto-increment *id* primary key and *created_at* and *updated_at* timestamps, table names are plural in snake_case, and foreign keys are enforced by the database with cascade or set-null rules.'));

push(H3('3.5.1 Entity-Relationship Diagram'));
push(P('The ERD in Figure 3.10 uses crow\'s foot notation. Its main design decisions are as follows:'));
push(...bullets([
  'A user can own at most one player card (*players.user_id* is unique). The link is optional, so a manager can add a squad member who has no account yet; that person later claims the card with its 8-character link code.',
  'The many-to-many relationship between players and teams is resolved by *player_team*, which also stores the squad role, jersey number, position, join status and per-team statistics.',
  'The many-to-many relationship between leagues and teams is resolved by *league_team*, which also stores the registration status, the waitlist position, how the team joined, its knockout draw slot and its row in the standings table.',
  'One *fixtures* table stores both friendly and league matches; *league_id* is empty for a friendly. Besides the home and away teams, a fixture refers to the team that submitted the score, the knockout winner and the team that proposed a correction. These three references to *teams* are listed as attributes rather than drawn as lines, to keep the diagram readable.',
  'The rule of one team per manager is enforced by the application, so the ERD shows it as a one-to-zero-or-one relationship.',
  'For speed, the standings in *league_team*, the win-draw-loss counts in *teams* and the goal counts in *player_team* are stored values. They are recalculated by the StandingsService, TeamRecordService and GoalSheet services whenever a verified result is recorded or corrected, so they always match the fixtures.',
]));
push(fig(D + 'erd.png', 'Entity-relationship diagram of the XI database', { maxH: 780 }));

push(H3('3.5.2 Data Dictionary'));
push(P('Tables 3.4 to 3.13 describe every column of the ten domain tables, except the *created_at* and *updated_at* timestamps and the framework columns of *users* (*email_verified_at* and *remember_token*). Data types are given as MySQL types; PK means primary key, FK means foreign key, UQ means unique and NN means not null.'));
const PK = ['id', 'BIGINT UNSIGNED', 'PK, auto-increment'];
push(dd('users', 'users table', [
  [...PK, 'Unique user identifier'],
  ['name', 'VARCHAR(255)', 'NN', 'Display name'],
  ['username', 'VARCHAR(255)', 'UQ, NN', 'Public handle used in the profile URL'],
  ['email', 'VARCHAR(255)', 'UQ, NN', 'Login e-mail address'],
  ['password', 'VARCHAR(255)', 'NN', 'Hashed password (bcrypt)'],
  ['avatar', 'VARCHAR(255)', 'Nullable', 'Path of the profile photo'],
  ['cover_photo', 'VARCHAR(255)', 'Nullable', 'Path of the profile cover image'],
  ['bio', 'TEXT', 'Nullable', 'Short biography'],
  ['district, state', 'VARCHAR(255)', 'Nullable', 'Home location used for discovery'],
  ['whatsapp_number', 'VARCHAR(255)', 'Nullable', 'Contact number for the WhatsApp link'],
  ['whatsapp_visible', 'BOOLEAN', 'NN, default false', 'Show the WhatsApp button to other members'],
  ['show_location', 'BOOLEAN', 'NN, default true', 'Show district and state on the profile'],
  ['discoverable', 'BOOLEAN', 'NN, default true', 'Appear in "Players near you" suggestions'],
  ['instagram_handle', 'VARCHAR(255)', 'Nullable', 'Instagram username'],
  ['is_admin', 'BOOLEAN', 'NN, default false', 'Marks a System Administrator'],
]));
push(dd('players', 'players table', [
  [...PK, 'Unique player card identifier'],
  ['user_id', 'BIGINT UNSIGNED', 'FK → users.id, UQ, nullable, set null on delete', 'Account linked to the card; empty until the card is claimed'],
  ['full_name', 'VARCHAR(255)', 'NN', 'Player\'s full name'],
  ['photo', 'VARCHAR(255)', 'Nullable', 'Path of the player photo'],
  ['preferred_position', 'VARCHAR(255)', 'Nullable', 'GK, DEF, MID or FWD'],
  ['dominant_foot', "ENUM('Right', 'Left', 'Both')", 'Nullable', 'Stronger foot'],
  ['age', 'TINYINT UNSIGNED', 'Nullable', 'Age in years'],
  ['link_code', 'VARCHAR(8)', 'UQ, NN', 'Code used to claim the card'],
]));
push(dd('teams', 'teams table', [
  [...PK, 'Unique team identifier'],
  ['manager_id', 'BIGINT UNSIGNED', 'FK → users.id, NN, cascade', 'Managing user (one team per manager)'],
  ['name', 'VARCHAR(255)', 'UQ, NN', 'Team name'],
  ['crest, cover_photo', 'VARCHAR(255)', 'Nullable', 'Paths of the crest and cover images'],
  ['about', 'TEXT', 'Nullable', 'Team description'],
  ['home_venue', 'VARCHAR(255)', 'Nullable', 'Usual pitch or futsal court'],
  ['district, state', 'VARCHAR(255)', 'NN', 'Team location used for discovery'],
  ['kit_colors', 'VARCHAR(255)', 'Nullable', 'Home kit colours'],
  ['whatsapp_number', 'VARCHAR(255)', 'Nullable (see note)', 'Team contact number'],
  ['whatsapp_visible', 'BOOLEAN', 'NN, default true', 'Show the WhatsApp button on the team page'],
  ['telegram_handle', 'VARCHAR(255)', 'Nullable (see note)', 'Team Telegram username'],
  ['instagram_handle', 'VARCHAR(255)', 'Nullable', 'Team Instagram username'],
  ['open_for_friendlies', 'BOOLEAN', 'NN, default true', 'Listed for friendly challenges'],
  ['preferred_days', 'VARCHAR(255)', 'Nullable', 'Usual playing days and times'],
  ['wins, draws, losses', 'INT UNSIGNED', 'NN, default 0', 'Record from verified matches'],
]));
push(P('Note: at least one of *whatsapp_number* and *telegram_handle* is required when a team is created; this rule is checked by the application.', { spacing: { line: 276, after: 160 } }));
push(dd('player_team', 'player_team table (squad membership)', [
  [...PK, 'Unique membership identifier'],
  ['team_id', 'BIGINT UNSIGNED', 'FK → teams.id, NN, cascade', 'Team'],
  ['player_id', 'BIGINT UNSIGNED', 'FK → players.id, NN, cascade', 'Player; UQ together with team_id'],
  ['role', "ENUM('player', 'captain')", 'NN, default player', 'Role in the squad'],
  ['jersey_number', 'TINYINT UNSIGNED', 'Nullable', 'Shirt number'],
  ['position', 'VARCHAR(255)', 'Nullable', 'Position in this squad (GK, DEF, MID, FWD)'],
  ['status', "ENUM('pending', 'approved', 'rejected')", 'NN, default pending', 'State of the join request'],
  ['appearances, goals, assists', 'INT UNSIGNED', 'NN, default 0', 'Per-team statistics'],
  ['yellow_cards, red_cards', 'INT UNSIGNED', 'NN, default 0', 'Disciplinary record'],
]));
push(dd('leagues', 'leagues table', [
  [...PK, 'Unique league identifier'],
  ['admin_id', 'BIGINT UNSIGNED', 'FK → users.id, NN, cascade', 'League organiser'],
  ['name', 'VARCHAR(255)', 'NN', 'League name'],
  ['logo', 'VARCHAR(255)', 'Nullable', 'Path of the league logo'],
  ['format', "ENUM('round_robin', 'knockout')", 'NN, default round_robin', 'Competition format'],
  ['max_teams', 'SMALLINT UNSIGNED', 'NN, default 16', 'Number of team slots'],
  ['venue, district, state', 'VARCHAR(255)', 'NN', 'Main venue and location'],
  ['registration_fee', 'DECIMAL(8,2)', 'NN, default 0.00', 'Fee per team in RM'],
  ['registration_rules', 'TEXT', 'Nullable', 'Rules shown to teams before joining'],
  ['points_win, points_draw, points_loss', 'TINYINT UNSIGNED', 'NN, default 3 / 1 / 0', 'Points system used for standings'],
  ['legs', 'TINYINT UNSIGNED', 'NN, default 1', 'Round-robin legs (1 or 2)'],
  ['join_code', 'VARCHAR(10)', 'UQ, NN', 'Invite code for private registration'],
  ['is_public', 'BOOLEAN', 'NN, default true', 'Listed in Browse Leagues'],
  ['status', "ENUM('open', 'ongoing', 'completed')", 'NN, default open', 'League stage'],
  ['start_date', 'DATE', 'Nullable', 'Planned start date'],
  ['fixtures_generated_at', 'TIMESTAMP', 'Nullable', 'When fixtures were generated (team list locked)'],
]));
push(dd('league_team', 'league_team table (registration and standings)', [
  [...PK, 'Unique registration identifier'],
  ['league_id', 'BIGINT UNSIGNED', 'FK → leagues.id, NN, cascade', 'League'],
  ['team_id', 'BIGINT UNSIGNED', 'FK → teams.id, NN, cascade', 'Team; UQ together with league_id'],
  ['status', 'VARCHAR(20)', 'NN, default pending', 'pending, waitlisted, approved or rejected'],
  ['queue_position', 'INT UNSIGNED', 'Nullable', 'Order on the waitlist'],
  ['source', 'VARCHAR(10)', 'Nullable', 'How the team joined: code or request'],
  ['draw_slot', 'SMALLINT UNSIGNED', 'Nullable', 'First-round slot in a knockout bracket'],
  ['played, won, drawn, lost', 'SMALLINT UNSIGNED', 'NN, default 0', 'Standings: matches'],
  ['goals_for, goals_against', 'SMALLINT UNSIGNED', 'NN, default 0', 'Standings: goals'],
  ['points', 'INT', 'NN, default 0', 'Standings: points'],
]));
push(dd('fixtures', 'fixtures table', [
  [...PK, 'Unique fixture identifier'],
  ['league_id', 'BIGINT UNSIGNED', 'FK → leagues.id, nullable, set null', 'League of the fixture; empty for a friendly'],
  ['round, round_label', 'SMALLINT UNSIGNED, VARCHAR(50)', 'Nullable', 'Round number and name (e.g. Matchday 3, Semi-final)'],
  ['bracket_slot', 'SMALLINT UNSIGNED', 'Nullable', 'Position in the knockout bracket'],
  ['home_team_id, away_team_id', 'BIGINT UNSIGNED', 'FK → teams.id, NN, cascade', 'The two teams'],
  ['referee_id', 'BIGINT UNSIGNED', 'FK → users.id, nullable, set null', 'Assigned referee'],
  ['match_date', 'DATETIME', 'NN', 'Kick-off date and time'],
  ['venue', 'VARCHAR(255)', 'NN', 'Match venue'],
  ['home_score, away_score', 'TINYINT UNSIGNED', 'Nullable', 'Reported score'],
  ['winner_team_id', 'BIGINT UNSIGNED', 'FK → teams.id, nullable, set null', 'Winner of a knockout match (also after penalties)'],
  ['status', 'VARCHAR(30)', 'NN, default requested', 'requested, scheduled, pending_confirmation, pending_approval, disputed, completed or declined'],
  ['submitted_by_team_id', 'BIGINT UNSIGNED', 'FK → teams.id, nullable, set null', 'Team that logged the score'],
  ['dispute_reason', 'VARCHAR(255)', 'Nullable', 'Reason given when a league score is disputed'],
  ['correction', 'JSON', 'Nullable', 'Proposed correction to a verified friendly result'],
  ['correction_by_team_id', 'BIGINT UNSIGNED', 'FK → teams.id, nullable, set null', 'Team that proposed the correction'],
]));
push(dd('fixture_goals', 'fixture_goals table', [
  [...PK, 'Unique goal record identifier'],
  ['fixture_id', 'BIGINT UNSIGNED', 'FK → fixtures.id, NN, cascade', 'Fixture'],
  ['team_id', 'BIGINT UNSIGNED', 'FK → teams.id, NN, cascade', 'Team credited with the goal(s)'],
  ['player_id', 'BIGINT UNSIGNED', 'FK → players.id, nullable, set null', 'Scorer; empty for an own goal'],
  ['is_own_goal', 'BOOLEAN', 'NN, default false', 'Marks own goals'],
  ['goals', 'TINYINT UNSIGNED', 'NN, default 1', 'Number of goals in this record'],
]));
push(dd('referee_profiles', 'referee_profiles table', [
  [...PK, 'Unique referee profile identifier'],
  ['user_id', 'BIGINT UNSIGNED', 'FK → users.id, UQ, NN, cascade', 'Referee\'s account (one profile per user)'],
  ['fam_class', 'VARCHAR(20)', 'NN', 'Uncertified, Class 3, Class 2, Class 1 or National'],
  ['certificate_path', 'VARCHAR(255)', 'Nullable', 'Certificate file on the private disk'],
  ['verification_status', 'VARCHAR(20)', 'NN, default none, indexed', 'none, pending, verified or rejected'],
  ['rejection_reason', 'VARCHAR(255)', 'Nullable', 'Reason shown to the referee after a rejection'],
  ['verified_at', 'TIMESTAMP', 'Nullable', 'When the certificate was approved'],
  ['verified_by', 'BIGINT UNSIGNED', 'FK → users.id, nullable, set null', 'Administrator who reviewed the certificate'],
  ['coverage_district, coverage_state', 'VARCHAR(255)', 'NN', 'Area the referee covers'],
  ['match_fee', 'DECIMAL(8,2)', 'Nullable', 'Fee per match in RM; empty means negotiable'],
  ['telegram_handle', 'VARCHAR(60)', 'Nullable', 'Telegram username'],
  ['is_available', 'BOOLEAN', 'NN, default true', 'Accepting officiating requests'],
]));
push(dd('officiating_requests', 'officiating_requests table', [
  [...PK, 'Unique request identifier'],
  ['fixture_id', 'BIGINT UNSIGNED', 'FK → fixtures.id, NN, cascade', 'Fixture to be officiated'],
  ['referee_id', 'BIGINT UNSIGNED', 'FK → users.id, NN, cascade', 'Referee who receives the request'],
  ['requested_by', 'BIGINT UNSIGNED', 'FK → users.id, NN, cascade', 'Team manager or league organiser who sent it'],
  ['status', 'VARCHAR(20)', 'NN, default pending', 'pending, accepted, declined, cancelled or withdrawn'],
  ['message', 'VARCHAR(500)', 'Nullable', 'Note to the referee'],
  ['requester_whatsapp', 'VARCHAR(25)', 'NN', 'Number the referee uses to reply'],
  ['closed_reason', 'VARCHAR(255)', 'Nullable', 'Why the system closed the request (e.g. the fixture was rescheduled)'],
  ['responded_at', 'TIMESTAMP', 'Nullable', 'When the referee answered'],
]));

// ------------------------------------------------------------------ 3.6
push(H2('3.6 Prototype'));
push(P('As required for FYP1, a high-fidelity prototype of the web version of XI was developed. The prototype is a working Laravel application rather than a set of static mock-ups, so every screen in this section is connected to the database and enforces the rules described in Sections 3.4 and 3.5. The screenshots were taken at a desktop resolution of 1366 × 820 pixels using sample data; all people, teams and contact numbers shown are fictional. Every page shares the same layout: a top bar with search and the account menu, a navigation rail on the left (Home, Teams, Leagues, Referees and Settings) and card-based content in a green colour theme. The mobile application will be designed and built in FYP2.'));

const shot = (file, caption, text, maxH = 345) => { push(fig(S + file, caption, { maxH })); push(P(text)); };

push(H3('3.6.1 Authentication'));
shot('01_login.jpeg', 'Login page', 'The login page (Figure 3.11) lets registered users sign in with their e-mail address and password. Users who are already logged in are redirected to the home dashboard.');
shot('02_register.jpeg', 'Registration page', 'New users create an account on the registration page (Figure 3.12) with their full name, a unique username, e-mail address, password and optional district and state.');

push(H3('3.6.2 Dashboard, Profile and Settings'));
shot('03_home.jpeg', 'Home dashboard', 'The home dashboard (Figure 3.13) summarises the user\'s team, including its record, next scheduled match and pending join requests. It also lists the user\'s active leagues, nearby teams that are open for friendlies and open leagues that are accepting registrations.');
shot('04_profile.jpeg', 'User profile with player card', 'The user profile (Figure 3.14) shows the user\'s role, player card (position, dominant foot, age and link code), playing record and teammates, together with suggestions of players nearby.');
shot('05_settings.jpeg', 'Account and privacy settings', 'On the settings page (Figure 3.15), users manage their account details and privacy: whether their WhatsApp button and location are visible, and whether they appear in "Players near you".');

push(H3('3.6.3 Team Management'));
shot('06_create_team.jpeg', 'Create team form', 'A user who does not manage a team can create one (Figure 3.16). The form asks for the team name, crest, district, state and at least one contact channel (WhatsApp or Telegram), as well as optional kit colours, preferred schedule and openness to friendlies.');
shot('07_teams.jpeg', 'Teams page with team discovery', 'The Teams page (Figure 3.17) shows the manager\'s own team with its win-draw-loss record, and a Browse Teams section with search and an "Open for friendlies only" filter for finding opponents.');
shot('08_squad.jpeg', 'Squad roster and join requests', 'On the squad management page (Figure 3.18), the manager maintains the roster by position (GK, DEF, MID, FWD), adds players manually (each receives a link code), and approves or rejects join requests from players.');
shot('09_team_profile.jpeg', 'Public team profile', 'The public profile of another team (Figure 3.19) shows its details, record, next fixture and squad, with buttons to chat on WhatsApp, propose a friendly or request to join.');

push(H3('3.6.4 Friendly Matches'));
shot('11_propose.jpeg', 'Propose a friendly dialog', 'A friendly is proposed from the opponent\'s team page by choosing a future date, time and venue (Figure 3.20).');
shot('10_friendlies.jpeg', 'Friendly matches tab', 'The Friendly Matches tab (Figure 3.21) follows the workflow in Figure 3.3: completed results, incoming and outgoing proposals (accept, decline or cancel), upcoming fixtures with a Log Score button and the referee booking status, and score verification, where the manager confirms or disputes the opponent\'s report.');

push(H3('3.6.5 League Management'));
shot('12_leagues.jpeg', 'Leagues page', 'The Leagues page (Figure 3.22) lists the leagues that the user organises or plays in, a searchable list of public leagues with format and open-slot filters, and a field for joining with an invite code.');
shot('13_create_league.jpeg', 'Create league form', 'Organisers create a league with the form in Figure 3.23, choosing the format (round robin or knockout), number of team slots, venue, registration fee, rules, points system and whether the league is promoted publicly. An invite code is generated when the league is created.');
shot('14_league.jpeg', 'League page with standings', 'The league page (Figure 3.24) shows the user\'s fixtures in the league with a Log Score button, the standings table, which is sorted by points, goal difference, goals scored and team name, and the league information and teams.');
shot('15_bracket.jpeg', 'Knockout bracket of a cup competition', 'For knockout competitions, the league page shows the bracket from the quarter-finals to the final (Figure 3.25), including matches decided on penalties.');
shot('16_league_console.jpeg', 'League admin console', 'The league admin console (Figure 3.26) gives the organiser the slot count, join requests to approve or reject, the invite code (which can be copied or regenerated), the priority queue (waitlist), the list of registered teams and the league settings.');
shot('17_league_fixtures.jpeg', 'Fixtures and results management', 'On the Fixtures & Results page (Figure 3.27), the organiser follows the league\'s progress, approves, edits or rejects score reports (with the dispute reason shown, as in Figure 3.5), reschedules fixtures and adds matches manually.');

push(H3('3.6.6 Referee Module'));
shot('19_referees.jpeg', 'Referee directory', 'The referee directory (Figure 3.28) lists the manager\'s fixtures that still need a referee, the requests already sent, referees in the user\'s state, and a filterable list of all referees (state, district, minimum FAM class and verified only).');
shot('20_ref_profile.jpeg', 'Referee public profile', 'Each referee has a public profile (Figure 3.29) showing their FAM class, verification badge, coverage area, match fee and recent matches.');
shot('21_request_modal.jpeg', 'Officiating request dialog', 'A manager or organiser sends an officiating request by choosing a match, giving a WhatsApp number and adding a message (Figure 3.30). Only fixtures that pass the booking checks in Figure 3.6 can be chosen.');
shot('22_ref_register.jpeg', 'Register as referee form', 'Any user can join the directory with the form in Figure 3.31, giving their FAM class, an optional certificate, coverage area, match fee and contact details.');
shot('23_ref_me.jpeg', 'Referee\'s own profile page', 'The My Referee Profile tab (Figure 3.32) lets referees turn the "accepting requests" switch on or off, accept or decline waiting requests, view upcoming and past matches, and leave the directory.');
shot('24_verify.jpeg', 'Administrator certificate verification queue', 'System administrators review certificates in the verification queue (Figure 3.33), which is divided into waiting, verified and rejected tabs, following the workflow in Figure 3.7.');

// ------------------------------------------------------------------ optional 3.2 sprint table
push(new Paragraph({ children: [new PageBreak()] }));
push(H2('Optional: Revised Sprint Plan for Section 3.2'));
push(P('*Following the supervisor\'s advice to use smaller sprints, Section 3.2 could replace the two large sprints with the two-week sprints below. FYP1 and FYP2 become two releases, and each sprint ends with a review at the bi-weekly supervisor meeting.*'));
const sp = [1000, 1250, 5276, 1500];
const sprintTable = table('Proposed sprint plan', ['Sprint', 'Weeks', 'Sprint goal (backlog items)', 'Review'], [
  ['**Release 1: FYP1, web prototype**'],
  ['Sprint 0', 'W1-W3', 'Requirements gathering (stakeholder interviews, chats), product backlog, architecture, use case, activity diagrams and ERD', 'Supervisor'],
  ['Sprint 1', 'W4-W5', 'Authentication, user profiles, privacy settings and player cards', 'Supervisor'],
  ['Sprint 2', 'W6-W7', 'Team creation (one per manager, contact link), squad roster, join requests and team discovery', 'Supervisor'],
  ['Sprint 3', 'W8-W9', 'Friendly matchmaking, bilateral score verification and result corrections', 'Supervisor'],
  ['Sprint 4', 'W10-W11', 'League creation, invite code and requests, waitlist, fixture generation, standings and knockout bracket', 'Supervisor'],
  ['Sprint 5', 'W12-W13', 'Referee directory, certificate verification and officiating requests', 'Supervisor and stakeholders'],
  ['-', 'W14', 'FYP1 progress report and presentation', 'Examiner'],
  ['**Release 2: FYP2, mobile app and complete system**'],
  ['Sprint 6', 'W1-W2', 'Changes from FYP1 feedback; REST API and token authentication for the mobile app', 'Supervisor'],
  ['Sprint 7', 'W3-W4', 'Mobile app: login, profiles, teams and squads', 'Supervisor'],
  ['Sprint 8', 'W5-W6', 'Mobile app: friendly matches and score verification', 'Supervisor'],
  ['Sprint 9', 'W7-W8', 'Mobile app: leagues, referees and notifications', 'Supervisor'],
  ['Sprint 10', 'W9-W11', 'Integration and system testing; user acceptance testing with stakeholders', 'Supervisor and stakeholders'],
  ['Sprint 11', 'W12-W14', 'Deployment, documentation and technical paper', 'Supervisor'],
], sp);
push(sprintTable);
push(P('*This table is numbered Table 3.14 here only because it comes last in this draft; once it is moved into Section 3.2, it becomes the first table of the chapter.*'));

const rest = [...body];

// ==================================================================== document
const footer = () => new Footer({ children: [new Paragraph({ alignment: AlignmentType.CENTER,
  children: [new TextRun({ children: [PageNumber.CURRENT], font: FONT, size: 20 })] })] });
const margin = { top: 1418, bottom: 1418, left: 1440, right: 1440 };

const doc = new Document({
  creator: 'XI FYP1',
  title: 'Chapter 3 Methodology: Sections 3.4 to 3.6',
  styles: {
    default: { document: { run: { font: FONT, size: 24 } } },
    paragraphStyles: [
      { id: 'Heading1', name: 'Heading 1', basedOn: 'Normal', next: 'Normal', quickFormat: true,
        run: { font: FONT, size: 28, bold: true, color: '000000' },
        paragraph: { alignment: AlignmentType.CENTER, spacing: { before: 120, after: 120, line: 360 }, keepNext: true, outlineLevel: 0 } },
      { id: 'Heading2', name: 'Heading 2', basedOn: 'Normal', next: 'Normal', quickFormat: true,
        run: { font: FONT, size: 24, bold: true, color: '000000' },
        paragraph: { spacing: { before: 360, after: 120, line: 360 }, keepNext: true, outlineLevel: 1 } },
      { id: 'Heading3', name: 'Heading 3', basedOn: 'Normal', next: 'Normal', quickFormat: true,
        run: { font: FONT, size: 24, bold: true, italics: true, color: '000000' },
        paragraph: { spacing: { before: 240, after: 100, line: 360 }, keepNext: true, outlineLevel: 2 } },
      { id: 'Caption', name: 'caption', basedOn: 'Normal', next: 'Normal', quickFormat: true,
        run: { font: FONT, size: 22, color: '000000' }, paragraph: { spacing: { after: 200 } } },
      { id: 'TableText', name: 'Table Text', basedOn: 'Normal', quickFormat: true,
        run: { font: FONT, size: 20 }, paragraph: { spacing: { before: 0, after: 0, line: 240 } } },
    ],
  },
  numbering: { config: [{ reference: 'bullets', levels: [{ level: 0, format: LevelFormat.BULLET, text: '\u2022',
    alignment: AlignmentType.LEFT, style: { paragraph: { indent: { left: 540, hanging: 300 } } } }] }] },
  sections: [
    { properties: { page: { margin } }, footers: { default: footer() }, children: portrait },
    { properties: { page: { margin, size: { orientation: PageOrientation.LANDSCAPE } } }, footers: { default: footer() }, children: landscape },
    { properties: { page: { margin } }, footers: { default: footer() }, children: rest },
  ],
});

Packer.toBuffer(doc).then((buf) => {
  fs.writeFileSync(OUT, buf);
  console.log('wrote', OUT, (buf.length / 1e6).toFixed(1), 'MB');
  console.log(figures.length, 'figures,', tables.length, 'tables');
  fs.writeFileSync('list_of_figures_and_tables.txt', [...figures, '', ...tables].join('\n') + '\n');
});

<?php
// Double mysqli sur SQLite en mémoire : exécute les SELECT de production.
// Aucun secret, réseau, fichier de base ou connecteur Legacy.
define('MYSQLI_ASSOC', 1);
define('MYSQLI_REPORT_ERROR', 1);
define('MYSQLI_REPORT_STRICT', 2);
function mysqli_report($mode) {}
class mysqli
{
    public PDO $bd;
    public bool $lectureSeule = false;
    public function __construct()
    {
        $this->bd = new PDO('sqlite::memory:');
        $this->bd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->bd->sqliteCreateFunction('TIME', static fn($date) => $date === null ? null : substr($date, 11), 1);
        $this->bd->exec(<<<'SQL'
CREATE TABLE TableMatch (match_id INTEGER PRIMARY KEY, matchId TEXT, matchIdRef TEXT,
 eq_dom INTEGER, eq_vis INTEGER, date TEXT, dateFin TEXT, ligueRef INTEGER, arenaId INTEGER,
 score_dom INTEGER, score_vis INTEGER, statut TEXT, alignementDom TEXT, alignementVis TEXT,
 gardienDom INTEGER, gardienVis INTEGER);
CREATE TABLE TableEquipe (equipe_id INTEGER PRIMARY KEY, nom_equipe TEXT);
CREATE TABLE Ligue (ID_Ligue INTEGER PRIMARY KEY, Nom_Ligue TEXT);
CREATE TABLE TableArena (arenaId INTEGER PRIMARY KEY, nomArena TEXT, nomGlace TEXT);
CREATE TABLE TableEvenement0 (event_id INTEGER PRIMARY KEY, match_event_id TEXT, code INTEGER,
 souscode INTEGER, chrono TEXT, joueur_event_ref INTEGER, equipe_event_id INTEGER, noSequence INTEGER);
CREATE TABLE TableJoueur (joueur_id INTEGER PRIMARY KEY, NomJoueur TEXT, NumeroJoueur TEXT, position TEXT);
CREATE TABLE Video (videoId INTEGER PRIMARY KEY, reference INTEGER, type INTEGER, nomMatch TEXT,
 camId INTEGER, nomFichier TEXT, emplacement TEXT, tagPrincipal TEXT);
INSERT INTO TableEquipe VALUES (71, 'Équipe 100%_locale'), (83, 'Visiteurs');
INSERT INTO Ligue VALUES (19, 'Compétition A');
INSERT INTO TableArena VALUES (6, 'Aréna A', 'Glace B');
INSERT INTO TableMatch VALUES
 (24116, 'ancienne-cle', 'ref-distincte', 71, 83, '2026-12-02 19:50:00', NULL, 19, 6, 5, 2, 'final', '[101,404]', '[102]', 101, NULL),
 (24117, 'autre-cle', '24116', 83, 71, '2026-12-02 00:20:00', NULL, 19, NULL, 0, 9, 'brut', 'invalide', NULL, NULL, NULL),
 (24118, NULL, NULL, 999, NULL, '2026-12-03 19:50:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
INSERT INTO TableJoueur VALUES (101, 'Gardien', '01', 'G'), (102, 'Passeur', '07', 'A');
INSERT INTO TableEvenement0 VALUES
 (1,'ref-distincte',0,49,'1796260000001',404,71,1),
 (2,'ref-distincte',1,0,'1796260000001',102,71,1),
 (3,'ref-distincte',3,5,'1796260000000',101,71,0),
 (4,'ref-distincte',4,9,'1796260000002',404,71,2),
 (5,'ref-distincte',11,101,'1796260000003',0,0,3),
 (6,'ref-distincte',99,987,'1796260000004',NULL,NULL,4),
 (7,'24116',0,0,'1796260000005',102,83,1);
INSERT INTO Video VALUES
 (10,1,0,'24116',44,'but.mp4','5.39.81.14','ne-pas-modifier'),
 (11,1,0,'ref-distincte',45,NULL,NULL,'intact'),
 (12,1,5,'24116',44,'clip.mp4','5.39.81.14','intact'),
 (13,1,10000,'24116',44,'raw.mp4','5.39.81.14','intact'),
 (14,1,0,'autre-match',44,'autre.mp4','5.39.81.14','intact');
SQL
        );
        // Métadonnées absentes de la fixture v1 : aucune table officielle installée.
        $this->bd->sqliteCreateFunction('DATABASE', static fn() => 'fixture', 0);
        $this->bd->exec("ATTACH DATABASE ':memory:' AS information_schema");
        $this->bd->exec('CREATE TABLE information_schema.TABLES (TABLE_SCHEMA TEXT, TABLE_NAME TEXT, ENGINE TEXT)');
        $this->bd->exec('CREATE TABLE information_schema.COLUMNS (TABLE_SCHEMA TEXT, TABLE_NAME TEXT, COLUMN_NAME TEXT)');
    }
    public function set_charset($jeu) { if ($jeu !== 'utf8mb4') throw new RuntimeException('Encodage'); }
    public function query($sql)
    {
        if ($sql !== 'START TRANSACTION READ ONLY') throw new RuntimeException('Transaction attendue');
        $this->lectureSeule = true;
        $this->bd->exec('PRAGMA query_only = ON');
        $this->bd->beginTransaction();
    }
    public function rollback() { $this->bd->rollBack(); }
    public function prepare($sql)
    {
        if (!$this->lectureSeule || !preg_match('/^SELECT\b/', $sql)) throw new RuntimeException('Lecture seule requise');
        return new class($this->bd, $sql) {
            private PDOStatement $requete;
            private array $valeurs = [];
            public function __construct($bd, $sql) { $this->requete = $bd->prepare($sql); }
            public function bind_param($types, &...$valeurs) {
                if (strlen($types) !== count($valeurs)) throw new RuntimeException('Liaisons');
                $this->valeurs = $valeurs;
            }
            public function execute() {
                foreach ($this->valeurs as $i => $valeur) $this->requete->bindValue($i + 1, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
                $this->requete->execute();
            }
            public function get_result() { return new class($this->requete) {
                private PDOStatement $requete;
                public function __construct($requete) { $this->requete = $requete; }
                public function fetch_all($mode) { return $this->requete->fetchAll(PDO::FETCH_ASSOC); }
            }; }
            public function close() { $this->requete->closeCursor(); }
        };
    }
}
$conn = new mysqli();

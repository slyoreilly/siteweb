# Inventaire lexical local

Recherche : TableEvenement, EventTypeDetail, $tableEvent. Inclut documentation, commentaires, tests et anciennes copies. Les dépendances, .git et sorties de compilation sont exclues. Une référence ne prouve pas une exécution.

## backend/.codex-work/acroform-resultats/incident-acroform.trx

```text
21: <UnitTestResult executionId="3dc8394b-7aa9-492e-8e3e-9c2047ecf1d2" testId="e7035147-b330-3610-7cea-b45d87134194" testName="SyncStats.Application.Tests.MigrationsGovernanceTests.LaTableEvenementsDoitEtreCreeeAvantTouteReference" computerName="KYIV" duration="00:00:00.0325646" startTime="2026-12-04T15:16:41.3049102-05:00" endTime="2026-12-04T15:16:41.3049106-05:00" testType="13cdc9d9-ddb5-4fa4-a97d-d965ccfc6d4b" outcome="Passed" testListId="8c84fa94-04c1-424b-9868-57a2d4851a1d" relativeResultsDirectory="3dc8394b-7aa9-492e-8e3e-9c2047ecf1d2" />
302: <UnitTest name="SyncStats.Application.Tests.MigrationsGovernanceTests.LaTableEvenementsDoitEtreCreeeAvantTouteReference" storage="c:\donnees\source\repos\backend\backend\tests\syncstats.application.tests\bin\debug\net8.0\syncstats.application.tests.dll" id="e7035147-b330-3610-7cea-b45d87134194">
304: <TestMethod codeBase="C:\Donnees\source\repos\backend\backend\tests\SyncStats.Application.Tests\bin\Debug\net8.0\SyncStats.Application.Tests.dll" adapterTypeName="executor://xunit/VsTestRunner2/netcoreapp" className="SyncStats.Application.Tests.MigrationsGovernanceTests" name="LaTableEvenementsDoitEtreCreeeAvantTouteReference" />
```

## backend/DB_STRATEGIE.md

```text
121: - table transactionnelle `EventTypeDetail`
```

## backend/EVENT_SYSTEM.md

```text
126: - table transactionnelle `EventTypeDetail` pour stocker les données métier
```

## backend/backend/docs/medias/disponibilite-par-match.md

```text
16: | Legacy | `site-web/api/lib/match_actif_surface.php` lit `TableMatch.match_id`, `matchIdRef`, `arenaId`, `date`, `statut`. Les événements passent par `TableEvenement0.match_event_id = matchIdRef`. `code=10/souscode=0` indique le démarrage ; `souscode=10` la fin. Le code inspecté ne fournit que `MIN(chrono>0)` du démarrage, pas une fenêtre historique complète. `TableMatch.date` est un DATETIME local Québec sans fuseau, à distinguer des Unix millisecondes `chrono`. |
```

## backend/backend/docs/syncup/contrats/workflow_laboratoire_audiovisuel.md

```text
491: `TableEvenement0.chrono` est absent. La valeur n'est jamais remplacée par zéro
500: `chronoMs = TableEvenement0.chrono`; `match` expose uniquement
```

## backend/backend/docs/syncup/contrats/workflow_publication_sportive_legacy.md

```text
316: (journal InnoDB et marqueur de création dans TableEvenement0) sous gouvernance
```

## backend/backend/tests/SyncStats.Application.Tests/MigrationsGovernanceTests.cs

```text
67: public void LaTableEvenementsDoitEtreCreeeAvantTouteReference()
```

## backend/scripts/recette-sportive-v2.py

```text
102: CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, match_event_id VARCHAR(100), equipe_event_id INT,
106: CREATE TABLE EventTypeDetail (Code INT, Subcode INT) ENGINE=MyISAM;
116: schema += "ALTER TABLE TableEvenement0 ADD captureOrigine VARCHAR(100) NULL; ALTER TABLE sync_penalites_officielles AUTO_INCREMENT=2147483650;"
127: schema += insertion('TableEvenement0', evenement)
```

## fileserver/scriptserveur/getVideosOrphelins.php

```text
15: $tableEvent = 'TableEvenement0';
```

## infraascode/docs/integration-av-bout-en-bout.md

```text
137: **Sémantique (confirmée par le mandat et le code ETL)** : `TableEvenement0.code = 0` = but (hockey) ; `TableEvenement0.event_id` identifie l'événement ; table vidéo : colonnes `videoId, reference, type, camId, emplacement, nomFichier` ; `type = 0` et `reference = event_id` = vidéos découpées ; `chrono` = timestamp Unix **en millisecondes** (pas un temps relatif au match).
143: FROM TableEvenement0 e
```

## infraascode/docs/relais-siteweb-migrations-sportives.md

```text
184: rollback transactionnel. L'ALTER de `TableEvenement0` peut verrouiller ou
```

## infraascode/roles/updates/files/detectAppChange.php

```text
7: $tableEvent = 'TableEvenement0';
```

## plateformeweb/SyncStatsLive/SyncStatsLive/ClientApp/src/components/admin/EventTypeDetailForm.js

```text
78: var row = await httpClient('get', 'EventTypeDetail/Get', { id: id, sportID: sportID });
97: const result = await httpClient('post', 'EventTypeDetail/Upsert', row);
122: const result = await httpClient('delete', 'EventTypeDetail/remove', { id: id });
157: {`${id === '0' ? t('actions:add') : t('actions:edit')} ${id === '0' ? t('common:eventTypeDetail') : (prev && prev.description ? `${JSON.parse(prev.description)[i18next.languages[0]]}` : '')}`}
```

## plateformeweb/SyncStatsLive/SyncStatsLive/ClientApp/src/components/admin/EventTypeDetails.js

```text
13: import EventTypeDetailForm from './EventTypeDetailForm';
28: const EventTypeDetails = (props) => {
51: var result = await httpClient('get', 'eventTypedetail/list', { sportID: id, skip: skip, take: take });
75: <EventTypeDetailForm
100: <EventTypeDetailForm
128: export default EventTypeDetails
```

## plateformeweb/SyncStatsLive/SyncStatsLive/ClientApp/src/components/admin/Sport.js

```text
25: import EventTypeDetails from './EventTypeDetails';
169: <Accordion expanded={expanded === 'eventTypeDetailss'} onChange={handleChange('eventTypeDetailss')}>
175: {t('common:eventTypeDetails')}
180: expanded === 'eventTypeDetailss' ?
182: <EventTypeDetails
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Controllers/CalendarController.cs

```text
58: .Include(x => x.Events).ThenInclude(x => x.EventTypeDetail)
109: .Include(x => x.Events).ThenInclude(x => x.EventTypeDetail)
159: .Include(x => x.Events).ThenInclude(x => x.EventTypeDetail)
226: Subtitle = e.EventTypeDetail != null ? e.EventTypeDetail.Description : string.Empty,
428: && x.EventTypeDetailID.HasValue
429: && x.EventTypeDetail.GameValue.HasValue)
434: Score = x.EventTypeDetail.GameValue.Value
442: && (!x.EventTypeDetailID.HasValue || !x.EventTypeDetail.GameValue.HasValue)
660: .ThenInclude(x => x.EventTypeDetail)
767: && x.EventTypeDetailID.HasValue
768: && x.EventTypeDetail.GameValue.HasValue)
774: GoalValue = x.EventTypeDetail.GameValue.Value,
785: && (!x.EventTypeDetailID.HasValue || !x.EventTypeDetail.GameValue.HasValue)
1462: eventTypeDetailId = evt.EventTypeDetailID,
1511: eventTypeDetailId = assistEvent.EventTypeDetailID,
1625: eventTypeDetailId = evt.EventTypeDetailID,
1661: eventTypeDetailId = existingAssistEvent.EventTypeDetailID,
1711: eventTypeDetailId = assistEvent.EventTypeDetailID,
1746: .Include(x => x.EventTypeDetail)
1812: Subtitle = temp.EventTypeDetail != null ? temp.EventTypeDetail.Description : string.Empty,
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Controllers/EventTypeDetailController.cs

```text
23: public class EventTypeDetailController : ControllerBase
28: public EventTypeDetailController(ApplicationDbContext db, ILogger<LanguageController> logger)
38: var data = await _db.EventTypeDetails.Where(x => x.SportID == sportID).AsNoTracking().Select(x => new ListElementPresenter
41: Id= x.EventTypeDetailID,
60: return Ok(new EventTypeDetail()
72: var result = await _db.EventTypeDetails.FindAsync(id);
85: public async Task<IActionResult> Upsert(EventTypeDetail form)
87: EventTypeDetail insertModel = null;
88: if (form.EventTypeDetailID == 0 || form.SportID == 0)
90: insertModel = new EventTypeDetail
102: _db.EventTypeDetails.Add(insertModel);
106: var data = await _db.EventTypeDetails.FindAsync(form.SportID);
126: Id = insertModel != null ? insertModel.EventTypeDetailID : form.EventTypeDetailID,
139: var data = await _db.EventTypeDetails.FindAsync(id);
146: var hasChildren = await _db.Events.AnyAsync(x => x.EventTypeDetailID== id);
150: _db.EventTypeDetails.Remove(data);
156: return Ok(new ValidationResultModel("EventTypeDetailHasUnderlyingData", "This sport has underlying data..."));
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Controllers/RankingController.cs

```text
58: .ThenInclude(x => x.EventTypeDetail)
92: .ThenInclude(x => x.EventTypeDetail)
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Controllers/SportController.cs

```text
146: var hasChildren = await _db.EventTypes.AnyAsync(x => x.SportID == id) || await _db.EventTypeDetails.AnyAsync(x => x.SportID == id) || await _db.Positions.AnyAsync(x => x.SportID == id) || await _db.Leagues.AnyAsync(x => x.SportID == id);
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Data/ApplicationDbContext.cs

```text
29: public DbSet<EventTypeDetail> EventTypeDetails { get; set; }
59: modelBuilder.Entity<EventTypeDetail>().Property(x => x.GameValue).HasColumnType("decimal(18,2)");
60: modelBuilder.Entity<EventTypeDetail>().Property(x => x.PlayerValue).HasColumnType("decimal(18,2)");
61: modelBuilder.Entity<EventTypeDetail>().HasIndex(x => new { x.Code, x.Subcode, x.SportID }).IsUnique().HasDatabaseName("UniqueCodeSubcodeSportID");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20210608151634_init.Designer.cs

```text
356: b.Property<int?>("EventTypeDetailID")
396: b.HasIndex("EventTypeDetailID");
554: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
556: b.Property<int>("EventTypeDetailID")
604: b.HasKey("EventTypeDetailID");
612: b.ToTable("EventTypeDetails");
1433: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1435: .HasForeignKey("EventTypeDetailID")
1467: b.Navigation("EventTypeDetail");
1533: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1536: .WithMany("EventTypeDetails")
1729: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1782: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20210608151634_init.cs

```text
330: name: "EventTypeDetails",
333: EventTypeDetailID = table.Column<int>(type: "int", nullable: false)
351: table.PrimaryKey("PK_EventTypeDetails", x => x.EventTypeDetailID);
353: name: "FK_EventTypeDetails_Sports_SportID",
666: EventTypeDetailID = table.Column<int>(type: "int", nullable: true),
687: name: "FK_Events_EventTypeDetails_EventTypeDetailID",
688: column: x => x.EventTypeDetailID,
689: principalTable: "EventTypeDetails",
690: principalColumn: "EventTypeDetailID",
909: name: "IX_Events_EventTypeDetailID",
911: column: "EventTypeDetailID");
939: name: "IX_EventTypeDetails_SportID",
940: table: "EventTypeDetails",
945: table: "EventTypeDetails",
1149: name: "EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20210801230706_addMediaTypes.Designer.cs

```text
356: b.Property<int?>("EventTypeDetailID")
396: b.HasIndex("EventTypeDetailID");
554: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
556: b.Property<int>("EventTypeDetailID")
604: b.HasKey("EventTypeDetailID");
612: b.ToTable("EventTypeDetails");
1484: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1486: .HasForeignKey("EventTypeDetailID")
1518: b.Navigation("EventTypeDetail");
1584: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1587: .WithMany("EventTypeDetails")
1780: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1833: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20210802171607_modifMediaElement.Designer.cs

```text
356: b.Property<int?>("EventTypeDetailID")
396: b.HasIndex("EventTypeDetailID");
554: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
556: b.Property<int>("EventTypeDetailID")
604: b.HasKey("EventTypeDetailID");
612: b.ToTable("EventTypeDetails");
1488: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1490: .HasForeignKey("EventTypeDetailID")
1522: b.Navigation("EventTypeDetail");
1588: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1591: .WithMany("EventTypeDetails")
1784: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1837: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20210815034247_updateMediaTypeModel.Designer.cs

```text
356: b.Property<int?>("EventTypeDetailID")
396: b.HasIndex("EventTypeDetailID");
554: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
556: b.Property<int>("EventTypeDetailID")
604: b.HasKey("EventTypeDetailID");
612: b.ToTable("EventTypeDetails");
1488: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1490: .HasForeignKey("EventTypeDetailID")
1522: b.Navigation("EventTypeDetail");
1588: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1591: .WithMany("EventTypeDetails")
1784: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1837: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20210815145200_modelChange.Designer.cs

```text
356: b.Property<int?>("EventTypeDetailID")
396: b.HasIndex("EventTypeDetailID");
554: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
556: b.Property<int>("EventTypeDetailID")
604: b.HasKey("EventTypeDetailID");
612: b.ToTable("EventTypeDetails");
1487: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1489: .HasForeignKey("EventTypeDetailID")
1521: b.Navigation("EventTypeDetail");
1587: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1590: .WithMany("EventTypeDetails")
1783: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1836: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20220210144144_integre-maxminforfairplay.Designer.cs

```text
356: b.Property<int?>("EventTypeDetailID")
396: b.HasIndex("EventTypeDetailID");
554: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
556: b.Property<int>("EventTypeDetailID")
604: b.HasKey("EventTypeDetailID");
612: b.ToTable("EventTypeDetails");
1495: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1497: .HasForeignKey("EventTypeDetailID")
1529: b.Navigation("EventTypeDetail");
1595: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1598: .WithMany("EventTypeDetails")
1791: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1844: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/20221129163046_addDivision.Designer.cs

```text
451: b.Property<int?>("EventTypeDetailID")
491: b.HasIndex("EventTypeDetailID");
649: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
651: b.Property<int>("EventTypeDetailID")
699: b.HasKey("EventTypeDetailID");
707: b.ToTable("EventTypeDetails");
1634: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1636: .HasForeignKey("EventTypeDetailID")
1668: b.Navigation("EventTypeDetail");
1734: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1737: .WithMany("EventTypeDetails")
1935: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1988: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Migrations/ApplicationDbContextModelSnapshot.cs

```text
452: b.Property<int?>("EventTypeDetailID")
492: b.HasIndex("EventTypeDetailID");
650: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
652: b.Property<int>("EventTypeDetailID")
700: b.HasKey("EventTypeDetailID");
708: b.ToTable("EventTypeDetails");
1698: b.HasOne("SyncStatsLive.Models.EventTypeDetail", "EventTypeDetail")
1700: .HasForeignKey("EventTypeDetailID")
1732: b.Navigation("EventTypeDetail");
1798: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
1801: .WithMany("EventTypeDetails")
2025: modelBuilder.Entity("SyncStatsLive.Models.EventTypeDetail", b =>
2084: b.Navigation("EventTypeDetails");
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Models/Event.cs

```text
26: public int? EventTypeDetailID { get; set; }
27: public EventTypeDetail EventTypeDetail { get; set; }
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Models/EventTypeDetail.cs

```text
6: public class EventTypeDetail : BaseModel
8: public int EventTypeDetailID { get; set; }
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Models/Game.cs

```text
67: var events = Events?.Where(y => y.IsActive && y.TeamID.HasValue && y.TeamID == HometeamID && y.EventTypeDetailID.HasValue && y.EventTypeDetail.GameValue.HasValue);
70: return events.Sum(x => x.EventTypeDetail.GameValue.Value);
82: var events = Events?.Where(y => y.IsActive && y.TeamID.HasValue && y.TeamID == GuestTeamID && y.EventTypeDetailID.HasValue && y.EventTypeDetail.GameValue.HasValue);
85: return events.Sum(x => x.EventTypeDetail.GameValue.Value);
196: var e = Events.Where(x => x.IsActive && (x.EventTypeDetailID.HasValue && x.EventTypeDetail.GameValue.HasValue) && x.TeamID == VictoriousTeam.Value).OrderBy(x => x.Period).ThenBy(x => x.Time).LastOrDefault();
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Models/Sport.cs

```text
30: public ICollection<EventTypeDetail> EventTypeDetails { get; set; }
```

## plateformeweb/SyncStatsLive/SyncStatsLive/Services/RankingService.cs

```text
216: data.EventTypes = season.Games.SelectMany(x => x.Events).Where(x => x.IsActive && (x.EventType.PlayerValue.HasValue || (x.EventTypeDetail != null && x.EventTypeDetail.PlayerValue.HasValue))).GroupBy(x => new
237: player.TryAdd("Points", (decimal)season.Games.SelectMany(x => x.Events).Where(x => x.IsActive && pointEventTypeIDs.Contains(x.EventTypeID) && x.PlayerID == p.PlayerID).Sum(x => (x.EventTypeDetailID.HasValue && x.EventTypeDetail.PlayerValue.HasValue ? x.EventTypeDetail.PlayerValue : x.EventType.PlayerValue)));
247: player.TryAdd(e.EventTypeID.ToString(), (decimal)season.Games.SelectMany(x => x.Events).Where(x => x.IsActive && x.EventTypeID == e.EventTypeID && x.PlayerID == p.PlayerID).Sum(x => (x.EventTypeDetailID.HasValue && x.EventTypeDetail.PlayerValue.HasValue ? x.EventTypeDetail.PlayerValue : x.EventType.PlayerValue)));
```

## plateformeweb/base_documentaire/plan_adaptation_etl_vers_app.md

```text
112: - `EventTypeDetail.Upsert`
```

## plateformeweb/migration_dev_idempotent.sql

```text
271: CREATE TABLE [EventTypeDetails] (
272: [EventTypeDetailID] int NOT NULL IDENTITY,
286: CONSTRAINT [PK_EventTypeDetails] PRIMARY KEY ([EventTypeDetailID]),
287: CONSTRAINT [FK_EventTypeDetails_Sports_SportID] FOREIGN KEY ([SportID]) REFERENCES [Sports] ([SportID]) ON DELETE NO ACTION
487: [EventTypeDetailID] int NULL,
499: CONSTRAINT [FK_Events_EventTypeDetails_EventTypeDetailID] FOREIGN KEY ([EventTypeDetailID]) REFERENCES [EventTypeDetails] ([EventTypeDetailID]) ON DELETE NO ACTION,
662: CREATE INDEX [IX_Events_EventTypeDetailID] ON [Events] ([EventTypeDetailID]);
698: CREATE INDEX [IX_EventTypeDetails_SportID] ON [EventTypeDetails] ([SportID]);
704: CREATE UNIQUE INDEX [UniqueCodeSubcodeSportID] ON [EventTypeDetails] ([Code], [Subcode], [SportID]);
```

## site-web/admin/abonequipeligue.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/attribueJoueur.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/enregistreFichier.1.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/enregistreFichier.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/enregistreMasseJoueurs.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/modifierequipe.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/modifierligue.php

```text
6: $tableEvent = 'TableEvenement0';
79: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/admin/modifiersaison.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/admin/scriptinscription.php

```text
6: $tableEvent = 'TableEvenement0';
70: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/admin/scriptprofil.php

```text
23: $tableEvent = 'TableEvenement0';
```

## site-web/admin/verif.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/admin/verifinscription.php

```text
6: $tableEvent = 'TableEvenement0';
58: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/api/getEvenementInstant.php

```text
49: FROM TableEvenement0 e
```

## site-web/api/getEvenements.php

```text
43: //  - événements TableEvenement0 susceptibles de produire une vidéo (code != 11 par ex.)
67: FROM TableEvenement0 e
```

## site-web/api/getEventTypeDetail.php

```text
26: $rfEventType = mysqli_query($conn,"SELECT * FROM EventTypeDetail WHERE 1")
27: or die(mysqli_error($conn)." Select EventTypeDetail Sport null");
```

## site-web/api/getMatchEnCours.php

```text
117: //		NB: Les clips remplacent les évèenements de TableEvenement0.
187: TableEvenement0.event_id,
188: TableEvenement0.souscode,
189: TableEvenement0.chrono as mChrono,
190: TableEvenement0.joueur_event_ref,
206: TableEvenement0
208: TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
210: TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
212: TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
214: Video ON (Video.reference = TableEvenement0.event_id)
218: TableEvenement0.joueur_event_ref,
219: TableEvenement0.chrono,
220: TableEvenement0.event_id as premier_passeur,
228: TableEvenement0
229: INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
230: INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
239: TableEvenement0
240: INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
241: INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
244: FROM TableEvenement0
245: INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
246: WHERE TableEvenement0.code = 1
251: (Passeur2.chrono = TableEvenement0.chrono)
255: TableEvenement0.code = 1
256: AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
257: ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono)
260: AND (TableEvenement0.code = 0)
262: ORDER BY TableEvenement0.chrono , angleOk DESC";
354: "SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe
355: FROM TableEvenement0
357: ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
359: ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)
467: $resultPeriode = executerRequeteJson($conn, "SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchIDSql}' AND code = 11 ORDER BY souscode ASC", 'erreur_sql_periodes', 'Erreur lors du chargement des periodes.');
507: $rFus = executerRequeteJson($conn, "SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0
509: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
511: ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
513: Video ON (Video.reference = TableEvenement0.event_id)
514: WHERE match_event_id = '{$matchIDSql}' AND code = 2 ORDER BY TableEvenement0.chrono",
```

## site-web/api/getVideosParLigueEtPlateau.php

```text
24: FROM TableEvenement0 e
```

## site-web/api/lib/evenements_avec_videos.php

```text
13: * (Video.type = 0, Video.reference = TableEvenement0.event_id).
22: *                             (TableEvenement0.match_event_id = matchIdRef).
214: FROM TableEvenement0 e
```

## site-web/api/lib/match_actif_surface.php

```text
26: FROM TableEvenement0
```

## site-web/api/lib/matchs_lecture_sportive.php

```text
18: const MATCH_SPORTIF_EVENEMENTS = 'SELECT E.* FROM TableEvenement0 E
25: AND V.reference IN (SELECT E.event_id FROM TableEvenement0 E WHERE E.match_event_id = ?)
```

## site-web/api/lib/migration_publication_sportive.php

```text
36: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0' AND COLUMN_NAME='publicationSportiveCle'")->fetch_assoc();
43: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0' AND INDEX_NAME='uq_publication_sportive_creation'")->fetch_all(MYSQLI_ASSOC);
44: if (!$index) $bd->query('ALTER TABLE TableEvenement0 ADD UNIQUE KEY uq_publication_sportive_creation (publicationSportiveCle)');
```

## site-web/api/lib/penalites_officielles.php

```text
38: OR (TABLE_NAME='TableEvenement0' AND COLUMN_NAME='publicationSportiveCle'))");
42: 'tableevenement0' => ['publicationsportivecle'],
48: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles')
55: 'tableevenement0:uq_publication_sportive_creation' => ['publicationsportivecle'],
80: 'SELECT Subcode AS souscode FROM EventType WHERE Code=4 UNION SELECT Subcode AS souscode FROM EventTypeDetail WHERE Code=4'), 'souscode'));
```

## site-web/api/lib/publication_sportive.php

```text
83: $this->bd->query('LOCK TABLES TableMatch WRITE, TableEvenement0 WRITE, TableJoueur READ,
84: EventType READ, EventTypeDetail READ, sync_publication_sportive WRITE'
191: $table = 'TableEvenement0'; $pk = 'event_id'; $avant = null;
211: $avant = $this->sql('SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=?', [$id, $m['matchIdRef']])[0] ?? null;
220: $passes = $this->sql('SELECT event_id,equipe_event_id,souscode FROM TableEvenement0 WHERE match_event_id=? AND chrono=? AND code=1',
232: $prochain = $this->sql("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0'")[0]['AUTO_INCREMENT'] ?? null;
234: $id = max((int)$prochain, 1 + max((int)$this->sql('SELECT COALESCE(MAX(event_id),0) AS n FROM TableEvenement0')[0]['n'],
235: (int)$this->sql("SELECT COALESCE(MAX(cibleId),0) AS n FROM sync_publication_sportive WHERE tableCible='TableEvenement0'")[0]['n']));
243: $but = $this->sql('SELECT * FROM TableEvenement0 WHERE event_id=? AND match_event_id=? AND code=0', [$butId, $m['matchIdRef']])[0] ?? null;
261: if ($table === 'TableEvenement0') {
268: $connus = $this->sql('SELECT Code FROM EventTypeDetail WHERE Code=? AND Subcode=? UNION ALL SELECT Code FROM EventType WHERE Code=? AND Subcode=?', [$code, $sc, $code, $sc]);
```

## site-web/api/sync/event.php

```text
114: $stmtDelete = mysqli_prepare($conn, 'DELETE FROM TableEvenement0 WHERE event_id = ?');
158: $stmtParent = mysqli_prepare($conn, 'SELECT chrono FROM TableEvenement0 WHERE event_id = ? LIMIT 1');
180: $stmtExists = mysqli_prepare($conn, 'SELECT event_id FROM TableEvenement0 WHERE event_id = ? LIMIT 1');
198: 'UPDATE TableEvenement0
215: 'INSERT INTO TableEvenement0 (match_event_id, equipe_event_id, joueur_event_ref, code, souscode, chrono, noSequence)
```

## site-web/api/upsertEvenements.php

```text
249: FROM TableEvenement0
378: $stmtDel = mysqli_prepare($conn, 'DELETE FROM TableEvenement0 WHERE event_id = ?');
410: $eventTypeDetailID = (int)($evenement['EventTypeDetailID'] ?? $evenement['eventTypeDetailId'] ?? $evenement['eventTypeDetailID'] ?? 0);
416: if ($eventTypeDetailID > 0) {
417: $stmt = mysqli_prepare($conn, 'SELECT Code, Subcode FROM EventTypeDetail WHERE EventTypeDetailId = ? LIMIT 1');
419: mysqli_stmt_bind_param($stmt, 'i', $eventTypeDetailID);
583: 'INSERT INTO TableEvenement0
670: 'INSERT INTO TableEvenement0
```

## site-web/attribueJoueursDansEquipe.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/base_documentaire/audit_affiliations_multiples_legacy.md

```text
25: | `TableEvenement0` | `event_id` | Journal terrain (base des stats) | `joueur_event_ref`, `equipe_event_id`, `match_event_id`, `code`, `souscode`, `chrono` |
242: FROM TableEvenement0 e
```

## site-web/base_documentaire/base_de_donnees_syncstats.md

```text
17: -> TableMatch -> TableEvenement0
41: | Matchs et evenements | `TableMatch`, `MatchAVenir`, `TableEvenement0`, `EventType`, `EventTypeDetail`, `PlusMoins`, `RapportMatch` | Planification, score, journal d'evenements et calcul de statistiques |
71: - `TableEvenement0.match_event_id` -> `TableMatch.matchIdRef`
82: - `TableEvenement0.joueur_event_ref` -> `TableJoueur.joueur_id`
129: 4. Les evenements terrain sont ecrits dans `TableEvenement0`. Les codes proviennent de `EventType` ou `EventTypeDetail`.
130: 5. Les scripts de calcul derivent ensuite classements, meneurs, gardiens, plus/minus et rapports a partir de `TableMatch` et `TableEvenement0`.
136: - Le schema melange du legacy `MyISAM` sans integrite referentielle et des tables plus recentes en `InnoDB` comme `CamActionTemplate`, `EventTypeDetail`, `Positions`, `Presences`, `DemandeAjoutVideo` et `Stream`
138: - La presence simultanee de `TableEvenement` et `TableEvenement0` suggere une evolution historique. Le code actuel utilise surtout `TableEvenement0`
```

## site-web/base_documentaire/catalogue_penalites_legacy_2026-12-06.txt

```text
96: INSERT TableEvenement0 code=4, souscode=motifId ; UPDATE ligne 35.
140: EventTypeDetail est le catalogue des détails : EventTypeDetailId technique,
149: C:\Donnees\source\repos\site-web\api\getEventTypeDetail.php:26
152: résolution de Code/Subcode depuis EventTypeDetailId ; repli sur EventType
163: C:\Donnees\source\repos\syncstatsref\syncstatsref\app\src\main\kotlin\hockey\ref\data\EventTypeDetail.kt:18
172: mentionne EventType en MyISAM et EventTypeDetail en InnoDB ; c'est une preuve
192: 3. Insérer dans EventTypeDetail les 38 lignes manquantes pour ce sport,
194: et un détail EventTypeDetail 4/1 ont des rôles distincts ; leur coexistence
```

## site-web/base_documentaire/penalites_officielles_sans_capture.md

```text
47: EventTypeId/EventTypeDetailId ni des chiffres obtenus en supprimant le A.
63: 4/souscode dans EventType ou EventTypeDetail de la base courante, comme v1.
130: à TableEvenement0. `penalite_id` est canonique dans cet espace explicite ; le
144: utilisés dans les jointures vidéo sur TableEvenement0. Les anciens sommaires
145: et statistiques qui ne lisent que TableEvenement0 ne consomment pas ce nouveau
```

## site-web/base_documentaire/publication_sportive_legacy.md

```text
99: doit exister dans `EventType` ou `EventTypeDetail`. Pas d'invention de nomenclature.
176: cette colonne nullable à TableEvenement0 ; les événements historiques et autres
```

## site-web/base_documentaire/publication_sportive_migrations.md

```text
10: | 1 | `db/2026-12-05_publication_sportive.sql` | Journal InnoDB `sync_publication_sportive`, colonne nullable `TableEvenement0.publicationSportiveCle`, index unique `uq_publication_sportive_creation` |
18: Aucun INSERT dans EventType/EventTypeDetail ni réécriture de capture existante.
39: reconstruire TableEvenement0. Le processus normal doit donc prévoir sa sauvegarde
125: ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles');
128: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TableEvenement0'
133: ('TableEvenement0','sync_publication_sportive','sync_penalites_officielles')
151: Ne pas convertir `TableEvenement0` en InnoDB dans cette livraison.
157: SELECT Code, Subcode FROM EventTypeDetail WHERE Code=4 AND Subcode IN (1,3,4,10,27);
```

## site-web/base_documentaire/relais_ci_cd_migrations_sportives.md

```text
40: L’ALTER de TableEvenement0 peut verrouiller/reconstruire la table. Un retour de code
```

## site-web/db/2026-11-26_match_actif_surface_index.sql

```text
9: ON TableEvenement0 (match_event_id, code, souscode, chrono);
```

## site-web/db/2026-12-05_penalites_officielles.sql

```text
3: -- par les requêtes historiques sur TableEvenement0. Les IDs sont explicitement
```

## site-web/db/2026-12-05_publication_sportive.sql

```text
16: ALTER TABLE TableEvenement0
```

## site-web/db/2026-12-06_catalogue_penalites_legacy.sql

```text
56: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('EventType','EventTypeDetail')
65: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
69: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
70: AND COLUMN_NAME='EventTypeDetailId' AND EXTRA LIKE '%auto_increment%') = 1
72: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
78: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
81: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
87: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
93: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
107: WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='EventTypeDetail'
113: LOCK TABLES EventType READ, EventTypeDetail WRITE;
125: CONCAT('INSERT INTO EventTypeDetail (`Code`,`Subcode`,`SportID`,`Description`',
128: ' FROM tmp_catalogue_penalites_legacy c LEFT JOIN EventTypeDetail ON EventTypeDetail.Code=4',
129: ' AND EventTypeDetail.Subcode=c.Subcode AND EventTypeDetail.SportID=@catalogue_sport',
130: ' WHERE EventTypeDetail.EventTypeDetailId IS NULL'),
```

## site-web/db/2026-12-06_catalogue_penalites_legacy_verification.sql

```text
55: COUNT(d.EventTypeDetailId) AS nb_lignes,
56: GROUP_CONCAT(d.EventTypeDetailId ORDER BY d.EventTypeDetailId) AS identifiants_existants
59: LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
63: SELECT s.SportID, c.Subcode, COUNT(d.EventTypeDetailId) AS nb_lignes
66: LEFT JOIN EventTypeDetail d ON d.Code=4 AND d.Subcode=c.Subcode AND d.SportID=s.SportID
67: GROUP BY s.SportID,c.Subcode HAVING COUNT(d.EventTypeDetailId) <> 1;
71: SELECT d.EventTypeDetailId,d.SportID,d.Subcode,d.Description AS description_existante,
73: FROM EventTypeDetail d JOIN tmp_catalogue_penalites_legacy c ON c.Subcode=d.Subcode
79: SELECT Code,Subcode,SportID,COUNT(*) AS nb_lignes FROM EventTypeDetail
82: SELECT d.* FROM EventTypeDetail d LEFT JOIN tmp_catalogue_penalites_legacy c ON c.Subcode=d.Subcode
88: SELECT 'EventTypeDetail',Code,Subcode,SportID FROM EventTypeDetail
```

## site-web/docs_api_evenements_avec_videos.md

```text
72: (`TableEvenement0.match_event_id = matchIdRef`).
```

## site-web/docs_api_match_actif_surface.md

```text
49: `TableEvenement0` se rattachent au match par `match_event_id = matchIdRef`.
186: SHOW INDEX FROM TableEvenement0;
```

## site-web/docs_api_recherche_lecture_sportive.md

```text
120: | `evenements` | Toutes les colonnes de `TableEvenement0` pour `match_event_id = matchIdRef`, triées par `chrono`, puis `event_id`. Aucun filtre de code, joueur, équipe ou vidéo. |
152: | `TableMatch.matchIdRef` | Référence externe historique/mobile, également `matchLongId`. Liaison à `TableEvenement0.match_event_id`. |
```

## site-web/docs_legacy_prod_multivues_investigation.md

```text
56: - `TableEvenement0` : `code=0` = but ; `chrono` en ms.
```

## site-web/scriptserveur/JoueurDeEquipeALigue.php

```text
23: $tableEvent = 'TableEvenement0';
103: //	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
```

## site-web/scriptserveur/abonneJoueurDansLigue.php

```text
23: $tableEvent = 'TableEvenement0';
124: //	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
```

## site-web/scriptserveur/changeJoueurDeLigue.php

```text
23: $tableEvent = 'TableEvenement0';
122: //	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
```

## site-web/scriptserveur/demandeRestoreVideo.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptserveur/elimineDoublons.php

```text
26: $retour1 = mysqli_query($conn,"SELECT * FROM TableEvenement0
78: mysqli_query($conn,"DELETE FROM TableEvenement0
```

## site-web/scriptserveur/getVideosOrphelins.php

```text
15: $tableEvent = 'TableEvenement0';
```

## site-web/scriptserveur/migreVideoVersMatchId.php

```text
23: $tableEvent = 'TableEvenement0';
```

## site-web/scriptserveur/nettoieVideos.php

```text
23: $tableEvent = 'TableEvenement0';
```

## site-web/scriptserveur/normaliseChrono.php

```text
23: $tableEvent = 'TableEvenement0';
105: $rEvent = mysql_query("SELECT * FROM TableEvenement0")
118: //				$rUpIf = mysql_query("UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
121: //	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
```

## site-web/scriptserveur/normaliseDateFinAbon.php

```text
21: $tableEvent = 'TableEvenement0';
```

## site-web/scriptserveur/normalisePJ.php

```text
23: $tableEvent = 'TableEvenement0';
123: //				$rUpIf = mysql_query("UPDATE TableEvenement0 SET tempChrono = $Event['chrono'] WHERE event_id = {$Event['event_id']}")
126: //	$rUpElse = mysql_query("UPDATE TableEvenement0 SET chrono = {$Event['tempChrono']} WHERE event_id = {$Event['event_id']}")
```

## site-web/scriptserveur/normaliseReferenceVideos.php

```text
23: $tableEvent = 'TableEvenement0';
56: SELECT * FROM TableEvenement0
58: on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
104: SELECT * FROM TableEvenement0
106: on (TableEvenement0.match_event_id=TableMatch.matchIdRef)
```

## site-web/scriptserveur/normaliseUniteSpeciale.php

```text
21: $tableEvent = 'TableEvenement0';
45: $result = mysql_query("SELECT souscode, chrono FROM TableEvenement0 WHERE code=0 AND souscode!=0")
51: $result2=mysql_query("UPDATE TableEvenement0 SET souscode={$rang['souscode']} WHERE chrono = '{$rang['chrono']}' AND code=1 ")
```

## site-web/scriptserveur/retroAssocieVids.php

```text
23: $tableEvent = 'TableEvenement0';
72: FROM TableEvenement0
```

## site-web/scriptsphp/abonjoueurligue.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/actualiseMatchs.php

```text
25: $tableEvent = 'TableEvenement0';
268: FROM TableEvenement0
325: FROM TableEvenement0
341: FROM TableEvenement0
361: // Obtention du code de période pour tableevenement0
363: FROM TableEvenement0
379: FROM TableEvenement0
389: FROM TableEvenement0
396: FROM TableEvenement0
422: $resFus= mysql_query("SELECT  * FROM TableEvenement0
```

## site-web/scriptsphp/ajouteVideos.php

```text
55: $qResolve = "SELECT event_id FROM TableEvenement0 WHERE " . implode(' AND ', $conditions)
```

## site-web/scriptsphp/ajusteDelai.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/calculeMatch.php

```text
19: $tableEvent = 'TableEvenement0';
194: FROM TableEvenement0
247: FROM TableEvenement0
263: FROM TableEvenement0
288: // Obtention du code de période pour tableevenement0
290: FROM TableEvenement0
306: FROM TableEvenement0
316: FROM TableEvenement0
323: FROM TableEvenement0
342: $resFus= mysqli_query($conn,"SELECT  * FROM TableEvenement0
```

## site-web/scriptsphp/calculeMatch2.php

```text
23: $tableEvent = 'TableEvenement0';
178: FROM TableEvenement0
231: FROM TableEvenement0
247: FROM TableEvenement0
272: // Obtention du code de période pour tableevenement0
274: FROM TableEvenement0
295: FROM TableEvenement0
305: FROM TableEvenement0
312: FROM TableEvenement0
331: $resFus= mysqli_query($connCM,"SELECT  * FROM TableEvenement0
```

## site-web/scriptsphp/calculeUnMatch.old.php

```text
12: $tableEvent = 'TableEvenement0';
38: // Obtention du code de période pour tableevenement0
40: FROM TableEvenement0
63: FROM TableEvenement0
71: FROM TableEvenement0
77: FROM TableEvenement0
90: $resFus = mysqli_query($connC1M, "SELECT  * FROM TableEvenement0
```

## site-web/scriptsphp/calculeUnMatch.php

```text
12: $tableEvent = 'TableEvenement0';
92: FROM TableEvenement0
113: FROM TableEvenement0
119: $qComptDom = "SELECT TableEvenement0.*,EventType.GameValue
120: FROM TableEvenement0
122: ON (TableEvenement0.code=EventType.Code)
128: $compteVis = mysqli_query($conn, "SELECT TableEvenement0.*,EventType.GameValue
129: FROM TableEvenement0
131: ON (TableEvenement0.code=EventType.Code)
151: $resFus = mysqli_query($conn, "SELECT  * FROM TableEvenement0
```

## site-web/scriptsphp/changeAngleOk.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/customCalculPoints.php

```text
74: FROM TableEvenement0
92: FROM TableEvenement0
192: FROM TableEvenement0
232: FROM TableEvenement0
```

## site-web/scriptsphp/effaceCam.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/effaceVideo.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/evalueVid.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/fusionne.php

```text
6: $tableEvent = 'TableEvenement0';
162: mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$joueurAId}' WHERE joueur_event_ref='{$joueurBId}'");
```

## site-web/scriptsphp/get3etoiles.php

```text
12: $tableEvent = 'TableEvenement0';
87: JOIN TableEvenement0
88: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
91: WHERE TableEvenement0.code='10'
92: AND TableEvenement0.souscode='0'
103: JOIN TableEvenement0
104: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
106: ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
107: WHERE TableEvenement0.code='3'
```

## site-web/scriptsphp/getArbitres.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/getBoiteContexte.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/getJobsArbitres.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/getRoles.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/getSaisonActive.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/getVideoEtContexte.php

```text
22: $tableEvent = 'TableEvenement0';
135: //		NB: Les clips remplacent les évèenements de TableEvenement0.
177: $resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*,TableJoueur.* FROM TableEvenement0
179: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
236: $sql_passeurs = mysqli_query($conn,"SELECT TableEvenement0.joueur_event_ref,TableJoueur.* FROM TableEvenement0
238: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
```

## site-web/scriptsphp/getVideos.php

```text
25: from TableEvenement0
28: (TableEvenement0.event_id=Video.reference)
32: order by tableEvenement0.chrono DESC";
```

## site-web/scriptsphp/getVideosParBut.php

```text
48: JOIN TableEvenement0
49: ON (Video.reference=TableEvenement0.event_id)
108: JOIN TableEvenement0
109: ON (Video.reference=TableEvenement0.event_id)
176: JOIN TableEvenement0
177: ON (Video.reference=TableEvenement0.event_id)
```

## site-web/scriptsphp/incrementeVidNbVues.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/infoMatch2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/joueursDansLigueMeneurs.php

```text
12: $tableEvent = 'TableEvenement0';
193: $strQuery = "SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId,
195: FROM TableEvenement0
197: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
199: ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
201: ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
242: $resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur
243: FROM TableEvenement0
245: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
247: ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
```

## site-web/scriptsphp/listeEquipes.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/matchsDsSaison.php

```text
28: $tableEvent = 'TableEvenement0';
168: /*$qGros = "SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
172: JOIN TableEvenement0
173: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
176: WHERE TableEvenement0.code='10'
177: AND TableEvenement0.souscode='0'
187: JOIN TableEvenement0
188: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
190: ON TableEvenement0.joueur_event_ref=TableJoueur.joueur_id
191: WHERE TableEvenement0.code='3'
218: TableEvenement0.joueur_event_ref,
219: TableEvenement0.equipe_event_id,
220: TableEvenement0.match_event_id,
221: TableEvenement0.code,
222: TableEvenement0.chrono
228: JOIN TableEvenement0
229: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
234: ORDER BY TableMatch.match_id ASC, TableEvenement0.chrono ASC
325: $qGard = "SELECT TableMatch.*,TableEvenement0.*
327: JOIN TableEvenement0
328: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
329: WHERE TableEvenement0.code='3'
330: AND TableEvenement0.souscode='5'
```

## site-web/scriptsphp/matchsDsSaisonLight.php

```text
25: $tableEvent = 'TableEvenement0';
162: /*$qGros = "SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
166: JOIN TableEvenement0
167: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
170: WHERE TableEvenement0.code='10'
171: AND TableEvenement0.souscode='0'
```

## site-web/scriptsphp/messageVersBD.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/modifierMembre.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/scriptprofil.php

```text
23: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/sendMessage.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/sendPostulation.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/setArbitres.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/scriptsphp/setGenerique.php

```text
39: if(strcmp($table, "RapportMatch")==0||strcmp($table, "TableEvenement0")==0)
```

## site-web/scriptsphp/statsJoueur2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
103: $reqMatchs="SELECT TableMatch.*, TableEvenement0.*, TableEquipe.*
104: FROM TableEvenement0
106: ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
108: ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
```

## site-web/scriptsphp/statsMatch.php

```text
13: $tableEvent = 'TableEvenement0';
45: $resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur
46: FROM TableEvenement0
48: on (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND joueur_event_ref >0 AND code <9 AND match_event_id = '$matchId' ORDER BY TableJoueur.NomJoueur")
49: or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE (equipe_event_id = '$equipeDomID' OR equipe_event_id = '$equipeVisID') AND code <9 AND match_event_id = '$matchId'");
```

## site-web/scriptsphp/updateEquipeMatch.php

```text
134: $sqlRetirePasseurs = "UPDATE TableEvenement0
150: $sqlMajButs = "UPDATE TableEvenement0
166: $sqlMajEvt = "UPDATE TableEvenement0 SET equipe_event_id = ? WHERE match_event_id = ? AND equipe_event_id = ?";
```

## site-web/stats2/Ligues2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/attribueJoueursDansEquipe.php

```text
8: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/classement2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/classement2JSONPOST.php

```text
14: $tableEvent = 'TableEvenement0';
160: FROM TableEvenement0
174: FROM TableEvenement0
181: FROM TableEvenement0
188: FROM TableEvenement0
203: FROM TableEvenement0
209: SELECT TableEvenement0.match_event_id,TableEvenement0.code,TableEvenement0.souscode
210: FROM TableEvenement0
```

## site-web/stats2/effaceMatchAVenir.php

```text
7: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/equipe2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
58: $reqMatchs = "SELECT TableMatch.*, TableEvenement0.*, TableJoueur.*
59: FROM TableEvenement0
61: ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
63: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
```

## site-web/stats2/gardiens2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
93: $reqMatch= "SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id , TableJoueur.NomJoueur, TableJoueur.NumeroJoueur, TEdom.nom_equipe AS NEdom,TEvis.nom_equipe AS NEvis, TEdom.equipe_id AS eqDomId,TEvis.equipe_id AS eqVisId
95: JOIN TableEvenement0
96: ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
102: on  (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
104: and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3'
105: and TableEvenement0.souscode=5";
115: $rEvent_dom = mysqli_query($conn,"SELECT TableEvenement0.souscode
116: FROM TableEvenement0
145: $rEvent_vis = mysqli_query($conn,"SELECT TableEvenement0.souscode
146: FROM TableEvenement0
```

## site-web/stats2/getArena.php

```text
7: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/getArenaSyncCam.php

```text
8: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/getMatchAVenir.php

```text
8: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/getPermissions.php

```text
15: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/infoLigue2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/infoMatch2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/joueursDansLigue2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
95: $strQuery = "SELECT TableEvenement0.*, abonJoueurEquipe.*,abonEquipeLigue.ligueId, TableEquipe.nom_equipe,TableEquipe.ficId,
97: FROM TableEvenement0
99: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
101: ON (TableEvenement0.joueur_event_ref=abonJoueurEquipe.joueurId)
103: ON (abonJoueurEquipe.equipeId=abonEquipeLigue.equipeId AND TableEvenement0.equipe_event_id=abonEquipeLigue.equipeId)
142: $resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur
143: FROM TableEvenement0
145: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
147: ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
```

## site-web/stats2/joueursDansLigueMeneurs.php

```text
13: $tableEvent = 'TableEvenement0';
122: SELECT TableEvenement0.*, MAX(abJoEq.nom_equipe) as nom_eq, MAX(abJoEq.ficId) as fic_id,
124: FROM TableEvenement0
126: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
128: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
150: ON (TableEvenement0.joueur_event_ref=abJoEq.joueurId)
156: ON (abJoEq.equipeId=abEqLi.equipeId AND TableEvenement0.equipe_event_id=abEqLi.equipeId)
186: $resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableJoueur.NomJoueur,TableJoueur.joueur_id,TableJoueur.ficIdPortrait, TableJoueur.NumeroJoueur
187: FROM TableEvenement0
189: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
191: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
200: //	 ON (TableEvenement0.joueur_event_ref=abonJoueurLigue.joueurId)
```

## site-web/stats2/listeEquipes2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/listeLigues2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/listeMatchs2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
265: FROM TableEvenement0
318: FROM TableEvenement0
331: FROM TableEvenement0
354: // Obtention du code de période pour tableevenement0
356: FROM TableEvenement0
372: FROM TableEvenement0
382: FROM TableEvenement0
389: FROM TableEvenement0
408: $resFus= mysql_query("SELECT  * FROM TableEvenement0
492: $resultEvent = mysql_query("SELECT TableEquipe.*, Ligue.*, TableMatch.*,TableEvenement0.*
496: JOIN TableEvenement0
497: ON TableMatch.matchIdRef=TableEvenement0.match_event_id
500: WHERE TableEvenement0.code='10'
501: AND TableEvenement0.souscode='0'
```

## site-web/stats2/meneursDN.php

```text
13: $tableEvent = 'TableEvenement0';
111: $resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue
113: JOIN TableEvenement0
114: ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
```

## site-web/stats2/meneursUnitesSpeciales.php

```text
13: $tableEvent = 'TableEvenement0';
94: $resultEvent = mysqli_query($conn,"SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue
96: JOIN TableEvenement0
97: ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
```

## site-web/stats2/perso2JSON.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/perso2JSONGET.php

```text
14: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/profilDeJoueurId.php

```text
27: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/profilDeUserId.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/setBatchAVenir.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/setEquipeDansMatch.php

```text
9: mysqli_query($conn,"UPDATE TableEvenement0 SET equipe_event_id='{$eqId}' WHERE match_event_id='{$matchId}' AND
```

## site-web/stats2/setMAJBut.php

```text
17: FROM TableEvenement0
28: $ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`)
34: $ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`)
39: $ajouteBut = mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`)
65: mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
69: FROM TableEvenement0
88: mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$passeurs[$sPas]}' ,souscode ='{$sc}' WHERE event_id='{$tabPasses['event_id']}'
91: mysqli_query($conn,"UPDATE TableEvenement0 SET code=15 WHERE event_id='{$tabPasses['event_id']}'
98: $retour = mysqli_query($conn,"INSERT INTO TableEvenement0 (match_event_id,equipe_event_id,joueur_event_ref,code, souscode,chrono,noSequence)
104: mysqli_query($conn,"UPDATE TableEvenement0 SET  code ='15' WHERE match_event_id='{$butMAJ->matchId}'
107: //				mysqli_query($conn,"DELETE FROM TableEvenement0 WHERE match_event_id='{$butMAJ->matchId}'
```

## site-web/stats2/setMAJClip.php

```text
55: //        mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$butMAJ->marqueurId}' ,souscode ='{$sc}' WHERE match_event_id='{$butMAJ->matchId}'
```

## site-web/stats2/setMAJFus.php

```text
17: FROM TableEvenement0
27: $ajouteFus = mysqli_query($conn, "INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`)
44: mysqli_query($conn, "UPDATE TableEvenement0 SET joueur_event_ref='{$fusMAJ->marqueurId}', souscode = '{$fusMAJ}' -> reussiManque WHERE match_event_id='{$fusMAJ->matchId}'
```

## site-web/stats2/setMAJPun.php

```text
17: FROM TableEvenement0
28: $ajouteBut =mysqli_query($conn,"INSERT INTO TableEvenement0 (`match_event_id`, `equipe_event_id`, `joueur_event_ref`, `code`, `souscode`, `chrono`, `noSequence`)
35: mysqli_query($conn,"UPDATE TableEvenement0 SET joueur_event_ref='{$punMAJ->joueurId}',souscode='{$punMAJ->motifId}' WHERE match_event_id='{$punMAJ->matchId}'
40: mysqli_query($conn,"DELETE FROM TableEvenement0 WHERE match_event_id='{$punMAJ->matchId}'
```

## site-web/stats2/setMatchAVenir.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/sommaire2JSON.php

```text
64: //		NB: Les clips remplacent les évèenements de TableEvenement0.
131: TableEvenement0.event_id,
132: TableEvenement0.souscode,
133: TableEvenement0.chrono as mChrono,
134: TableEvenement0.joueur_event_ref,
135: TableEvenement0.noSequence,
149: TableEvenement0
151: TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
153: TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
155: TableEquipe ON (TableEquipe.equipe_id = TableEvenement0.equipe_event_id)
157: Video ON (Video.reference = TableEvenement0.event_id)
161: TableEvenement0.joueur_event_ref,
162: TableEvenement0.noSequence,
163: TableEvenement0.chrono,
164: TableEvenement0.event_id as premier_passeur,
171: TableEvenement0
172: INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
173: INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
182: TableEvenement0
183: INNER JOIN TableJoueur ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
184: INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
187: FROM TableEvenement0
188: INNER JOIN TableMatch ON (TableMatch.matchIdRef = TableEvenement0.match_event_id)
189: WHERE TableEvenement0.code = 1
194: (Passeur2.chrono = TableEvenement0.chrono)
198: TableEvenement0.code = 1
199: AND match_id = '{$matchPourVideos}' AND ((TableEvenement0.event_id <> Passeur2.event_id) OR Passeur2.event_id IS NULL )
200: ) AS Passeur1 ON (Passeur1.chrono = TableEvenement0.chrono)
203: AND (TableEvenement0.code = 0)
205: ORDER BY TableEvenement0.chrono , angleOk DESC";
215: FROM TableEvenement0
217: ON (TableEvenement0.joueur_event_ref = TableJoueur.joueur_id)
307: sommaire2JsonLog('aucun but dans le JSON alors que TableEvenement0 contient ' . $nbButsBruts . ' buts pour match_event_id=' . $matchID);
317: "SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableEquipe.nom_equipe
318: FROM TableEvenement0
320: ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
322: ON (TableEquipe.equipe_id=TableEvenement0.equipe_event_id)
428: $resultPeriode = mysqli_query($conn,"SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND code = 11 ORDER BY souscode ASC")
469: $rFus = mysqli_query($conn,"SELECT TableEvenement0.*, Video.*, TableJoueur.*,TableEquipe.* FROM TableEvenement0
471: ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id)
473: ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
475: Video ON (Video.reference = TableEvenement0.event_id)
476: WHERE match_event_id = '{$matchID}' AND code = 2 ORDER BY TableEvenement0.chrono")
```

## site-web/stats2/stats2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
70: $resultEvent = mysqli_query($conn,"SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'")
71: or die(mysqli_error($conn)."SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID' AND code <9 AND match_event_id = '$matchId'");
```

## site-web/stats2/statsJoueur2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
70: SELECT count(*) as PJ, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
71: FROM TableEvenement0
72: where TableEvenement0.code = 3 and TableEvenement0.joueur_event_ref='$joueurId'
73: GROUP by TableEvenement0.match_event_id
78: SELECT count(*) as B, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
79: FROM TableEvenement0
80: where TableEvenement0.code = 0 and TableEvenement0.joueur_event_ref='$joueurId'
81: GROUP by TableEvenement0.match_event_id
85: SELECT count(*) as P, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
86: FROM TableEvenement0
87: where TableEvenement0.code = 1 and TableEvenement0.joueur_event_ref='$joueurId'
88: GROUP by TableEvenement0.match_event_id
92: SELECT count(*) as Pun, TableEvenement0.match_event_id, Min(TableEvenement0.equipe_event_id) as eq
93: FROM TableEvenement0
94: where TableEvenement0.code = 4 and TableEvenement0.joueur_event_ref='$joueurId'
95: GROUP by TableEvenement0.match_event_id
210: $reqMatchs="SELECT TableMatch.*, TableEvenement0.*, TableEquipe.*
211: FROM TableEvenement0
213: ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
215: ON (TableEvenement0.equipe_event_id=TableEquipe.equipe_id)
```

## site-web/stats2/statsequipes.php

```text
22: $tableEvent = 'TableEvenement0';
116: $resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE equipe_event_id = '$equipeID'")
235: $resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' GROUP BY equipe_event_id")
258: $resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND code = '0'")
264: $sql_passeurs = mysql_query("SELECT joueur_event_ref FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}' AND chrono = '{$rangeeEv['chrono']}' AND code = '1'")
280: $resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE match_event_id = '{$matchID}' AND equipe_event_id= '{$Ieq}'")
```

## site-web/stats2/unitesSpeciales2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
74: //$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
99: $rMatchs = mysqli_query($conn,"SELECT TableMatch.*, TableEvenement0.equipe_event_id ,TableEvenement0.code, TableEvenement0.souscode
101: JOIN TableEvenement0
102: ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
105: AND (TableEvenement0.code='4' OR (TableEvenement0.code=0 AND TableEvenement0.souscode>=40 AND TableEvenement0.souscode<60))")
```

## site-web/stats2/user2Ligue.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/stats2/user2ligueetplus.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/statsJoueur2JSON_old.php

```text
13: $tableEvent = 'TableEvenement0';
145: $rEquipe = mysql_query("SELECT equipe_event_id FROM TableEvenement0 where joueur_event_ref ='$joueurId'
173: $rEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE joueur_event_ref ='$joueurId'
```

## site-web/syncMatchs.php

```text
6: $tableEvent = 'TableEvenement0';
33: $retour = mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id)
35: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/syncTransactions.php

```text
13: $tableEvent = 'TableEvenement0';
62: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/syncboard/scriptsSB/dechargeVideos.php

```text
17: $tableEvent = 'TableEvenement0';
```

## site-web/syncboard/scriptsSB/getCommandes.php

```text
17: $tableEvent = 'TableEvenement0';
```

## site-web/syncboard/scriptsSB/infoMatch2SB.php

```text
12: $tableEvent = 'TableEvenement0';
127: FROM TableEvenement0
```

## site-web/syncboard/scriptsSB/punitions2SB.php

```text
17: $tableEvent = 'TableEvenement0';
```

## site-web/syncboard/scriptsSB/syncEquipesSB.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/syncboard/scriptsSB/syncJoueursSB.php

```text
13: $tableEvent = 'TableEvenement0';
```

## site-web/syncboard/scriptsSB/syncMatchsSB.php

```text
6: $tableEvent = 'TableEvenement0';
66: $qRef="SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
84: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
89: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)";
90: $qInsP1 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
91: $qInsP2 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
102: $qSelButs = "SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
127: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
131: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)";
165: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
169: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
187: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
191: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
208: //	$qDel = "DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
214: $qInsGDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
215: $qInsGVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
216: $qInsDM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
225: $qAlDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
230: $qAlVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
235: $qAlDef = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
259: $qInsFM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
313: $qFin="SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
318: $qCheck="SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
335: $qDel2 = "DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} ";
```

## site-web/syncboard/scriptsSB/syncTempsCam.php

```text
36: $qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
38: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
43: WHERE TableEvenement0.chrono>$rrs2
44: AND TableEvenement0.code=0
156: $qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0
158: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
160: WHERE TableEvenement0.chrono>$rrs2
161: AND TableEvenement0.code=0
162: AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
```

## site-web/syncscript/ParMatchSyncTempsCam.php

```text
39: FROM `TableEvenement0`
41: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
43: `code`=0 ORDER BY TableEvenement0.chrono ASC ";
```

## site-web/syncscript/dechargeMatchs.php.old

```text
30: $qRef = "SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
66: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
71: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND noSequence={$leMatch[$IJ]['but']['noseq']}";
78: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0,'{$noseq}')";
79: $qInsP1 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1,'{$noseq}')";
80: $qInsP2 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1,'{$noseq}')";
101: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
129: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
134: $qSelPun = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$leMatch[$IJ]['punition']['match_id']}' AND code=4 AND noSequence={$leMatch[$IJ]['punition']['noseq']}";
141: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4,'{$noseq}')";
197: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
202: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
224: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
229: $qSelPer = "SELECT * FROM TableEvenement0 WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
237: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
255: //	$qDel = "DELETE FROM TableEvenement0 WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
260: $qSelDM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
269: $qInsGDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
270: $qInsGVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
271: $qInsDM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
280: $qAlDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
285: $qAlVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
290: $qAlDef = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
316: $qSelFM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
322: $qInsFM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
375: $qFin="SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
380: $qCheck="SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
397: $qDel2 = "DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} ";
```

## site-web/syncscript/dechargeMatchs_2.php

```text
38: $qRef = "SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
97: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
105: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0  AND noSequence={$evenement['db_id']}";
111: mysqli_query($conn,"UPDATE TableEvenement0
120: $qSelPasses = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=1 AND chrono='{$chronoBut}'";
121: mysqli_query($conn,"UPDATE TableEvenement0 SET match_event_id='{$evenement['match_id']}', equipe_event_id='{$evenement['eqId']}' ,joueur_event_ref='{$evenement['m']}', code=1 , souscode='{$evenement['sc']}'  WHERE event_id={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update passe");
148: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['m']}','{$evenement['chrono']}','{$evenement['sc']}',0,'{$noseq}')";
149: $qInsP1 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p1']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
150: $qInsP2 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p2']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
184: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND equipe_event_id='{$evenement['eqId']}'";
218: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
223: $qSelPun = "SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=4 AND noSequence={$evenement['noseq']}";
232: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',4,'{$noseq}')";
377: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
382: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}' AND noSequence={$evenement['noseq']}";
390: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',70,'{$noseq}')";
401: $qSelButs = "SELECT SUM(souscode) AS score  FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=70 AND equipe_event_id='{$evenement['eqId']}'";
436: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
441: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',2)";
460: mysqli_query($conn,"UPDATE TableEvenement0 SET code=15 WHERE event_id ={$evenement['eventId']}") or die(mysqli_error($conn)." sur erreur update remove");
467: JOIN TableEvenement0
468: ON (TableMatch.matchIdRef=TableEvenement0.match_event_id)
554: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
559: $qSelPer = "SELECT * FROM TableEvenement0 WHERE event_id='{$evenement['db_id']}' AND match_event_id='{$evenement['match_id']}'";
574: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',0,0,'{$evenement['chrono']}','{$evenement['sc']}',11)";
611: //	$qDel = "DELETE FROM TableEvenement0 WHERE chrono=$evenement['chrono'] AND match_event_id='{$evenement['match_id']}'";
616: $qSelDM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$evenement['match_id']}'";
636: $qSelDom = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=0 ";
641: $qSelVis = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=0 ";
646: $qSelGVis = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqVis']}' AND code=3 AND souscode=5 ";
651: $qSelGDom = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND equipe_event_id='{$evenement['eqDom']}' AND code=3 AND souscode=5 ";
667: $qInsGDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['gDom']}','{$evenement['chrono']}',5,3)";
668: $qInsGVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['gVis']}','{$evenement['chrono']}',5,3)";
669: $qInsDM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}'," . $code1010 . " ,'{$evenement['ligueId']}','{$evenement['chrono']}',0,10)";
689: $qAlDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$alDom[$cDom]}','{$evenement['chrono']}',0,3)";
696: $qAlVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$alVis[$cVis]}','{$evenement['chrono']}',0,3)";
702: $qAlDef = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$alDef[$cDef]['eq']}','{$alDef[$cDef]['joueur']}','{$evenement['chrono']}',0,3)";
787: $qSelFM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$evenement['match_id']}'";
793: $qInsFM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',
866: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
871: $qSelPun = "SELECT event_id FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code='{$evenement['code']}' AND noSequence={$noseq}";
880: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}','{$evenement['code']}','{$noseq}')";
958: $qFin="SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
963: $qCheck="SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
980: $qDel2 = "DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} ";
```

## site-web/syncscript/dechargeMatchs_2.php~

```text
32: $qRef = "SELECT event_id FROM TableEvenement0 WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
100: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
105: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND noSequence={$evenement['noseq']}";
112: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['m']}','{$evenement['chrono']}','{$evenement['sc']}',0,'{$noseq}')";
113: $qInsP1 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p1']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
114: $qInsP2 = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['p2']}','{$evenement['chrono']}','{$evenement['sc']}',1,'{$noseq}')";
135: $qSelButs = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=0 AND equipe_event_id='{$evenement['eqId']}'";
164: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
169: $qSelPun = "SELECT * FROM TableEvenement0 WHERE match_event_id='{$evenement['match_id']}' AND code=4 AND noSequence={$evenement['noseq']}";
176: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code,noSequence) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',4,'{$noseq}')";
258: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
263: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqId']}','{$evenement['joueur']}','{$evenement['chrono']}','{$evenement['sc']}',2)";
336: $qDel = "DELETE FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
341: $qSelPer = "SELECT * FROM TableEvenement0 WHERE chrono='{$evenement['chrono']}' AND match_event_id='{$evenement['match_id']}'";
349: $qInsM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',0,0,'{$evenement['chrono']}','{$evenement['sc']}',11)";
373: //	$qDel = "DELETE FROM TableEvenement0 WHERE chrono=$evenement['chrono'] AND match_event_id='{$evenement['match_id']}'";
378: $qSelDM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=0 AND match_event_id='{$evenement['match_id']}'";
387: $qInsGDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['gDom']}','{$evenement['chrono']}',5,3)";
388: $qInsGVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['gVis']}','{$evenement['chrono']}',5,3)";
389: $qInsDM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}'," . $code1010 . " ,'{$evenement['ligueId']}','{$evenement['chrono']}',0,10)";
398: $qAlDom = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqDom']}','{$evenement['alDom'][$cDom]}','{$evenement['chrono']}',0,3)";
403: $qAlVis = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['eqVis']}','{$evenement['alVis'][$cVis]}','{$evenement['chrono']}',0,3)";
408: $qAlDef = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}','{$evenement['alDef'][$cDef]['eq']}','{$evenement['alDef'][$cDef]['joueur']}','{$evenement['chrono']}',0,3)";
488: $qSelFM= "SELECT * FROM TableEvenement0 WHERE code =10 AND souscode=10 AND match_event_id='{$evenement['match_id']}'";
494: $qInsFM = "INSERT INTO TableEvenement0 (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$evenement['match_id']}',
570: $qFin="SELECT * FROM TableEvenement0 WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
575: $qCheck="SELECT * FROM TableEvenement0 WHERE event_id<>{$vFin['event_id']}
592: $qDel2 = "DELETE FROM TableEvenement0 WHERE event_id={$vCheck['event_id']} ";
```

## site-web/syncscript/dechargeTransactions.php

```text
27: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
83: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/syncscript/parRefGetTemps.php

```text
26: $qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
28: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
33: WHERE TableEvenement0.chrono>$rrs2
34: AND  TableEvenement0.chrono<$fss2
35: AND TableEvenement0.code=0
148: $qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0
150: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
152: WHERE TableEvenement0.chrono>$rrs2
153: AND TableEvenement0.chrono<$fss2
154: AND TableEvenement0.code=0
155: AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
```

## site-web/syncscript/photoJoueurUpload.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/syncscript/preEnregistreVideo.php

```text
69: FROM TableEvenement0
70: INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
71: WHERE TableEvenement0.event_id='".$eventIdDemande."'
```

## site-web/syncscript/syncInscription.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/syncscript/syncMAV.php

```text
7: $tableEvent = 'TableEvenement0';
```

## site-web/syncscript/syncMatchs.php

```text
6: $tableEvent = 'TableEvenement0';
29: $retInsEvent = mysqli_query($conn,"INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono,souscode, match_event_id)
31: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/syncscript/syncMatchs2.php

```text
5: $tableEvent = 'TableEvenement0';
56: $qRef="SELECT event_id FROM {$tableEvent} WHERE 1 ORDER BY event_id DESC LIMIT 0,1";
71: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['but']['chrono']}' AND match_event_id='{$leMatch[$IJ]['but']['match_id']}'";
76: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['m']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',0)";
77: $qInsP1 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p1']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
78: $qInsP2 = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['but']['match_id']}','{$leMatch[$IJ]['but']['eqId']}','{$leMatch[$IJ]['but']['p2']}','{$leMatch[$IJ]['but']['chrono']}','{$leMatch[$IJ]['but']['sc']}',1)";
101: $qSelButs = "SELECT * FROM {$tableEvent} WHERE match_event_id='{$leMatch[$IJ]['but']['match_id']}' AND code=0 AND equipe_event_id='{$leMatch[$IJ]['but']['eqId']}'";
126: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['punition']['chrono']}' AND match_event_id='{$leMatch[$IJ]['punition']['match_id']}'";
130: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['punition']['match_id']}','{$leMatch[$IJ]['punition']['eqId']}','{$leMatch[$IJ]['punition']['joueur']}','{$leMatch[$IJ]['punition']['chrono']}','{$leMatch[$IJ]['punition']['sc']}',4)";
146: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['fusillade']['chrono']}' AND match_event_id='{$leMatch[$IJ]['fusillade']['match_id']}'";
150: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['fusillade']['match_id']}','{$leMatch[$IJ]['fusillade']['eqId']}','{$leMatch[$IJ]['fusillade']['joueur']}','{$leMatch[$IJ]['fusillade']['chrono']}','{$leMatch[$IJ]['fusillade']['sc']}',2)";
168: $qDel = "DELETE FROM {$tableEvent} WHERE chrono='{$leMatch[$IJ]['periode']['chrono']}' AND match_event_id='{$leMatch[$IJ]['periode']['match_id']}'";
172: $qInsM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['periode']['match_id']}',0,0,'{$leMatch[$IJ]['periode']['chrono']}','{$leMatch[$IJ]['periode']['sc']}',11)";
189: //	$qDel = "DELETE FROM {$tableEvent} WHERE chrono=$leMatch[$IJ]['debutMatch']['chrono'] AND match_event_id='{$leMatch[$IJ]['debutMatch']['match_id']}'";
195: $qInsGDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['gDom']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
196: $qInsGVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['gVis']}','{$leMatch[$IJ]['debutMatch']['chrono']}',5,3)";
197: $qInsDM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}'," . $code1010 . " ,'{$leMatch[$IJ]['debutMatch']['ligueId']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,10)";
206: $qAlDom = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqDom']}','{$leMatch[$IJ]['debutMatch']['alDom'][$cDom]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
211: $qAlVis = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['eqVis']}','{$leMatch[$IJ]['debutMatch']['alVis'][$cVis]}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
216: $qAlDef = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['debutMatch']['match_id']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['eq']}','{$leMatch[$IJ]['debutMatch']['alDef'][$cDef]['joueur']}','{$leMatch[$IJ]['debutMatch']['chrono']}',0,3)";
240: $qInsFM = "INSERT INTO {$tableEvent} (match_event_id, equipe_event_id,joueur_event_ref,chrono,souscode,code) VALUES ('{$leMatch[$IJ]['finMatch']['match_id']}',
296: $qFin="SELECT * FROM {$tableEvent} WHERE event_id>{$vRef[0]} ORDER BY event_id DESC";
301: $qCheck="SELECT * FROM {$tableEvent} WHERE event_id<>{$vFin['event_id']}
318: $qDel2 = "DELETE FROM {$tableEvent} WHERE event_id={$vCheck['event_id']} ";
```

## site-web/syncscript/syncPushTempsCam.1.php

```text
49: SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
50: TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
51: FROM TableEvenement0
53: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
55: WHERE ((TableEvenement0.chrono>$rrs2
56: AND (TableEvenement0.code=0 OR TableEvenement0.code=2 OR TableEvenement0.code=10 OR TableEvenement0.code=11))
```

## site-web/syncscript/syncPushTempsCam.2.php

```text
76: FROM TableEvenement0
77: INNER JOIN TableMatch ON (TableEvenement0.match_event_id = TableMatch.matchIdRef)
78: WHERE TableEvenement0.event_id='" . $eventId . "' LIMIT 0,1";
166: SELECT TableEvenement0.event_id, MAX(chrono) as chrono,MAX(TableMatch.matchIdRef) as matchIdRef,MAX(TableMatch.eq_dom) as eq_dom, MAX(TableMatch.eq_vis) as eq_vis,
168: MAX(TableMatch.arenaId) as arenaId,MAX(TableMatch.date) as date, '0' as 'type', TableEvenement0.equipe_event_id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
170: FROM TableEvenement0
173: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
180: WHERE TableEvenement0.chrono>$rrs2
```

## site-web/syncscript/syncPushTempsCam.php

```text
55: SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
57: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
59: WHERE ((TableEvenement0.chrono>$rrs2
60: AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
75: /*"SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
77: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
79: WHERE ((TableEvenement0.chrono>$rrs2
80: AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
206: $qChron = "SELECT event_id,chrono,match_event_id,equipe_event_id, code, souscode, TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0
208: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
210: WHERE TableEvenement0.chrono>$rrs2
211: AND (TableEvenement0.code=0 OR TableEvenement0.code=11)
212: AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,50";
```

## site-web/syncscript/syncPushTempsCam.php.orig

```text
51: SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
53: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
55: WHERE ((TableEvenement0.chrono>$rrs2
56: AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
71: /*"SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
73: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
75: WHERE ((TableEvenement0.chrono>$rrs2
76: AND (TableEvenement0.code=0 OR TableEvenement0.code=10))
184: $qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0
186: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
188: WHERE TableEvenement0.chrono>$rrs2
189: AND TableEvenement0.code=0
190: AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,50";
```

## site-web/syncscript/syncTempsCam.1.php

```text
35: SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
36: TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
37: FROM TableEvenement0
39: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
44: WHERE TableEvenement0.chrono>$rrs2
45: AND (TableEvenement0.code=0 OR TableEvenement0.code=2)
```

## site-web/syncscript/syncTempsCam.php

```text
31: SELECT TableEvenement0.event_id, chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,
32: TableMatch.arenaId,TableMatch.date, '0' as 'type', TableEvenement0.equipe_event_Id as scoringEnd , TableEvenement0.code,TableEvenement0.souscode
33: FROM TableEvenement0
35: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
40: WHERE TableEvenement0.chrono>$rrs2
41: AND TableEvenement0.code=0
```

## site-web/syncscript/syncTransacEquipe.php

```text
6: $tableEvent = 'TableEvenement0';
28: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/syncscript/syncTransactions.php

```text
13: $tableEvent = 'TableEvenement0';
51: //	mysql_query("INSERT INTO {$tableEvent} (joueur_event_ref, equipe_event_id, code, chrono, match_event_id)
```

## site-web/test/actualiseMatchs.php

```text
13: $tableEvent = 'TableEvenement0';
260: FROM TableEvenement0
315: FROM TableEvenement0
329: FROM TableEvenement0
352: // Obtention du code de période pour tableevenement0
354: FROM TableEvenement0
370: FROM TableEvenement0
380: FROM TableEvenement0
387: FROM TableEvenement0
406: $resFus= mysql_query("SELECT  * FROM TableEvenement0
```

## site-web/test/gameBooking.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/test/sendMessage.php

```text
6: $tableEvent = 'TableEvenement0';
```

## site-web/test/sql/publication_sportive_fixture.sql

```text
3: CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, match_event_id VARCHAR(100),
7: CREATE TABLE EventTypeDetail (Code INT, Subcode INT) ENGINE=MyISAM;
12: INSERT INTO TableEvenement0 VALUES (1,'ref',71,101,1796260000001,0,49,1),(2,'ref',71,102,1796260000001,1,49,1),(3,'ref',83,101,1796260000002,4,9,2);
15: ALTER TABLE TableEvenement0 ADD captureOrigine VARCHAR(30) DEFAULT 'capture-benevole';
17: ALTER TABLE TableEvenement0 AUTO_INCREMENT=1000;
```

## site-web/test/syncTempsCam.php

```text
36: $qMatch = "SELECT chrono,TableMatch.matchIdRef,TableMatch.eq_dom,TableMatch.eq_vis,TableMatch.ligueRef,TableMatch.match_id,TableMatch.arenaId,TableMatch.date FROM TableEvenement0
38: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
43: WHERE TableEvenement0.chrono>$rrs2
44: AND TableEvenement0.code=0
156: $qChron = "SELECT event_id,chrono,match_event_id,TableMatch.match_id,TableMatch.ligueRef,TableMatch.eq_dom,TableMatch.eq_vis FROM TableEvenement0
158: ON (TableEvenement0.match_event_id=TableMatch.matchIdRef)
160: WHERE TableEvenement0.chrono>$rrs2
161: AND TableEvenement0.code=0
162: AND match_event_id='{$matchOK[$IM]}' ORDER BY TableEvenement0.chrono ASC LIMIT 0,20";
```

## site-web/test/tLigues2JSON.php

```text
12: $tableEvent = 'TableEvenement0';
```

## site-web/test/tequipe2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
86: //$resultEvent = mysql_query("SELECT * FROM TableEvenement0 WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
88: $resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
```

## site-web/test/tgardiens2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
172: //$resultEvent = mysql_query("SELECT TableEvenement0.*, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur  FROM TableEvenement0 JOIN TableJoueur ON (TableEvenement0.joueur_event_ref=TableJoueur.joueur_id) WHERE equipe_event_id = '{$getEquipe}' AND match_event_id = '{$lesMatchs[$Im]}'")
179: $rMatchs = mysql_query("SELECT TableMatch.*, TableEvenement0.joueur_event_ref, TableEvenement0.equipe_event_id FROM {$tableMatch} JOIN TableEvenement0 ON (TableMatch.matchIdRef=TableEvenement0.match_event_id) where TableMatch.ligueRef ='{$ligueId}' and TableMatch.date>='{$premierMatch}'  and TableMatch.date<='{$dernierMatch}' and TableEvenement0.code='3' and TableEvenement0.souscode=5")
```

## site-web/test/tjoueursDansLigue2JSON.php

```text
13: $tableEvent = 'TableEvenement0';
159: $resultEvent = mysql_query("SELECT TableEvenement0.*, TableEquipe.nom_equipe,TableEquipe.ficId, TableEquipe.ligue_equipe_ref, TableJoueur.NomJoueur, TableJoueur.NumeroJoueur,TableJoueur.Ligue
161: JOIN TableEvenement0
162: ON (TableJoueur.joueur_id=TableEvenement0.joueur_event_ref)
```

## site-web/test/unit/match_actif_surface_sql_test.py

```text
53: CREATE TABLE TableEvenement0 (
68: self.bd.execute('INSERT INTO TableEvenement0 VALUES (?, ?, ?, ?)',
128: self.bd.execute('DELETE FROM TableEvenement0')
195: self.bd.execute('DELETE FROM TableEvenement0')
```

## site-web/test/unit/matchs_sportifs_fixture.php

```text
25: CREATE TABLE TableEvenement0 (event_id INTEGER PRIMARY KEY, match_event_id TEXT, code INTEGER,
38: INSERT INTO TableEvenement0 VALUES
```

## site-web/test/unit/penalites_officielles_sql_test.php

```text
25: CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, match_event_id VARCHAR(100),
29: CREATE TABLE EventTypeDetail (Code INT, Subcode INT) ENGINE=MyISAM;
50: $q = $bd->prepare('INSERT INTO TableEvenement0 (`' . implode('`,`', $colonnes) . '`) VALUES (' . implode(',', array_fill(0, count($colonnes), '?')) . ')');
58: $bd->query("UPDATE TableEvenement0 SET publicationSportiveCle='$marqueurBut' WHERE event_id=1");
69: $operation['avant'] = $bd->query('SELECT * FROM TableEvenement0 WHERE event_id=' . (int)$operation['eventId'])->fetch_assoc();
76: controler($bd->query('SELECT publicationSportiveCle FROM TableEvenement0 WHERE event_id=1')->fetch_row()[0]===$marqueurBut, 'Marqueur non NULL relu et conservé');
77: $compte = $bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0];
80: controler($compte === $bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0], 'Aucun doublon');
81: controler($bd->query('SELECT COUNT(*) FROM TableEvenement0 WHERE code=3')->fetch_row()[0] == 29, '29 présences');
82: controler($bd->query('SELECT COUNT(*) FROM TableEvenement0 WHERE code=1')->fetch_row()[0] == 5, 'Cinq assistances');
85: $but = $bd->query('SELECT * FROM TableEvenement0 WHERE event_id=' . (int)$operation['eventId'])->fetch_assoc();
107: foreach ([1,3,4,10,27] as $sc) $bd->query("INSERT INTO EventTypeDetail VALUES (4,$sc)");
128: controler($compte === $bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0], 'Aucun événement de capture ajouté par v2');
139: $bd->query('DELETE FROM EventTypeDetail WHERE Code=4 AND Subcode=10');
150: $bd->query('DELETE FROM EventTypeDetail WHERE Code=4 AND Subcode=3');
152: $bd->query('INSERT INTO EventTypeDetail VALUES (4,10),(4,3)');
165: $q=$bd->prepare("INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES (?,'recette49',?,?,?,0,49,?)");
177: $operation['avant']=$bd->query('SELECT * FROM TableEvenement0 WHERE event_id='.(int)$operation['eventId'])->fetch_assoc();
189: controler($bd->query("SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='recette49' AND code=3")->fetch_row()[0]==29, 'Recette complète : 29 présences');
190: controler($bd->query("SELECT COUNT(*) FROM TableEvenement0 WHERE match_event_id='recette49' AND code=1")->fetch_row()[0]==5, 'Recette complète : cinq assistances');
197: $actuel=$bd->query('SELECT * FROM TableEvenement0 WHERE event_id='.(int)$operation['eventId'])->fetch_assoc();
203: $bd->query('CREATE TABLE TableEvenement0 (event_id INT AUTO_INCREMENT PRIMARY KEY, chrono BIGINT) ENGINE=MyISAM');
204: $bd->query('INSERT INTO TableEvenement0 (chrono) VALUES (1796260000001)');
207: controler($bd->query('SELECT chrono FROM TableEvenement0 WHERE event_id=1')->fetch_row()[0]=='1796260000001', 'Données historiques préservées pendant migration');
```

## site-web/test/unit/publication_sportive_sql_test.php

```text
25: 'avant'=>ligne('TableEvenement0', $id), 'valeurs'=>$valeurs];
30: $chrono = ligne('TableEvenement0',1)['chrono'];
36: $retrait = ['cle'=>'retrait','action'=>'retirer_evenement','confirmee'=>true,'eventId'=>2,'avant'=>ligne('TableEvenement0',2)];
40: verifier(ligne('TableEvenement0',1)['joueur_event_ref']==102,'Buteur corrigé');
41: verifier(ligne('TableEvenement0',2)['code']==15,'Retrait sans suppression');
44: $a=ligne('TableEvenement0',$idPasse); $b=ligne('TableEvenement0',1);
46: verifier(ligne('TableEvenement0',1)['chrono']===$chrono,'Chrono capture conservé');
48: verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Une seule assistance');
51: verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==4,'Pas de doublon au rejeu');
66: unset($ex['decision']); $ex['avant']=ligne('TableEvenement0',1);
89: $compte=$bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0];
92: verifier($bd->query('SELECT COUNT(*) FROM TableEvenement0')->fetch_row()[0]==$compte+1,'Création sans doublon après panne');
94: $bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=1');
113: $bd->query('UPDATE TableEvenement0 SET joueur_event_ref=101 WHERE event_id=3');
115: $retirerBut=['cle'=>'retirer-but','confirmee'=>true,'action'=>'retirer_evenement','eventId'=>1,'avant'=>ligne('TableEvenement0',1)];
117: $retirerPasse=['cle'=>'retirer-passe','confirmee'=>true,'action'=>'retirer_evenement','eventId'=>$idPasse,'avant'=>ligne('TableEvenement0',$idPasse)];
121: verifier(ligne('TableEvenement0',1)['chrono']===$chrono,'Capture conservée après retrait');
148: $bd->query("INSERT INTO TableEvenement0 (event_id,match_event_id,equipe_event_id,joueur_event_ref,chrono,code,souscode,noSequence) VALUES ($reserve,'ref',71,103,1796260002000,0,49,20)");
150: verifier(ligne('TableEvenement0',$reserve)['publicationSportiveCle']===null,'Capture concurrente préservée');
151: verifier(ligne('TableEvenement0',1)['captureOrigine']==='capture-benevole','Métadonnée de capture inconnue préservée');
```

## site-web/zdoc/consigne_syncstatsref_idempotence_evenements.md

```text
28: 1. Meme evenement envoye 2 fois avant reponse: 1 seule ligne creee dans `TableEvenement0`.
```

## site-web/zstats/match.html

```text
2002: table: "TableEvenement0",
2228: var strTable = "table=TableEvenement0";
2236: var strTable = "table=TableEvenement0";
```

## site-web/zstats/resultats.html

```text
892: data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
915: data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
939: data: jQuery.param({ table : "TableEvenement0", valeur :JSON.stringify(valeur), mode : "creer"}) ,
```

## synccam2/ANALYSE_LOGIQUE_CLIPABLE.md

```text
44: Il n'y a pas de filtre sur `code`, `sousCode`, `type`, `EventType`, `EventTypeDetail`, `CamActionTemplate`, `GameValue`, `PlayerValue` ou `IsChildren`.
121: Je n'ai pas identifié de classe ou table `EventTypeDetail` dans le code local.
```

## synccam2/app/src/main/kotlin/com/syncstats/asynccam/data/EvenementClipable.kt

```text
16: * Elle ne doit pas etre appliquee a Evenement.type, EventTypeID ou EventTypeDetailID.
```

## synccam2/syncStatsLibrary/src/main/java/com/syncstats/syncstatslib/ContratSyncstats.java

```text
173: public static final String DATABASE_TABLE_EV = "TableEvenement";
```

## syncstats-system/canonique/CANONIQUE_PROTOCOLE_EVENEMENTS_MATCH.md

```text
36: 2. `TypeEvenement.code` moderne n'est pas automatiquement equivalent a `TableEvenement0.code`.
70: > Le modele moderne est une cible structurante, mais il ne doit pas etre projete retroactivement sur `TableEvenement0`, `etatSync`, `code` ou `souscode`.
76: - `TableEvenement0`;
129: | `code` | Dans le legacy, code numerique metier ou technique d'evenement. Dans le moderne, code symbolique ou code par sport selon `TypeEvenement`. | Dans `TableEvenement0`, sert a classifier les evenements et a construire des cles comme `code-souscode`. | SyncStatsRef, site-web, ETL, UI, stats. | `site-web`, `syncstatsref`, `syncstatsdataservice`, `backend`. | Remplacer `code` par `EventTypeID` sans mapping prouve. | Confirme comme champ; significations a completer. |
130: | `souscode` | Detail numerique d'un evenement legacy. | Sert notamment a construire `EventTypeDetailSyncKey = code-souscode`. | Legacy, ETL, details statistiques. | `site-web`, `syncstatsdataservice`, UI/stats. | Le traiter comme option locale sans impact ETL. | Confirme cote ETL; table complete a verifier. |
135: | `ParentEventID` | Lien moderne entre evenement enfant et evenement parent. | Dans l'ETL, peut etre reconstruit par match, temps, periode et caracteristiques de type. | Projections, details, stats. | `syncstatsdataservice`, moderne. | Croire que le parent existe explicitement dans `TableEvenement0`. | Confirme cote ETL; logique complete a verifier. |
147: | Legacy PHP | `TableEvenement0`, `code`, `souscode`, `chrono`, `event_id`, `match_event_id` | Evenements legacy et source prioritaire historique. | Transit principal et source metier encore active. | Ne pas deduire une semantique moderne sans lire le runtime PHP/MySQL. |
151: | ETL | Mapping legacy vers moderne. | `SyncKey`, `EventTypeID`, `EventTypeDetailID`, `ParentEventID`, `IsActive`, `chrono`. | Reconciliation et publication moderne. | Toute modification de codes legacy peut casser les mappings. |
185: | `0-3`, `0-9`, `0-40`, etc. | `EventTypeDetailSyncKey` | Details systeme/jeu construits en `code-souscode`. | ETL, details evenement. | confirme partiel | `EventTypeDetailService.cs`. | Le mapping complet doit etre extrait, pas devine. |
186: | `4-15` | `EventTypeDetailSyncKey` | Detail de penalite "Spearing / Darder". Ce n'est pas `code=15`. | ETL, hockey. | confirme | `EventTypeDetailService.cs`. | Attention aux collisions cognitives entre souscode 15 et code 15. |
319: 2. Ne jamais supposer que `TypeEvenement.code` moderne equivaut a `TableEvenement0.code`.
338: - inventaire complet des `code` et `souscode` dans `TableEvenement0`;
343: - mapping ETL complet des `EventTypeSyncKey` et `EventTypeDetailSyncKey`;
405: Analyser syncstatsdataservice en lecture seule. Documenter le mapping TableEvenement0 -> Events modernes: SyncKey, code, souscode, EventTypeID, EventTypeDetailID, ParentEventID, IsActive, chrono, clips 999. Lister les valeurs connues et les hypotheses. Identifier les points ou un changement legacy casserait la publication moderne.
411: Analyser site-web legacy PHP/MySQL en lecture seule. Extraire les usages de TableEvenement0, code, souscode, etatSync, traiteSync, EventComId, GameComId, chrono, suppression et neutralisation. Confirmer ou infirmer code=15 avec preuves fichier:ligne et impacts UI/sync.
```

## syncstats-system/docs/architecture/etude-mecanismes-temporels-inter-systemes-2026-06.md

```text
48: - stocke les événements dans `TableEvenement0` avec `code`, `souscode`, `chrono`, `traiteSync`;
176: -> insertion dans TableEvenement0
182: Question ouverte: le `chrono` original terrain est-il conservé intact dans `TableEvenement0`, ou est-il écrasé/transformé par un timestamp technique?
212: syncstatsdataservice lit TableEvenement0
213: -> mappe code, souscode -> EventTypeID, EventTypeDetailSyncKey
```

## syncstatsdataservice/LISEZ_MOI.md

```text
46: - `EventTypeDetail.Sync`
```

## syncstatsdataservice/LISTE_VERIFICATION_DEPLOIEMENT_OPTION2.md

```text
29: - Sports, Reactions, EventTypes, EventTypeDetails
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/Event.cs

```text
32: public Nullable<int> EventTypeDetailID { get; set; }
50: public virtual EventTypeDetail EventTypeDetail { get; set; }
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/EventTypeDetail.cs

```text
15: public partial class EventTypeDetail
18: public EventTypeDetail()
23: public int EventTypeDetailID { get; set; }
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/Sport.cs

```text
20: this.EventTypeDetails = new HashSet<EventTypeDetail>();
45: public virtual ICollection<EventTypeDetail> EventTypeDetails { get; set; }
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/SyncStatsModel.Context.cs

```text
41: public virtual DbSet<EventTypeDetail> EventTypeDetails { get; set; }
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/SyncStatsModel.edmx

```text
22: <EntitySet Name="EventTypeDetails" EntityType="Model.Store.EventTypeDetails" store:Type="Tables" Schema="dbo" />
105: <AssociationSet Name="FK_Events_EventTypeDetails_EventTypeDetailID" Association="Model.Store.FK_Events_EventTypeDetails_EventTypeDetailID">
106: <End Role="EventTypeDetail" EntitySet="EventTypeDetails" />
133: <AssociationSet Name="FK_EventTypeDetails_Sports_SportID" Association="Model.Store.FK_EventTypeDetails_Sports_SportID">
135: <End Role="EventTypeDetail" EntitySet="EventTypeDetails" />
359: <Property Name="EventTypeDetailID" Type="int" Nullable="true" />
370: <EntityType Name="EventTypeDetails">
372: <PropertyRef Name="EventTypeDetailID" />
374: <Property Name="EventTypeDetailID" Type="int" StoreGeneratedPattern="Identity" Nullable="false" />
881: <Association Name="FK_Events_EventTypeDetails_EventTypeDetailID">
882: <End Role="EventTypeDetail" Type="Model.Store.EventTypeDetails" Multiplicity="0..1" />
885: <Principal Role="EventTypeDetail">
886: <PropertyRef Name="EventTypeDetailID" />
889: <PropertyRef Name="EventTypeDetailID" />
965: <Association Name="FK_EventTypeDetails_Sports_SportID">
967: <End Role="EventTypeDetail" Type="Model.Store.EventTypeDetails" Multiplicity="*" />
972: <Dependent Role="EventTypeDetail">
1188: <EntitySet Name="EventTypeDetails" EntityType="Model.EventTypeDetail" />
1271: <AssociationSet Name="FK_Events_EventTypeDetails_EventTypeDetailID" Association="Model.FK_Events_EventTypeDetails_EventTypeDetailID">
1272: <End EntitySet="EventTypeDetails" Role="EventTypeDetail" />
1299: <AssociationSet Name="FK_EventTypeDetails_Sports_SportID" Association="Model.FK_EventTypeDetails_Sports_SportID">
1301: <End EntitySet="EventTypeDetails" Role="EventTypeDetail" />
1550: <Property Name="EventTypeDetailID" Type="Int32" />
1564: <NavigationProperty Name="EventTypeDetail" Relationship="Model.FK_Events_EventTypeDetails_EventTypeDetailID" FromRole="Event" ToRole="EventTypeDetail" />
1572: <EntityType Name="EventTypeDetail">
1574: <PropertyRef Name="EventTypeDetailID" />
1576: <Property Name="EventTypeDetailID" Nullable="false" annotation:StoreGeneratedPattern="Identity" Type="Int32" />
1590: <NavigationProperty Name="Events" Relationship="Model.FK_Events_EventTypeDetails_EventTypeDetailID" FromRole="EventTypeDetail" ToRole="Event" />
1591: <NavigationProperty Name="Sport" Relationship="Model.FK_EventTypeDetails_Sports_SportID" FromRole="EventTypeDetail" ToRole="Sport" />
1907: <NavigationProperty Name="EventTypeDetails" Relationship="Model.FK_EventTypeDetails_Sports_SportID" FromRole="Sport" ToRole="EventTypeDetail" />
2129: <Association Name="FK_Events_EventTypeDetails_EventTypeDetailID">
2130: <End Type="Model.EventTypeDetail" Multiplicity="0..1" Role="EventTypeDetail" />
2133: <Principal Role="EventTypeDetail">
2134: <PropertyRef Name="EventTypeDetailID" />
2137: <PropertyRef Name="EventTypeDetailID" />
2213: <Association Name="FK_EventTypeDetails_Sports_SportID">
2215: <End Type="Model.EventTypeDetail" Multiplicity="*" Role="EventTypeDetail" />
2220: <Dependent Role="EventTypeDetail">
2588: <ScalarProperty Name="EventTypeDetailID" ColumnName="EventTypeDetailID" />
2601: <EntitySetMapping Name="EventTypeDetails">
2602: <EntityTypeMapping TypeName="IsTypeOf(Model.EventTypeDetail)">
2603: <MappingFragment StoreEntitySet="EventTypeDetails">
2604: <ScalarProperty Name="EventTypeDetailID" ColumnName="EventTypeDetailID" />
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/SyncStatsModel.edmx.diagram

```text
21: <EntityTypeShape EntityType="Model.EventTypeDetail" PointX="6" PointY="17.375" Width="1.5" />
56: <AssociationConnector Association="Model.FK_Events_EventTypeDetails_EventTypeDetailID" />
63: <AssociationConnector Association="Model.FK_EventTypeDetails_Sports_SportID" />
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/DAL/SyncStatsModel.edmx.sql

```text
71: IF OBJECT_ID(N'[syncstats_user].[FK_Events_EventTypeDetails_EventTypeDetailID]', 'F') IS NOT NULL
72: ALTER TABLE [syncstats_user].[Events] DROP CONSTRAINT [FK_Events_EventTypeDetails_EventTypeDetailID];
86: IF OBJECT_ID(N'[syncstats_user].[FK_EventTypeDetails_Sports_SportID]', 'F') IS NOT NULL
87: ALTER TABLE [syncstats_user].[EventTypeDetails] DROP CONSTRAINT [FK_EventTypeDetails_Sports_SportID];
193: IF OBJECT_ID(N'[syncstats_user].[EventTypeDetails]', 'U') IS NOT NULL
194: DROP TABLE [syncstats_user].[EventTypeDetails];
407: [EventTypeDetailID] int  NULL,
420: -- Creating table 'EventTypeDetails'
421: CREATE TABLE [dbo].[EventTypeDetails] (
422: [EventTypeDetailID] int IDENTITY(1,1) NOT NULL,
828: -- Creating primary key on [EventTypeDetailID] in table 'EventTypeDetails'
829: ALTER TABLE [dbo].[EventTypeDetails]
830: ADD CONSTRAINT [PK_EventTypeDetails]
831: PRIMARY KEY CLUSTERED ([EventTypeDetailID] ASC);
1186: -- Creating foreign key on [EventTypeDetailID] in table 'Events'
1188: ADD CONSTRAINT [FK_Events_EventTypeDetails_EventTypeDetailID]
1189: FOREIGN KEY ([EventTypeDetailID])
1190: REFERENCES [dbo].[EventTypeDetails]
1191: ([EventTypeDetailID])
1195: -- Creating non-clustered index for FOREIGN KEY 'FK_Events_EventTypeDetails_EventTypeDetailID'
1196: CREATE INDEX [IX_FK_Events_EventTypeDetails_EventTypeDetailID]
1198: ([EventTypeDetailID]);
1291: -- Creating foreign key on [SportID] in table 'EventTypeDetails'
1292: ALTER TABLE [dbo].[EventTypeDetails]
1293: ADD CONSTRAINT [FK_EventTypeDetails_Sports_SportID]
1300: -- Creating non-clustered index for FOREIGN KEY 'FK_EventTypeDetails_Sports_SportID'
1301: CREATE INDEX [IX_FK_EventTypeDetails_Sports_SportID]
1302: ON [dbo].[EventTypeDetails]
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/MySQL/Ref.Context.cs

```text
35: public virtual DbSet<TableEvenement0> TableEvenement0 { get; set; }
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/MySQL/Ref.edmx

```text
62: warning 6002: The table/view 'def.syncsta1_900.TableEvenement0' does not have a primary key defined. The key has been inferred and the definition was created as a read-only table/view.-->
63: <EntityType Name="TableEvenement0">
234: <EntitySet Name="TableEvenement0" EntityType="Self.TableEvenement0" store:Type="Tables" store:Schema="syncsta1_900">
236: `TableEvenement0`.`event_id`,
237: `TableEvenement0`.`match_event_id`,
238: `TableEvenement0`.`equipe_event_id`,
239: `TableEvenement0`.`joueur_event_ref`,
240: `TableEvenement0`.`code`,
241: `TableEvenement0`.`souscode`,
242: `TableEvenement0`.`chrono`,
243: `TableEvenement0`.`noSequence`
244: FROM `TableEvenement0` AS `TableEvenement0`</DefiningQuery>
269: <EntitySet Name="TableEvenement0" EntityType="RefModel.TableEvenement0" />
398: <EntityType Name="TableEvenement0">
620: <EntitySetMapping Name="TableEvenement0">
621: <EntityTypeMapping TypeName="RefModel.TableEvenement0">
622: <MappingFragment StoreEntitySet="TableEvenement0">
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/MySQL/Ref.edmx.diagram

```text
15: <EntityTypeShape EntityType="RefModel.TableEvenement0" Width="1.5" PointX="6.75" PointY="6.75" />
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/MySQL/TableEvenement.cs

```text
15: public partial class TableEvenement
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/MySQL/TableEvenement0.cs

```text
15: public partial class TableEvenement0
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/Program.cs

```text
40: await EventTypeDetailService.Sync();
154: "EventTypeDetails",
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/Services/EventService.cs

```text
71: var eventTypeDetails = await db.EventTypeDetails.AsNoTracking().Select(x => new
73: Id = x.EventTypeDetailID,
104: x.EventTypeDetailID,
126: var rawEvents = await (from x in refDb.TableEvenement0.AsNoTracking()
132: EventTypeDetailSyncKey = x.code.ToString() + "-" + x.souscode.ToString(),
142: var more = await (from x in refDb.TableEvenement0.AsNoTracking()
148: EventTypeDetailSyncKey = x.code.ToString() + "-" + x.souscode.ToString(),
171: EventTypeDetailSyncKey = string.Empty,
190: x.EventTypeDetailSyncKey,
209: join detail in eventTypeDetails on x.EventTypeDetailSyncKey equals detail.SyncKey into dGrp
223: EventTypeDetailID = d != null ? d.Id : (int?)null,
249: x.EventTypeDetailID,
264: EventTypeDetailID = x.EventTypeDetailID,
284: //date to update : diff IsActive or TeamID or PlayerID or time or period or EventTypeDetailID or EventTypeID or ParentEventID
287: where x.IsActive != y.IsActive || x.TeamID != y.TeamID || x.PlayerID != y.PlayerID || x.Time != y.Time || x.Period != y.Period || x.EventTypeDetailID != y.EventTypeDetailID || x.EventTypeID != y.EventTypeID || x.ParentEventID != y.ParentEventID
290: BulkHelper.BulkUpdateData<UpdateModel>(dataToUpdate, "Events", new List<string> { "Period", "Time", "ParentEventID", "EventTypeID", "EventTypeDetailID", "GameID", "TeamID", "PlayerID", "IsActive" }, new List<string> { "int NOT NULL", "bigint NOT NULL", "int NULL", "int NOT NULL", "int NULL", "int NOT NULL", "int NULL", "int NULL", "bit" });
300: EventTypeDetailID = x.EventTypeDetailID,
353: public int? EventTypeDetailID { get; set; }
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/Services/EventTypeDetailService.cs

```text
12: public static class EventTypeDetailService
14: static string Service = "EventTypeDetail";
35: var data = await db.EventTypeDetails.AsNoTracking()
354: BulkHelper.BulkUpdateData<UpdateModel>(dataToUpdate, "EventTypeDetails", new List<string> { "Code", "Subcode", "Description" }, new List<string> { "[int] NOT NULL", "[int] NOT NULL", "varchar(255)" });
360: select new EventTypeDetail
376: var dt = DataTableHelper.LinqToDataTable<EventTypeDetail>(dataToInsert);
377: BulkHelper.BulkInsert(dt, "EventTypeDetails");
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/Services/EventTypeService.cs

```text
36: var refData = await refDb.TableEvenement0.AsNoTracking()
```

## syncstatsdataservice/SyncStatsDataService/SyncStatsDataService/SyncStatsDataService.csproj

```text
192: <Compile Include="DAL\EventTypeDetail.cs">
392: <Compile Include="MySQL\TableEvenement.cs">
395: <Compile Include="MySQL\TableEvenement0.cs">
444: <Compile Include="Services\EventTypeDetailService.cs" />
```

## syncstatsdataservice/docs/decision_service_evenement_upsert.md

```text
21: Le service charge d'abord les refs cibles (`Teams`, `Players`, `EventTypes`, `EventTypeDetails`, `Games`) puis les evenements amont depuis :
23: - `TableEvenement0`
46: - `EventTypeDetailID`
66: - metier (`EventTypeID`, `EventTypeDetailID`, `GameID`, `TeamID`, `PlayerID`, `Period`, `Time`, `ParentEventID`, `IsActive`, `SyncKey`)
```

## syncstatsdataservice/src/SyncStatsDataService.Linux/Core/LinuxEtlApplication.cs

```text
92: new EventTypeDetailSyncService(),
```

## syncstatsdataservice/src/SyncStatsDataService.Linux/LISEZ_MOI.md

```text
13: - Services portes: `Sport.Sync`, `Reaction.Sync`, `EventType.Sync`, `EventTypeDetail.Sync`, `League.Sync`, `Location.Sync`, `Position.Sync`, `Player.Sync`, `Team.Sync`, `LeagueTeam.Sync`, `Roster.Sync`, `SeasonType.Sync`, `Season.Sync`, `Game.Sync`, `Presence.Sync`, `Event.Sync`, `EventVideo.Sync`, `ImageProcess.Sync`.
```

## syncstatsdataservice/src/SyncStatsDataService.Linux/Services/EventSyncService.cs

```text
32: var eventTypeDetailsBySyncKey = await LoadLookupAsync(sqlConn, schema, "EventTypeDetails", "EventTypeDetailID");
71: eventTypeDetailsBySyncKey,
104: EventTypeDetailID = @eventTypeDetailID,
116: SqlRuntime.Add(cmd, "@eventTypeDetailID", row.EventTypeDetailID);
135: (Period, Time, ParentEventID, EventTypeID, EventTypeDetailID, GameID, TeamID, PlayerID, IsActive, SyncKey, CreatedBy, CreatedAt, UpdatedBy, UpdatedAt)
137: (@period, @time, @parentEventID, @eventTypeID, @eventTypeDetailID, @gameID, @teamID, @playerID, @isActive, @syncKey, @createdBy, @createdAt, @updatedBy, @updatedAt)";
142: SqlRuntime.Add(cmd, "@eventTypeDetailID", row.EventTypeDetailID);
241: SELECT e.EventID, e.SyncKey, e.IsActive, e.Time, e.Period, e.GameID, e.EventTypeID, e.EventTypeDetailID, e.TeamID, e.PlayerID, e.ParentEventID,
262: EventTypeDetailID = reader.IsDBNull(7) ? null : reader.GetInt32(7),
317: FROM TableEvenement0
329: EventTypeDetailSyncKey = $"{ToStringInvariant(reader.GetValue(2))}-{ToStringInvariant(reader.GetValue(3))}",
372: EventTypeDetailSyncKey = string.Empty,
391: IReadOnlyDictionary<string, int> eventTypeDetailsBySyncKey,
412: eventTypeDetailsBySyncKey.TryGetValue(x.EventTypeDetailSyncKey, out var detailId);
421: EventTypeDetailID = detailId == 0 ? null : detailId,
483: EventTypeDetailID = row.EventTypeDetailID,
505: || current.EventTypeDetailID != desired.EventTypeDetailID
596: public required string EventTypeDetailSyncKey { get; init; }
608: public int? EventTypeDetailID { get; init; }
627: public int? EventTypeDetailID { get; init; }
642: public int? EventTypeDetailID { get; init; }
```

## syncstatsdataservice/src/SyncStatsDataService.Linux/Services/EventTypeDetailSyncService.cs

```text
10: public sealed class EventTypeDetailSyncService : IEtlService
12: public string Name => "EventTypeDetail.Sync";
36: Console.WriteLine($"[EventTypeDetail.Sync] desired={desired.Count} update={toUpdate.Count} insert={toInsert.Count}");
50: UPDATE [{schema}].[EventTypeDetails]
73: INSERT INTO [{schema}].[EventTypeDetails]
103: FROM [{schema}].[EventTypeDetails]
```

## syncstatsdataservice/src/SyncStatsDataService.Linux/Services/EventTypeSyncService.cs

```text
205: using (var cmd = new MySqlCommand("SELECT code FROM TableEvenement0", myConn))
```

## syncstatsref/documentation/architecture/champs_metier_historiques.md

```text
14: - `EventTypeDetailID` (cle primaire technique)
20: La seule source autorisee est : `EventType.Code` ou `EventTypeDetail.Code`
36: | `subcode` | evenement (payload)    | Sous-code Legacy (detail ou periode)       | `EventTypeDetailID`             |
43: `EventTypeDetail.Code` dans la base locale.
63: 1. Si EventTypeDetailID present et non-nul :
64: → chercher EventTypeDetail en base locale
97: 2. Ne jamais deriver `subcode` depuis `EventTypeDetailID`
```

## syncstatsref/syncstatsref/README.md

```text
103: - `GET/POST {adresse}/api/getEventTypeDetail.php`
```

## syncstatsref/syncstatsref/app/src/main/java/com/syncstats/syncstatslib/ContratSyncstats.java

```text
282: public static final String DATABASE_TABLE_EV = "TableEvenement";
```

## syncstatsref/syncstatsref/app/src/main/java/com/syncstats/syncstatslib/EventType.java

```text
45: private ArrayList<EventType> eventTypeDetails;
61: eventTypeDetails = new ArrayList<EventType>();
70: eventTypeDetails = new ArrayList<EventType>();
108: eventTypeDetails = new ArrayList<EventType>();
162: eventTypeDetails.add(new EventType( cTest1.getInt(cTest1.getColumnIndex(ContratSyncstats.EVENTTYPEID)),mProvider));
322: public ArrayList<EventType> getEventTypeDetails(){
323: return eventTypeDetails;
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/adapters/EventAdapter.kt

```text
111: val motifId = mEvent.evenementParent.evenement.EventTypeDetailID
175: parent.EventTypeDetailID,
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/adapters/MotifAdapter.kt

```text
17: import hockey.ref.data.EventTypeDetail
26: class MotifAdapter(var mContext: Context, private var items: List<EventTypeDetail>) : RecyclerView.Adapter<MotifAdapter.ViewHolder>() {
53: fun updateList(motifs: List<EventTypeDetail>) {
66: val mMotif : EventTypeDetail = items.get(position)!!
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/adapters/SyncAdapter.kt

```text
190: EventTypeRepository(SyncstatsDatabase.getInstance(mContext).eventTypeDao(),SyncstatsDatabase.getInstance(mContext).eventTypeDetailDao(),SyncstatsDatabase.getInstance(mContext).camActionTemplateDao())
199: syncstatsDatabase.eventTypeDetailDao(), syncstatsDatabase.joueurDao(),
786: getEventTypeDetails(adresse.plus("/api/getEventTypeDetail.php"))
814: // getCamActionTemplate) / getEventTypeDetail ont ete deplaces dans le garde
1946: fun getEventTypeDetails(url: String) {
1957: Log.v(TAG, "Sync: reponse EventTypeDetail")
1958: Log.w(TAG, "Sync: reponse EventTypeDetail" + e.message)
1959: Log.e(TAG, "failed EventTypeDetail", e)
1965: Log.v(TAG, "Sync: reponse EventTypeDetail" + response.networkResponse)
1968: Log.v(TAG, "Sync: reponse EventTypeDetail")
1969: Log.v(TAG, "Sync: reponse EventTypeDetail")
1972: val listType = object : TypeToken<List<EventTypeDetail>>() {}.type
1973: val listeEventTypeDetail: List<EventTypeDetail> = gson.fromJson(repSite.toString(), listType)
1974: listeEventTypeDetail.forEach(){
1977: Log.d(TAG, "Retour a EventTypeDetail: " + repSite);
1979: Log.e(TAG, "Erreur de JSON dans EventTypeDetail".plus(e.message))
1982: Log.e(TAG, "Erreur Autre exception dans EventTypeDetail".plus(e.message))
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/Evenement.kt

```text
23: var EventTypeDetailID: Int? = 0,
46: EventTypeDetailID: Int? ,
67: this.EventTypeDetailID=EventTypeDetailID
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/EvenementRepository.kt

```text
40: class EvenementRepository @Inject constructor(private val app: Application, val evenementDao: EvenementDao, val eventTypeDao: EventTypeDao, val eventTypeDetailDao: EventTypeDetailDao, val joueurDao: JoueurDao, val equipeDao: EquipeDao, val matchDao: MatchDao){
47: val eventTypeDetailId: Int? = null,
97: val tableEvenementVide = evenementDao.getNombreEvenements() == 0
100: tableEvenementVide
202: EventTypeDetailID = entree.eventTypeDetailId,
424: "eventTypeId=${evt.EventTypeID} eventTypeDetailId=${evt.EventTypeDetailID} " +
449: if (evt.EventTypeDetailID != null) {
450: item.put("EventTypeDetailID", evt.EventTypeDetailID)
452: item.put("EventTypeDetailID", JSONObject.NULL)
460: "detailId=${evt.EventTypeDetailID} isActive=${evt.IsActive}"
464: "[$LOG_SESSION] payloadEvenement: id=${evt.id} telID=$telID deviceInstanceId=$deviceInstanceId eventType=${evt.EventTypeID} code=$code subcode=$subCode period=${evt.Period} relativeTime=${evt.RelativeTime} detailIdLocal=${evt.EventTypeDetailID} detailIdPayload=${item.opt("EventTypeDetailID")}"
535: val detail = evt.EventTypeDetailID?.let { eventTypeDetailDao.getSimpleEventTypeDetail(it) }
537: return LegacyCodeResult.Resolved(detail.Code, "EventTypeDetail(id=${evt.EventTypeDetailID})")
540: if (evt.EventTypeDetailID != null && evt.EventTypeDetailID != 0) {
544: "eventTypeDetailId=${evt.EventTypeDetailID} matchId=${evt.GameLocalID} " +
545: "raison=EventTypeDetailID present mais absent en base locale"
548: "EventTypeDetailID=${evt.EventTypeDetailID} reference mais absent en base locale"
560: "eventTypeDetailId=${evt.EventTypeDetailID} matchId=${evt.GameLocalID} " +
569: val detail = evt.EventTypeDetailID?.let { eventTypeDetailDao.getSimpleEventTypeDetail(it) }
649: EventTypeDetailID = null,
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/EventTypeDetail.kt

```text
17: @Entity(tableName = "eventtypedetail_table")
18: data class EventTypeDetail(
21: var EventTypeDetailId: Int = 0,
47: this.EventTypeDetailId=EventTypeDetailId
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/EventTypeDetailDao.kt

```text
7: interface EventTypeDetailDao {
10: fun insert(eventTypeDetail: EventTypeDetail)
13: fun update(eventTypeDetail: EventTypeDetail)
16: fun delete(eventTypeDetail: EventTypeDetail)
18: @Query("DELETE FROM eventtypedetail_table")
19: fun deleteAllEventTypeDetails()
21: @Query("SELECT * FROM eventtypedetail_table WHERE EventTypeDetailId=:id ")
22: fun getEventTypeDetail(id: Int): LiveData<EventTypeDetail>
24: @Query("SELECT * FROM eventtypedetail_table WHERE EventTypeDetailId=:id ")
25: fun getSimpleEventTypeDetail(id: Int): EventTypeDetail?
27: @Query("SELECT * FROM eventtypedetail_table")
28: fun getAllEventTypeDetails() : LiveData<List<EventTypeDetail>>
30: @Query("SELECT * FROM eventtypedetail_table where Code=:code")
31: fun getAllEventTypeDetails(code: Int) : LiveData<List<EventTypeDetail>>
33: @Query("SELECT * FROM eventtypedetail_table WHERE Code=:code ORDER BY Subcode ASC, EventTypeDetailId ASC")
34: suspend fun getDetailsByCode(code: Int): List<EventTypeDetail>
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/EventTypeRepository.kt

```text
16: class EventTypeRepository @Inject constructor(val eventTypeDao: EventTypeDao, val eventTypeDetailDao: EventTypeDetailDao, val camActionTemplateDao: CamActionTemplateDao){
62: fun insert(eventTypeDetail: EventTypeDetail) {
64: eventTypeDetailDao.insert(eventTypeDetail)
68: fun delete(eventTypeDetail: EventTypeDetail) {
70: eventTypeDetailDao.delete(eventTypeDetail)
74: fun deleteAllEventTypeDetails() {
76: eventTypeDetailDao.deleteAllEventTypeDetails()
80: fun update(eventTypeDetail: EventTypeDetail) {
82: eventTypeDetailDao.update(eventTypeDetail)
87: fun getEventTypeDetail(eventTypeDetailId : Int): LiveData<EventTypeDetail>{
88: return eventTypeDetailDao.getEventTypeDetail(eventTypeDetailId)
90: fun getSimpleEventTypeDetail(eventTypeDetailId : Int): EventTypeDetail?{
91: return eventTypeDetailDao.getSimpleEventTypeDetail(eventTypeDetailId)
97: fun getAllEventTypeDetails(): LiveData<List<EventTypeDetail>>{
98: return eventTypeDetailDao.getAllEventTypeDetails()
100: fun getAllMotifPunitions(): LiveData<List<EventTypeDetail>>{
101: return eventTypeDetailDao.getAllEventTypeDetails(4)
108: suspend fun getDetailsByCode(code: Int): List<EventTypeDetail> {
109: return eventTypeDetailDao.getDetailsByCode(code)
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/MatchRepository.kt

```text
1604: EventTypeDetailID = resolvePeriodeDetailId(periode),
2118: EventTypeDetailID = resolveMatchStateDetailId(subCode),
2713: EventTypeDetailID = null,
2817: EventTypeDetailID = null,
2972: "matchId=- eventId=- eventTypeId=13 eventTypeDetailId=- legacyCode=n/a(clip) " +
2983: "eventTypeDetailId=${clip.EventTypeDetailID} legacyCode=n/a(clip via upsertClips.php) " +
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/data/SyncstatsDatabase.kt

```text
13: @Database(entities = [TransitionBackend::class, Video::class, Match::class, Ligue::class, Equipe::class, Evenement::class, EventType::class, EventTypeDetail::class, CamActionTemplate::class, Joueur::class, Appareil::class, MatchAppareilCrossRef::class, Presence::class, Position::class, Plateau::class, AbonJoueurEquipe::class, AbonJoueurLigue::class, AbonEquipeLigue::class, PresenceEnAttente::class, MatchEnAttente::class], version = 53, exportSchema = false)
25: abstract fun eventTypeDetailDao() : EventTypeDetailDao
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/di/DatabaseModule.kt

```text
20: import hockey.ref.data.EventTypeDetailDao
110: fun provideEventTypeDetailDao(syncstatsDatabase: SyncstatsDatabase): EventTypeDetailDao {
111: return syncstatsDatabase.eventTypeDetailDao()
138: eventTypeDetailDao: EventTypeDetailDao,
141: return EventTypeRepository(eventTypeDao, eventTypeDetailDao, camActionTemplateDao)
150: eventTypeDetailDao: EventTypeDetailDao,
159: eventTypeDetailDao,
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/ui/activitematch/ActiviteMatchViewModel.kt

```text
964: EventTypeDetailID =  null,
1410: EventTypeDetailID = null,
1468: EventTypeDetailID = null,
2282: when(EC.evenementParent.EventTypeDetailID){
2291: if (EC.evenementParent.EventTypeDetailID == 10) {
2297: if (EC.evenementParent.EventTypeDetailID == 10) {
2347: EventTypeDetailID = null,
2393: evt.EventTypeDetailID = when(statut){
2399: Log.d(TAG, "Fusillade statut map eventId=${evt.id} detail=${evt.EventTypeDetailID} (10=reussi, 9=manque/arret, null=a_venir)")
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/ui/activitematch/ListeJoueursViewModel.kt

```text
577: EventTypeDetailID=null ,
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/ui/activitematch/ListeMotifsFragment.kt

```text
22: import hockey.ref.data.EventTypeDetail
123: override fun onMotifItemClick(motif: EventTypeDetail) {
134: fun onMotifItemClick(motif: EventTypeDetail)
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/ui/activitematch/ModeGeneriqueFlowRoomViewModel.kt

```text
23: import hockey.ref.data.EventTypeDetail
143: val eventTypeDetailId = evenement.eventType.eventTypeDetailId
148: eventTypeDetailId = eventTypeDetailId,
171: detailsRoom: List<EventTypeDetail>,
180: id = detail.EventTypeDetailId,
186: eventTypeDetailId = detail.EventTypeDetailId,
198: eventTypeDetailId = null,
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/ui/activitematch/ModeGeneriqueFlowViewModel.kt

```text
16: val eventTypeDetailId: Int? = null,
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/ui/activitematch/PunitionViewModel.kt

```text
24: EventTypeRepository(SyncstatsDatabase.getInstance(app.applicationContext).eventTypeDao(),SyncstatsDatabase.getInstance(app.applicationContext).eventTypeDetailDao(),SyncstatsDatabase.getInstance(app.applicationContext).camActionTemplateDao())
30: SyncstatsDatabase.getInstance(app.applicationContext).eventTypeDetailDao(),
39: lateinit var allMotifs: LiveData<List<EventTypeDetail>>
48: private val _motif: MutableLiveData<EventTypeDetail?> = MutableLiveData()
49: val motif: LiveData<EventTypeDetail?>
89: fun setMotif(motif: EventTypeDetail) {
94: courant.evenementParent.evenement.EventTypeDetailID = motif.EventTypeDetailId
152: evenementParent.value?.EventTypeDetailID=_motif.value?.EventTypeDetailId
```

## syncstatsref/syncstatsref/app/src/main/kotlin/hockey/ref/utilities/EvenementIdempotence.kt

```text
10: private const val CLE_ETAT_TABLE_VIDE = "deviceInstanceId_tableEvenementVide"
13: fun obtenirDeviceInstanceId(context: Context, tableEvenementVide: Boolean): String {
22: .putBoolean(CLE_ETAT_TABLE_VIDE, tableEvenementVide)
24: Log.i(TAG, "Generation initiale du deviceInstanceId=$nouveau (tableVide=$tableEvenementVide)")
28: if (tableEvenementVide && !etatTableVide) {
38: if (!tableEvenementVide && etatTableVide) {
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/adapters/EventAdapterChronoTest.kt

```text
32: EvenementJoueur(Evenement(EventTypeID = 11, chrono = chrono, EventTypeDetailID = null), null)
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/adapters/EventAdapterTest.kt

```text
30: val evenement = Evenement(EventTypeID = 11, chrono = 0L, EventTypeDetailID = null)
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/adapters/MotifAdapterTest.kt

```text
8: import hockey.ref.data.EventTypeDetail
21: private lateinit var items: List<EventTypeDetail>
28: EventTypeDetail(
29: EventTypeDetailId = 1,
34: EventTypeDetail(
35: EventTypeDetailId = 2,
54: EventTypeDetail(
55: EventTypeDetailId = 3,
67: var clicked: EventTypeDetail? = null
69: override fun onMotifItemClick(motif: EventTypeDetail) {
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/adapters/SyncAdapterReferentielGateTest.kt

```text
10: * getEventTypeDetail). Test deterministe de la decision de rafraichissement, independant du
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/EvenementRepositoryTest.kt

```text
29: private lateinit var eventTypeDetailDao: EventTypeDetailDao
48: eventTypeDetailDao,
196: fun `resolveUploadCode - EventTypeDetailID present avec Code retourne code du detail`() {
197: val detail = EventTypeDetail(EventTypeDetailId = 10, Code = 4, Subcode = 2)
198: whenever(eventTypeDetailDao.getSimpleEventTypeDetail(10)).thenReturn(detail)
199: val evt = Evenement(id = 3, EventTypeID = 6, EventTypeDetailID = 10, chrono = 300L)
204: "Avec EventTypeDetail present, le resultat doit etre Resolved, recu $result"
210: assert(resolved.source.contains("EventTypeDetail")) {
211: "La source doit mentionner EventTypeDetail, recu ${resolved.source}"
216: fun `resolveUploadCode - EventTypeDetailID present mais absent en BD retourne Missing`() {
217: whenever(eventTypeDetailDao.getSimpleEventTypeDetail(55)).thenReturn(null)
218: val evt = Evenement(id = 4, EventTypeID = 6, EventTypeDetailID = 55, chrono = 400L)
223: "EventTypeDetailID reference mais absent en BD : doit etre Missing, pas $result. " +
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/EvenementTest.kt

```text
20: EventTypeDetailID = 4,
44: assertEquals(4, evenement.EventTypeDetailID)
70: EventTypeDetailID = 4,
92: assertEquals(4, evenement.EventTypeDetailID)
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/EventTypeDetailDaoTest.kt

```text
10: class EventTypeDetailDaoTest {
11: private val dao = mock<EventTypeDetailDao>()
12: private val sample = EventTypeDetail(
13: EventTypeDetailId = 1,
26: fun getAllEventTypeDetailsReturnsLiveData() {
28: whenever(dao.getAllEventTypeDetails()).thenReturn(data)
29: assertEquals(data, dao.getAllEventTypeDetails())
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/EventTypeDetailTest.kt

```text
9: class EventTypeDetailTest {
18: val eventTypeDetail = EventTypeDetail(
19: EventTypeDetailId = 1,
32: assertEquals(1, eventTypeDetail.EventTypeDetailId)
33: assertEquals(100, eventTypeDetail.Code)
34: assertEquals(10, eventTypeDetail.Subcode)
35: assertEquals("Test Description", eventTypeDetail.Description)
36: assertEquals(1.5F, eventTypeDetail.GameValue)
37: assertEquals(2.5F, eventTypeDetail.PlayerValue)
38: assertEquals(2, eventTypeDetail.SportID)
39: assertEquals("Tester", eventTypeDetail.CreatedBy)
40: assertEquals(123456789.0, eventTypeDetail.CreatedAt, 0.0)
41: assertEquals("Tester", eventTypeDetail.UpdatedBy)
42: assertEquals(987654321.0, eventTypeDetail.UpdatedAt, 0.0)
47: val eventTypeDetail = EventTypeDetail(
62: assertEquals(0, eventTypeDetail.EventTypeDetailId) // Default value
63: assertEquals(200, eventTypeDetail.Code)
64: assertEquals(20, eventTypeDetail.Subcode)
65: assertEquals("Another Test Description", eventTypeDetail.Description)
66: assertEquals(3.5F, eventTypeDetail.GameValue)
67: assertEquals(4.5F, eventTypeDetail.PlayerValue)
68: assertEquals(3, eventTypeDetail.SportID)
69: assertEquals("Another Tester", eventTypeDetail.CreatedBy)
70: assertEquals(223456789.0, eventTypeDetail.CreatedAt, 0.0)
71: assertEquals("Another Tester", eventTypeDetail.UpdatedBy)
72: assertEquals(887654321.0, eventTypeDetail.UpdatedAt, 0.0)
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/EventTypeRepositoryTest.kt

```text
28: private lateinit var eventTypeDetailDao: EventTypeDetailDao
37: repository = EventTypeRepository(eventTypeDao, eventTypeDetailDao, camActionTemplateDao)
94: fun `insert eventTypeDetail calls dao insert`() = runTest {
95: val eventTypeDetail = mock<EventTypeDetail>()
96: repository.insert(eventTypeDetail)
97: verify(eventTypeDetailDao, timeout(1000)).insert(eventTypeDetail)
101: fun `delete eventTypeDetail calls dao delete`() = runTest {
102: val eventTypeDetail = mock<EventTypeDetail>()
103: repository.delete(eventTypeDetail)
104: verify(eventTypeDetailDao, timeout(1000)).delete(eventTypeDetail)
108: fun `deleteAllEventTypeDetails calls dao deleteAllEventTypeDetails`() = runTest {
109: repository.deleteAllEventTypeDetails()
110: verify(eventTypeDetailDao, timeout(1000)).deleteAllEventTypeDetails()
114: fun `update eventTypeDetail calls dao update`() = runTest {
115: val eventTypeDetail = mock<EventTypeDetail>()
116: repository.update(eventTypeDetail)
117: verify(eventTypeDetailDao, timeout(1000)).update(eventTypeDetail)
121: fun `getEventTypeDetail returns LiveData from dao`() {
122: val eventTypeDetailId = 1
123: val liveData = MutableLiveData<EventTypeDetail>()
124: whenever(eventTypeDetailDao.getEventTypeDetail(eventTypeDetailId)).thenReturn(liveData)
125: val result = repository.getEventTypeDetail(eventTypeDetailId)
130: fun `getSimpleEventTypeDetail returns EventTypeDetail from dao`() {
131: val eventTypeDetailId = 1
132: val eventTypeDetail = mock<EventTypeDetail>()
133: whenever(eventTypeDetailDao.getSimpleEventTypeDetail(eventTypeDetailId)).thenReturn(eventTypeDetail)
134: val result = repository.getSimpleEventTypeDetail(eventTypeDetailId)
135: Assert.assertEquals(eventTypeDetail, result)
139: fun `getAllEventTypeDetails returns LiveData from dao`() {
140: val liveData = MutableLiveData<List<EventTypeDetail>>()
141: whenever(eventTypeDetailDao.getAllEventTypeDetails()).thenReturn(liveData)
142: val result = repository.getAllEventTypeDetails()
148: val liveData = MutableLiveData<List<EventTypeDetail>>()
149: whenever(eventTypeDetailDao.getAllEventTypeDetails(4)).thenReturn(liveData)
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/SyncstatsDatabaseTest.kt

```text
91: fun testEventTypeDetailDao() {
92: val eventTypeDetailDao = database.eventTypeDetailDao()
93: assertNotNull(eventTypeDetailDao)
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/TransitionMatchSyncTest.kt

```text
73: base.eventTypeDetailDao().insert(EventTypeDetail(EventTypeDetailId = 5, Code = 10, Subcode = 0))
74: base.eventTypeDetailDao().insert(EventTypeDetail(EventTypeDetailId = 4, Code = 10, Subcode = 10))
88: base.eventTypeDetailDao(), base.joueurDao(), base.equipeDao(), base.matchDao())
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/data/UpsertVideReseauTest.kt

```text
38: private lateinit var eventTypeDetailDao: EventTypeDetailDao
62: eventTypeDetailDao = mock(EventTypeDetailDao::class.java)
75: app, evenementDao, eventTypeDao, eventTypeDetailDao, joueurDao, equipeDao, matchDao
103: EventTypeDetailID = null, EventComId = null
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/di/DatabaseModuleTest.kt

```text
133: fun testProvideEventTypeDetailDao() {
134: `when`(mockSyncstatsDatabase.eventTypeDetailDao()).thenReturn(mock())
135: databaseModule.provideEventTypeDetailDao(mockSyncstatsDatabase)
136: verify(mockSyncstatsDatabase).eventTypeDetailDao()
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/ui/activitematch/ListeMotifsFragmentTest.kt

```text
6: import hockey.ref.data.EventTypeDetail
35: MutableLiveData(listOf(EventTypeDetail(Description = "Motif1")))
79: val motif = EventTypeDetail(Description = "Test Motif")
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/ui/activitematch/ModeGeneriqueFlowRoomViewModelTest.kt

```text
8: import hockey.ref.data.EventTypeDetail
88: eventTypeDetailId = 101
174: eventTypeDetailId: Int? = null,
183: eventTypeDetailId = eventTypeDetailId,
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/ui/activitematch/PunitionFragmentTest.kt

```text
10: import hockey.ref.data.EventTypeDetail
51: whenever(mockPunitionViewModel.motif).thenReturn(MutableLiveData<EventTypeDetail?>())
```

## syncstatsref/syncstatsref/app/src/test/kotlin/hockey/ref/ui/activitematch/PunitionViewModelTest.kt

```text
7: import hockey.ref.data.EventTypeDetail
87: val motif = EventTypeDetail(EventTypeDetailId = 1)
126: val eventTypeDetail = EventTypeDetail(EventTypeDetailId = 1)
127: punitionViewModel.setMotif(eventTypeDetail)
```

## syncstatsref/syncstatsref/context.md

```text
44: Pour certains types, un détail supplémentaire est requis (par exemple le genre de punition ou la réussite d’un tir en fusillade). Ces informations se trouvent dans `EventTypeDetail` :
46: - `EventTypeDetailId` (clé primaire)
50: Un `Evenement` peut référencer ce détail avec `EventTypeDetailID` lorsque c’est pertinent.
57: Legacy** lu **exclusivement** depuis `EventType.Code` ou `EventTypeDetail.Code`
62: - `EventTypeDetailID`
```

## syncstatsref/syncstatsref/documentation/architecture/analyse_charge_reseau_syncstatref.md

```text
29: `getArenas`, `getPositions`, `getEventType`, `getCamActionTemplate`, `getEventTypeDetail`,
132: | `/api/getEventTypeDetail.php` | POST | `SyncAdapter.getEventTypeDetails` | Boucle B `syncPrincipal` | **~4/min** | **P** | (vide) | ∞ | aucun | oui | **C/F** référentiel |
214: `CAT`=getCamActionTemplate · `ETD`=getEventTypeDetail · `UE`=upsertEvenements ·
326: | `enregistreStatutRemote`, `getAppareilsLies`, `getArenas`, `getPositions`, `getEventType`, `getCamActionTemplate`, `getEventTypeDetail`, `upsertEvenements`, `upsertClips`, `syncInfoComptes` | **aucun backoff, aucune détection de code** — `onFailure`/non-2xx ⇒ log + `call.cancel()`, cycle suivant identique | idem | idem | idem | idem |
359: | **C. Référentiel** | `getArenas`, `getPositions`, `getEventType`, `getEventTypeDetail`, `getCamActionTemplate`, `getLigueDeUser`, `getMatchsAVenir` | **plusieurs minutes** ; ne change pas pendant un match |
370: | **Référentiel re-téléchargé toutes les 15 s** (POS, ET, CAT, ETD, ARN, SIC) — ~24 req/min | **FORT** | Faible (données quasi-statiques) | `SyncAdapter.getPositions/getEventTypes/getEventTypeDetails`, `PlateauRepository.getPlateaux` sans cache/gate `[CODE]` |
405: `getArenas.php`, `getPositions.php`, `getEventType.php`, `getEventTypeDetail.php`,
434: `getPositions`+`getEventType`+`getEventTypeDetail` **groupé toutes les 15 s**.
```

## syncstatsref/syncstatsref/documentation/architecture/implementation_reduction_charge_reseau_syncstatref_lots_1_2.md

```text
23: - `getPositions` / `getEventTypes` (+ cascade `getCamActionTemplate`) / `getEventTypeDetails`
74: | `getEventTypeDetail.php` | à chaque cycle 15 s | idem |
94: `ARN`=getArenas `POS`=getPositions `ET`=getEventType `CAT`=getCamActionTemplate `ETD`=getEventTypeDetail
```

## syncstatsref/syncstatsref/documentation/architecture/plan_reduction_charge_reseau_syncstatref.md

```text
33: `getEventTypeDetail`, `getArenas`) sont **rechargés inconditionnellement toutes les 15 s**
145: │             └─ getEventTypeDetail.php                         [INCONDITIONNEL]
151: `getEventTypeDetail`.
173: | `getEventTypeDetail` | Systématique | quasi-statique | minutes/jamais | 4 | Référentiel |
192: `getEventTypeDetail`, `getArenas`) — réponses aux 9 questions de l'Axe 3 :
205: `getEventType`/`getEventTypeDetail`→`eventtypeRepository.insert`,
306: `getPositions`, `getEventType`, `getCamActionTemplate`, `getEventTypeDetail`,
387: | `getEventTypeDetail` gated | 4 | ~0,1 | ~3,9 | | faible |
474: `getEventType`(+cascade `getCamActionTemplate`), `getEventTypeDetail`, `getArenas` ;
```

## syncstatsref/syncstatsref/outils/design/donnees_fictives.sql

```text
24: INSERT OR REPLACE INTO eventtypedetail_table VALUES(99001,4,1,'{"fr":"Accrochage","en":"Hooking"}',NULL,NULL,1,'test',0,'test',0);
25: INSERT OR REPLACE INTO eventtypedetail_table VALUES(99002,4,2,'{"fr":"Baton eleve","en":"High-sticking"}',NULL,NULL,1,'test',0,'test',0);
26: INSERT OR REPLACE INTO eventtypedetail_table VALUES(99003,4,3,'{"fr":"Retenue","en":"Holding"}',NULL,NULL,1,'test',0,'test',0);
```

## syncstatsref/syncstatsref/syncStatsLibrary/src/main/java/com/syncstats/syncstatslib/ContratSyncstats.java

```text
282: public static final String DATABASE_TABLE_EV = "TableEvenement";
```

## syncstatsref/syncstatsref/syncStatsLibrary/src/main/java/com/syncstats/syncstatslib/EventType.java

```text
45: private ArrayList<EventType> eventTypeDetails;
61: eventTypeDetails = new ArrayList<EventType>();
70: eventTypeDetails = new ArrayList<EventType>();
108: eventTypeDetails = new ArrayList<EventType>();
162: eventTypeDetails.add(new EventType( cTest1.getInt(cTest1.getColumnIndex(ContratSyncstats.EVENTTYPEID)),mProvider));
322: public ArrayList<EventType> getEventTypeDetails(){
323: return eventTypeDetails;
```

## tests/cas-utilisation/CU-001_flux_legacy_traiteSync.md

```text
37: 4. Les événements sont insérés ou mis à jour dans `TableEvenement0` selon leur état (`es`).
77: - Vérifier qu’un but envoyé via `traiteSync` crée bien un enregistrement dans `TableEvenement0`.
```

## tests/cas-utilisation/CU-002_flux_api_moderne.md

```text
37: 3. L’événement est inséré ou mis à jour dans `TableEvenement0`.
```

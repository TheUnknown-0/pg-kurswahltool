# Changelog

Neue Einträge oben. Format: `## Version – Datum`, darunter Stichpunkte mit `- `.
Bei jeder Änderung auf `main` die Nummer in `VERSION` erhöhen (Fehlerbehebung 1.0.1, neue Funktion 1.1.0),
sonst merken die laufenden Installationen nichts vom Update.

## 1.19.0 – 2026-12-21

- Neue Kontorolle „nur Feedback“ (Einstellungen → Konten für den Admin-Bereich): Das Konto sieht ausschließlich die Feedbackliste, landet nach der Anmeldung direkt dort und kann Feedback als erledigt markieren oder wieder öffnen. Löschen und Absender aufdecken bleiben Konten mit Vollzugriff vorbehalten; alle anderen Admin-Seiten, Schülerdaten und Exporte sind gesperrt
- Für Feedbackkonten gelten dieselben Regeln wie für Admin-Konten: Passwort mindestens 12 Zeichen, Ablauf nach 100 Tagen, Anmeldung und Aktionen im Protokoll
- Feedbackseite: Statt „die Schule sieht“ steht dort jetzt „wer das Feedback bearbeitet“, weil das nicht mehr nur Admins sind

## 1.18.0 – 2026-12-21

- Neu: Feedback. Angemeldete Schüler finden im Planer den Knopf „Feedback“ (Admin- und Lesekonten unter Admin → Feedback → „Selbst Feedback geben“) und schicken Ideen, Fehler oder Lob mit ihrem Namen oder anonym. Unten auf der Seite sehen sie ihr bisheriges Feedback mit Status
- Anonymes Feedback: Das Konto wird trotzdem gespeichert, damit Missbrauch verfolgt werden kann, aber nicht angezeigt. Das steht auf der Feedbackseite. Ein Konto mit Vollzugriff kann den Absender nur mit Begründung aufdecken; Grund und Admin stehen im Protokoll, der Eintrag ist danach als „aufgedeckt“ gekennzeichnet. Nach der Löschfrist für Protokolle (`LOG_RETENTION_DAYS`) wird die Verbindung zum Konto gelöscht
- Neuer Reiter „Feedback“ im Admin-Bereich mit Zähler für neues Feedback, Filter offen/erledigt/alle, „erledigt“ und Löschen. Lesekonten sehen die Liste, ändern aber nichts
- Höchstens 5 Feedbacks pro Stunde und 20 pro Tag und Konto; Vorführkonten können kein Feedback geben
- Ausfüllhilfe der Datenschutzseite um das Feedback ergänzt

## 1.17.0 – 2026-12-21

- Neu: Danksagung unten auf der Startseite, den anderen öffentlichen Seiten und der Anmeldung. Unter Einstellungen → Danksagung lassen sich beliebig viele Unterstützer eintragen, jeweils mit kleinem Logo, Name, kurzem Text und freiwilligem Link; Überschrift und Reihenfolge sind einstellbar. Ohne Einträge erscheint nichts
- Logos: PNG, JPEG, GIF oder WebP bis 512 KB (kein SVG). Sie liegen in der Datenbank und sind damit in der täglichen Sicherung enthalten

## 1.16.0 – 2026-12-17

- Admin- und Lesekonten müssen ihr Passwort alle 100 Tage ändern. Ist es älter, führt die nächste Anmeldung zur Passwortseite, und bis zum Wechsel ist der Admin-Bereich gesperrt. In den letzten 14 Tagen weist die Anmeldung auf den Ablauf hin
- Das Passwort aus der `.env` (`ADMIN_PASSWORD`) ist nur noch ein Startpasswort: Die erste Anmeldung verlangt ein eigenes, danach ist das Startpasswort ungültig und lässt sich auch nicht wieder als eigenes Passwort wählen
- Neues Skript `bin/reset-admin.sh` (im Container `php bin/reset-admin.php`): stellt das Startpasswort wieder her, meldet das Konto überall ab und hebt eine Anmeldesperre auf. Es läuft nur auf der Kommandozeile des Servers und steht danach im Protokoll. `create-admin.php --reset` ruft dasselbe auf
- Nach dem Update müssen alle Admin- und Lesekonten bei der nächsten Anmeldung einmal ein neues Passwort wählen; laufende Sitzungen dieser Konten werden dafür beendet
- Einstellungen: Die Liste der Admin-Konten zeigt, wie lange jedes Passwort noch gilt
- Fehler behoben: Lesekonten sahen das Formular zum Ändern des eigenen Passworts nicht

## 1.15.2 – 2026-12-17

- Assistent: Ist Geschichte das durchgängige Fach im Aufgabenfeld II, stehen neben Politikwissenschaft (Q3 und Q4) jetzt auch Geografie und Philosophie in allen vier Halbjahren zur Wahl. Bisher bot der Assistent nur Politikwissenschaft an, obwohl § 25 Abs. 3 VO-GO beide Wege zulässt. Die Prüfung im Ankreuzmodus war schon richtig
- Regeltests um diese Fälle ergänzt

## 1.15.1 – 2026-12-11

- Planer: Die Angabe zum Auslandsjahr ist Pflicht. Ohne Antwort (oder bei Ja ohne gültige E-Mail-Adresse) zeigt die Prüfung einen Fehler, und „Wahl abgeben“ springt zum Feld statt abzugeben

## 1.15.0 – 2026-12-11

- Präsentation: In der Übersicht lässt sich jede Folie ein- und ausblenden (je Fassung). Ausgeblendete Folien werden beim Vortrag übersprungen und nicht gedruckt; die Auswahl wird mit den Angaben gespeichert
- Referentenansicht: Die Vorschau „Publikum sieht“ lässt sich an der Ecke oben links größer und kleiner ziehen, die Größe bleibt gespeichert
- Planer: Der Assistent füllt nicht mehr selbst auf 40 Kurse und 66 Jahreswochenstunden auf. Die Zusammenfassung und die Meldung nach „Übernehmen“ sagen, wie viel fehlt und dass das Auffüllen im Ankreuzmodus geschieht
- Planer: Neue Frage „Planst du ein Auslandsjahr?“ im Ankreuzmodus und im Assistenten; bei Ja wird eine E-Mail-Adresse für Rückfragen abgefragt. Die Statistik zeigt die Zahlen und die Liste mit Name, Klasse und E-Mail-Adresse

## 1.14.1 – 2026-12-08

- Admin-Bereich: Eingabefelder, Auswahllisten, Datumsfelder und Knöpfe sind in einer Reihe gleich hoch (z. B. beim Anlegen von Schüler-, Admin- und Vorführkonten, Filter, Termine)

## 1.14.0 – 2026-12-08

- Präsentation: Sprechernotizen als kurze Stichpunkte statt Fließtext (Referentenansicht, Notizen-Leiste, Lesemodus)
- Referentenansicht: eigene Stichpunkte je Folie hinzufügen und löschen (gespeichert in diesem Browser, erscheinen auch in der Notizen-Leiste)
- Referentenansicht: unten rechts eine kleine Vorschau der Folie, die das Publikum gerade sieht

## 1.13.3 – 2026-12-08

- Präsentation: Alle Knöpfe der oberen Leiste und der Angaben (Drucken, Umschalter, „Fertig“) sind gleich hoch
- Präsentation: Beispiel-Knöpfe auf den Folien „Probieren Sie es aus“ und „Rechner“ sind gleich breit und gleich hoch

## 1.13.2 – 2026-12-08

- Präsentation: Aufzählungsringe richten sich an der Schrift aus und stehen jetzt auf Höhe der Textmitte
- Präsentation: Tabellen scrollen in der Vorführung nie; die Tabelle „Präsentation oder Lernleistung“ ist kompakter und passt ohne Scrollen auf die Folie
- Präsentation: „Klasse 9“, „40 %“ und „§ 44“ werden nicht mehr auseinandergerissen

## 1.13.1 – 2026-12-08

- Präsentation: Aufzählungspunkte (Ringe) sitzen mittig zur ersten Textzeile, einzelne Wörter rutschen nicht mehr allein in eine neue Zeile

## 1.13.0 – 2026-12-07

- Datenschutzseite: zeigt nur noch den Text, den die Schule unter Einstellungen selbst einträgt (Absätze, Überschriften mit „## “, Aufzählungen mit „- “, Links), dazu den Impressum-Link. Ohne Text steht dort nur ein Hinweis
- Bisher eingetragene Kontaktangaben werden zum Anfang des neuen Textes
- Ausfüllhilfe in den Einstellungen: was der Planer speichert und wann er löscht

## 1.12.4 – 2026-12-07

- Vorführkonto: Schüler-ID beim Anlegen angeben (Vorgabe 1234567), sie steht im Planer und im Kurswahlformular. Bestehende Vorführkonten bekommen die Beispielnummer

## 1.12.3 – 2026-12-06

- Schülerpasswörter: mindestens 5 Zeichen, sowohl selbst gewählt (bisher 8) als auch von der Schule vergeben, importiert oder für das Vorführkonto (bisher 4). Admin- und Lesekonten unverändert

## 1.12.2 – 2026-12-06

- Pflicht zum Passwortwechsel beim ersten Anmelden entfernt (Schüler, Admin- und Lesekonten); die Einstellung dazu entfällt
- LUSD-Export als ZIP (1.12.0) zurückgenommen: Der Formular-Export bleibt beim 7z-Archiv

## 1.12.1 – 2026-12-06

- Intern: Fachdaten (Name, Aufgabenfeld, Hinweis) nur noch in `public/assets/kursangebot.js`; Planer, Pflichtkurse und Kursangebotsseite lesen sie von dort
- Intern: AdminController aufgeteilt in Übersicht, Schülerkonten, PDFs und Einstellungen
- PHP-Tests (`php tests/run.php`) und GitHub Actions: PHP 8.2/8.3, Planer-Regeltests, Syntaxprüfung

## 1.12.0 – 2026-12-06

- Export für die Berliner LUSD: je Abiturjahrgang ein ZIP mit den ausgefüllten Fachwahlbögen, passend zum Fachwahl-Import der LUSD (Unterricht › Abiturplanung › Fachwahlexport/Import, dort ist nur .zip zulässig). Standard nur abgegebene Wahlen, wahlweise alle gespeicherten; Bögen ohne Wahl und Hinweisdateien kommen nicht ins ZIP

## 1.11.0 – 2026-12-06

- Betrieb: `bin/restore.sh` stellt eine Sicherung wieder her (Liste der Sicherungen, `--neueste`, Rückfrage, sichert vorher den aktuellen Stand, hält App und Worker an, entfernt auch später hinzugekommene Tabellen, Migrationen laufen beim Neustart)
- Jahrgänge: Archiv für Jahrgänge nach dem Abitur. Wahlen, Pflichtkurse und Kursangebot sind dann eingefroren; Ansehen, Export, Verlauf und Bestätigung bleiben möglich, Löschen auch. „Alle Wahlen neu prüfen“ und Sammel-Freischalten lassen archivierte Jahrgänge aus
- README: Abschnitt zum Wiederherstellen überarbeitet

## 1.10.1 – 2026-12-06

- Planer: Kurzhilfe mit häufigen Fragen (Rot und Orange, Speichern, Abgabe, Prüfcode, Ersatzwunsch, gesperrte Fächer) direkt im Planer
- Jahrgänge: Tabellen für Pflichtkurse, Kursangebot und Sport passen auch bei starkem Zoom und auf dem Handy ohne seitliches Scrollen
- Startseite und Hilfe: veralteten Hinweis auf den Kurswahlbogen im Lernraum ersetzt (Prüfcode und Bestätigung als PDF)

## 1.10.0 – 2026-12-06

- Statistik: Kombinationsmatrix je Halbjahr. Sie zeigt, wie viele Schüler zwei Kurse zugleich belegen (LK und GK getrennt); Kurse ohne gemeinsame Schüler können im selben Band liegen. Auch im CSV.
- Unsichere Kurse: Im Kursangebot lassen sich Fächer als „unsicher“ markieren. Wer sie wählt, gibt im Planer einen Ersatzwunsch an; die Statistik zählt die Ersatzwünsche, CSV und Abgabebestätigung enthalten sie.
- „Kurs kommt nicht zustande“ (Jahrgänge): nimmt den Kurs für die gewählten Halbjahre aus dem Angebot, zeigt allen Betroffenen beim nächsten Öffnen des Planers einen Hinweis (mit ihrem Ersatzwunsch) und öffnet ihre abgegebenen Wahlen wieder, nach Fristende mit Nachfrist.

## 1.9.0 – 2026-12-06

- Mehrere Konten für den Admin-Bereich (Einstellungen → „Konten für den Admin-Bereich“): Vollzugriff oder **nur lesen**. Lesekonten sehen Übersicht, Wahlen, Statistik und Protokoll und dürfen exportieren, aber nichts ändern. Neue Konten müssen ihr Startpasswort beim ersten Anmelden ändern.
- Passwortregeln: Schüler mindestens 8 Zeichen, Admin- und Lesekonten 12; abgelehnt werden der eigene Name oder Login, sehr häufige Passwörter und Passwörter aus nur wenigen verschiedenen Zeichen.
- Wahlweise müssen Schüler ein von der Schule vergebenes Passwort beim ersten Anmelden ändern (Einstellungen → „Anmeldung und Passwörter“).
- Abmelden nach Inaktivität, voreingestellt 60 Minuten (`SESSION_IDLE_MINUTES`). Eine ungespeicherte Änderung im Planer bleibt als Entwurf im Browser.
- „Auf allen anderen Geräten abmelden“ auf der Passwortseite. Ein Passwortwechsel und ein vom Admin gesetztes Passwort beenden alle älteren Sitzungen des Kontos; Admins können Admin- und Lesekonten überall abmelden.

## 1.8.0 – 2026-12-06

- Übersicht: Fortschritt je Klasse (gespeichert, abgegeben, mit Fehlern) mit Link zur Liste „noch nicht abgegeben“. Die Liste lässt sich je Klasse drucken oder als Text kopieren, z. B. für die Klassenleitung.
- Schülerliste: Filter nach Jahrgang und Klasse. Sammelaktionen für angehakte Schüler oder alle Treffer: Formulare (7z) oder Wahlen (CSV) exportieren, freischalten bzw. Nachfrist setzen, Konten löschen (mit Bestätigung).
- Export: Formulare und Wahlen je Jahrgang, Klasse und Status (alle oder nur abgegebene).
- Statistik: Download als CSV; Kurse unter einer einstellbaren Mindestgröße werden markiert.

## 1.7.0 – 2026-12-06

- Abgabe mit Prüfcode: Nach „Wahl abgeben“ bekommt der Schüler einen Prüfcode und kann eine Bestätigung als PDF herunterladen (Name, Zeitpunkt, Prüfungsfächer, Kurse je Halbjahr).
- Verlauf je Schüler (Übersicht → „Verlauf“): jede Abgabe mit ihrem Stand und Prüfcode, jede Freischaltung und jede Änderung durch die Schule. Zu jeder Abgabe gibt es die Bestätigung als PDF.
- Die Schule kann eine Wahl bearbeiten (Übersicht → „bearbeiten“), auch nach Abgabe oder Fristende. Jede Bearbeitung steht im Verlauf und im Protokoll; der Schüler sieht beim nächsten Öffnen einen Hinweis.
- „Alle Wahlen neu prüfen“ (Übersicht): rechnet nach Änderungen an Pflichtkursen, Kursangebot oder Regeln jede gespeicherte Wahl neu durch und zeigt, bei wem sich das Ergebnis geändert hat. Wahlen, Abgaben und Speicherzeitpunkte bleiben unverändert.

## 1.6.1 – 2026-12-04

- Behoben: `docker compose up` brach mit „invalid IP address“ ab, wenn in der `.env` schon eine Adresse im Port stand (z. B. `APP_PORT=127.0.0.1:9020`). Die Variablen `APP_BIND` und `PMA_BIND` aus 1.5.0 entfallen wieder; die Adresse gehört wie früher in `APP_PORT` bzw. `PMA_PORT`.

## 1.6.0 – 2026-12-04

- Vorführkonto (Einstellungen): ein Konto mit frei gewähltem Namen, Klasse und Abiturjahrgang zum Zeigen, wie der Planer funktioniert, z. B. am Elternabend. Es hat eine eigene Abgabefrist und ein eigenes Verhalten nach Fristende (nur ansehen, Anmeldung gesperrt oder nur Hinweis), unabhängig von der Frist der Schule.
- „Vorführen“ öffnet den Planer direkt als Vorführkonto, ohne Passwort; wahlweise lässt sich ein Passwort für die Anmeldung an einem anderen Gerät setzen. „Wahl zurücksetzen“ beginnt die Vorführung neu.
- Vorführkonten erscheinen nicht in Schülerliste, Statistik und Exporten und werden vom Konten-Import nicht überschrieben.

## 1.5.0 – 2026-12-04

- Tägliche Datenbanksicherung: neuer Container `backup` schreibt um `BACKUP_TIME` (02:30) eine Sicherung nach `BACKUP_PATH` (`./backup`) und behält die letzten `BACKUP_KEEP` (14). Wiederherstellen siehe README.
- Sitzungen liegen in einem eigenen Volume: Ein Update meldet niemanden mehr mitten in der Wahl ab.
- Planer: Geht das Speichern schief (abgemeldet, Server neu gestartet, offline), merkt sich der Browser die letzte Änderung und speichert sie nach dem erneuten Anmelden.
- Neue Seite „Datenschutz“ (verlinkt auf allen Seiten): was gespeichert wird, wer es sieht, wann es gelöscht wird. Verantwortliche Stelle und Impressum-Link trägt der Admin unter Einstellungen ein.
- Löschfristen: Der Worker löscht täglich Import- und Admin-Protokoll nach 365 Tagen (`LOG_RETENTION_DAYS`) und eingelesene Import-Dateien nach 30 Tagen (`IMPORT_RETENTION_DAYS`).
- „Jahrgang löschen“ entfernt auch die Einträge im Import-Protokoll und die Anmeldeversuche des Jahrgangs.
- HTTPS hinter einem Reverse-Proxy wird über X-Forwarded-Proto erkannt (nur von `TRUSTED_PROXIES`): dann sichere Cookies und HSTS.
- phpMyAdmin ist standardmäßig nur noch auf dem Server selbst erreichbar (`PMA_PORT=127.0.0.1:8091`) und auf Version 5.2 festgelegt.
- Das Schullogo liegt jetzt in der Anwendung, es werden keine Inhalte mehr von fremden Servern geladen.
- Der Worker startet ohne Migrationen und erst, wenn die App bereit ist.
- Termine: Hinweis zur Abgabefrist ohne Ausdruck.

## 1.4.0 – 2026-12-04

- Freischalten nach Fristende: Der Schüler bekommt eine eigene Nachfrist (voreingestellt drei Tage, Datum wählbar). Bisher war er nach dem Freischalten sofort wieder gesperrt. Nach Fristende lässt sich so auch Schülern ohne Abgabe eine Nachfrist geben; der Planer zeigt „Nachfrist bis …“.
- Login-Sperre: Zehn Fehlversuche sperren nur noch die Kombination aus Konto und Rechner. Fremde können ein Konto so nicht mehr absichtlich aussperren; bei vielen Fehlversuchen von verschiedenen Rechnern wird die Anmeldung nur verzögert.
- Konten-Import: Vorhandene Konten behalten ihr Passwort. Überschreiben nur mit dem neuen Häkchen.
- Gleichnamige Schüler: Eine PDF mit anderer Schüler-ID wird einem Konto nicht mehr automatisch zugeordnet, und beide Personen erscheinen getrennt unter „nicht zugeordnet“. Von Hand gelöste Zuordnungen bleiben gelöst.
- Abgabe: Prüfung und Abgabe in einem Schritt, eine Änderung aus einem zweiten Tab kann nicht mehr mit abgegeben werden.
- Formular-Export: Die PDFs werden einzeln auf die Platte geschrieben statt alle im Speicher gehalten; während des Exports bleiben andere Admin-Tabs bedienbar.
- Abgelaufene Formulare zeigen eine Meldung statt einer Fehlerseite (auch bei der Anmeldung); unbekannter Login beim Zuordnen ebenso.
- Texte im Planer und README an die Abgabe im Tool angepasst (Ausdruck und Lernraum sind nicht mehr nötig).
- Die Update-Prüfung läuft nicht mehr bei der Admin-Anmeldung (das erledigt der Worker); HEAD-Anfragen werden beantwortet; Health-Checks legen keine Sessions mehr an.

## 1.3.6 – 2026-12-04

- Admin-Schülerliste: Live-Suche. Die Liste filtert beim Tippen (Login oder Name) und sofort beim Wechsel des Filters, ohne Neuladen der Seite. Die Adresse merkt sich Suche und Filter, sodass Speichern und Zurück dieselbe Ansicht zeigen.

## 1.3.5 – 2026-12-04

- Admin-Bereich: Nach dem Speichern (Passwort setzen, zuordnen, Einstellungen, Termine usw.) bleibt die Seite an derselben Stelle, statt nach oben zu springen. Seite, Suche und Filter der Schülerliste bleiben erhalten, die Rückmeldung erscheint kurz unten rechts.
- Präsentation, „Angaben“: Formular neu geordnet in „Schule und Jahrgang“, „Ansprechperson“, „Termine“ und „Weitere Links“. Die Eingabefelder stehen bündig, das Datumsfeld der Termine ist schmaler, und die Knöpfe „Fertig“, „Als Datei speichern“ und „Zurücksetzen“ bleiben beim Scrollen unten sichtbar.

## 1.3.4 – 2026-12-04

- Admin-Übersicht bei Browser-Zoom: Lange Dateinamen (z. B. `10B_Kurswahl_Abitur_…pdf`) brechen um, statt die Tabelle zu verbreitern. Bei schmaler Ansicht (etwa ab 150 % Zoom auf Laptops) erscheinen „PDFs ohne Konto“, Schülerliste und Import-Protokoll als Karten untereinander, ohne seitlichen Scrollbalken.

## 1.3.3 – 2026-12-04

- Admin-Übersicht deutlich schneller bei vielen Schülerkonten: Die Schülerliste ist in Seiten zu je 100 Konten aufgeteilt (Suche und Filter bleiben beim Blättern erhalten).
- „PDFs ohne Konto“: Zuordnen per Login-Feld mit Vorschlagsliste statt einer Auswahlliste mit allen Konten in jeder Zeile. Bei 450 Konten und 80 offenen PDFs war die Seite vorher 2,4 MB groß (36 000 Listeneinträge), jetzt rund 300 KB.

## 1.3.2 – 2026-12-04

- Präsentation nach Rückmeldung aus dem Kollegium überarbeitet:
  - Folie „Unter 5 Punkten“: Es zählt die Zeugnisnote aus Klausuren und allgemeinem Teil (AT).
  - Folie „40 Kurse belegen“: Sportpraxis zählt doch mit, wenn Sport 4. Prüfungsfach ist (drei Kurse).
  - Baukasten: Knopf „Zu viel Kunst“ heißt jetzt „Kunst und Sport“.
  - Belegpflichten und Sonderfälle: nur Biologie braucht zwei Kurse Physik oder Chemie, am besten gleich in Q1+Q2.
  - Sportangebot: Alle Sportkurse sind in jedem Halbjahr wählbar (neue Folie statt Halbjahrestabelle).
  - Zusatzkurse übersichtlicher, mit Hinweis „Keine Garantie“.
  - Abgabe in drei Schritten: Die Wahl ist im Planer gespeichert, Ausdruck und Lernraum sind nicht mehr nötig. Dazu der Hinweis, dass Kurse und Kombinationen nicht garantiert sind.
  - Fehlerliste: „Mehr als 24 Grundkurse einbringpflichtig“ statt des missverständlichen „Pflicht-Grundkurse“.
- Standard-Kursangebot: Alle Sportkurse in jedem Halbjahr. Schon gespeicherte Angebote einzelner Jahrgänge bleiben, wie sie sind.
- Hilfe und Startseite: Ausdruck und Kurswahlbogen im Lernraum sind nicht mehr nötig, die Wahl ist im Planer gespeichert.

## 1.3.1 – 2026-12-03

- Handy: Die Kopfzeile des öffentlichen Bereichs scrollt mit und die Navigation bricht um, statt Kursangebot und Termine abzuschneiden.
- Handy: Die Zählerleiste im Planer ist einzeilig (Kurse, JWS, Einbringen), die Rollen-Knöpfe 1. LK bis 5. PK sind auf Touch-Geräten größer.
- Präsentation: Im Vortragsmodus auf schmalen Bildschirmen lässt der Angaben-Bereich der Folie genug Platz.
- CSS und JavaScript werden bei jedem Aufruf kurz beim Server nachgefragt (no-cache mit ETag). Nach einem Update bekommt so niemand mehr eine alte CSS zu einer neuen Seite.
- Leitfaden: Videolänge 5:52 statt 5:15.

## 1.3.0 – 2026-11-27

- Öffentliche Startseite statt direkter Anmeldung: Erklärvideo, Einstieg, Kacheln zu Leitfaden, Planer zum Ausprobieren, Kursangebot und Terminen, „So läuft die Kurswahl“ und die nächsten Termine. Oben rechts führt „Anmelden“ zur Anmeldung, angemeldet „Meine Kurswahl“ bzw. „Admin“.
- Die eigene Kurswahl liegt jetzt unter `/planer`.
- Planer zum Ausprobieren (`/ausprobieren`) ohne Anmeldung: alle Regeln, Assistent und Übersichtsplan, aber kein Kurswahlformular und keine Abgabe; die Planung bleibt nur im Browser. Nach der Anmeldung bietet der Planer an, sie zu übernehmen.
- Öffentliches Kursangebot je Abiturjahrgang (`/kursangebot`) und Terminseite (`/termine`).
- Termine pflegen unter „Einstellungen“; die Abgabefrist erscheint automatisch mit.
- Der Schalter aus 1.2.0 gilt jetzt für den ganzen öffentlichen Bereich und steht standardmäßig auf offen. Geschlossen landen Besucher wie früher direkt auf der Anmeldung.
- Präsentation „Auf Kurs zum Abitur“ im Admin-Bereich (Reiter „Präsentation“), mit Fassungen für Eltern und Schüler, Referentenansicht und Druck als PDF (eine Folie je A4-Seite quer). Planer-Adresse und Termine kommen vom Server, QR-Codes ohne fremde Bibliothek.

## 1.2.0 – 2026-11-14

- Hilfeseite `/hilfe` ist standardmäßig nur nach Anmeldung erreichbar. Unter „Einstellungen“ kann der Admin sie für alle freigeben; dann steht der Link auch wieder auf der Anmeldeseite. Jede Umstellung steht im Protokoll.
- Künstlerisches Fach: Die Belegpflicht entfällt nur, wenn die zweite Fremdsprache erst in Klasse 10 begonnen wurde (§ 25 Abs. 2 VO-GO). Eine neu begonnene dritte Fremdsprache befreit nicht mehr.
- Sport als 4. Prüfungsfach: Neben einem Kurs Sporttheorie zählen drei Kurse Sportpraxis zu den einbringpflichtigen Kursen (§ 13 Abs. 5 VO-GO).
- Jahreswochenstunden: Grundkurse einer in Klasse 10 neu begonnenen Fremdsprache zählen mit vier Stunden (§ 20 Abs. 1 VO-GO).
- Schuljahre im Übersichtsplan und im Datei-Export richten sich nach dem Abiturjahrgang statt nach einer festen Angabe; ohne Jahrgang gilt die nächste Qualifikationsphase.
- CSV-Export: Werte, die Excel als Formel lesen würde, werden als Text geschrieben.
- Formular-Export lädt die PDFs einzeln nach und braucht weniger Speicher.
- Import: Hinweis im Protokoll, wenn für denselben Namen schon eine PDF mit anderer Schüler-ID vorliegt (vermutlich zwei Personen mit gleichem Namen).
- Regeltests für den Planer (`tools/test_regeln.js`), `.gitattributes` hält Shell-Skripte auf LF.

## 1.1.0 – 2026-11-12

- Neue Unterseite „Hilfe zur Kurswahl“ (`/hilfe`, ohne Anmeldung): Leitfaden mit Erklärvideo, Untertiteln und Kapiteln, Fächertabelle, Belegpflichten, Rechner, Beispielwahl, Stolperfallen und Checkliste. Verlinkt im Planer und auf der Anmeldeseite.
- Zusätzliche Geschichte richtet sich nach dem Abiturjahrgang (§ 25 Abs. 3 und § 49 Abs. 11 VO-GO): bis Abitur 2027/28 in Q3 und Q4, ab Abitur 2028/29 (Q1 ab 2027/28) in Q1 und Q2. Maßgeblich ist der Jahrgang aus dem Formular, ohne Angabe der Jahrgang des Planers. Korrigiert 1.0.1, das die neue Regel schon für alle Jahrgänge angewandt hat.
- Hinweis, wenn der einzige Sportkurs außerhalb der Ballspiele in Q4 liegt: Fällt er aus, bleiben nur Ballspiele.

## 1.0.1 – 2026-11-12

- Neu ab Schuljahr 2026/27: Ist ein anderes Fach des Aufgabenfelds II durchgängig, muss Geschichte zusätzlich in Q1 und Q2 belegt werden (bisher Q3 und Q4). Regelprüfung, Einbringpflicht und Assistent sind angepasst.
- Sportbefreiung: Die Mindestzahl bleibt bei 40 Kursen (bisher 39); der Hinweis sagt, dass der Sport durch Grundkurse ersetzt wird.
- Assistent Sport: Derselbe Kurs ist bis zu zweimal wählbar (höchstens drei Ballspiele), wie in der Regelprüfung.

## 1.0.0 – 2026-11-06

- Versionsnummer auf allen Seiten; Admins sehen per Klick auf die Nummer diesen Changelog.
- Update-Prüfung bei der Admin-Anmeldung, einmal täglich und per Knopf „Nach neuen Versionen suchen“ (höchstens einmal pro Minute): Liegt auf GitHub eine neuere Version vor, erscheint ein Hinweis im Admin-Bereich. Schonend für die Limits von GitHub (ETag, Pause nach Rate Limit).
- Archive mit 7-Zip: Export aller Formulare als .7z, Import von .zip und .7z.
- Formular-Export ohne Serverfehler; Formular (PDF) und Wahl (CSV) je Schüler direkt aus der Übersicht.
- Kursangebot je Jahrgang (Fächer, Halbjahre, Zusatz- und Sportkurse), Statistik je Jahrgang, Jahrgang löschen.
- Eigenes Passwort ändern für Schüler und Admin; Protokoll aller Admin-Aktionen.
- Pflichtkurse je Abiturjahrgang mit Vorlage und Ankreuz-Raster, bis zu drei Jahrgänge im Voraus; regulärer und bilingualer Kurs schließen sich aus.
- Abgabe der Wahl, Abgabefrist mit wählbarem Verhalten, Admin-Ansicht der Wahl, Export aller Formulare und Wahlen (CSV).
- Formularfelder werden unabhängig von den Kurs-Nummern des Jahrgangs zugeordnet.
- Schüler von Hand anlegen.
- Server mit Konten und Schul-PDFs (Docker): Import per Upload oder Import-Ordner, Zuordnung über `vorname.nachname`, Speichern der Wahl auf dem Server, Notfall-Modus mit eigener PDF.
- Kurswahlformular byte-genau wie vom Schulserver.

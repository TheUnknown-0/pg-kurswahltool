# Kurswahl-Planer

Webanwendung für die Kurswahl der Qualifikationsphase am Paulsen-Gymnasium. Schüler melden sich mit
`vorname.nachname` an, planen ihre Kurse mit Prüfung nach VO-GO und geben ihre Wahl im Planer ab. Die Schule exportiert daraus
das **Kurswahlformular der Schule**: die eigene PDF des Schülers vom Schulserver, in der der Planer nur die
Kreuze und die Form der 5. PK setzt. Alles andere bleibt Byte für Byte unverändert. Herunterladen und
Ausdrucken können die Schüler das Formular weiterhin, nötig ist es nicht.

## Ablauf

| Wer | Was |
|---|---|
| **Admin** | lädt die Kurswahl-PDFs des Schulservers hoch (einzeln, mehrere oder als ZIP-/7z-Archiv, entpackt mit 7-Zip) **oder** legt sie in den Import-Ordner. Ein Hintergrund-Worker liest sie ein und ordnet sie über den Namen dem Konto `vorname.nachname` zu. |
| **Admin** | importiert die Schülerkonten mit Passwörtern (CSV, siehe unten). Vorhandene Konten behalten ihr Passwort, außer der Admin wählt das Überschreiben ausdrücklich. Passende PDFs werden danach automatisch zugeordnet; den Rest ordnet der Admin von Hand zu. |
| **Schüler** | meldet sich an. Name, Klasse, Jahrgang und Schüler-ID kommen aus seiner PDF. Die Wahl wird automatisch auf dem Server gespeichert. Ändert er auf zwei Geräten gleichzeitig, fragt der Planer, welche Wahl gelten soll. |
| **Schüler (Notfall)** | kann seine eigene Schul-PDF hochladen. Dann bleiben PDF, Stammdaten und Wahl **nur in diesem Browser** und gehen nicht an den Server. Mit „Eigene PDF entfernen“ kehrt er zum Server-Stand zurück. Enthält die PDF schon Kreuze, werden sie übernommen (außer den Sportkursen). |
| **Schüler** | gibt seine Wahl mit „Wahl abgeben“ verbindlich ab und bekommt einen Prüfcode sowie eine Bestätigung als PDF. Danach ist die Wahl gesperrt, bis der Admin sie wieder freischaltet. Nach Fristende bekommt ein freigeschalteter Schüler eine eigene Nachfrist (voreingestellt drei Tage). |
| **Admin** | kreuzt die Pflichtkurse je Abiturjahrgang an (Raster Fach × Q1–Q4, ein Kreuz gilt für den Halbjahresblock). Einstellbar sind immer der aktuelle und die zwei folgenden Jahrgänge (Wechsel im August) sowie jeder frühere oder spätere Jahrgang, für den schon PDFs vorliegen. Ein Jahrgang folgt der Vorlage, bis er gespeichert wird oder seine ersten PDFs importiert werden; danach ist er fest (voreingestellt Deutsch und Mathematik Q1–Q4); spätere Änderungen an der Vorlage wirken nicht rückwirkend. Schüler ohne Schul-PDF bekommen die Vorlage. Für Geschichte und Politikwissenschaft darf stattdessen der bilinguale Kurs gewählt werden; regulär und bilingual schließen sich aus – ein Kreuz beim einen entfernt die Kreuze beim anderen. |
| **Admin** | stellt je Jahrgang das Kursangebot ein: angebotene Fächer und Halbjahre, Zusatzkurse (nur Halbjahre aus dem Kurswahlformular) und Sportkurse je Halbjahr (frei ergänzbar). Gleiches Vorlagen-Prinzip wie bei den Pflichtkursen; Standard steht in `public/assets/kursangebot.js`. |
| **Admin** | markiert im Kursangebot unsichere Kurse; wer sie wählt, gibt im Planer einen Ersatzwunsch an. Kommt ein Kurs nicht zustande („Jahrgänge“ → „Kurs kommt nicht zustande“), verschwindet er aus dem Angebot, die Betroffenen sehen einen Hinweis im Planer (mit ihrem Ersatzwunsch) und abgegebene Wahlen werden wieder geöffnet. |
| **Admin** | archiviert einen Jahrgang nach dem Abitur („Jahrgänge“ → „Archiv“): Seine Wahlen bleiben zum Ansehen, Exportieren und für den Verlauf erhalten, lassen sich aber von niemandem mehr ändern; Pflichtkurse und Kursangebot sind ebenfalls eingefroren. Die Archivierung lässt sich aufheben. |
| **Admin** | sieht unter „Statistik“ je Jahrgang die belegten Kurse je Halbjahr, Leistungskurse, LK-Kombinationen, Prüfungsfächer, Sport- und Zusatzkurse – wahlweise nur abgegebene Wahlen, auch als CSV. Kurse unter einer einstellbaren Mindestgröße werden markiert. Die Kombinationsmatrix je Halbjahr zeigt, wie viele Schüler zwei Kurse zugleich belegen (Grundlage für die Bänder im Stundenplan). |
| **Admin** | löscht nach dem Abitur einen ganzen Jahrgang (Konten, Wahlen, PDFs, Einstellungen). Alle Admin-Aktionen stehen im Protokoll. |
| **Alle** | können ihr Passwort selbst ändern (Schüler mindestens 5 Zeichen, Admin-, Lese- und Feedbackkonten 12; nicht Name oder Login, keine sehr häufigen Passwörter) und sich auf allen anderen Geräten abmelden. Nach einem Passwortwechsel sind alle anderen Sitzungen beendet; nach `SESSION_IDLE_MINUTES` ohne Aktivität wird abgemeldet. |
| **Admin** | legt weitere Konten für den Admin-Bereich an: Vollzugriff, nur lesen (ansehen und exportieren, nichts ändern) oder nur Feedback (sieht ausschließlich die Feedbackliste und markiert Erledigtes, ohne Löschen und Aufdecken). |
| **Admin** | stellt eine Abgabefrist ein und wählt, was danach gilt: nur noch ansehen, Anmeldung gesperrt oder nur Hinweis. |
| **Admin** | sieht in der Schülerliste, wer gespeichert bzw. abgegeben hat und wie viele Fehler die Wahl noch hat, öffnet die Wahl eines Schülers im Planer (nur lesen oder zum Bearbeiten), sieht ihren Verlauf (Abgaben mit Prüfcode, Freischaltungen, Änderungen durch die Schule) und exportiert direkt aus der Liste je Schüler das ausgefüllte Formular (PDF) oder seine Wahl (CSV). |
| **Admin** | lässt nach Änderungen an Pflichtkursen, Kursangebot oder Regeln „Alle Wahlen neu prüfen“: Der Planer rechnet jede gespeicherte Wahl im Browser des Admins neu durch; die Wahlen selbst bleiben unverändert. |
| **Admin** | sieht auf der Übersicht den Fortschritt je Klasse und druckt oder kopiert die Liste „noch nicht abgegeben“ für die Klassenleitungen. Die Schülerliste filtert nach Jahrgang und Klasse; Sammelaktionen (Formulare oder CSV exportieren, freischalten bzw. Nachfrist setzen, löschen) gelten für angehakte Schüler oder alle Treffer. |
| **Admin** | exportiert alle Formulare als 7z-Archiv (gepackt mit 7-Zip; jede Original-PDF mit den Kreuzen der gespeicherten Wahl, byte-gleich und unter dem Original-Dateinamen; wahlweise nur abgegebene) und alle Wahlen als CSV für Excel. |

Liegt für ein Konto keine PDF vor, erzeugt der Planer das Formular selbst aus der eingebetteten Vorlage
(siehe `tools/`). Name, Klasse, Jahrgang und Schüler-ID trägt der Schüler dann von Hand ein.

### Login aus dem Namen

Für die Zuordnung der PDFs wird aus dem Namen in der PDF der Login abgeleitet (`src/Services/LoginName.php`):
Kleinbuchstaben, ä→ae, ö→oe, ü→ue, ß→ss, andere Akzente entfallen. Das letzte Wort ist der Nachname,
weitere Vornamen werden mit Bindestrich verbunden: *Anna Maria Schmidt* → `anna-maria.schmidt`.

### Format der Konten-Datei (vorläufig)

CSV in UTF-8 mit Kopfzeile, Trennzeichen `;`, `,` oder Tab:

```
login;passwort;name
max.mustermann;geheim123;Max Mustermann
```

`name` ist optional; fehlt `login`, wird er aus `name` abgeleitet. Das endgültige Format der Schule wird
nur in `src/Services/UserImport.php` (`parse()`) angepasst.

## Schnellstart (Docker)

```bash
cp .env.example .env      # Passwörter und ADMIN_PASSWORD setzen!
docker network create proxy_network   # falls der Reverse-Proxy es nicht schon anlegt
docker compose up -d --build
```

Anwendung: `http://localhost:9020`. Anmeldung als `admin` mit `ADMIN_PASSWORD`, dann im Admin-Bereich
PDFs und Konten importieren. phpMyAdmin bei Bedarf: `docker compose --profile tools up -d` (Port 8091, nur auf dem Server selbst erreichbar, z. B. per SSH-Tunnel).

Container: `db` (MariaDB), `app` (Apache/PHP), `worker` (Hintergrund-Import, Löschfristen, Update-Prüfung), `backup` (tägliche Datenbanksicherung). Der Import-Ordner liegt
auf dem Host unter `IMPORT_PATH` (Standard `./import`). Eingelesene Dateien wandern nach
`import/verarbeitet/`, fehlerhafte nach `import/fehler/`. Das Protokoll steht im Admin-Bereich.

## Umgebungsvariablen

| Variable | Standard | Beschreibung |
|---|---|---|
| `DB_PASS` / `DB_ROOT_PASS` | *(leer)* | **Pflicht** |
| `ADMIN_LOGIN` / `ADMIN_PASSWORD` | `admin` / *(leer)* | Admin-Konto, wird beim ersten Start angelegt (Passwort ≥ 10 Zeichen). Das ist nur ein Startpasswort: Die erste Anmeldung verlangt ein eigenes, danach gilt das Passwort aus der `.env` nicht mehr. Wiederherstellen: `bin/reset-admin.sh` auf dem Server (siehe „Passwörter im Admin-Bereich“) |
| `APP_PORT` | `9020` | Host-Port; `127.0.0.1:9020`, wenn nur ein Reverse-Proxy auf demselben Server zugreift |
| `PMA_PORT` | `127.0.0.1:8091` | phpMyAdmin; nur die Portnummer (`8091`) macht ihn im Netz erreichbar |
| `BASE_URL` | `/` | Basis-Pfad bei Betrieb im Unterverzeichnis |
| `IMPORT_PATH` | `./import` | Import-Ordner auf dem Host |
| `IMPORT_INTERVAL` | `15` | Sekunden zwischen zwei Durchläufen des Workers |
| `SECURE_COOKIES` | Auto | `1` erzwingt sichere Cookies; sonst automatisch bei HTTPS (auch über X-Forwarded-Proto eines vertrauten Proxys), dann zusätzlich HSTS |
| `TRUSTED_PROXIES` | *(leer)* | Adressen des eigenen Reverse-Proxys; nur ihnen werden X-Forwarded-For und X-Forwarded-Proto geglaubt |
| `BACKUP_PATH` | `./backup` | Ordner auf dem Host für die täglichen Sicherungen |
| `BACKUP_TIME` / `BACKUP_KEEP` | `02:30` / `14` | Uhrzeit der Sicherung und Anzahl der aufgehobenen Sicherungen |
| `LOG_RETENTION_DAYS` | `365` | Import- und Admin-Protokoll so viele Tage aufheben |
| `IMPORT_RETENTION_DAYS` | `30` | Dateien in `import/verarbeitet` und `import/fehler` so viele Tage aufheben |
| `SESSION_IDLE_MINUTES` | `60` | Abmelden nach so vielen Minuten ohne Aktivität (`0` = nie) |
| `UPDATE_CHECK` | `1` | `0` schaltet die Update-Prüfung ab |
| `UPDATE_URL` | `https://raw.githubusercontent.com/TheUnknown-0/pg-kurswahltool/main` | Hier liegen `VERSION` und `CHANGELOG.md` des neuesten Stands |

`/healthz` antwortet, solange die Anwendung läuft; `/readyz` prüft zusätzlich die Datenbank.

### Passwörter im Admin-Bereich

- Admin-, Lese- und Feedbackkonten müssen ihr Passwort alle 100 Tage ändern. Ist es älter, verlangt die nächste Anmeldung ein neues; vorher geht es nicht weiter. In den letzten 14 Tagen weist die Anmeldung darauf hin.
- `ADMIN_PASSWORD` aus der `.env` ist nur das Startpasswort. Bei der ersten Anmeldung muss der Admin ein eigenes wählen, danach ist das Startpasswort ungültig und lässt sich auch nicht wieder als eigenes Passwort setzen.
- Ist das eigene Passwort verloren, stellt der Serveradministrator das Startpasswort wieder her:

  ```sh
  bin/reset-admin.sh                                   # auf dem Server, im Ordner der Anwendung
  docker compose exec app php bin/reset-admin.php      # dasselbe ohne Rückfrage
  ```

  Das geht nur mit Zugriff auf den Server, nicht über den Browser. Das Konto ist danach auf allen Geräten abgemeldet, eine Anmeldesperre wird aufgehoben, und die nächste Anmeldung verlangt wieder ein eigenes Passwort. Der Vorgang steht im Protokoll.
- Nach dem Update auf Version 1.16.0 müssen alle Admin- und Lesekonten bei der nächsten Anmeldung einmal ein neues Passwort wählen.

## Versionen und Updates

Die installierte Version steht in `VERSION`, die Änderungen in `CHANGELOG.md`. Die Nummer ist auf jeder
Seite unter dem Titel zu sehen; Admins öffnen per Klick darauf den Changelog und können dort
„Nach neuen Versionen suchen“.

Geprüft wird automatisch bei jeder Admin-Anmeldung und einmal täglich durch den Worker: Der Server liest
`VERSION` (und bei einer neueren Nummer `CHANGELOG.md`) aus dem Branch `main` auf GitHub. Ist dort eine
höhere Nummer, zeigt der Admin-Bereich auf jeder Seite einen Hinweis mit den Neuerungen. Läuft der Server
hinter einem Proxy, wird `HTTPS_PROXY` beachtet.

Damit GitHub die Abfragen nicht begrenzt: Die Dateien kommen von `raw.githubusercontent.com` (nicht über die
GitHub-API mit ihrem Limit von 60 Anfragen pro Stunde). Bei der Anmeldung und per Knopf wird höchstens
einmal pro Minute gefragt. `VERSION` wird mit ETag abgefragt, `CHANGELOG.md` nur geladen,
wenn eine neue höhere Version auftaucht. Antwortet GitHub mit 429 bzw. 403 (Rate Limit), ruht die Prüfung
bis `Retry-After`, sonst eine Stunde. Aktualisiert wird von Hand:

```bash
git pull && docker compose up -d --build
```

**Bei jeder Änderung auf `main` die Nummer in `VERSION` erhöhen** (Fehlerbehebung 1.0.1, neue Funktion
1.1.0) und oben in `CHANGELOG.md` einen Eintrag `## 1.1.0 – JJJJ-MM-TT` mit Stichpunkten ergänzen –
sonst merken die laufenden Installationen nichts vom Update.

## Backup

Der Container `backup` sichert die Datenbank täglich um `BACKUP_TIME` nach `BACKUP_PATH`
(`kurswahl-JJJJ-MM-TT_HHMM.sql.gz`) und behält die letzten `BACKUP_KEEP` Sicherungen. Beim ersten Start sichert er
sofort. Die Datenbank enthält alles: Konten, PDFs und gespeicherte Wahlen. Den Ordner am besten zusätzlich auf
ein anderes Gerät kopieren.

### Wiederherstellen

Im Ordner der Anwendung auf dem Server:

```bash
bin/restore.sh                 # zeigt die vorhandenen Sicherungen
bin/restore.sh --neueste       # jüngste Sicherung einspielen
bin/restore.sh backup/kurswahl-2026-12-04_0230.sql.gz
```

Das Skript prüft die Datei, fragt nach (Eingabe „wiederherstellen“), sichert den aktuellen Stand nach
`vor-wiederherstellung-….sql.gz`, hält App und Worker an, ersetzt alle Tabellen und startet beide wieder. Beim Start
bringt die App eine ältere Sicherung mit ihren Migrationen auf den aktuellen Stand. Ging etwas schief, stellt
`bin/restore.sh backup/vor-wiederherstellung-….sql.gz` den Stand davor wieder her. Diese Dateien löscht der
Sicherungsdienst nicht automatisch; nach einer gelungenen Wiederherstellung von Hand entfernen.

Läuft Compose mit eigenem Projektnamen oder mehreren Dateien, den Aufruf über `KW_COMPOSE` mitgeben, z. B.
`KW_COMPOSE="docker compose -p schule -f compose.yaml -f override.yaml" bin/restore.sh --neueste`.
`--ja` überspringt die Rückfrage.

Sitzungen liegen in einem eigenen Volume und überstehen damit ein Update; niemand wird mitten in der Wahl abgemeldet.

## Datenschutz

`/datenschutz` zeigt den Text, den die Schule unter Einstellungen selbst einträgt (dazu der Impressum-Link); eine
Ausfüllhilfe dort listet, was der Planer speichert und wann er löscht. Der Worker löscht täglich alte Protokolle und Import-Dateien (siehe
`LOG_RETENTION_DAYS`, `IMPORT_RETENTION_DAYS`), „Jahrgang löschen“ entfernt Konten, Wahlen, PDFs und deren
Protokolleinträge.

## Lokale Entwicklung ohne Docker

PHP ≥ 8.2 (`pdo_mysql`, `intl`), MariaDB und 7-Zip (`7z` oder `7zz` im `PATH`, sonst Pfad in `SEVENZIP_BIN`):

```bash
export DB_HOST=127.0.0.1 DB_USER=kurswahl DB_PASS=... DB_NAME=kurswahl APP_ENV=development ADMIN_PASSWORD=...
php bin/migrate.php && php bin/create-admin.php
php -S 127.0.0.1:8080 -t public tools/dev-router.php   # Anwendung
php bin/worker.php                                     # Hintergrund-Import
```

## Aufbau

- `public/index.php`: Front-Controller; `public/planer.html` + `public/assets/planer.js`: der Planer.
- Öffentlicher Bereich (ohne Anmeldung, unter „Einstellungen“ schließbar): Startseite `/` mit Erklärvideo,
  `/hilfe` (Leitfaden, Seite in `templates/hilfe.html`, Medien in `public/assets/hilfe/`, Quellen des Videos in
  `tools/hilfe-video/`), `/ausprobieren` (Planer zum Ausprobieren: nur im Browser, ohne Formular und Abgabe),
  `/kursangebot` (je Jahrgang) und `/termine` (Termine aus den Einstellungen plus Abgabefrist). Oben rechts führt
  „Anmelden“ zur Anmeldung; die eigene Kurswahl liegt unter `/planer`.
- `/admin/praesentation`: Präsentation „Auf Kurs zum Abitur“ für Eltern und Schüler, nur für Admins, als PDF druckbar.
  Quelle in `tools/praesentation/`, nach Änderungen `python tools/praesentation/build.py` (erzeugt `templates/praesentation/`).
- `src/`: schlankes MVC nach dem Vorbild von *berufsmesse* (`Core/`, `Controllers/`, `Services/`).
- `src/Services/SchoolPdf.php`: liest Name, Klasse, Jahrgang, IDs und Kreuze aus einer Schul-PDF.
- `bin/worker.php`: Hintergrund-Import, `bin/migrate.php`: Migrationen (laufen beim Start).
- `tools/`: Formularvorlage für Konten ohne PDF (`build_form_template.py`), zlib-ng als WebAssembly,
  `test_form.js` (byte-genauer Nachbau einer Schul-PDF), `test_regeln.js` (Regeltests des Planers: `node tools/test_regeln.js`).
- Fachdaten (Name, Aufgabenfeld, Hinweis, Standard-Halbjahre) stehen nur in `public/assets/kursangebot.js`; Planer,
  Pflichtkurse und Kursangebotsseite lesen sie von dort. Die Regeln je Fach (LK-fähig, Fremdsprache usw.) bleiben in
  `SUBJECTS` in `planer.js`.
- Admin-Controller: `AdminController` (Übersicht), `SchuelerkontenController`, `PdfController`,
  `EinstellungenController`, `ExportController`, `SammelController`, `WahlController`, `JahrgaengeController`,
  `StatistikController`, `AdminKontenController` (Admin- und Lesekonten).

## Tests

```bash
php tests/run.php              # PHP-Tests ohne Datenbank (Passwortregeln, Exporte, Fachdaten, Prüfcode, PDF)
node tools/test_regeln.js      # Regeln des Planers
```

GitHub Actions führt beides bei jedem Push aus (`.github/workflows/ci.yml`, PHP 8.2 und 8.3), dazu die
Syntaxprüfung aller PHP-, JavaScript- und Shell-Dateien.

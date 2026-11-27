# Präsentation „Auf Kurs zum Abitur“

HTML-Präsentation für den Infoabend zur Kurswahl, im Stil des Kurswahl-Planers. In der App nur für Admins
unter **Admin → Präsentation** (`/admin/praesentation`).

- **Schüler-Fassung** (36 Folien): entlang der sieben Entscheidungen der Kurswahl (Ausgangslage, Leistungskurse,
  Prüfungsfächer, Pflichten, Sport und Zusatzkurse, Nachrechnen, Abgabe), danach das Abitur.
- **Eltern-Fassung** (22 Folien): sechs Fragen von „Wie läuft die Oberstufe ab?“ bis „Wie kann ich helfen?“.

| Datei | Inhalt |
|---|---|
| `praesentation.src.html` | Quelle (Bilder als Platzhalter `IMG:name`, Skript im Block `<script data-build="app.js">`) |
| `bilder/` | Logo und Bildschirmfotos des Planers |
| `qrcode.js` | eigener QR-Encoder (Byte-Modus, Fehlerkorrektur M, Versionen 1 bis 10), ohne fremde Bibliothek |
| `build.py` | schreibt `templates/praesentation/index.html`, `app.js` und `qrcode.js` (`python tools/praesentation/build.py`, braucht Pillow) |
| `qrtest.py` | Selbsttest des QR-Encoders: erzeugt Codes mit Node und liest sie mit OpenCV zurück |

Nach jeder Änderung an Quelle, Bildern oder `qrcode.js` das Build-Skript laufen lassen und die erzeugten Dateien
in `templates/praesentation/` mit einchecken. Die Dateien liegen bewusst nicht unter `public/`: ausgeliefert werden
sie vom `PraesentationController`, nur nach Anmeldung als Admin.

## Content-Security-Policy

Die App erlaubt nur Skripte vom eigenen Server (`script-src 'self'`). Deshalb enthält `index.html` keine
Inline-Skripte, keine `on…`-Attribute und keine `javascript:`-Links (das Build-Skript prüft das). Die Voreinstellungen
stehen als JSON in `<script id="praes-config" type="application/json">`. Die Referentenansicht öffnet ein leeres Fenster
und wird vollständig vom Hauptfenster aus gefüllt und gesteuert; darin laufen keine eigenen Skripte.

## Angaben

Der Server setzt die Adresse des Planers (aus der Anfrage) und die Termine aus **Einstellungen → Termine**
samt Abgabefrist vor. Im Bereich **Angaben** lässt sich alles für diesen Browser ändern (localStorage); gespeichert
wird nur, was von den Voreinstellungen abweicht, damit neue Termine vom Server weiter ankommen.
„Als Datei mit diesen Angaben speichern“ legt eine eigenständige Kopie an (Skripte eingebettet, läuft offline),
etwa für den Laptop am Infoabend.

## Bedienung

| Taste | Wirkung |
|---|---|
| → Leertaste, Bild ab | nächster Punkt bzw. nächste Folie |
| ← Bild auf | zurück |
| N | Notizen neben der Folie |
| F | Vollbild |
| Ü oder O | Übersicht aller Folien |
| L | Leseansicht (alle Folien mit Erläuterungen, auch am Handy) |

„Referentenansicht“ öffnet Notizen, nächste Folie und Uhr in einem eigenen Fenster.
„Als PDF drucken“ (oder Strg+P) druckt die gewählte Fassung, eine Folie je A4-Seite quer, mit allen Einblendungen;
im Druckdialog „Als PDF speichern“ wählen.

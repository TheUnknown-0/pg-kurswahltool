#!/bin/sh
# Stellt die Datenbank aus einer Sicherung wieder her (auf dem Server, im Ordner der Anwendung aufrufen).
#
#   bin/restore.sh                      zeigt die vorhandenen Sicherungen
#   bin/restore.sh --neueste            nimmt die jüngste Sicherung
#   bin/restore.sh backup/kurswahl-2026-12-04_0230.sql.gz
#
# Ablauf: Prüfen der Datei, Rückfrage, Sicherung des aktuellen Stands (vor-wiederherstellung-*.sql.gz),
# App und Worker anhalten, alle Tabellen leeren, Sicherung einspielen, App und Worker starten.
# Beim Start bringt die App ältere Sicherungen mit ihren Migrationen auf den aktuellen Stand.
#
# Optionen: --ja überspringt die Rückfrage (für Skripte).
# Andere Compose-Aufrufe (eigener Projektname, mehrere Dateien) über KW_COMPOSE, z. B.
#   KW_COMPOSE="docker compose -p schule -f compose.yaml -f override.yaml" bin/restore.sh --neueste

set -eu

DC="${KW_COMPOSE:-docker compose}"
cd "$(dirname "$0")/.."

# Sicherungsordner: BACKUP_PATH aus der Umgebung oder aus .env (wie compose.yaml), sonst ./backup
ORDNER="${BACKUP_PATH:-./backup}"
if [ -z "${BACKUP_PATH:-}" ] && [ -f .env ]; then
    wert=$(sed -n 's/^BACKUP_PATH=//p' .env | tail -n 1 | tr -d '"'"'"'\r')
    if [ -n "${wert}" ]; then ORDNER="${wert}"; fi
fi

fehler() { echo "Fehler: $*" >&2; exit 1; }

DATEI=""
JA=0
for arg in "$@"; do
    case "${arg}" in
        --ja) JA=1 ;;
        --neueste) DATEI=$(ls -1t "${ORDNER}"/kurswahl-*.sql.gz 2>/dev/null | head -n 1 || true)
                   [ -n "${DATEI}" ] || fehler "In ${ORDNER} liegt keine Sicherung (kurswahl-*.sql.gz)." ;;
        -h|--help) sed -n '2,15p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        -*) fehler "Unbekannte Option ${arg} (siehe --help)." ;;
        *) DATEI="${arg}" ;;
    esac
done

if [ -z "${DATEI}" ]; then
    echo "Vorhandene Sicherungen in ${ORDNER} (neueste zuerst):"
    ls -1t "${ORDNER}"/*.sql.gz 2>/dev/null | head -n 30 | while read -r f; do
        echo "  ${f}  ($(du -h "${f}" | cut -f1))"
    done
    echo
    echo "Wiederherstellen mit: bin/restore.sh DATEI   oder   bin/restore.sh --neueste"
    exit 0
fi

[ -f "${DATEI}" ] || fehler "Datei ${DATEI} nicht gefunden."
gzip -t "${DATEI}" 2>/dev/null || fehler "${DATEI} ist kein vollständiges gzip-Archiv."
gunzip -c "${DATEI}" | head -c 200000 | grep -q 'CREATE TABLE' || fehler "${DATEI} enthält keine Tabellen, das ist keine Sicherung dieser Anwendung."

$DC ps --status running --services 2>/dev/null | grep -qx db || fehler "Der Datenbank-Container läuft nicht (${DC} up -d db)."

echo "Wiederherstellen aus: ${DATEI}"
echo "Alles, was seit dieser Sicherung gespeichert wurde (Wahlen, Konten, Einstellungen), geht verloren."
echo "Der aktuelle Stand wird vorher noch gesichert."
if [ "${JA}" -ne 1 ]; then
    printf 'Zum Fortfahren „wiederherstellen“ eintippen: '
    read -r antwort
    [ "${antwort}" = "wiederherstellen" ] || { echo "Abgebrochen, nichts geändert."; exit 1; }
fi

# Befehle im DB-Container; Zugangsdaten kommen aus dessen Umgebung, das Passwort nie als Argument
sql() { $DC exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mariadb -u"$MYSQL_USER" "$MYSQL_DATABASE" '"$*"; }

mkdir -p "${ORDNER}"
VORHER="${ORDNER}/vor-wiederherstellung-$(date +%Y-%m-%d_%H%M%S).sql.gz"
umask 077
$DC exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" exec mariadb-dump -u"$MYSQL_USER" --single-transaction --quick --routines --default-character-set=utf8mb4 "$MYSQL_DATABASE"' \
    | gzip -6 > "${VORHER}.part" && [ -s "${VORHER}.part" ] || { rm -f "${VORHER}.part"; fehler "Sicherung des aktuellen Stands fehlgeschlagen, nichts geändert."; }
mv "${VORHER}.part" "${VORHER}"
echo "Aktueller Stand gesichert: ${VORHER}"

# Nur die Dienste anhalten und später starten, die gerade laufen
laufend=$($DC ps --status running --services 2>/dev/null | grep -xE 'app|worker' | tr '\n' ' ' || true)
if [ -n "${laufend}" ]; then
    echo "Halte ${laufend}an ..."
    $DC stop ${laufend} >/dev/null 2>&1 || true
fi

# Alle Tabellen entfernen: auch solche, die erst nach der Sicherung dazukamen (sonst scheitern die Migrationen)
drops=$(echo "SELECT CONCAT('DROP TABLE IF EXISTS \`', table_name, '\`;') FROM information_schema.tables WHERE table_schema = DATABASE();" | sql -N | tr -d '\r')
if [ -n "${drops}" ]; then
    printf 'SET FOREIGN_KEY_CHECKS = 0;\n%s\n' "${drops}" | sql
fi

echo "Spiele die Sicherung ein ..."
if ! gunzip -c "${DATEI}" | sql; then
    echo "Fehler beim Einspielen. Der Stand vorher liegt in ${VORHER}:" >&2
    echo "  bin/restore.sh ${VORHER}" >&2
    [ -n "${laufend}" ] && $DC start ${laufend} >/dev/null 2>&1
    exit 1
fi

if [ -n "${laufend}" ]; then
    echo "Starte ${laufend}(Migrationen laufen dabei) ..."
    $DC start ${laufend} >/dev/null 2>&1
fi
echo "Fertig. Wiederhergestellt aus ${DATEI}."
echo "Hinweis: Angemeldete Nutzer müssen sich unter Umständen neu anmelden."

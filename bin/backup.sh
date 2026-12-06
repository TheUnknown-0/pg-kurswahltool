#!/bin/sh
# Tägliche Datenbanksicherung (läuft im Container "backup", siehe compose.yaml).
# Schreibt /backup/kurswahl-JJJJ-MM-TT_HHMM.sql.gz und behält die letzten BACKUP_KEEP Dateien.
# Wiederherstellen: bin/restore.sh (siehe README, Abschnitt „Backup“).

BACKUP_TIME="${BACKUP_TIME:-02:30}"
BACKUP_KEEP="${BACKUP_KEEP:-14}"
export MYSQL_PWD="${DB_PASS}"
umask 077

log() { echo "[$(date '+%Y-%m-%d %H:%M:%S')] $*"; }

sichern() {
    ziel="/backup/kurswahl-$(date +%Y-%m-%d_%H%M).sql.gz"
    if mariadb-dump -h "${DB_HOST}" -u"${DB_USER}" --single-transaction --quick --routines --default-character-set=utf8mb4 "${DB_NAME}" \
        | gzip -6 > "${ziel}.part" && [ -s "${ziel}.part" ]; then
        mv "${ziel}.part" "${ziel}"
        log "Sicherung geschrieben: $(basename "${ziel}") ($(du -h "${ziel}" | cut -f1))"
        # Ältere Sicherungen über BACKUP_KEEP hinaus löschen
        ls -1t /backup/kurswahl-*.sql.gz 2>/dev/null | tail -n +"$((BACKUP_KEEP + 1))" | while read -r alt; do
            rm -f "${alt}" && log "Alte Sicherung gelöscht: $(basename "${alt}")"
        done
    else
        rm -f "${ziel}.part"
        log "FEHLER: Sicherung fehlgeschlagen."
    fi
}

log "Sicherungsdienst gestartet (täglich ${BACKUP_TIME} Uhr, die letzten ${BACKUP_KEEP} bleiben)."
# Gleich sichern, wenn die letzte Sicherung älter als ein Tag ist (z. B. nach dem ersten Start)
if [ -z "$(find /backup -maxdepth 1 -name 'kurswahl-*.sql.gz' -mtime -1 2>/dev/null)" ]; then
    sichern
fi
while true; do
    jetzt=$(date +%s)
    naechste=$(date -d "today ${BACKUP_TIME}" +%s)
    [ "${naechste}" -le "${jetzt}" ] && naechste=$(date -d "tomorrow ${BACKUP_TIME}" +%s)
    sleep $((naechste - jetzt))
    sichern
done

#!/bin/sh
# Stellt das Startpasswort des Admin-Kontos wieder her (auf dem Server, im Ordner der Anwendung aufrufen).
#
#   bin/reset-admin.sh          fragt nach und setzt das Konto ADMIN_LOGIN auf ADMIN_PASSWORD aus der .env zurück
#   bin/reset-admin.sh --ja     ohne Rückfrage (für Skripte)
#
# Wozu: Sobald der Admin ein eigenes Passwort gewählt hat, gilt das Passwort aus der .env nicht mehr.
# Ist das eigene Passwort verloren, macht dieses Skript das Startpasswort wieder gültig. Danach ist das Konto
# auf allen Geräten abgemeldet, und die nächste Anmeldung verlangt sofort ein neues eigenes Passwort.
#
# Das Skript braucht Zugriff auf Docker auf dem Server; über den Browser lässt es sich nicht auslösen.
# Andere Compose-Aufrufe (eigener Projektname, mehrere Dateien) über KW_COMPOSE, z. B.
#   KW_COMPOSE="docker compose -p schule -f compose.yaml -f override.yaml" bin/reset-admin.sh

set -eu

DC="${KW_COMPOSE:-docker compose}"
cd "$(dirname "$0")/.."

JA=0
for arg in "$@"; do
    case "${arg}" in
        --ja) JA=1 ;;
        -h|--help) sed -n '2,13p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) echo "Fehler: Unbekannte Option ${arg} (siehe --help)." >&2; exit 1 ;;
    esac
done

if [ "${JA}" -ne 1 ]; then
    printf 'Startpasswort des Admin-Kontos aus der .env wiederherstellen? Das eigene Passwort gilt danach nicht mehr. [j/N] '
    read -r antwort
    case "${antwort}" in
        j|J|ja|Ja|JA) ;;
        *) echo "Abgebrochen."; exit 0 ;;
    esac
fi

${DC} exec -T app php bin/reset-admin.php

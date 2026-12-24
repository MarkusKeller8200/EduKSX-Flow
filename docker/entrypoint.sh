#!/bin/sh
# Startskript des Containers: Ordner, Schlüssel, Sicherung, Migration, Grundbestand. Läuft bei jedem Start.
#   FLOW_ROLE=web (Vorgabe) bereitet die Datenbank vor; FLOW_ROLE=scheduler wartet auf den Schlüssel und startet nur.
set -e
cd /var/www/html

ROLE="${FLOW_ROLE:-web}"

# storage/ ist ein Docker-Volume und bleibt über Updates erhalten
mkdir -p storage/app/database storage/app/private storage/app/public storage/app/backups \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

# Geheimnisse aus Dateien: NAME_FILE=/pfad setzt NAME auf den Inhalt der Datei (Docker Secrets)
for name in $(env | sed -n 's/^\([A-Z0-9_]*\)_FILE=.*/\1/p' | grep -vx COMPOSE); do
    file="$(printenv "${name}_FILE")"
    if [ -r "$file" ]; then
        export "$name=$(cat "$file")"
    else
        echo "[flow] ${name}_FILE: Datei nicht lesbar, ${name} bleibt ungesetzt." >&2
    fi
done

# Schlüssel der Anwendung: aus der Umgebung oder einmalig erzeugt und im Volume gespeichert
key=storage/app/.app_key
if [ -z "${APP_KEY:-}" ]; then
    if [ "$ROLE" = "web" ] && [ ! -s "$key" ]; then
        (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > "$key")
        chown www-data:www-data "$key"
        echo "[flow] Neuer Schlüssel APP_KEY erzeugt ($key)."
    fi
    i=0
    until [ -s "$key" ] && [ -r "$key" ]; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || { echo "[flow] Schlüssel fehlt ($key)." >&2; exit 1; }
        sleep 2
    done
    APP_KEY="$(cat "$key")"
    export APP_KEY
fi

if [ "$ROLE" != "web" ]; then
    php artisan optimize --no-ansi > /dev/null
    exec "$@"
fi

# Laufender Stand für den Hinweis «Neue Version verfügbar» (gleiche Werte wie App\Support\AppVersion)
php artisan flow:version-schreiben --no-ansi

if [ "${DB_CONNECTION:-sqlite}" = "pgsql" ]; then
    # Die Sicherung vor dem Update macht hier der Betrieb (pg_dump im Datenbank-Container)
    i=0
    until php -r '
        $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "db", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "flow");
        try { new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); } catch (Throwable) { exit(1); }
    ' 2> /dev/null; do
        i=$((i + 1))
        [ "$i" -lt 60 ] || { echo "[flow] PostgreSQL nicht erreichbar (${DB_HOST:-db})." >&2; exit 1; }
        sleep 2
    done
elif [ -s "$DB_DATABASE" ]; then
    # Ohne Sicherung kein Update
    php docker/sicherung.php "$DB_DATABASE" storage/app/backups
else
    touch "$DB_DATABASE"
fi

php artisan optimize --no-ansi > /dev/null
php artisan migrate --force --no-ansi
php artisan flow:grundbestand --no-ansi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"

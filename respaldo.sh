#!/bin/bash
# Copia de seguridad del sistema del club: base de datos + archivos adjuntos.
#
#   Manual:      bash ~/gessegujuga/respaldo.sh
#   Automatico:  tarea programada (Cron Jobs) del cPanel, una vez por dia.
#
# Si todo sale bien no muestra nada (lo anota en ~/respaldos/respaldo.log).
# Si algo falla, escribe el error: el cPanel lo manda por email.
#
# COMO RESTAURAR (desde la Terminal del cPanel):
#   Base:      gunzip < ~/respaldos/gessegujuga_AAAA-MM-DD_HHMMSS.sql.gz | mysql -u USUARIO -p NOMBRE_BASE
#   Adjuntos:  tar -xzf ~/respaldos/adjuntos_AAAA-MM-DD_HHMMSS.tar.gz -C ~/gessegujuga/storage/app

set -o pipefail
APP="$HOME/gessegujuga"
DEST="$HOME/respaldos"
DIAS_BASE=30      # se guardan las copias de la base de los ultimos 30 dias
DIAS_ADJUNTOS=14  # y las de los adjuntos de los ultimos 14 dias
LOG="$DEST/respaldo.log"

mkdir -p "$DEST" && chmod 700 "$DEST"
log()   { echo "$(date '+%Y-%m-%d %H:%M') $*" >> "$LOG"; }
falla() { log "ERROR: $*"; echo "!! Copia de seguridad del sistema del club: $*" >&2; exit 1; }

cd "$APP" || falla "no existe la carpeta $APP"

elegir_php() {
    for c in "${PHP:-}" /opt/alt/php85/usr/bin/php /opt/cpanel/ea-php85/root/usr/bin/php /opt/alt/php84/usr/bin/php /opt/cpanel/ea-php84/root/usr/bin/php php /opt/alt/php83/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php; do
        [ -n "$c" ] || continue
        command -v "$c" >/dev/null 2>&1 || continue
        if "$c" -r 'exit(version_compare(PHP_VERSION,"8.3.0",">=")?0:1);' 2>/dev/null; then
            PHP="$c"; return 0
        fi
    done
    return 1
}
elegir_php || falla "no encontre PHP 8.3 o superior"

# Datos de la base, leidos del .env (sin mostrarlos)
DATOS="$("$PHP" -r '
require "vendor/autoload.php";
$e = Dotenv\Dotenv::createArrayBacked(getcwd())->load();
foreach (["DB_HOST","DB_PORT","DB_DATABASE","DB_USERNAME","DB_PASSWORD"] as $k) {
    echo $k, "=", escapeshellarg($e[$k] ?? ""), "\n";
}')" || falla "no pude leer la configuracion (.env)"
eval "$DATOS"
[ -n "$DB_DATABASE" ] && [ -n "$DB_USERNAME" ] || falla "faltan los datos de la base en .env"

FECHA="$(date +%Y-%m-%d_%H%M%S)"

# 1) Base de datos (se arma en un temporal: si falla, no toca ninguna copia anterior)
BASE="$DEST/gessegujuga_$FECHA.sql.gz"
TMP="$DEST/.en_curso_$$.sql.gz"
trap 'rm -f "$TMP" "$DEST/.en_curso_$$.tar.gz"' EXIT
if ! MYSQL_PWD="$DB_PASSWORD" mysqldump -h "${DB_HOST:-localhost}" -P "${DB_PORT:-3306}" -u "$DB_USERNAME" \
        --single-transaction --no-tablespaces --routines --default-character-set=utf8mb4 \
        "$DB_DATABASE" 2>>"$LOG" | gzip > "$TMP"; then
    falla "fallo la copia de la base (detalle en $LOG)"
fi
gzip -t "$TMP" 2>/dev/null || falla "la copia de la base quedo danada"
zcat "$TMP" | grep -q "Dump completed" || falla "la copia de la base quedo incompleta"
chmod 600 "$TMP" && mv "$TMP" "$BASE"

# 2) Archivos adjuntos (estudios, recetas, comprobantes...)
ADJ="$DEST/adjuntos_$FECHA.tar.gz"
if [ -d "$APP/storage/app/private" ]; then
    TMPA="$DEST/.en_curso_$$.tar.gz"
    tar -czf "$TMPA" -C "$APP/storage/app" private 2>>"$LOG" || falla "fallo la copia de los adjuntos"
    chmod 600 "$TMPA" && mv "$TMPA" "$ADJ"
fi

# 3) Borrar copias viejas
find "$DEST" -maxdepth 1 -name 'gessegujuga_*.sql.gz' -mtime +"$DIAS_BASE" -delete
find "$DEST" -maxdepth 1 -name 'adjuntos_*.tar.gz' -mtime +"$DIAS_ADJUNTOS" -delete

log "OK base $(du -h "$BASE" | cut -f1), adjuntos $( [ -f "$ADJ" ] && du -h "$ADJ" | cut -f1 || echo '-'), espacio usado por respaldos $(du -sh "$DEST" | cut -f1)"

# Al correrlo a mano, mostrar el resultado
[ -t 1 ] && tail -n 1 "$LOG"
exit 0

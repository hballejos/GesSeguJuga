#!/bin/bash
# Actualiza el sistema del club en el hosting sin perder datos.
# Uso (en la Terminal de cPanel):   bash ~/gessegujuga/actualizar.sh

cd "$HOME/gessegujuga" || { echo "No existe la carpeta gessegujuga"; exit 1; }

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
elegir_php || { echo "!! No encontre PHP 8.3 o superior."; exit 1; }

# Pase lo que pase, el sitio vuelve a abrir al terminar
trap '"$PHP" artisan up >/dev/null 2>&1' EXIT

echo "== 1/6 Poniendo el sitio en mantenimiento"
"$PHP" artisan down --retry=60 >/dev/null 2>&1

echo "== 2/6 Copia de seguridad de la base"
mkdir -p "$HOME/respaldos"
eval "$("$PHP" -r '
require "vendor/autoload.php";
$e = Dotenv\Dotenv::createArrayBacked(getcwd())->load();
foreach (["DB_HOST","DB_PORT","DB_DATABASE","DB_USERNAME","DB_PASSWORD"] as $k) {
    echo $k, "=", escapeshellarg($e[$k] ?? ""), "\n";
}')"
ARCHIVO="$HOME/respaldos/gessegujuga_$(date +%Y-%m-%d_%H%M).sql.gz"
if MYSQL_PWD="$DB_PASSWORD" mysqldump -h "${DB_HOST:-localhost}" -P "${DB_PORT:-3306}" -u "$DB_USERNAME" \
        --single-transaction --routines "$DB_DATABASE" | gzip > "$ARCHIVO" && [ -s "$ARCHIVO" ] \
        && gzip -t "$ARCHIVO"; then
    echo "Copia guardada: $ARCHIVO"
    ls -1t "$HOME"/respaldos/gessegujuga_*.sql.gz 2>/dev/null | tail -n +31 | xargs -r rm -f   # deja las ultimas 30
else
    echo "!! FALLO LA COPIA DE SEGURIDAD. No se actualiza nada."
    rm -f "$ARCHIVO"
    exit 1
fi

echo "== 3/6 Bajando el codigo nuevo"
if ! git pull --ff-only; then
    echo "!! git pull fallo. No se toco la base. Revisa con: git status"
    exit 1
fi

echo "== 4/6 Instalando piezas nuevas"
"$PHP" "$HOME/bin/composer" install --no-dev --optimize-autoloader --no-interaction || { echo "!! composer fallo"; exit 1; }

echo "== 5/6 Aplicando cambios de tablas (sin borrar datos)"
"$PHP" artisan migrate --force || { echo "!! migrate fallo. La copia previa esta en $ARCHIVO"; exit 1; }

echo "== 6/6 Limpiando y optimizando"
"$PHP" artisan optimize:clear >/dev/null
"$PHP" artisan optimize

echo ""
echo "Listo. Sistema actualizado y de nuevo en linea."

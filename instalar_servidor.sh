#!/bin/bash
# Primera instalación del sistema del club en el hosting (cPanel).
# Uso (en la Terminal de cPanel):   bash ~/gessegujuga/instalar_servidor.sh
# Se puede volver a correr: no borra datos ni pisa el .env si ya existe.

cd "$HOME/gessegujuga" || { echo "No existe la carpeta ~/gessegujuga"; exit 1; }

# ---------- PHP: el más nuevo disponible (mínimo 8.3) ----------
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
elegir_php || { echo "!! No encontre PHP 8.3 o superior. Revisa el MultiPHP del cPanel."; exit 1; }
echo "== PHP: $("$PHP" -r 'echo PHP_VERSION;') ($PHP)"

COMPOSER="$HOME/bin/composer"
[ -f "$COMPOSER" ] || { echo "!! No encontre Composer en $COMPOSER"; exit 1; }

echo "== 1/6 Instalando Laravel y dependencias (tarda unos minutos)"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction || { echo "!! composer fallo"; exit 1; }

echo "== 2/6 Configuracion (.env)"
if [ -f .env ]; then
    echo "Ya existe .env: no se modifica."
else
    echo "Datos de la base que creaste en cPanel (Bases de datos MySQL)."
    read -r -p "Direccion del sistema (ej: https://club-demo.hbtecnologia.com.ar): " URL
    read -r -p "Nombre de la base (con el prefijo, ej: hbtec_gessegujuga): " DBN
    read -r -p "Usuario de la base (con el prefijo): " DBU
    read -r -s -p "Contrasena de ese usuario (no se ve al escribir): " DBP; echo
    case "$DBP" in *\'*) echo "!! La contrasena no puede tener comillas simples ('). Cambiala en cPanel y volve a correr."; exit 1;; esac
    umask 077
    cat > .env <<EOF
APP_NAME="Gestión de Clubes"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=$URL
APP_TIMEZONE=America/Argentina/Buenos_Aires

APP_LOCALE=es
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=es_AR

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=$DBN
DB_USERNAME=$DBU
DB_PASSWORD='$DBP'

SESSION_DRIVER=database
SESSION_LIFETIME=480
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=database

# Copias de seguridad en Google Drive (los carga el proveedor del sistema)
# Google Drive: por defecto se usa la aplicación de HB (config/respaldos.php). Solo para usar otra:
#GOOGLE_CLIENT_ID=
#GOOGLE_CLIENT_SECRET=
EOF
    umask 022
    "$PHP" artisan key:generate --force || exit 1
fi

echo "== 3/6 Permisos de carpetas"
mkdir -p storage/app/private storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chmod -R u+rwX,g+rwX storage bootstrap/cache
chmod 600 .env

echo "== 4/6 Creando tablas y datos iniciales (sin borrar datos)"
"$PHP" artisan config:clear >/dev/null
"$PHP" artisan migrate --force || { echo "!! migrate fallo: revisa los datos de la base en .env"; exit 1; }
"$PHP" artisan db:seed --force || exit 1

echo "== 5/6 Usuario administrador"
"$PHP" artisan club:admin --si-falta

echo "== 6/6 Optimizando"
"$PHP" artisan optimize

echo ""
echo "Listo. Entra a: $(grep '^APP_URL=' .env | cut -d= -f2-)"

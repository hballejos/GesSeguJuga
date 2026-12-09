# Gestión de Clubes (GesSeguJuga)

Gestión de jugadores, cuotas deportivas, caja y seguros. Desarrollado por HB Tecnología.

Hecho en **Laravel 13 + MySQL**. Liviano: no usa Node ni compilación de estilos.

## 1. Instalación en la PC (XAMPP)

**Necesitás:** XAMPP con PHP 8.3 o superior, y Composer (https://getcomposer.org/Composer-Setup.exe).
Al instalar Composer, cuando pregunte por PHP indicá `C:\xampp\php\php.exe`.

1. Descomprimí el `.zip` en `C:\xampp\htdocs` (adentro trae la carpeta `GesSeguJuga`; si ya existe, aceptá combinarla).
2. Prendé **Apache** y **MySQL** desde el panel de XAMPP.
3. Hacé doble clic en **`instalar.bat`**. El instalador:
   - revisa PHP y sus extensiones (si falta `zip` u otra, se ofrece a activarla);
   - descarga Laravel con Composer;
   - crea la base `gessegujuga` y las tablas;
   - te pide email y contraseña para el **usuario administrador**.
4. Entrá a **http://localhost/GesSeguJuga/public**

Si algo falla, copiá el mensaje de la ventana negra y pasáselo a Claude.
El instalador se puede volver a correr sin perder datos.

## 2. Primeros pasos (en este orden)

1. **Configuración → Datos del club:** nombre, dirección y mensajes de WhatsApp.
2. **Actividades y categorías:** ya vienen Básquet, Fútbol, Hockey y Newcom. Cargá las categorías (se pueden pegar varias, una por línea).
3. **Valores de cuota:** el valor de cada actividad. Puede ser general, por rango de edad o por categoría. Monto 0 = no paga.
4. **Aseguradoras** y **Profesionales** (médicos, kinesiólogos...).
5. **Importar padrón:** descargá la plantilla, completala en Excel, guardala como CSV y subila (sirve para cargar los ~600 jugadores de una vez).
6. **Usuarios:** creá los usuarios administrativos y los de consulta para celular.

## 3. Uso diario

| Tarea | Dónde |
|---|---|
| Generar las cuotas del mes | Inicio (aviso) o *Cuotas del mes → Generar* |
| Cobrar | *Cobrar cuota* → DNI → elegir cuotas → **Efectivo** o **Transferencia** (con N° de operación) |
| Mandar el recibo | Después de cobrar: botón verde de WhatsApp al tutor |
| Recordar deudas | *Deudores* → botón de WhatsApp |
| Gastos / otros ingresos | *Caja → Otro ingreso o egreso* |
| Cerrar la caja | *Cierre de caja*: contás el efectivo y se compara con el sistema. Las transferencias se controlan aparte contra el banco |
| Profesionales | *Seguros → Profesionales*: médicos, kinesiólogos, traumatólogos y centros, con teléfono, matrícula y lugar de atención |
| Lesiones | *Siniestros → Nuevo*: cada atención registra fecha, hora y **qué profesional lo atendió**; atenciones, estudios, recetas, gastos con comprobante y **legajo** (PDF o .zip) para pedir el reintegro |

**Importante:** los gastos de siniestros **no** suman en Caja (como pediste).

## 4. Perfiles

- **Administrador:** todo, incluida la configuración, eliminar datos y anular recibos.
- **Administrativo:** carga y cobra, pero no configura ni elimina/anula.
- **Consulta (celular):** solo busca por DNI y ve si tiene seguro y si debe cuota.

## 5. App para el celular

Entrando desde el celular a `/consulta` con un usuario de consulta, en el menú del navegador elegí
**“Agregar a la pantalla de inicio”**. Queda como una app. Para que se pueda instalar, el sistema tiene
que estar publicado con **https** (en la PC local funciona solo como página).

## 6. Pasarlo al servidor

- Subí la carpeta completa (con `vendor`) y apuntá el dominio a la carpeta **`public`**.
- En el `.env` del servidor: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`, y los datos de MySQL.
- Corré `php artisan migrate --force` y `php artisan club:admin` (o importá la base de la PC).
- Los archivos adjuntos se guardan en `storage/app/private` (no son públicos): incluilos en los backups junto con la base.

## 7. Datos sensibles

El sistema guarda datos de salud de menores (Ley 25.326). Los estudios y recetas solo los ven
los perfiles Administrador y Administrativo. Usá contraseñas fuertes y hacé copias de seguridad
periódicas de la base y de `storage/app/private`.

El link del recibo que se manda por WhatsApp es público pero imposible de adivinar (40 caracteres al azar).

## 8. Copias de seguridad

Se configuran desde el sistema: **Configuración → Copias de seguridad** (solo Administrador).

- **Google Drive (diaria, fuera del servidor):** la base completa cifrada todos los días a partir de la hora elegida,
  y los archivos adjuntos (estudios, recetas, fotos, logo) cifrados de a uno, subiendo solo los nuevos o modificados.
  En Drive se guardan las últimas 30 copias de la base y además la primera de cada mes durante 12 meses.
  Las copias de los adjuntos no se borran nunca.
- **En el servidor (semanal):** un .zip con la base y los adjuntos en `storage/app/private/respaldos/servidor`
  (se guardan las últimas N, por defecto 4). Se baja desde el historial de la misma pantalla.
- **Antes de cada actualización** `actualizar.sh` hace además una copia con `respaldo.sh` en `~/respaldos`.
- **Aviso:** si la última copia en Drive falló o tiene más de dos días, el Administrador lo ve en el Inicio.

### La clave de cifrado

Todo lo que va a Drive está cifrado (AES-256). **Sin la clave no se puede recuperar nada, ni siquiera HB Tecnología.**
Anotala en papel y guardala fuera del club (y en un gestor de contraseñas). Si se cambia, las copias viejas
siguen necesitando la clave vieja.

### Tarea programada (una sola vez por instalación)

cPanel → **Tareas Cron** → "Una vez cada 15 minutos" (`*/15 * * * *`), comando:
```
cd /home/USUARIO/CARPETA && /opt/alt/php85/usr/bin/php artisan club:respaldo --programado
```
La pantalla de Copias de seguridad muestra el comando exacto para esa instalación. Si estaba la tarea vieja
de `respaldo.sh` (3:17), se borra. El cron no manda correo cuando todo sale bien; solo cuando falla.

A mano, por Terminal: `php artisan club:respaldo --destino=drive` o `--destino=local`.

### Restaurar desde el sistema

Configuración → Copias de seguridad:

- **Historial → Restaurar:** vuelve todo el sistema al momento de esa copia (de Drive o del servidor).
  Pide escribir RESTAURAR y la contraseña. **Antes de empezar guarda solo una copia de cómo está todo**
  (aparece en el historial como "antes de restaurar"), así que siempre se puede volver atrás.
  Si la restauración se corta a la mitad, el sistema vuelve solo al estado anterior.
- **Restaurar desde un archivo:** para una copia que no está en el historial. Acepta la copia de Drive
  (`base_…sql.gz.enc`, pide la clave si es distinta de la cargada), la del servidor (`copia_…zip`) o una base `.sql.gz`
  (incluso las de `respaldo.sh`).
- **Recuperar adjuntos desde Drive:** baja los estudios, recetas y fotos que faltan o están dañados. No borra nada.
- Se conservan la conexión con Drive, la clave, los horarios y el historial de copias.
  Los usuarios y contraseñas vuelven a ser los de la fecha de la copia.

**Descargar** en el historial baja la base de Drive ya descifrada (`.sql.gz`, se importa con phpMyAdmin).
Sin el sistema, cualquier copia `.enc` se descifra en una PC con PHP (por ejemplo XAMPP):
```
php instalador/descifrar.php base_AAAA-MM-DD_HHMMSS.sql.gz.enc
```

### Desastre: se perdió el servidor completo

1. Instalar el sistema de nuevo (sección 6) y crear un administrador con `php artisan club:admin`.
2. Desde Google Drive (carpeta "Gestión de Clubes – nombre del club" → "Base de datos") bajar la copia más reciente.
3. Entrar al sistema → Configuración → Copias de seguridad → **Restaurar desde un archivo**, subir esa copia
   y escribir la clave. (Si el archivo supera el límite de subida del hosting: descifrarlo con `descifrar.php`
   e importarlo con phpMyAdmin.)
4. Volver a entrar con un usuario de la copia → Copias de seguridad → **Conectar Google Drive con la MISMA cuenta**
   y cargar la clave.
5. Tocar **Recuperar adjuntos desde Drive** (o por Terminal `php artisan club:restaurar-adjuntos`).

## 9. Google Drive: configuración de HB Tecnología (una sola vez)

Para que los clubes puedan conectar su Drive hace falta un "cliente OAuth" de Google. Se crea una sola vez y
sirve para todas las instalaciones.

1. Entrar a https://console.cloud.google.com con la cuenta de HB → **Crear proyecto** (ej. "Gestion de Clubes").
2. **APIs y servicios → Biblioteca** → buscar **Google Drive API** → **Habilitar**.
3. **Google Auth Platform** (antes "Pantalla de consentimiento de OAuth") → **Comenzar**:
   nombre "Gestión de Clubes", email de asistencia, público **Externo**, email de contacto → Crear.
4. **Público (Audience)** → **Publicar app** (pasar a "En producción"). Si queda "En prueba", la conexión con
   Drive se corta sola a los 7 días. Los permisos que pide el sistema (solo los archivos que crea él mismo,
   y el email) no requieren verificación de Google.
5. **Clientes → Crear cliente** → tipo **Aplicación web**, nombre "Gestión de Clubes".
   En **URIs de redireccionamiento autorizados** agregar una por cada instalación:
   ```
   https://2840gestsegu.hbtecnologia.com.ar/config/respaldos/google/callback
   http://localhost/GesSeguJuga/public/config/respaldos/google/callback
   ```
   (la URL exacta de cada instalación aparece en la pantalla de Copias de seguridad).
6. Copiar **ID de cliente** y **Secreto del cliente** (el secreto se ve una sola vez; guardarlo) y ponerlos en el
   `.env` de cada instalación:
   ```
   GOOGLE_CLIENT_ID=xxxxxxxx.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=xxxxxxxx
   ```
   y después `php artisan config:clear` (en el servidor, `php artisan optimize`).

Cada club conecta **su propia** cuenta de Google: las copias quedan en el Drive del club, no en el de HB.

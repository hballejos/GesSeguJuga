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
4. **Aseguradoras y pólizas:** cada aseguradora con sus pólizas (PDF incluidos). En cada póliza marcá **qué actividades cubre**:
   así el sistema sabe en qué póliza hay que dar de alta a cada jugador. También **Profesionales** (médicos, kinesiólogos...).
5. **Importar padrón:** descargá la plantilla **Excel** (trae listas desplegables con las actividades y categorías cargadas),
   completala y subila tal cual (.xlsx). Sirve para cargar los ~600 jugadores de una vez.
6. **Usuarios y perfiles:** creá los usuarios. Si hace falta, armá perfiles nuevos con permisos a medida.
7. **Datos del club → Correo saliente:** para que funcione "¿Olvidaste tu contraseña?" (opcional).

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
| Presentar un siniestro | En el siniestro → **Presentación a la aseguradora**: revisa qué falta (DNI, CBU, comprobantes, N° de siniestro…) y arma la **denuncia** (formulario oficial de SANCOR completado), la **solicitud de pago** (Word y PDF, con el monto en letras), la **liquidación** (reintegrables y no reintegrables) y un **.zip** con todo. Antes: cargar en *Datos del club* la razón social, la dirección, el CBU y el comprobante de CBU firmado por el tesorero, y en el jugador su DNI (Documentos, tipo "DNI") |
| Altas al seguro | *Seguros → Altas y bajas → Altas pendientes*: por póliza, "Ver / imprimir listado" o "Excel", se manda a la aseguradora y después **"Marcar como asegurados"** (todos juntos, con la fecha) |
| Bajas del seguro (mensual) | *Altas y bajas → Bajas pendientes*: aparecen solos los que pasaron a baja o dejaron la actividad. Listado → aseguradora → **"Dar de baja"** con la fecha. Quedan como "SEGURO DADO DE BAJA" + fecha |
| Documentos del jugador | Ficha del jugador (o *Editar datos*) → **Documentos**: ficha de alta firmada, DNI, carnet, apto médico (PDF o fotos) |
| Ficha de alta para padres | *Jugadores → Ficha de alta para imprimir*: en blanco, con las actividades y categorías del club |
| Aumentar las cuotas | *Valores de cuota → Aumento por porcentaje*: se marcan los valores, el % y el redondeo; muestra el nuevo valor antes de aplicar. *Mismo valor para varias categorías* carga un monto a muchas categorías juntas |
| Informes | *Informes*: jugadores por actividad y categoría, altas y bajas por período, seguro por póliza, cobranza, siniestros. Todos se imprimen y bajan en Excel |

**Importante:** los gastos de siniestros **no** suman en Caja (como pediste).

## 4. Perfiles, permisos y contraseñas

Cada usuario tiene un perfil, y el perfil define qué puede ver y hacer (*Configuración → Usuarios y perfiles*).
Vienen tres, que se pueden ajustar, y se pueden crear más (por ejemplo "Tesorería" o "Coordinador de hockey"):

- **Administrador:** todo, siempre (no se edita). Es el único que puede crear administradores y cambiar perfiles.
- **Administrativo:** carga y cobra, pero no configura ni elimina/anula.
- **Consulta (celular):** solo busca por DNI y ve si tiene seguro y si debe cuota.

El menú, los botones y cada pantalla respetan los permisos del perfil.

**Contraseña olvidada:** en la pantalla de ingreso, "¿Olvidaste tu contraseña?" manda un link por email (hay que
configurar el correo en *Datos del club → Correo saliente*). Sin correo, o si no le llega, el Administrador entra a
*Usuarios → Editar → Blanquear contraseña*: el sistema muestra una contraseña temporal una sola vez y la persona
tiene que cambiarla al entrar.

## 5. App para el celular

Entrando desde el celular a `/consulta` con un usuario de consulta, en el menú del navegador elegí
**“Agregar a la pantalla de inicio”**. Queda como una app. Para que se pueda instalar, el sistema tiene
que estar publicado con **https** (en la PC local funciona solo como página).

## 5 bis. Ingreso con huella

Cada usuario registra su celular o PC en **Mi contraseña → Ingreso con huella** y después entra con
**Ingresar con huella**. Necesita que el sistema se abra con **https** (en la PC funciona con `http://localhost`).
La llave queda atada a la dirección con la que se registró: si el club cambia de dominio, hay que registrar de nuevo.
Si alguien pierde el celular: *Usuarios → Editar → Quitar ingreso con huella*.

## 6. Pasarlo al servidor

- Subí la carpeta completa (con `vendor`) y apuntá el dominio a la carpeta **`public`**.
- En el `.env` del servidor: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`, y los datos de MySQL.
- Corré `php artisan migrate --force` y `php artisan club:admin` (o importá la base de la PC).
- Los archivos adjuntos se guardan en `storage/app/private` (no son públicos). Las copias del sistema (sección 8) los incluyen.

## 7. Datos sensibles

El sistema guarda datos de salud de menores (Ley 25.326). Los estudios y recetas solo los ven
los perfiles Administrador y Administrativo. Usá contraseñas fuertes y hacé copias de seguridad
periódicas de la base y de `storage/app/private`.

El link del recibo que se manda por WhatsApp es público pero imposible de adivinar (40 caracteres al azar).

## 8. Copias de seguridad

Se configuran desde el sistema: **Configuración → Copias de seguridad** (solo Administrador).

- **Google Drive (diaria, fuera del servidor):** todos los días, a partir de la hora elegida, una **copia completa**
  cifrada (`copia_…zip.enc`: la base y todos los adjuntos — estudios, recetas, fotos, logo, certificados).
  Además cada adjunto se sube cifrado de a uno (solo los nuevos o modificados) para poder recuperarlos sueltos.
  En Drive se guardan las últimas 30 copias completas y además la primera de cada mes durante 12 meses.
  Los adjuntos sueltos no se borran nunca.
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
  (`copia_…zip.enc` completa, o `base_…sql.gz.enc` de las anteriores a la v11; pide la clave si es distinta de la cargada), la del servidor (`copia_…zip`) o una base `.sql.gz`
  (incluso las de `respaldo.sh`).
- **Recuperar adjuntos desde Drive:** baja los estudios, recetas y fotos que faltan o están dañados. No borra nada.
- Se conservan la conexión con Drive, la clave, los horarios y el historial de copias.
  Los usuarios y contraseñas vuelven a ser los de la fecha de la copia.

**Descargar** en el historial baja la copia de Drive ya descifrada (`copia_….zip` con `base.sql.gz` y la carpeta `archivos`; la base se importa con phpMyAdmin).
Sin el sistema, cualquier copia `.enc` se descifra en una PC con PHP (por ejemplo XAMPP):
```
php instalador/descifrar.php copia_AAAA-MM-DD_HHMMSS.zip.enc   (queda copia_….zip: base.sql.gz + carpeta archivos)
```

### Desastre: se perdió el servidor completo

1. Instalar el sistema de nuevo (sección 6) y crear un administrador con `php artisan club:admin`.
2. Desde Google Drive (carpeta "Gestión de Clubes – nombre del club" → "Copias completas", o "Base de datos" en las instalaciones anteriores) bajar la copia más reciente.
3. Entrar al sistema → Configuración → Copias de seguridad → **Restaurar desde un archivo**, subir esa copia
   y escribir la clave. (Si el archivo supera el límite de subida del hosting: descifrarlo con `descifrar.php`
   e importarlo con phpMyAdmin.)
4. Volver a entrar con un usuario de la copia → Copias de seguridad → **Conectar Google Drive con la MISMA cuenta**
   y cargar la clave.
5. Tocar **Recuperar adjuntos desde Drive** (o por Terminal `php artisan club:restaurar-adjuntos`).

## 9. Google Drive: la aplicación de HB Tecnología (una sola vez para todos los clubes)

Los clubes conectan su Drive con un código (google.com/device), sin cargar nada técnico. Para eso el sistema trae
incluida una "aplicación de Google" de HB Tecnología. Se crea **una sola vez** y sirve para todas las instalaciones,
sin registrar cada dominio:

1. Entrar a https://console.cloud.google.com con la cuenta de HB → **Crear proyecto** (ej. "Gestion de Clubes").
2. **APIs y servicios → Biblioteca** → buscar **Google Drive API** → **Habilitar**.
3. **Google Auth Platform** (antes "Pantalla de consentimiento de OAuth") → **Comenzar**:
   nombre "Gestión de Clubes", email de asistencia, público **Externo**, email de contacto → Crear.
4. **Público (Audience)** → **Publicar app** (pasar a "En producción"). Si queda "En prueba", la conexión con
   Drive se corta sola a los 7 días. Los permisos que pide el sistema (solo los archivos que crea él mismo,
   y el email) no requieren verificación de Google.
5. **Clientes → Crear cliente** → tipo **"TVs y dispositivos de entrada limitada"** (en inglés "TVs and Limited Input devices"),
   nombre "Gestión de Clubes". No pide direcciones de retorno.
6. Copiar el **ID de cliente** y el **Secreto del cliente** y pegarlos en `config/respaldos.php` del repositorio:
   ```php
   'client_id' => env('GOOGLE_CLIENT_ID') ?: 'xxxxxxxx.apps.googleusercontent.com',
   'client_secret' => env('GOOGLE_CLIENT_SECRET') ?: 'GOCSPX-xxxxxxxx',
   ```
   Commit + push: todas las instalaciones la toman al actualizarse. (En este tipo de cliente Google no trata el
   secreto como secreto: es una app "instalada". Igual se puede poner en el `.env` en lugar del repositorio.)

Cada club conecta **su propia** cuenta de Google: las copias quedan en el Drive del club, no en el de HB.
Si un club quiere usar su propio proyecto de Google, lo carga en *Copias de seguridad → Avanzado*.

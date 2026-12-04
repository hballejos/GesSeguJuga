# GesSeguJuga – Sistema de Jugadores, Cuotas y Seguros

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

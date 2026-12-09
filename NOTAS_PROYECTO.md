# Gestión de Clubes (GesSeguJuga) – Notas del proyecto

Última actualización: 9 de diciembre de 2026.

## Estado

- Instalado y funcionando en la PC: `C:\xampp\htdocs\GesSeguJuga` → http://localhost/GesSeguJuga/public
- Versiones: **PHP 8.5.13 (XAMPP) · Laravel 13 · MariaDB de XAMPP · base `gessegujuga`**.
- Separado de la guardería (`g_nautica`): base, carpeta y archivos propios.
- Módulos: jugadores (tutores múltiples, actividades, pólizas con cartel verde/rojo), cuotas por
  actividad/edad/categoría, cobro en efectivo o transferencia con recibo y WhatsApp, deudores, caja con
  cierre de efectivo, siniestros (atenciones con profesional y hora, adjuntos, gastos fuera de caja,
  legajo PDF/ZIP), profesionales, usuarios con 3 perfiles, consulta por DNI para celular, importación de padrón.

## Actualización del 9/12/2026 (documento ACTUALIZACIONES)

Hecho:
- Nombre del sistema: **Gestión de Clubes**, con logo de HB (ícono de la app, pestaña del navegador, pie de pantalla).
- Datos del club: logo del club, paletas de colores (o colores propios), subtítulo "Gestión de Jugadores y Cuotas Deportivas", email y CUIT.
- Recibo con el logo del club en el encabezado y como marca de agua.
- Cobro por transferencia: se adjunta el comprobante (al cobrar o después, desde el recibo). Visible en Recibos y Caja.
- Jugadores → "Exportar para el seguro": planilla por actividad/categoría con los datos que pide la aseguradora.
- Foto del jugador (subir o sacar con la cámara) y ficha imprimible con firmas.
- **Copias de seguridad dentro del sistema** (Configuración → Copias de seguridad): Google Drive diaria y cifrada
  (AES-256, clave del club), adjuntos incrementales, retención 30 diarias + 12 mensuales; copia semanal en el
  servidor; historial, descarga descifrada, aviso en el Inicio. Cron cada 15 min `club:respaldo --programado`.
  Restauración desde el sistema (historial o archivo subido, con copia previa automática y vuelta atrás si falla),
  "Recuperar adjuntos desde Drive", `instalador/descifrar.php`, `club:descifrar`, `club:restaurar-adjuntos` (LEEME 8 y 9).

Pendiente:
- Error 503 en siniestros con perfil administrativo: esperando los registros del servidor.
- Ingreso con huella en el celular: con `laravel/passkeys` (paquete oficial de Laravel, versión 0.x). Entrega aparte.
- Crear el cliente OAuth de Google (LEEME sección 9) y cargar GOOGLE_CLIENT_ID/SECRET en el .env del servidor.

## Decisiones tomadas

- Los sistemas (club de seguros y guardería) quedan **separados**, cada uno con su base y su carpeta.
- **La guardería no se toca por ahora** (la están probando en `01demonautica25.hbtecnologia.com.ar`).
  Se actualiza después, usando la experiencia de este sistema.
- Recibos internos, **sin factura electrónica**.
- WhatsApp por **link** (`wa.me`) con el mensaje armado; la API oficial queda para más adelante.
- El instalador usa siempre el PHP de XAMPP; el Composer global sigue con `C:\php82` para no afectar la guardería.

## Próximo paso: diseño por club ("marca blanca")

Objetivo: que cada club que use el sistema tenga su propia identidad, sin tocar código.

- Subir **logo** (menú, login, recibo, legajo, ícono de la app del celular).
- Elegir **color principal** (y quizá uno secundario) con vista previa.
- **Datos del club**: nombre, dirección, teléfono, email, CUIT, redes, texto al pie del recibo.
- Ver si cada club es **una instalación separada** (recomendado, igual que la guardería) o varios clubes en una misma instalación.

## Pendientes

1. (EN CURSO) Publicar en un subdominio de prueba (por ejemplo `club-demo.hbtecnologia.com.ar`) **con HTTPS**.
2. **HTTPS en la guardería** (hoy el navegador marca "No seguro").
3. Guardería en la PC: agregar un `.htaccess` en la raíz de `g_nautica` para que no se pueda abrir el `.env`
   ni ejecutar `reset_admin.php` desde la red; borrar los archivos sueltos `default(0)` y `timestamps()`.
4. Actualizar la guardería a Laravel 13 / PHP 8.5: revisar Laravel-Excel (3.1) con PHP 8.5;
   dompdf ya es compatible desde la 3.1.2 y Filament 5 funciona con Laravel 13.
5. Normalizar Composer al PHP de XAMPP y sacar `C:\php82` del PATH, una vez actualizada la guardería.
6. (HECHO) Copias: módulo en el sistema (Drive + servidor). `respaldo.sh` queda solo para antes de cada actualización.

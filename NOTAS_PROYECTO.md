# GesSeguJuga – Notas del proyecto

Última actualización: 4 de diciembre de 2026.

## Estado

- Instalado y funcionando en la PC: `C:\xampp\htdocs\GesSeguJuga` → http://localhost/GesSeguJuga/public
- Versiones: **PHP 8.5.13 (XAMPP) · Laravel 13 · MariaDB de XAMPP · base `gessegujuga`**.
- Separado de la guardería (`g_nautica`): base, carpeta y archivos propios.
- Módulos: jugadores (tutores múltiples, actividades, pólizas con cartel verde/rojo), cuotas por
  actividad/edad/categoría, cobro en efectivo o transferencia con recibo y WhatsApp, deudores, caja con
  cierre de efectivo, siniestros (atenciones con profesional y hora, adjuntos, gastos fuera de caja,
  legajo PDF/ZIP), profesionales, usuarios con 3 perfiles, consulta por DNI para celular, importación de padrón.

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
6. Backups automáticos: base de datos + `storage/app/private` (adjuntos).

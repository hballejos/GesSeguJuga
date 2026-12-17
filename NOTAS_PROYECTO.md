# Gestión de Clubes (GesSeguJuga) – Notas del proyecto

Última actualización: 15 de diciembre de 2026.

## Estado

- Instalado y funcionando en la PC: `C:\xampp\htdocs\GesSeguJuga` → http://localhost/GesSeguJuga/public
- Versiones: **PHP 8.5.13 (XAMPP) · Laravel 13 · MariaDB de XAMPP · base `gessegujuga`**.
- Separado de la guardería (`g_nautica`): base, carpeta y archivos propios.
- Módulos: jugadores (tutores múltiples, actividades, pólizas con cartel verde/rojo), cuotas por
  actividad/edad/categoría, cobro en efectivo o transferencia con recibo y WhatsApp, deudores, caja con
  cierre de efectivo, siniestros (atenciones con profesional y hora, adjuntos, gastos fuera de caja,
  legajo PDF/ZIP), profesionales, usuarios con perfiles configurables, consulta por DNI para celular,
  importación de padrón, seguros por póliza con altas/bajas masivas, informes, copias de seguridad.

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

## Actualización del 11/12/2026 (v9: segundo documento ACTUALIZACIONES)

Hecho:
1. **Recuperar contraseña:** link por email ("¿Olvidaste tu contraseña?"), correo SMTP configurable en Datos del club,
   y blanqueo por el Administrador con contraseña temporal que obliga a cambiarla.
2. **Plantilla de importación en Excel (.xlsx)** con encabezados, solapa "Listas" con actividades/categorías cargadas y
   listas desplegables (actividad/categoría, sexo, relación). Importa .xlsx y .csv. Actividad y categoría tienen que existir.
   Criterio único de mayúsculas ("Pérez de la Fuente") en importación y carga a mano; migración que unifica lo cargado.
3–5. **Seguros rearmados:** cada aseguradora tiene pólizas (con PDF y las actividades que cubren). Coberturas por jugador
   y póliza: asegurado desde el alta hasta la baja (sin vencimiento). Altas y bajas pendientes calculadas solas,
   listado para la aseguradora (imprimir/Excel), marcado masivo con fecha, historial de listados enviados.
   Cartel: CON SEGURO / FALTA ALTA / SIN SEGURO / SEGURO DADO DE BAJA + fecha. Tablas: polizas, actividad_poliza,
   coberturas (ex polizas por jugador), seguro_envios.
6. **Documentos del jugador** (ficha de alta, DNI, carnet, apto médico) en su ficha y en Editar datos.
7. **Menú con grupos plegables** que recuerdan su estado.
8. **Informes:** jugadores por actividad/categoría, altas y bajas por período, seguro por póliza, cobranza, siniestros;
   imprimir y Excel. Se guarda la fecha de baja del jugador y de cada actividad.
9. **Valores de cuota:** mismo valor para varias categorías de una vez y aumento por % con redondeo y vista previa.
10. **Ficha de alta en blanco** para padres/tutores (una hoja A4, con actividades y categorías del club).
11. **Perfiles configurables:** permisos por módulo, perfiles nuevos, menú/botones/rutas según permisos. Solo el
    Administrador cambia perfiles o crea administradores.
- **Google Drive con código** (google.com/device): la app de Google de HB va en `config/respaldos.php` (cliente tipo
  "TVs y dispositivos"), sin registrar dominios; opción avanzada de app propia por club.
- La restauración ahora vacía la base antes de importar (no quedan tablas más nuevas que la copia).

## Actualización del 15/12/2026 (v10: presentación de siniestros a la aseguradora)

- Siniestro → **Presentación a la aseguradora**: controles de lo que falta + documentos + .zip.
- **SANCOR** (Aseguradoras → Formularios = sancor): denuncia sobre su PDF oficial (plantilla limpia en
  `resources/plantillas/sancor/denuncia.pdf`, sin los datos de ejemplo; posiciones en `app/Support/Siniestros/SancorCampos.php`)
  y solicitud de pago desde `resources/plantillas/sancor/solicitud_pago.docx` (marcadores {{...}}) en Word y PDF.
  Si el jugador es menor firma el tutor principal. Certificado N° en blanco.
- Gastos con **tipo** y **reintegrable**; cada aseguradora define qué tipos no reintegra (SANCOR: Traslado).
  La solicitud pide solo el total reintegrable; la liquidación muestra los no reintegrables aparte.
- CBU y certificado/s de CBU firmados (uno o varios) se cargan una vez en Datos del club y salen de ahí.
- Datos nuevos: siniestro (hora, testigos, acta policial, accidentes previos), jugador (CP, provincia), club (razón social,
  dirección por partes, banco, CBU, titular, comprobante de CBU firmado).
- PDF y Word sin librerías: `app/Support/Pdf` (escribir sobre un PDF, PDF simple) y `app/Support/Docx.php`. `numero_a_letras()`.
- Para sumar otra aseguradora: su PDF en `resources/plantillas/<clave>/`, las posiciones de sus casilleros y un método
  en `PresentacionSiniestro`, más la entrada en `Aseguradora::FORMATOS`.

Pendiente:
- Crear la aplicación de Google de HB (LEEME sección 9) y pegar ID y secreto en `config/respaldos.php`.
- Manual de usuario y manual técnico (cuando quede cerrada la parte de Google Drive).

## Actualización del 17/12/2026 (v11: jugadores del período / históricos, historial y auditoría)

- **Jugadores del período** (estado `activo`) e **históricos** (estado `baja`): sin temporadas; cada alta y paso a históricos queda en
  `jugador_periodos` (alta, baja, motivo, usuario). Se abre/cierra solo en `Jugador::booted()` al cambiar el estado.
  `PeriodoService`: darAlta (misma actividad que la última vez o una elegida), pasarAHistoricos, todosAHistoricos (con copia previa).
- Jugador nuevo = activo, con actividad obligatoria → queda en Seguros → Altas pendientes. Si el DNI ya existe (activo o histórico)
  no se carga de nuevo: se avisa y se ofrece la ficha para reactivarlo. Importar padrón reactiva a los históricos que vienen en el archivo.
- El estado ya no se edita en el formulario: botones "Pasar a históricos" (ficha y listado, uno o varios) y "Dar de alta en el período".
- Permisos nuevos: `jugadores.inicio_periodo` (pasar todos a históricos) y `config.auditoria`. Solo Administrador los tiene de entrada.
- **Auditoría** (`auditoria`, `App\Support\Auditor`, trait `Auditable` en los modelos): altas, modificaciones (antes → después) y
  eliminaciones; ingresos, salidas e intentos fallidos; descargas, exportaciones, importación, copias, restauración, limpieza.
  Secretos enmascarados. Se conserva al restaurar una copia. Configuración → Auditoría (filtros + Excel).
- **Drive guarda la copia completa**: `copia_…zip.enc` (base + todos los adjuntos, igual que la del servidor) en la carpeta de copias;
  los adjuntos sueltos se siguen subiendo (solo nuevos/modificados) para recuperarlos de a uno. Restaurar acepta `.zip.enc` y los `base_…sql.gz.enc` viejos.
- **Historial** en la ficha del jugador (`HistorialJugador`): períodos, actividades, seguro, siniestros, recibos, documentos y cambios.

## Actualización del 17/12/2026 (v12)

- Copia de Drive completa (ver v11 arriba: `copia_…zip.enc`).
- **Seguros**: filtro por actividad y categoría (además de póliza) en Altas pendientes, Bajas pendientes y Listados enviados;
  los listados (ver/imprimir y Excel) y el "marcar todos" respetan el filtro. `SegurosService::deLaActividad()` para las bajas.

## Actualización del 17/12/2026 (versión 13 de desarrollo = VERSIÓN 1.0, la inicial)

- **Ingreso con huella** (llaves de acceso / WebAuthn) sin librerías: `app/Support/WebAuthn` (CBOR, COSE→PEM, verificación ES256/RS256),
  `PasskeyController`, tabla `passkeys`, `public/js/huella.js`. Se registra desde "Mi contraseña"; en el ingreso, botón "Ingresar con huella".
  Exige huella/cara/PIN (UV), https (salvo localhost) y que el contador avance si el dispositivo lo lleva. El administrador puede
  quitar los dispositivos de un usuario (Usuarios → Editar). La llave queda atada al dominio con que se registró (rpId = host).
- **CBU**: se valida largo (22) y los dos dígitos verificadores (`cbu_valido()`).
- **Versión** en `Marca::VERSION` (se ve en el menú y en el ingreso). Los manuales llevan la misma versión.

## Numeración de versiones (desde el 17/12/2026)

Lo entregado hasta el 17/12/2026 (entregas de desarrollo v1 a v13) es la **versión 1.0**, la inicial con la que el club
empieza a trabajar. Desde ahí: 1.1, 1.2… para mejoras y arreglos; 2.0 para un cambio grande. Cada versión actualiza
`Marca::VERSION` / `VERSION_FECHA`, este archivo y el historial de los dos manuales.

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

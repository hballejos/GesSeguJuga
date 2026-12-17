<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Jugador;
use App\Models\Tutor;
use App\Services\SegurosService;
use App\Support\Excel\XlsxEscritor;
use App\Support\Excel\XlsxLector;
use App\Support\Marca;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importa el padrón de jugadores desde la plantilla Excel (.xlsx) o un CSV.
 * Si el DNI ya existe, actualiza los datos y no duplica.
 * Actividad y categoría tienen que existir (se eligen de la lista de la plantilla).
 */
class ImportarController extends Controller
{
    /** clave => título en la plantilla */
    public const COLUMNAS = [
        'apellido' => 'Apellido *',
        'nombre' => 'Nombre *',
        'dni' => 'DNI *',
        'fecha_nacimiento' => 'Fecha de nacimiento',
        'sexo' => 'Sexo',
        'actividad_categoria' => 'Actividad / Categoría',
        'telefono' => 'Celular',
        'email' => 'Email',
        'direccion' => 'Domicilio',
        'localidad' => 'Localidad',
        'asegurado_desde' => 'Asegurado desde',
        'tutor1_relacion' => 'Tutor 1 – Relación',
        'tutor1_nombre' => 'Tutor 1 – Nombre',
        'tutor1_apellido' => 'Tutor 1 – Apellido',
        'tutor1_dni' => 'Tutor 1 – DNI',
        'tutor1_telefono' => 'Tutor 1 – Celular',
        'tutor1_email' => 'Tutor 1 – Email',
        'tutor2_relacion' => 'Tutor 2 – Relación',
        'tutor2_nombre' => 'Tutor 2 – Nombre',
        'tutor2_apellido' => 'Tutor 2 – Apellido',
        'tutor2_dni' => 'Tutor 2 – DNI',
        'tutor2_telefono' => 'Tutor 2 – Celular',
        'tutor2_email' => 'Tutor 2 – Email',
        'detalles' => 'Observaciones',
    ];

    /** Nombres de columnas de la plantilla vieja (CSV) que se siguen aceptando */
    private const ALIAS = [
        'poliza_desde' => 'asegurado_desde',
        'fecha_de_nacimiento' => 'fecha_nacimiento',
        'domicilio' => 'direccion',
        'celular' => 'telefono',
        'observaciones' => 'detalles',
    ];

    private const FECHAS = ['fecha_nacimiento', 'asegurado_desde'];

    public function index()
    {
        return view('config.importar', ['columnas' => self::COLUMNAS]);
    }

    /** Plantilla Excel con listas desplegables tomadas de las actividades y categorías cargadas. */
    public function plantilla()
    {
        $actividades = Actividad::with('categorias')->where('activa', true)->orderBy('nombre')->get();
        $opciones = [];
        $listas = [['Actividad', 'Categoría', 'Para elegir en la planilla']];
        foreach ($actividades as $a) {
            if ($a->categorias->isEmpty()) {
                $opciones[] = $a->nombre;
                $listas[] = [$a->nombre, '', $a->nombre];
            }
            foreach ($a->categorias as $c) {
                $opciones[] = $a->nombre.' – '.$c->nombre;
                $listas[] = [$a->nombre, $c->nombre, $a->nombre.' – '.$c->nombre];
            }
        }
        $listas = array_map(fn ($f, $i) => $i === 0 ? array_map(fn ($v) => [$v, XlsxEscritor::ENCABEZADO], $f) : $f, $listas, array_keys($listas));

        $claves = array_keys(self::COLUMNAS);
        $col = fn (string $clave) => XlsxEscritor::columna(array_search($clave, $claves, true));
        $estilos = [];
        foreach ($claves as $i => $k) {
            $estilos[$i] = in_array($k, self::FECHAS, true) ? XlsxEscritor::FECHA
                : (str_contains($k, 'dni') || str_contains($k, 'telefono') ? XlsxEscritor::TEXTO : XlsxEscritor::NORMAL);
        }
        $ejemplo = [
            'apellido' => 'Pérez (ejemplo, borrar)', 'nombre' => 'Juan', 'dni' => '45123456',
            'fecha_nacimiento' => [XlsxEscritor::serie('2012-03-15'), XlsxEscritor::EJEMPLO_FECHA], 'sexo' => 'M',
            'actividad_categoria' => $opciones[0] ?? 'Fútbol – Sub 14', 'telefono' => '2914123456', 'email' => '',
            'direccion' => 'Calle 123', 'localidad' => 'Bahía Blanca', 'asegurado_desde' => '',
            'tutor1_relacion' => 'Madre', 'tutor1_nombre' => 'Laura', 'tutor1_apellido' => 'Gómez', 'tutor1_dni' => '28111222',
            'tutor1_telefono' => '2914123456', 'tutor1_email' => 'laura@mail.com',
        ];
        $filaEjemplo = array_map(function ($k) use ($ejemplo, $estilos, $claves) {
            $v = $ejemplo[$k] ?? '';
            $texto = $estilos[array_search($k, $claves, true)] === XlsxEscritor::TEXTO;

            return is_array($v) ? $v : [$v, $texto ? XlsxEscritor::EJEMPLO_TEXTO : XlsxEscritor::EJEMPLO];
        }, $claves);

        $hasta = 1000;
        $rel = '"'.implode(',', Tutor::RELACIONES).'"';
        $validaciones = [
            ['rango' => $col('sexo').'2:'.$col('sexo').$hasta, 'formula' => '"F,M,X"', 'mensaje' => 'F, M o X'],
            ['rango' => $col('tutor1_relacion').'2:'.$col('tutor1_relacion').$hasta, 'formula' => $rel],
            ['rango' => $col('tutor2_relacion').'2:'.$col('tutor2_relacion').$hasta, 'formula' => $rel],
        ];
        $xls = new XlsxEscritor(ltrim(Marca::colores()['lateral'], '#'), 'FFFFFF');
        if ($opciones) {
            $xls->nombre('ActividadCategoria', 'Listas!$C$2:$C$'.(count($opciones) + 1));
            $validaciones[] = ['rango' => $col('actividad_categoria').'2:'.$col('actividad_categoria').$hasta, 'formula' => 'ActividadCategoria',
                'mensaje' => 'Elegí la actividad y categoría de la lista (solapa "Listas"). Si falta, creala primero en el sistema.'];
        }

        $anchos = array_map(fn ($k) => match (true) {
            in_array($k, ['actividad_categoria', 'email', 'tutor1_email', 'tutor2_email', 'detalles', 'direccion'], true) => 26,
            in_array($k, self::FECHAS, true) => 14,
            $k === 'sexo' => 7,
            default => 16,
        }, $claves);

        $instrucciones = [
            [['Cómo completar la planilla', XlsxEscritor::TITULO]],
            [''],
            ['1. Una fila por jugador, en la solapa "Jugadores". Borrá la fila de ejemplo (en gris).'],
            ['2. Obligatorios: Apellido, Nombre y DNI (solo números). Si el DNI ya está cargado, se actualizan sus datos.'],
            ['3. Actividad / Categoría: elegila de la lista desplegable. Sale de lo cargado en el sistema (solapa "Listas").'],
            ['   Si falta una actividad o categoría, creala primero en Configuración → Actividades y categorías y bajá la plantilla de nuevo.'],
            ['4. Fechas en formato dd/mm/aaaa (por ejemplo 15/03/2012).'],
            ['5. "Asegurado desde": completalo solo si ya está dado de alta en la aseguradora. Si no, queda en Seguros → Altas pendientes.'],
            ['6. Nombres y apellidos se guardan siempre igual: "PÉREZ DE LA FUENTE" o "pérez de la fuente" quedan "Pérez de la Fuente".'],
            ['7. Sexo: F, M o X. Relación del tutor: '.implode(', ', Tutor::RELACIONES).'.'],
            ['8. Guardá el archivo como Excel (.xlsx) y subilo en Configuración → Importar padrón.'],
            [''],
            [['Plantilla generada el '.now()->format('d/m/Y H:i').' · '.Marca::nombreClub(), XlsxEscritor::EJEMPLO]],
        ];

        $xls->hoja('Jugadores', [
            array_map(fn ($t) => [$t, XlsxEscritor::ENCABEZADO], array_values(self::COLUMNAS)),
            $filaEjemplo,
        ], ['anchos' => $anchos, 'fijarFila' => true, 'listas' => $validaciones, 'estilosColumna' => $estilos])
            ->hoja('Listas', $listas, ['anchos' => [22, 22, 34], 'fijarFila' => true])
            ->hoja('Instrucciones', $instrucciones, ['anchos' => [120]]);

        $tmp = tempnam(sys_get_temp_dir(), 'plantilla');
        $xls->guardar($tmp);

        return response()->download($tmp, 'plantilla_jugadores_'.Str::slug(Marca::nombreClub()).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function importar(Request $request)
    {
        $request->validate(['archivo' => ['required', 'file', 'max:10240', 'extensions:xlsx,csv,txt']]);
        $archivo = $request->file('archivo');

        try {
            $filas = strtolower($archivo->getClientOriginalExtension()) === 'xlsx'
                ? XlsxLector::filas($archivo->getRealPath(), 'Jugadores')
                : $this->leerCsv($archivo->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo leer el archivo: '.$e->getMessage());
        }
        if (count($filas) < 2) {
            return back()->with('error', 'El archivo no tiene filas para importar.');
        }

        // Encabezados: acepta los títulos de la plantilla, las claves y los nombres viejos
        $mapa = [];
        foreach (self::COLUMNAS as $k => $t) {
            $mapa[$this->normalizar($t)] = $k;
            $mapa[$k] = $k;
        }
        $mapa += self::ALIAS + ['actividad' => 'actividad', 'categoria' => 'categoria'];
        $encabezado = array_map(fn ($h) => $mapa[$this->normalizar((string) $h)] ?? null, $filas[0]);
        if (! in_array('dni', $encabezado, true) || ! in_array('apellido', $encabezado, true)) {
            return back()->with('error', 'La primera fila tiene que tener los títulos de las columnas (al menos Apellido, Nombre y DNI). Descargá la plantilla.');
        }

        $res = ['creados' => 0, 'actualizados' => 0, 'reactivados' => 0, 'errores' => []];
        $actividades = Actividad::with('categorias')->get()->keyBy(fn ($a) => $this->clave($a->nombre));
        $seguros = app(SegurosService::class);

        foreach (array_slice($filas, 1) as $i => $valores) {
            $nFila = $i + 2;
            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $f = [];
            foreach ($encabezado as $k => $col) {
                if ($col !== null) {
                    $f[$col] = trim((string) ($valores[$k] ?? ''));
                }
            }
            if (str_contains(mb_strtolower(implode(' ', $f)), '(ejemplo')) {
                continue; // fila de ejemplo de la plantilla
            }
            $dni = preg_replace('/\D+/', '', $f['dni'] ?? '');
            if ($dni === '' || ($f['apellido'] ?? '') === '' || ($f['nombre'] ?? '') === '') {
                $res['errores'][] = "Fila {$nFila}: falta apellido, nombre o DNI.";

                continue;
            }

            // Actividad y categoría: tienen que existir
            [$act, $cat, $error] = $this->actividadCategoria($f, $actividades);
            if ($error) {
                $res['errores'][] = "Fila {$nFila} ({$f['apellido']}): {$error}";
            }

            try {
                DB::transaction(function () use ($f, $dni, &$res, $act, $cat, $seguros, $request, $nFila) {
                    $datos = array_filter([
                        'apellido' => $f['apellido'],
                        'nombre' => $f['nombre'],
                        'fecha_nacimiento' => $this->fecha($f['fecha_nacimiento'] ?? ''),
                        'sexo' => in_array(strtoupper($f['sexo'] ?? ''), ['F', 'M', 'X'], true) ? strtoupper($f['sexo']) : null,
                        'direccion' => $f['direccion'] ?? null,
                        'localidad' => $f['localidad'] ?? null,
                        'telefono' => $f['telefono'] ?? null,
                        'email' => $f['email'] ?? null,
                        'detalles' => $f['detalles'] ?? null,
                    ], fn ($v) => $v !== null && $v !== '');

                    $jugador = Jugador::where('dni', $dni)->first();
                    if ($jugador) {
                        // Estar en el padrón = juega en el período: si estaba en históricos, vuelve a estar activo
                        if ($jugador->estado !== 'activo') {
                            $datos['estado'] = 'activo';
                            $res['reactivados']++;
                        }
                        $jugador->update($datos);
                        $res['actualizados']++;
                    } else {
                        $jugador = Jugador::create($datos + ['dni' => $dni, 'estado' => 'activo']);
                        $res['creados']++;
                    }

                    if ($act) {
                        $insc = $jugador->inscripciones()->where('actividad_id', $act->id)->first();
                        if ($insc) {
                            $insc->update(['categoria_id' => $cat?->id ?? $insc->categoria_id, 'activa' => true]
                                + ($insc->activa ? [] : ['fecha_alta' => now()->toDateString()]));
                        } else {
                            $jugador->inscripciones()->create(['actividad_id' => $act->id, 'categoria_id' => $cat?->id, 'fecha_alta' => now()->toDateString()]);
                        }
                    }

                    foreach ([1, 2] as $n) {
                        $this->tutor($jugador, $f, $n);
                    }

                    // Si ya está asegurado: alta en las pólizas de sus actividades
                    if (($f['asegurado_desde'] ?? '') !== '') {
                        $desde = $this->fecha($f['asegurado_desde']);
                        if (! $desde) {
                            $res['errores'][] = "Fila {$nFila}: \"Asegurado desde\" no es una fecha válida (no se cargó el seguro).";
                        } else {
                            $pares = $seguros->requeridas($jugador)->map(fn ($p) => [$jugador->id, $p->id])->all();
                            if ($pares) {
                                $seguros->darAlta($pares, $desde, $request->user()->id);
                            } else {
                                $res['errores'][] = "Fila {$nFila}: su actividad no tiene póliza asignada (no se cargó el seguro).";
                            }
                        }
                    }
                });
            } catch (\Throwable $e) {
                $res['errores'][] = "Fila {$nFila}: ".$e->getMessage();
            }
        }

        \App\Support\Auditor::registrar('importacion', 'Jugadores', 'Importó el padrón "'.\Illuminate\Support\Str::limit($archivo->getClientOriginalName(), 80).'": '.$res['creados'].' nuevos, '.$res['actualizados'].' actualizados, '.count($res['errores']).' con error');

        return back()->with('ok', "Importación terminada: {$res['creados']} jugador(es) nuevos, {$res['actualizados']} actualizados"
            .($res['reactivados'] ? " ({$res['reactivados']} estaban en históricos y volvieron al período)" : '').'.')
            ->with('errores_importacion', $res['errores']);
    }

    /** @return array{0:?Actividad, 1:?\App\Models\Categoria, 2:?string} */
    private function actividadCategoria(array $f, $actividades): array
    {
        $textoAct = $f['actividad'] ?? '';
        $textoCat = $f['categoria'] ?? '';
        if (($f['actividad_categoria'] ?? '') !== '') {
            $partes = preg_split('/\s+[–—-]\s+/u', $f['actividad_categoria'], 2);
            $textoAct = $partes[0];
            $textoCat = $partes[1] ?? '';
        }
        if (trim($textoAct) === '') {
            return [null, null, null];
        }
        $act = $actividades->get($this->clave($textoAct));
        if (! $act) {
            return [null, null, "la actividad \"{$textoAct}\" no existe en el sistema (no se cargó la actividad)."];
        }
        if (trim($textoCat) === '') {
            return [$act, null, null];
        }
        $cat = $act->categorias->first(fn ($c) => $this->clave($c->nombre) === $this->clave($textoCat));

        return $cat ? [$act, $cat, null] : [$act, null, "la categoría \"{$textoCat}\" no existe en {$act->nombre} (se cargó la actividad sin categoría)."];
    }

    private function tutor(Jugador $jugador, array $f, int $n): void
    {
        $nombre = $f["tutor{$n}_nombre"] ?? '';
        if ($nombre === '') {
            return;
        }
        $dni = preg_replace('/\D+/', '', $f["tutor{$n}_dni"] ?? '');
        $tel = $f["tutor{$n}_telefono"] ?? '';
        $tutor = ($dni !== '' ? Tutor::where('dni', $dni)->first() : null)
            ?? ($tel !== '' ? Tutor::where('telefono', $tel)->first() : null);
        $datos = array_filter([
            'nombre' => $nombre,
            'apellido' => $f["tutor{$n}_apellido"] ?? null,
            'dni' => $dni ?: null,
            'telefono' => $tel ?: null,
            'email' => $f["tutor{$n}_email"] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
        if ($tutor) {
            $tutor->update($datos);
        } else {
            $tutor = Tutor::create($datos);
        }

        $rel = nombre_propio($f["tutor{$n}_relacion"] ?? '') ?: 'Tutor';
        $rel = collect(Tutor::RELACIONES)->first(fn ($r) => $this->clave($r) === $this->clave($rel)) ?? 'Tutor';
        $primero = $jugador->tutores()->count() === 0;
        $jugador->tutores()->syncWithoutDetaching([$tutor->id => ['relacion' => $rel, 'contacto_cobro' => $primero]]);
    }

    /** @return array<int, array<int,string>> */
    private function leerCsv(string $ruta): array
    {
        $contenido = file_get_contents($ruta);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252'); // Excel en Windows
        }
        $contenido = trim($contenido);
        $primeraLinea = strtok($contenido, "\r\n");
        $sep = substr_count($primeraLinea, ';') >= substr_count($primeraLinea, ',') ? ';' : ',';

        // fgetcsv respeta celdas con varias líneas (Alt+Enter en Excel) dentro de comillas
        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, $contenido);
        rewind($flujo);
        $filas = [];
        while (($valores = fgetcsv($flujo, null, $sep, '"', '')) !== false) {
            $filas[] = $valores;
        }
        fclose($flujo);

        return $filas;
    }

    /** "Tutor 1 – Relación" → "tutor_1_relacion" */
    private function normalizar(string $titulo): string
    {
        $t = strtolower(Str::ascii(str_replace('*', '', $titulo)));
        $t = trim(preg_replace('/[^a-z0-9]+/', '_', $t), '_');

        return preg_replace('/^tutor_(\d)_/', 'tutor$1_', $t);
    }

    /** "Fútbol", "FUTBOL " y "futbol" son la misma actividad. */
    private function clave(string $nombre): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', Str::ascii($nombre))));
    }

    /** Acepta número de fecha de Excel, 15/03/2012, 5/3/2012, 15-03-2012 o 2012-03-15. */
    private function fecha(string $txt): ?string
    {
        $txt = trim($txt);
        if ($txt === '') {
            return null;
        }
        if (preg_match('/^\d+(\.\d+)?$/', $txt) && (float) $txt > 1000) {
            return XlsxLector::fechaDeSerie($txt);
        }
        foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'j-n-Y', 'Y-m-d', 'd/m/y', 'j/n/y'] as $formato) {
            try {
                $f = Carbon::createFromFormat('!'.$formato, $txt);
                if ($f && $f->format($formato) === $txt) {
                    return $f->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }
}

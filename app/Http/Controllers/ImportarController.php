<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Aseguradora;
use App\Models\Jugador;
use App\Models\Tutor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Importa el padrón de jugadores desde un CSV (se exporta desde Excel: "Guardar como > CSV").
 * Si el DNI ya existe, actualiza los datos y no duplica.
 */
class ImportarController extends Controller
{
    public const COLUMNAS = [
        'apellido', 'nombre', 'dni', 'fecha_nacimiento', 'sexo', 'direccion', 'localidad', 'telefono', 'email',
        'actividad', 'categoria',
        'tutor1_relacion', 'tutor1_nombre', 'tutor1_apellido', 'tutor1_telefono', 'tutor1_email',
        'tutor2_relacion', 'tutor2_nombre', 'tutor2_apellido', 'tutor2_telefono', 'tutor2_email',
        'aseguradora', 'poliza_numero', 'poliza_desde', 'poliza_hasta', 'detalles',
    ];

    public function index()
    {
        return view('config.importar', ['columnas' => self::COLUMNAS]);
    }

    public function plantilla()
    {
        $ejemplo = [
            'Pérez', 'Juan', '45123456', '15/03/2012', 'M', 'Calle 123', 'Bahía Blanca', '', '',
            'Fútbol', 'Sub 14',
            'Madre', 'Laura', 'Gómez', '2914123456', 'laura@mail.com',
            'Padre', 'Carlos', 'Pérez', '2914654321', '',
            'La Segunda', 'POL-001', '01/01/2026', '31/12/2026', '',
        ];
        $csv = "\xEF\xBB\xBF".implode(';', self::COLUMNAS)."\r\n".implode(';', $ejemplo)."\r\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla_jugadores.csv"',
        ]);
    }

    public function importar(Request $request)
    {
        $request->validate(['archivo' => ['required', 'file', 'max:10240', 'extensions:csv,txt']]);

        $contenido = file_get_contents($request->file('archivo')->getRealPath());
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

        if (count($filas) < 2) {
            return back()->with('error', 'El archivo no tiene filas para importar.');
        }
        $encabezado = array_map(fn ($h) => strtolower(trim((string) $h)), $filas[0]);
        if (! in_array('dni', $encabezado, true) || ! in_array('apellido', $encabezado, true)) {
            return back()->with('error', 'La primera fila tiene que tener los títulos de las columnas (al menos apellido, nombre y dni). Descargá la plantilla.');
        }

        $res = ['creados' => 0, 'actualizados' => 0, 'errores' => []];
        $actividades = Actividad::all()->keyBy(fn ($a) => $this->clave($a->nombre));
        $aseguradoras = Aseguradora::all()->keyBy(fn ($a) => $this->clave($a->nombre));

        foreach (array_slice($filas, 1) as $i => $valores) {
            $nFila = $i + 2;
            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $f = [];
            foreach ($encabezado as $k => $col) {
                $f[$col] = trim((string) ($valores[$k] ?? ''));
            }
            $dni = preg_replace('/\D+/', '', $f['dni'] ?? '');
            if ($dni === '' || ($f['apellido'] ?? '') === '' || ($f['nombre'] ?? '') === '') {
                $res['errores'][] = "Fila {$nFila}: falta apellido, nombre o DNI.";

                continue;
            }

            try {
                DB::transaction(function () use ($f, $dni, &$res, $actividades, $aseguradoras, $nFila) {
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
                        $jugador->update($datos);
                        $res['actualizados']++;
                    } else {
                        $jugador = Jugador::create($datos + ['dni' => $dni, 'estado' => 'activo']);
                        $res['creados']++;
                    }

                    // Actividad y categoría (la categoría se crea si no existe)
                    if (($f['actividad'] ?? '') !== '') {
                        $act = $actividades->get($this->clave($f['actividad']));
                        if (! $act) {
                            $res['errores'][] = "Fila {$nFila}: la actividad \"{$f['actividad']}\" no existe (creala primero en Configuración).";
                        } else {
                            $catId = null;
                            if (($f['categoria'] ?? '') !== '') {
                                $catId = $act->categorias()->firstOrCreate(['nombre' => $f['categoria']])->id;
                            }
                            $insc = $jugador->inscripciones()->where('actividad_id', $act->id)->first();
                            if ($insc) {
                                $insc->update(['categoria_id' => $catId ?? $insc->categoria_id, 'activa' => true]);
                            } else {
                                $jugador->inscripciones()->create(['actividad_id' => $act->id, 'categoria_id' => $catId, 'fecha_alta' => now()->toDateString()]);
                            }
                        }
                    }

                    // Tutores
                    foreach ([1, 2] as $n) {
                        $nombre = $f["tutor{$n}_nombre"] ?? '';
                        if ($nombre === '') {
                            continue;
                        }
                        $tel = $f["tutor{$n}_telefono"] ?? '';
                        $tutor = $tel !== '' ? Tutor::where('telefono', $tel)->first() : null;
                        $datosT = array_filter([
                            'nombre' => $nombre,
                            'apellido' => $f["tutor{$n}_apellido"] ?? null,
                            'telefono' => $tel ?: null,
                            'email' => $f["tutor{$n}_email"] ?? null,
                        ], fn ($v) => $v !== null && $v !== '');
                        if ($tutor) {
                            $tutor->update($datosT);
                        } else {
                            $tutor = Tutor::create($datosT);
                        }
                        $rel = ucfirst(mb_strtolower($f["tutor{$n}_relacion"] ?? 'Tutor'));
                        $rel = in_array($rel, Tutor::RELACIONES, true) ? $rel : 'Tutor';
                        $primero = $jugador->tutores()->count() === 0;
                        $jugador->tutores()->syncWithoutDetaching([$tutor->id => ['relacion' => $rel, 'contacto_cobro' => $primero]]);
                    }

                    // Póliza
                    if (($f['aseguradora'] ?? '') !== '') {
                        $aseg = $aseguradoras->get($this->clave($f['aseguradora']));
                        if (! $aseg) {
                            $aseg = Aseguradora::create(['nombre' => $f['aseguradora']]);
                            $aseguradoras->put($this->clave($aseg->nombre), $aseg);
                        }
                        $desde = $this->fecha($f['poliza_desde'] ?? '');
                        $hasta = $this->fecha($f['poliza_hasta'] ?? '');
                        if ($desde && $hasta) {
                            $jugador->polizas()->updateOrCreate(
                                ['aseguradora_id' => $aseg->id, 'desde' => $desde],
                                ['hasta' => $hasta, 'numero' => $f['poliza_numero'] ?? null]
                            );
                        } else {
                            $res['errores'][] = "Fila {$nFila}: póliza sin fechas desde/hasta válidas (no se cargó).";
                        }
                    }
                });
            } catch (\Throwable $e) {
                $res['errores'][] = "Fila {$nFila}: ".$e->getMessage();
            }
        }

        return back()->with('ok', "Importación terminada: {$res['creados']} jugador(es) nuevos, {$res['actualizados']} actualizados.")
            ->with('errores_importacion', $res['errores']);
    }

    /** "Fútbol", "FUTBOL " y "futbol" son la misma actividad. */
    private function clave(string $nombre): string
    {
        return strtolower(trim(\Illuminate\Support\Str::ascii($nombre)));
    }

    /** Acepta 15/03/2012, 5/3/2012, 15-03-2012 o 2012-03-15. */
    private function fecha(string $txt): ?string
    {
        $txt = trim($txt);
        if ($txt === '') {
            return null;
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

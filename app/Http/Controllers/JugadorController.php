<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Aseguradora;
use App\Models\Inscripcion;
use App\Models\Jugador;
use App\Models\Poliza;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JugadorController extends Controller
{
    public function index(Request $request)
    {
        $q = Jugador::conResumen()
            ->with(['inscripciones' => fn ($i) => $i->where('activa', true), 'inscripciones.actividad', 'inscripciones.categoria']);
        $estado = $this->filtrar($q, $request);

        $jugadores = $q->orderBy('apellido')->orderBy('nombre')->paginate(30)->withQueryString();
        $actividades = Actividad::with('categorias')->orderBy('nombre')->get();

        return view('jugadores.index', compact('jugadores', 'actividades', 'estado'));
    }

    /** Aplica los filtros del listado (los mismos para ver y para exportar). Devuelve el estado elegido. */
    private function filtrar($q, Request $request): string
    {
        $q->buscar($request->query('q'));

        if ($request->filled('actividad')) {
            $q->whereHas('inscripciones', function ($i) use ($request) {
                $i->where('activa', true)->where('actividad_id', $request->query('actividad'));
                if ($request->filled('categoria')) {
                    $i->where('categoria_id', $request->query('categoria'));
                }
            });
        }
        if ($request->query('seguro') === 'con') {
            $q->whereHas('polizas', fn ($p) => $p->vigentes());
        } elseif ($request->query('seguro') === 'sin') {
            $q->whereDoesntHave('polizas', fn ($p) => $p->vigentes());
        }
        if ($request->query('deuda') === 'si') {
            $q->whereHas('cuotas', fn ($c) => $c->whereColumn('pagado', '<', 'monto'));
        }
        $estado = $request->query('estado', 'activo');
        if ($estado !== 'todos') {
            $q->where('estado', $estado);
        }

        return $estado;
    }

    /**
     * Planilla para la aseguradora: una fila por jugador y actividad, con los filtros del listado.
     * CSV separado por ";" con BOM UTF-8, para que Excel lo abra directo con acentos.
     */
    public function exportar(Request $request)
    {
        $q = Jugador::query()->with([
            'inscripciones' => fn ($i) => $i->where('activa', true), 'inscripciones.actividad', 'inscripciones.categoria',
            'polizas.aseguradora', 'tutores',
        ]);
        $this->filtrar($q, $request);

        $actividadId = $request->query('actividad');
        $categoriaId = $request->query('categoria');
        $partes = ['jugadores'];
        if ($actividadId && ($a = Actividad::find($actividadId))) {
            $partes[] = \Illuminate\Support\Str::slug($a->nombre);
        }
        if ($categoriaId && ($c = \App\Models\Categoria::find($categoriaId))) {
            $partes[] = \Illuminate\Support\Str::slug($c->nombre);
        }
        $partes[] = now()->format('Y-m-d');
        $nombre = implode('_', $partes).'.csv';

        $titulos = [
            'Apellido', 'Nombre', 'DNI', 'Fecha de nacimiento', 'Edad', 'Sexo', 'Domicilio', 'Localidad',
            'Actividad', 'Categoría', 'Aseguradora', 'N° de póliza', 'Vigencia desde', 'Vigencia hasta', 'Seguro',
            'Tutor', 'Teléfono de contacto', 'Email de contacto', 'Estado',
        ];

        return response()->streamDownload(function () use ($q, $titulos, $actividadId, $categoriaId) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $titulos, ';', '"', '');
            $q->orderBy('apellido')->orderBy('nombre')->chunk(200, function ($jugadores) use ($salida, $actividadId, $categoriaId) {
                foreach ($jugadores as $j) {
                    $poliza = $j->polizas->first(fn ($p) => $p->estaVigente()) ?? $j->polizas->first();
                    $tutor = $j->contactoCobro();
                    $inscripciones = $j->inscripciones
                        ->when($actividadId, fn ($c) => $c->where('actividad_id', (int) $actividadId))
                        ->when($categoriaId, fn ($c) => $c->where('categoria_id', (int) $categoriaId));
                    foreach ($inscripciones->isEmpty() ? [null] : $inscripciones as $i) {
                        fputcsv($salida, array_map([self::class, 'celda'], [
                            $j->apellido, $j->nombre, $j->dni,
                            $j->fecha_nacimiento?->format('d/m/Y'), $j->edad(), $j->sexo,
                            $j->direccion, $j->localidad,
                            $i?->actividad?->nombre, $i?->categoria?->nombre,
                            $poliza?->aseguradora?->nombre, $poliza?->numero,
                            $poliza?->desde?->format('d/m/Y'), $poliza?->hasta?->format('d/m/Y'),
                            $poliza && $poliza->estaVigente() ? 'Vigente' : 'Sin seguro vigente',
                            $tutor?->nombre_completo, $tutor?->telefono ?: $j->telefono, $tutor?->email ?: $j->email,
                            $j->estado === 'baja' ? 'Baja' : 'Activo',
                        ]), ';', '"', '');
                    }
                }
            });
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Evita que Excel interprete un texto como fórmula (=, +, -, @). */
    private static function celda($v): string
    {
        $v = (string) ($v ?? '');

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }

    /** Búsqueda rápida para autocompletar (JSON). */
    public function buscar(Request $request)
    {
        $res = Jugador::buscar($request->query('q'))->orderBy('apellido')->limit(15)
            ->get(['id', 'nombre', 'apellido', 'dni'])
            ->map(fn ($j) => ['id' => $j->id, 'texto' => $j->nombre_completo.' – DNI '.$j->dni]);

        return response()->json($res);
    }

    public function create()
    {
        return view('jugadores.form', [
            'jugador' => new Jugador(['estado' => 'activo']),
            'actividades' => Actividad::with('categorias')->where('activa', true)->orderBy('nombre')->get(),
            'aseguradoras' => Aseguradora::where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validarJugador($request);
        $request->validate([
            'tutores.*.nombre' => ['nullable', 'string', 'max:80'],
            'tutores.*.apellido' => ['nullable', 'string', 'max:80'],
            'tutores.*.telefono' => ['nullable', 'string', 'max:30'],
            'tutores.*.email' => ['nullable', 'email', 'max:120'],
            'tutores.*.relacion' => ['nullable', Rule::in(Tutor::RELACIONES)],
            'actividad_id' => ['nullable', 'exists:actividades,id'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'aseguradora_id' => ['nullable', 'exists:aseguradoras,id'],
            'poliza_numero' => ['nullable', 'string', 'max:60'],
            'poliza_desde' => ['nullable', 'required_with:aseguradora_id', 'date'],
            'poliza_hasta' => ['nullable', 'required_with:aseguradora_id', 'date', 'after_or_equal:poliza_desde'],
        ]);

        $jugador = DB::transaction(function () use ($request, $datos) {
            $jugador = Jugador::create($datos);

            $primero = true;
            foreach ((array) $request->input('tutores', []) as $t) {
                if (trim((string) ($t['nombre'] ?? '')) === '') {
                    continue;
                }
                $tutor = $this->buscarOCrearTutor($t);
                $jugador->tutores()->syncWithoutDetaching([$tutor->id => [
                    'relacion' => $t['relacion'] ?? 'Tutor',
                    'contacto_cobro' => $primero,
                ]]);
                $primero = false;
            }

            if ($request->filled('actividad_id')) {
                $jugador->inscripciones()->create([
                    'actividad_id' => $request->input('actividad_id'),
                    'categoria_id' => $request->input('categoria_id') ?: null,
                    'fecha_alta' => now()->toDateString(),
                ]);
            }

            if ($request->filled('aseguradora_id')) {
                $jugador->polizas()->create([
                    'aseguradora_id' => $request->input('aseguradora_id'),
                    'numero' => $request->input('poliza_numero'),
                    'desde' => $request->input('poliza_desde'),
                    'hasta' => $request->input('poliza_hasta'),
                ]);
            }

            return $jugador;
        });

        return redirect()->route('jugadores.show', $jugador)->with('ok', 'Jugador cargado.');
    }

    public function show(Jugador $jugador)
    {
        $jugador->load([
            'tutores', 'inscripciones.actividad', 'inscripciones.categoria', 'polizas.aseguradora',
            'cuotas', 'pagos', 'siniestros',
        ]);

        $deuda = (float) $jugador->cuotas->sum(fn ($c) => $c->saldo());
        $contacto = $jugador->contactoCobro();
        $linkDeuda = null;
        if ($deuda > 0 && $contacto) {
            $linkDeuda = wa_link($contacto->telefono, plantilla(cfg('mensaje_deuda', ''), [
                'tutor' => $contacto->nombre,
                'jugador' => $jugador->nombre.' '.$jugador->apellido,
                'monto' => pesos($deuda),
                'cuotas' => $jugador->cuotas->filter(fn ($c) => $c->saldo() > 0)->map(fn ($c) => $c->periodoTexto())->unique()->implode(', '),
            ]));
        }

        return view('jugadores.show', [
            'jugador' => $jugador,
            'actividades' => Actividad::with('categorias')->where('activa', true)->orderBy('nombre')->get(),
            'aseguradoras' => Aseguradora::where('activa', true)->orderBy('nombre')->get(),
            'deuda' => $deuda,
            'tieneSeguro' => $jugador->polizas->contains(fn ($p) => $p->estaVigente()),
            'contacto' => $contacto,
            'linkDeuda' => $linkDeuda,
        ]);
    }

    /** Ficha del jugador para imprimir o guardar en PDF. */
    public function ficha(Jugador $jugador)
    {
        $jugador->load(['tutores', 'inscripciones.actividad', 'inscripciones.categoria', 'polizas.aseguradora']);

        return view('jugadores.ficha', [
            'jugador' => $jugador,
            'poliza' => $jugador->polizas->first(fn ($p) => $p->estaVigente()),
        ]);
    }

    public function edit(Jugador $jugador)
    {
        return view('jugadores.form', [
            'jugador' => $jugador,
            'actividades' => collect(),
            'aseguradoras' => collect(),
        ]);
    }

    public function update(Request $request, Jugador $jugador)
    {
        $jugador->update($this->validarJugador($request, $jugador));

        return redirect()->route('jugadores.show', $jugador)->with('ok', 'Datos actualizados.');
    }

    public function destroy(Jugador $jugador)
    {
        if ($jugador->pagos()->exists() || $jugador->siniestros()->exists()) {
            return back()->with('error', 'El jugador tiene recibos o siniestros registrados: no se puede eliminar. Podés darlo de baja.');
        }
        $jugador->delete();

        return redirect()->route('jugadores.index')->with('ok', 'Jugador eliminado.');
    }

    // ---------- Tutores ----------
    public function agregarTutor(Request $request, Jugador $jugador)
    {
        $t = $request->validate([
            'tutor_id' => ['nullable', 'exists:tutores,id'],
            'nombre' => ['required_without:tutor_id', 'nullable', 'string', 'max:80'],
            'apellido' => ['nullable', 'string', 'max:80'],
            'dni' => ['nullable', 'string', 'max:15'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'relacion' => ['required', Rule::in(Tutor::RELACIONES)],
        ]);

        $tutor = ! empty($t['tutor_id']) ? Tutor::findOrFail($t['tutor_id']) : $this->buscarOCrearTutor($t);
        $esPrimero = $jugador->tutores()->count() === 0;
        $jugador->tutores()->syncWithoutDetaching([$tutor->id => [
            'relacion' => $t['relacion'],
            'contacto_cobro' => $esPrimero || $request->boolean('contacto_cobro'),
        ]]);
        if ($request->boolean('contacto_cobro')) {
            $this->marcarContacto($jugador, $tutor->id);
        }

        return back()->with('ok', 'Tutor agregado.');
    }

    public function actualizarTutor(Request $request, Jugador $jugador, Tutor $tutor)
    {
        $t = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['nullable', 'string', 'max:80'],
            'dni' => ['nullable', 'string', 'max:15'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'relacion' => ['required', Rule::in(Tutor::RELACIONES)],
        ]);
        $tutor->update($t);
        $jugador->tutores()->updateExistingPivot($tutor->id, ['relacion' => $t['relacion']]);
        if ($request->boolean('contacto_cobro')) {
            $this->marcarContacto($jugador, $tutor->id);
        }

        return back()->with('ok', 'Tutor actualizado.');
    }

    public function quitarTutor(Jugador $jugador, Tutor $tutor)
    {
        $jugador->tutores()->detach($tutor->id);
        if ($tutor->jugadores()->count() === 0) {
            $tutor->delete();
        }

        return back()->with('ok', 'Tutor quitado.');
    }

    // ---------- Actividades ----------
    public function agregarInscripcion(Request $request, Jugador $jugador)
    {
        $d = $request->validate([
            'actividad_id' => ['required', 'exists:actividades,id'],
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')->where('actividad_id', $request->input('actividad_id'))],
            'fecha_alta' => ['required', 'date'],
            'monto_especial' => ['nullable', 'numeric', 'min:0'],
        ]);
        $jugador->inscripciones()->create($d + ['activa' => true]);

        return back()->with('ok', 'Actividad agregada.');
    }

    public function actualizarInscripcion(Request $request, Inscripcion $inscripcion)
    {
        $d = $request->validate([
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')->where('actividad_id', $inscripcion->actividad_id)],
            'fecha_alta' => ['required', 'date'],
            'monto_especial' => ['nullable', 'numeric', 'min:0'],
        ]);
        $d['activa'] = $request->boolean('activa');
        $inscripcion->update($d);

        return back()->with('ok', 'Actividad actualizada.');
    }

    public function eliminarInscripcion(Inscripcion $inscripcion)
    {
        $inscripcion->delete();

        return back()->with('ok', 'Actividad eliminada del jugador.');
    }

    // ---------- Pólizas ----------
    public function agregarPoliza(Request $request, Jugador $jugador)
    {
        $jugador->polizas()->create($this->validarPoliza($request));

        return back()->with('ok', 'Póliza cargada.');
    }

    public function actualizarPoliza(Request $request, Poliza $poliza)
    {
        $poliza->update($this->validarPoliza($request));

        return back()->with('ok', 'Póliza actualizada.');
    }

    public function eliminarPoliza(Poliza $poliza)
    {
        $poliza->delete();

        return back()->with('ok', 'Póliza eliminada.');
    }

    // ---------- Auxiliares ----------
    private function validarJugador(Request $request, ?Jugador $jugador = null): array
    {
        $request->merge(['dni' => preg_replace('/\D+/', '', (string) $request->input('dni'))]);

        $d = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'apellido' => ['required', 'string', 'max:80'],
            'dni' => ['required', 'digits_between:6,10', Rule::unique('jugadores', 'dni')->ignore($jugador?->id)],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'sexo' => ['nullable', Rule::in(['F', 'M', 'X'])],
            'direccion' => ['nullable', 'string', 'max:160'],
            'localidad' => ['nullable', 'string', 'max:80'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'detalles' => ['nullable', 'string', 'max:5000'],
            'estado' => ['required', Rule::in(['activo', 'baja'])],
            'descuento_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $d['exento'] = $request->boolean('exento');
        $d['descuento_pct'] = $d['descuento_pct'] ?? 0;

        return $d;
    }

    private function validarPoliza(Request $request): array
    {
        return $request->validate([
            'aseguradora_id' => ['required', 'exists:aseguradoras,id'],
            'numero' => ['nullable', 'string', 'max:60'],
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /** Reutiliza el tutor si ya existe (mismo DNI o mismo celular), así los hermanos comparten padres. */
    private function buscarOCrearTutor(array $t): Tutor
    {
        $dni = preg_replace('/\D+/', '', (string) ($t['dni'] ?? ''));
        $tel = trim((string) ($t['telefono'] ?? ''));
        $existente = null;
        if ($dni !== '') {
            $existente = Tutor::where('dni', $dni)->first();
        }
        if (! $existente && $tel !== '') {
            $existente = Tutor::where('telefono', $tel)->first();
        }
        $datos = array_filter([
            'nombre' => $t['nombre'] ?? null,
            'apellido' => $t['apellido'] ?? null,
            'dni' => $dni ?: null,
            'telefono' => $tel ?: null,
            'email' => $t['email'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        if ($existente) {
            $existente->update($datos);

            return $existente;
        }

        return Tutor::create($datos);
    }

    private function marcarContacto(Jugador $jugador, int $tutorId): void
    {
        DB::table('jugador_tutor')->where('jugador_id', $jugador->id)->update(['contacto_cobro' => false]);
        DB::table('jugador_tutor')->where('jugador_id', $jugador->id)->where('tutor_id', $tutorId)->update(['contacto_cobro' => true]);
    }
}

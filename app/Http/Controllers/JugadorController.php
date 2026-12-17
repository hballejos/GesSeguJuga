<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Inscripcion;
use App\Models\Jugador;
use App\Models\Poliza;
use App\Services\PeriodoService;
use App\Services\SegurosService;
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
        $this->filtrar($q, $request, 'activo');

        $jugadores = $q->orderBy('apellido')->orderBy('nombre')->paginate(30)->withQueryString();
        $actividades = Actividad::with('categorias')->orderBy('nombre')->get();
        $historicos = Jugador::where('estado', 'baja')->count();

        return view('jugadores.index', compact('jugadores', 'actividades', 'historicos'));
    }

    /** Jugadores históricos: todos los que no están dados de alta en el período, con sus datos guardados. */
    public function historicos(Request $request)
    {
        $q = Jugador::query()->select('jugadores.*')
            ->selectSub(\App\Models\Cuota::selectRaw('COALESCE(SUM(monto - pagado), 0)')->whereColumn('cuotas.jugador_id', 'jugadores.id'), 'deuda')
            ->with(['periodos', 'inscripciones' => fn ($i) => $i->orderByDesc('fecha_baja'), 'inscripciones.actividad', 'inscripciones.categoria'])
            ->withCount('siniestros')
            ->buscar($request->query('q'))
            ->where('estado', 'baja');
        if ($request->filled('actividad')) {
            $q->whereHas('inscripciones', function ($i) use ($request) {
                $i->where('actividad_id', $request->query('actividad'));
                if ($request->filled('categoria')) {
                    $i->where('categoria_id', $request->query('categoria'));
                }
            });
        }
        if ($request->filled('nacidos')) {
            $q->whereYear('fecha_nacimiento', (int) $request->query('nacidos'));
        }

        return view('jugadores.historicos', [
            'jugadores' => $q->orderBy('apellido')->orderBy('nombre')->paginate(50)->withQueryString(),
            'actividades' => Actividad::with('categorias')->orderBy('nombre')->get(),
            'activos' => Jugador::where('estado', 'activo')->count(),
        ]);
    }

    /** Uno o varios históricos vuelven a jugar: alta en el período (y quedan pendientes de alta en el seguro). */
    public function darAltaPeriodo(Request $request, PeriodoService $periodos)
    {
        $d = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'modo' => ['required', Rule::in(['anterior', 'elegida'])],
            'actividad_id' => ['nullable', 'required_if:modo,elegida', 'exists:actividades,id'],
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')->where('actividad_id', $request->input('actividad_id'))],
            'fecha' => ['required', 'date'],
        ], ['ids.required' => 'Tildá al menos un jugador.', 'actividad_id.required_if' => 'Elegí la actividad.']);

        $jugadores = Jugador::whereIn('id', $d['ids'])->where('estado', 'baja')->get();
        $detalle = [];
        foreach ($jugadores as $j) {
            $detalle[] = $j->nombre_completo.' ('.$periodos->darAlta($j, $d['modo'], $d['actividad_id'] ?? null, $d['categoria_id'] ?? null, $d['fecha']).')';
        }
        if ($jugadores->count() === 1) {
            return redirect()->route('jugadores.show', $jugadores->first())
                ->with('ok', 'Dado de alta en el período: '.$detalle[0].'. Queda en Seguros → Altas pendientes para mandarlo a la aseguradora.');
        }

        return back()->with('ok', $jugadores->count().' jugador(es) dados de alta en el período. Quedan en Seguros → Altas pendientes para mandarlos a la aseguradora.');
    }

    /** Uno o varios activos pasan a históricos (dejan de jugar en el período). */
    public function pasarHistoricos(Request $request, PeriodoService $periodos)
    {
        $d = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'fecha' => ['nullable', 'date'],
            'motivo' => ['nullable', 'string', 'max:160'],
        ], ['ids.required' => 'Tildá al menos un jugador.']);

        $jugadores = Jugador::whereIn('id', $d['ids'])->where('estado', 'activo')->get();
        foreach ($jugadores as $j) {
            $periodos->pasarAHistoricos($j, $d['fecha'] ?? null, $d['motivo'] ?? null);
        }
        $msg = $jugadores->count() === 1 ? $jugadores->first()->nombre_completo.' pasó a históricos.' : $jugadores->count().' jugador(es) pasaron a históricos.';

        return back()->with('ok', $msg.' Si tenían seguro, quedan en Seguros → Bajas pendientes.');
    }

    /** Inicio de período: TODOS los activos pasan a históricos (con copia de seguridad previa). */
    public function todosHistoricos(Request $request, PeriodoService $periodos, \App\Services\RespaldoService $respaldos)
    {
        $d = $request->validate([
            'confirmacion' => ['required', 'in:HISTORICOS'],
            'motivo' => ['nullable', 'string', 'max:160'],
            'fecha' => ['required', 'date'],
        ], ['confirmacion.in' => 'Escribí HISTORICOS (en mayúsculas) para confirmar.', 'confirmacion.required' => 'Escribí HISTORICOS (en mayúsculas) para confirmar.']);

        @set_time_limit(0);
        $copia = $respaldos->copiaLocal('manual', $request->user()->id);
        if ($copia->estado !== 'ok') {
            return back()->with('error', 'No se pudo hacer la copia de seguridad previa ('.$copia->mensaje.'). No se cambió nada.');
        }
        $n = $periodos->todosAHistoricos($d['motivo'] ?: 'Inicio de período', $d['fecha']);

        return redirect()->route('jugadores.historicos')->with('ok', "{$n} jugadores pasaron a históricos (antes se hizo una copia de seguridad). Ahora dá de alta en el período a los que juegan: tildalos y usá \"Dar de alta en el período\".");
    }

    /** Aplica los filtros del listado (los mismos para ver y para exportar). Devuelve el estado elegido. */
    private function filtrar($q, Request $request, string $estado): void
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
        $q->conSeguro($request->query('seguro'));
        if ($request->query('deuda') === 'si') {
            $q->whereHas('cuotas', fn ($c) => $c->whereColumn('pagado', '<', 'monto'));
        }
        $q->where('estado', $estado);
    }

    /**
     * Planilla para la aseguradora: una fila por jugador y actividad, con los filtros del listado.
     * CSV separado por ";" con BOM UTF-8, para que Excel lo abra directo con acentos.
     */
    public function exportar(Request $request)
    {
        $historicos = $request->query('estado') === 'baja';
        $q = Jugador::query()->with([
            // de los históricos: la última actividad que hicieron
            'inscripciones' => fn ($i) => $historicos ? $i->orderByDesc('fecha_baja') : $i->where('activa', true), 'inscripciones.actividad', 'inscripciones.categoria',
            'coberturas.poliza.aseguradora', 'coberturas.poliza.actividades', 'coberturas.aseguradora', 'tutores',
        ]);
        if ($historicos) {
            $q->buscar($request->query('q'))->where('estado', 'baja');
            if ($request->filled('actividad')) {
                $q->whereHas('inscripciones', fn ($i) => $i->where('actividad_id', $request->query('actividad')));
            }
        } else {
            $this->filtrar($q, $request, 'activo');
        }
        \App\Support\Auditor::registrar('exportacion', 'Jugadores', 'Exportó a Excel el listado de jugadores '.($historicos ? 'históricos' : 'del período'));

        $actividadId = $request->query('actividad');
        $categoriaId = $request->query('categoria');
        $partes = [$historicos ? 'jugadores_historicos' : 'jugadores'];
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
            'Actividad', 'Categoría', 'Aseguradora', 'Póliza', 'N° de póliza', 'Asegurado desde', 'Baja del seguro', 'Seguro',
            'Tutor', 'Teléfono de contacto', 'Email de contacto', 'Estado',
        ];

        return response()->streamDownload(function () use ($q, $titulos, $actividadId, $categoriaId, $historicos) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $titulos, ';', '"', '');
            $q->orderBy('apellido')->orderBy('nombre')->chunk(200, function ($jugadores) use ($salida, $actividadId, $categoriaId, $historicos) {
                foreach ($jugadores as $j) {
                    $vigentes = $j->coberturas->filter(fn ($c) => $c->estaVigente());
                    $tutor = $j->contactoCobro();
                    $inscripciones = $j->inscripciones
                        ->when($historicos, fn ($c) => $c->take(1))
                        ->when($actividadId, fn ($c) => $c->where('actividad_id', (int) $actividadId))
                        ->when($categoriaId, fn ($c) => $c->where('categoria_id', (int) $categoriaId));
                    foreach ($inscripciones->isEmpty() ? [null] : $inscripciones as $i) {
                        // la cobertura de la póliza que cubre esa actividad (o la primera vigente, o la última)
                        $cob = $vigentes->first(fn ($c) => $i && $c->poliza && $c->poliza->actividades->contains('id', $i->actividad_id))
                            ?? $vigentes->first() ?? $j->coberturas->first();
                        fputcsv($salida, array_map([self::class, 'celda'], [
                            $j->apellido, $j->nombre, $j->dni,
                            $j->fecha_nacimiento?->format('d/m/Y'), $j->edad(), $j->sexo,
                            $j->direccion, $j->localidad,
                            $i?->actividad?->nombre, $i?->categoria?->nombre,
                            $cob?->poliza?->aseguradora?->nombre ?? $cob?->aseguradora?->nombre, $cob?->poliza?->nombre, $cob?->poliza?->numero ?? $cob?->numero,
                            $cob?->alta?->format('d/m/Y'), $cob?->baja?->format('d/m/Y'),
                            $cob && $cob->estaVigente() ? 'Asegurado' : ($cob?->baja ? 'Dado de baja' : 'Sin seguro'),
                            $tutor?->nombre_completo, $tutor?->telefono ?: $j->telefono, $tutor?->email ?: $j->email,
                            $j->estado === 'baja' ? 'Histórico' : 'Activo',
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
            ->get(['id', 'nombre', 'apellido', 'dni', 'estado'])
            ->map(fn ($j) => ['id' => $j->id, 'texto' => $j->nombre_completo.' – DNI '.$j->dni.($j->estado === 'baja' ? ' (histórico)' : ''), 'dni' => $j->dni, 'historico' => $j->estado === 'baja',
                'url' => route('jugadores.show', $j->id)]);

        return response()->json($res);
    }

    public function create()
    {
        return view('jugadores.form', [
            'jugador' => new Jugador(['estado' => 'activo']),
            'actividades' => Actividad::with('categorias')->where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        // Si ya está cargado (activo o en históricos) no se vuelve a cargar: se lo reactiva
        $dni = preg_replace('/\D+/', '', (string) $request->input('dni'));
        if ($dni !== '' && ($existente = Jugador::where('dni', $dni)->first())) {
            return back()->withInput()->with('existente', $existente->id);
        }
        $datos = $this->validarJugador($request);
        $datos['estado'] = 'activo'; // un jugador nuevo entra al período y al seguro
        $request->validate([
            'tutores.*.nombre' => ['nullable', 'string', 'max:80'],
            'tutores.*.apellido' => ['nullable', 'string', 'max:80'],
            'tutores.*.telefono' => ['nullable', 'string', 'max:30'],
            'tutores.*.email' => ['nullable', 'email', 'max:120'],
            'tutores.*.relacion' => ['nullable', Rule::in(Tutor::RELACIONES)],
            'actividad_id' => ['required', 'exists:actividades,id'],
            'categoria_id' => ['nullable', Rule::exists('categorias', 'id')->where('actividad_id', $request->input('actividad_id'))],
            'asegurado_desde' => ['nullable', 'date'],
        ], ['actividad_id.required' => 'Elegí la actividad: el jugador entra al período y al seguro de esa actividad.']);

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

            // Si ya está asegurado: alta en las pólizas que cubren su actividad
            if ($request->filled('asegurado_desde')) {
                $seguros = app(SegurosService::class);
                $pares = $seguros->requeridas($jugador)->map(fn ($p) => [$jugador->id, $p->id])->all();
                $seguros->darAlta($pares, $request->input('asegurado_desde'), $request->user()->id);
            }

            return $jugador;
        });

        return redirect()->route('jugadores.show', $jugador)->with('ok', 'Jugador cargado y dado de alta en el período.'
            .($request->filled('asegurado_desde') ? '' : ' Queda en Seguros → Altas pendientes para mandarlo a la aseguradora.'));
    }

    public function show(Jugador $jugador)
    {
        $jugador->load([
            'tutores', 'inscripciones.actividad', 'inscripciones.categoria', 'coberturas.poliza.aseguradora', 'coberturas.aseguradora',
            'cuotas', 'pagos', 'siniestros', 'adjuntos', 'periodos.usuarioAlta', 'periodos.usuarioBaja',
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

        $vigentes = $jugador->coberturas->filter(fn ($c) => $c->estaVigente())->pluck('poliza_id');
        $requeridas = app(SegurosService::class)->requeridas($jugador)->each(fn ($p) => $p->cubierto = $vigentes->contains($p->id));

        return view('jugadores.show', [
            'jugador' => $jugador,
            'actividades' => Actividad::with('categorias')->where('activa', true)->orderBy('nombre')->get(),
            'polizas' => Poliza::with('aseguradora')->where('activa', true)->orderBy('nombre')->get(),
            'requeridas' => $requeridas,
            'seguro' => $jugador->resumenSeguro(),
            'deuda' => $deuda,
            'contacto' => $contacto,
            'linkDeuda' => $linkDeuda,
            'historial' => app(\App\Services\HistorialJugador::class)->eventos($jugador),
            'todasActividades' => Actividad::with('categorias')->orderBy('nombre')->get(),
        ]);
    }

    /** Ficha de alta en blanco para que completen los padres/tutores (con las actividades y categorías del club). */
    public function fichaAlta()
    {
        return view('jugadores.ficha-alta', [
            'actividades' => Actividad::with('categorias')->where('activa', true)->orderBy('nombre')->get(),
        ]);
    }

    /** Ficha del jugador para imprimir o guardar en PDF. */
    public function ficha(Jugador $jugador)
    {
        $jugador->load(['tutores', 'inscripciones.actividad', 'inscripciones.categoria', 'coberturas.poliza.aseguradora', 'coberturas.aseguradora']);

        return view('jugadores.ficha', [
            'jugador' => $jugador,
            'coberturas' => $jugador->coberturas->filter(fn ($c) => $c->estaVigente()),
            'seguro' => $jugador->resumenSeguro(),
        ]);
    }

    public function edit(Jugador $jugador)
    {
        return view('jugadores.form', [
            'jugador' => $jugador,
            'actividades' => collect(),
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
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'provincia' => ['nullable', 'string', 'max:60'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'detalles' => ['nullable', 'string', 'max:5000'],
            'descuento_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        $d['exento'] = $request->boolean('exento');
        $d['descuento_pct'] = $d['descuento_pct'] ?? 0;

        return $d;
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

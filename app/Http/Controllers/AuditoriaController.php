<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Excel\XlsxEscritor;
use Illuminate\Http\Request;

/** Auditoría: lo que hizo cada usuario. Solo lectura. */
class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        return view('auditoria.index', [
            'registros' => $this->consulta($request)->with('user')->paginate(50)->withQueryString(),
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'modulos' => Auditoria::query()->whereNotNull('modulo')->distinct()->orderBy('modulo')->pluck('modulo'),
            'acciones' => Auditoria::ACCIONES,
        ]);
    }

    public function show(Auditoria $auditoria)
    {
        return view('auditoria.show', ['r' => $auditoria->load('user')]);
    }

    public function exportar(Request $request)
    {
        Auditor::registrar('exportacion', 'Auditoría', 'Exportó la auditoría a Excel');
        $filas = [[['Fecha y hora', XlsxEscritor::ENCABEZADO], ['Usuario', XlsxEscritor::ENCABEZADO], ['Módulo', XlsxEscritor::ENCABEZADO],
            ['Acción', XlsxEscritor::ENCABEZADO], ['Detalle', XlsxEscritor::ENCABEZADO], ['Cambios', XlsxEscritor::ENCABEZADO], ['IP', XlsxEscritor::ENCABEZADO]]];
        foreach ($this->consulta($request)->limit(20000)->cursor() as $r) {
            $filas[] = [
                $r->created_at->format('d/m/Y H:i:s'), $r->usuario ?? '—', $r->modulo, $r->accionNombre(), $r->descripcion,
                self::cambiosTexto($r->cambios), $r->ip,
            ];
        }
        $tmp = tempnam(sys_get_temp_dir(), 'aud');
        (new XlsxEscritor)->hoja('Auditoría', $filas, ['anchos' => [18, 22, 14, 18, 70, 70, 15], 'fijarFila' => true])->guardar($tmp);

        return response()->download($tmp, 'auditoria_'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
    }

    public static function cambiosTexto(?array $cambios): string
    {
        if (! $cambios) {
            return '';
        }

        return collect($cambios)->map(fn ($v, $k) => $k.': '.($v[0] ?? '—').' → '.($v[1] ?? '—'))->implode(' | ');
    }

    private function consulta(Request $request)
    {
        $q = Auditoria::query()->orderByDesc('id');
        if ($request->filled('usuario')) {
            $request->query('usuario') === 'sin'
                ? $q->whereNull('user_id')
                : $q->where('user_id', (int) $request->query('usuario'));
        }
        if ($request->filled('modulo')) {
            $q->where('modulo', $request->query('modulo'));
        }
        if ($request->filled('accion')) {
            $q->where('accion', $request->query('accion'));
        }
        if ($request->filled('desde')) {
            $q->where('created_at', '>=', $request->date('desde')->startOfDay());
        }
        if ($request->filled('hasta')) {
            $q->where('created_at', '<=', $request->date('hasta')->endOfDay());
        }
        if ($request->filled('q')) {
            $t = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->query('q')).'%';
            $q->where(fn ($w) => $w->where('descripcion', 'like', $t)->orWhere('cambios', 'like', $t));
        }
        if ($request->filled('jugador')) {
            $q->where('jugador_id', (int) $request->query('jugador'));
        }

        return $q;
    }
}

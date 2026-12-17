<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use App\Services\SegurosService;
use App\Models\Concerns\Auditable;
use App\Support\Auditor;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Jugador extends Model
{
    use Auditable;

    public const AUDITORIA_MODULO = 'Jugadores';

    /** El cambio de estado se anota como "alta en el período" / "pase a históricos", no como modificación */
    public const AUDITORIA_IGNORAR = ['estado', 'fecha_baja'];

    protected $table = 'jugadores';

    /** Datos del momento (no se guardan en la tabla de jugadores) para el período que se abre o se cierra */
    public ?string $fechaAltaPeriodo = null;

    public ?string $motivoBaja = null;

    protected $fillable = [
        'nombre', 'apellido', 'dni', 'fecha_nacimiento', 'sexo', 'direccion', 'localidad',
        'telefono', 'email', 'detalles', 'estado', 'fecha_baja', 'exento', 'descuento_pct', 'codigo_postal', 'provincia',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_baja' => 'date',
        'exento' => 'boolean',
        'descuento_pct' => 'decimal:2',
    ];

    /** Al pasar a "baja" se guarda la fecha (para los informes). */
    protected static function booted(): void
    {
        static::saving(function (Jugador $j) {
            if ($j->isDirty('estado') || ! $j->exists) {
                $j->fecha_baja = $j->estado === 'baja' ? ($j->fecha_baja ?? now()->toDateString()) : null;
            }
        });

        // Abre o cierra el período del jugador y lo anota en la auditoría
        static::saved(function (Jugador $j) {
            if (! $j->wasRecentlyCreated && ! $j->wasChanged('estado')) {
                return;
            }
            $abierto = $j->periodos()->whereNull('baja')->latest('alta')->first();
            if ($j->estado === 'activo') {
                if (! $abierto) {
                    $p = $j->periodos()->create(['alta' => $j->fechaAltaPeriodo ?: now()->toDateString(), 'user_alta_id' => auth()->id()]);
                    if (! $j->wasRecentlyCreated) {
                        Auditor::registrar('alta_periodo', 'Jugadores', 'Dio de alta en el período a '.$j->auditoriaNombre().' (desde '.fecha($p->alta).')', $j);
                    }
                }
            } elseif ($abierto) {
                $baja = $j->fecha_baja ? $j->fecha_baja->toDateString() : now()->toDateString();
                $abierto->update([
                    'baja' => max($baja, $abierto->alta->toDateString()),
                    'motivo_baja' => $j->motivoBaja ? mb_substr($j->motivoBaja, 0, 160) : null,
                    'user_baja_id' => auth()->id(),
                ]);
                Auditor::registrar('baja_periodo', 'Jugadores', 'Pasó a históricos a '.$j->auditoriaNombre().($j->motivoBaja ? ' — '.$j->motivoBaja : ''), $j);
            }
            $j->fechaAltaPeriodo = $j->motivoBaja = null;
        });
    }

    public function auditoriaNombre(): string
    {
        return 'al jugador '.$this->apellido.', '.$this->nombre.' (DNI '.$this->dni.')';
    }

    public function auditoriaJugadorId(): ?int
    {
        return $this->id;
    }

    public function periodos(): HasMany
    {
        return $this->hasMany(JugadorPeriodo::class)->orderByDesc('alta');
    }

    public function periodoActual(): HasOne
    {
        return $this->hasOne(JugadorPeriodo::class)->whereNull('baja')->latestOfMany('alta');
    }

    // ---------- Criterio único de mayúsculas (ver nombre_propio()) ----------
    public function setNombreAttribute($v): void
    {
        $this->attributes['nombre'] = nombre_propio($v);
    }

    public function setApellidoAttribute($v): void
    {
        $this->attributes['apellido'] = nombre_propio($v);
    }

    public function setEmailAttribute($v): void
    {
        $this->attributes['email'] = $v === null ? null : mb_strtolower(trim($v));
    }

    public function setLocalidadAttribute($v): void
    {
        $this->attributes['localidad'] = nombre_propio($v);
    }

    // ---------- Relaciones ----------
    public function tutores(): BelongsToMany
    {
        return $this->belongsToMany(Tutor::class, 'jugador_tutor')
            ->withPivot(['id', 'relacion', 'contacto_cobro'])
            ->withTimestamps();
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }

    public function coberturas(): HasMany
    {
        return $this->hasMany(Cobertura::class)->orderByRaw('baja IS NULL DESC')->orderByDesc('alta');
    }

    /** Documentos del jugador (carnet, DNI, ficha de alta, apto médico...). */
    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'adjuntable')->latest();
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class)->orderBy('periodo');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    public function siniestros(): HasMany
    {
        return $this->hasMany(Siniestro::class)->orderByDesc('fecha');
    }

    // ---------- Datos calculados ----------
    public function getNombreCompletoAttribute(): string
    {
        return trim($this->apellido.', '.$this->nombre);
    }

    /** URL de la foto (con versión para que el navegador no muestre una vieja), o null. */
    public function fotoUrl(): ?string
    {
        return $this->foto ? route('jugadores.foto', ['jugador' => $this->id, 'v' => substr(md5($this->foto), 0, 8)]) : null;
    }

    public function edad(): ?int
    {
        return $this->fecha_nacimiento ? (int) $this->fecha_nacimiento->age : null;
    }

    /** Primera cobertura vigente (para mostrar "asegurado en ..."). */
    public function coberturaVigente(): ?Cobertura
    {
        return $this->coberturas()->vigentes()->with('poliza.aseguradora', 'aseguradora')->first();
    }

    public function tieneSeguro(): bool
    {
        return $this->coberturas()->vigentes()->exists();
    }

    /**
     * Estado del seguro para los carteles:
     *  ok      CON SEGURO
     *  falta   CON SEGURO, pero le falta el alta en alguna póliza de otra actividad
     *  baja    SEGURO DADO DE BAJA + fecha
     *  sin     SIN SEGURO (con "alta pendiente" si tiene actividades con póliza)
     *
     * Usa las columnas de conResumen() si están; si no, consulta.
     *
     * @return array{codigo:string, texto:string, clase:string, detalle:?string}
     */
    public function resumenSeguro(): array
    {
        $vigentes = $this->getAttribute('coberturas_vigentes');
        $faltan = $this->getAttribute('altas_faltantes');
        $ultimaBaja = $this->getAttribute('ultima_baja');
        if ($vigentes === null) {
            $vigentes = $this->coberturas()->vigentes()->count();
            $faltan = (int) (DB::table('jugadores')->where('jugadores.id', $this->id)
                ->selectSub(SegurosService::faltantes()->selectRaw('COUNT(DISTINCT sap.poliza_id)'), 'n')->first()?->n ?? 0);
            $ultimaBaja = $this->coberturas()->whereNotNull('baja')->max('baja');
        }
        $vigentes = (int) $vigentes;
        $faltan = $this->estado === 'activo' ? (int) $faltan : 0;

        if ($vigentes > 0 && $faltan === 0) {
            return ['codigo' => 'ok', 'texto' => 'CON SEGURO', 'clase' => 'ok', 'detalle' => null];
        }
        if ($vigentes > 0) {
            return ['codigo' => 'falta', 'texto' => 'FALTA ALTA', 'clase' => 'aviso', 'detalle' => 'Le falta el alta en '.$faltan.' póliza(s) de sus actividades'];
        }
        if ($ultimaBaja && $faltan === 0) {
            return ['codigo' => 'baja', 'texto' => 'SEGURO DADO DE BAJA '.fecha($ultimaBaja), 'clase' => 'gris', 'detalle' => null];
        }

        return ['codigo' => 'sin', 'texto' => 'SIN SEGURO', 'clase' => 'mal', 'detalle' => $faltan > 0 ? 'Alta pendiente de enviar a la aseguradora' : null];
    }

    public function deuda(): float
    {
        return (float) $this->cuotas()->sum(DB::raw('monto - pagado'));
    }

    public function cuotasPendientes()
    {
        return $this->cuotas()->whereColumn('pagado', '<', 'monto')->get();
    }

    /** Tutor a quien se le manda el recibo/recordatorio (el marcado como contacto de cobro, o el primero). */
    public function contactoCobro(): ?Tutor
    {
        return $this->tutores->firstWhere('pivot.contacto_cobro', true) ?? $this->tutores->first();
    }

    // ---------- Scopes ----------
    public function scopeBuscar(Builder $q, ?string $texto): Builder
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return $q;
        }

        return $q->where(function ($w) use ($texto) {
            $w->where('dni', 'like', $texto.'%')
                ->orWhere('apellido', 'like', '%'.$texto.'%')
                ->orWhere('nombre', 'like', '%'.$texto.'%')
                ->orWhereRaw("CONCAT(apellido, ' ', nombre) LIKE ?", ['%'.$texto.'%'])
                ->orWhereRaw("CONCAT(nombre, ' ', apellido) LIKE ?", ['%'.$texto.'%']);
        });
    }

    /** Agrega las columnas "deuda", "coberturas_vigentes", "altas_faltantes" y "ultima_baja" para listados. */
    public function scopeConResumen(Builder $q): Builder
    {
        $hoy = now()->toDateString();

        return $q->select('jugadores.*')
            ->selectSub(
                Cuota::selectRaw('COALESCE(SUM(monto - pagado), 0)')->whereColumn('cuotas.jugador_id', 'jugadores.id'),
                'deuda'
            )
            ->selectSub(
                Cobertura::selectRaw('COUNT(*)')->whereColumn('coberturas.jugador_id', 'jugadores.id')
                    ->where(fn ($a) => $a->whereNull('alta')->orWhere('alta', '<=', $hoy))
                    ->where(fn ($b) => $b->whereNull('baja')->orWhere('baja', '>', $hoy)),
                'coberturas_vigentes'
            )
            ->selectSub(SegurosService::faltantes()->selectRaw('COUNT(DISTINCT sap.poliza_id)'), 'altas_faltantes')
            ->selectSub(Cobertura::selectRaw('MAX(baja)')->whereColumn('coberturas.jugador_id', 'jugadores.id'), 'ultima_baja');
    }

    /** Filtro por estado del seguro: con | sin | falta | baja */
    public function scopeConSeguro(Builder $q, ?string $estado): Builder
    {
        $hoy = now()->toDateString();
        $vigente = fn ($c) => $c->where(fn ($a) => $a->whereNull('alta')->orWhere('alta', '<=', $hoy))
            ->where(fn ($b) => $b->whereNull('baja')->orWhere('baja', '>', $hoy));

        return match ($estado) {
            'con' => $q->whereHas('coberturas', $vigente),
            'sin' => $q->whereDoesntHave('coberturas', $vigente),
            'falta' => $q->where('estado', 'activo')->whereExists(SegurosService::faltantes()->selectRaw('1')),
            'baja' => $q->whereDoesntHave('coberturas', $vigente)->whereHas('coberturas', fn ($c) => $c->whereNotNull('baja')),
            default => $q,
        };
    }
}

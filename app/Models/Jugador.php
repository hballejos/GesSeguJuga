<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Jugador extends Model
{
    protected $table = 'jugadores';

    protected $fillable = [
        'nombre', 'apellido', 'dni', 'fecha_nacimiento', 'sexo', 'direccion', 'localidad',
        'telefono', 'email', 'detalles', 'estado', 'exento', 'descuento_pct',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'exento' => 'boolean',
        'descuento_pct' => 'decimal:2',
    ];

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

    public function polizas(): HasMany
    {
        return $this->hasMany(Poliza::class)->orderByDesc('hasta');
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

    public function polizaVigente(): ?Poliza
    {
        return $this->polizas()->vigentes()->orderByDesc('hasta')->first();
    }

    public function tieneSeguro(): bool
    {
        return $this->polizas()->vigentes()->exists();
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

    /** Agrega las columnas "deuda" y "tiene_seguro" para listados. */
    public function scopeConResumen(Builder $q): Builder
    {
        $hoy = now()->toDateString();

        return $q->select('jugadores.*')
            ->selectSub(
                Cuota::selectRaw('COALESCE(SUM(monto - pagado), 0)')->whereColumn('cuotas.jugador_id', 'jugadores.id'),
                'deuda'
            )
            ->selectSub(
                Poliza::selectRaw('COUNT(*)')->whereColumn('polizas.jugador_id', 'jugadores.id')
                    ->where('desde', '<=', $hoy)->where('hasta', '>=', $hoy),
                'polizas_vigentes'
            );
    }
}

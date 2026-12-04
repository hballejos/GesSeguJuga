<?php

namespace App\Services;

use App\Models\CajaCategoria;
use App\Models\CajaMovimiento;
use App\Models\Cuota;
use App\Models\Jugador;
use App\Models\Pago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CobroService
{
    /**
     * Registra un cobro: crea el recibo, imputa a las cuotas y genera el ingreso en Caja.
     *
     * @param  array<int,float>  $importes  [cuota_id => importe]
     */
    public function cobrar(Jugador $jugador, array $importes, string $medio, string $fecha, ?string $referencia, int $userId): Pago
    {
        $importes = array_filter(array_map(fn ($v) => round((float) $v, 2), $importes), fn ($v) => $v > 0);
        if (! $importes) {
            throw ValidationException::withMessages(['importes' => 'Indicá el importe de al menos una cuota.']);
        }

        return DB::transaction(function () use ($jugador, $importes, $medio, $fecha, $referencia, $userId) {
            $cuotas = Cuota::where('jugador_id', $jugador->id)
                ->whereIn('id', array_keys($importes))
                ->lockForUpdate()->get()->keyBy('id');

            $total = 0;
            foreach ($importes as $cuotaId => $importe) {
                $cuota = $cuotas->get($cuotaId);
                if (! $cuota) {
                    throw ValidationException::withMessages(['importes' => 'Una de las cuotas no corresponde a este jugador.']);
                }
                if ($importe > $cuota->saldo() + 0.001) {
                    throw ValidationException::withMessages(['importes' => 'El importe de '.$cuota->concepto.' ('.$cuota->periodoTexto().') supera el saldo de '.pesos($cuota->saldo()).'.']);
                }
                $total += $importe;
            }

            $numero = (int) Pago::lockForUpdate()->max('numero') + 1;

            $pago = Pago::create([
                'numero' => $numero,
                'jugador_id' => $jugador->id,
                'fecha' => $fecha,
                'medio' => $medio,
                'referencia' => $referencia,
                'monto' => round($total, 2),
                'token' => Str::random(40),
                'user_id' => $userId,
            ]);

            foreach ($importes as $cuotaId => $importe) {
                $cuota = $cuotas->get($cuotaId);
                $pago->cuotas()->attach($cuota->id, ['monto' => $importe]);
                $cuota->pagado = round((float) $cuota->pagado + $importe, 2);
                $cuota->save();
            }

            CajaMovimiento::create([
                'fecha' => $fecha,
                'tipo' => 'ingreso',
                'caja_categoria_id' => CajaCategoria::cobroCuota()->id,
                'medio' => $medio,
                'monto' => $pago->monto,
                'descripcion' => 'Recibo N° '.$pago->numeroFormateado().' – '.$jugador->nombre_completo.' (DNI '.$jugador->dni.')',
                'jugador_id' => $jugador->id,
                'pago_id' => $pago->id,
                'user_id' => $userId,
            ]);

            return $pago;
        });
    }

    /** Anula un recibo: devuelve el saldo a las cuotas y anula el ingreso de caja. */
    public function anular(Pago $pago, string $motivo, int $userId): void
    {
        if ($pago->anulado) {
            return;
        }

        DB::transaction(function () use ($pago, $motivo, $userId) {
            foreach ($pago->cuotas as $cuota) {
                $cuota->pagado = max(0, round((float) $cuota->pagado - (float) $cuota->pivot->monto, 2));
                $cuota->save();
            }
            $pago->update([
                'anulado' => true,
                'motivo_anulacion' => $motivo,
                'anulado_por' => $userId,
                'anulado_at' => now(),
            ]);
            CajaMovimiento::where('pago_id', $pago->id)->update(['anulado' => true]);
        });
    }
}

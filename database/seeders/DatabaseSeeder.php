<?php

namespace Database\Seeders;

use App\Models\Actividad;
use App\Models\CajaCategoria;
use App\Models\Configuracion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Básquet', 'Fútbol', 'Hockey', 'Newcom'] as $nombre) {
            Actividad::firstOrCreate(['nombre' => $nombre]);
        }

        CajaCategoria::firstOrCreate(['tipo' => 'ingreso', 'nombre' => CajaCategoria::COBRO_CUOTA], ['sistema' => true]);
        foreach (['Saldo inicial', 'Donaciones', 'Eventos / rifas', 'Alquiler de instalaciones', 'Otros ingresos'] as $n) {
            CajaCategoria::firstOrCreate(['tipo' => 'ingreso', 'nombre' => $n]);
        }
        foreach (['Arbitrajes', 'Materiales deportivos', 'Mantenimiento', 'Servicios', 'Sueldos / honorarios', 'Federación / inscripciones', 'Depósito en banco', 'Otros egresos'] as $n) {
            CajaCategoria::firstOrCreate(['tipo' => 'egreso', 'nombre' => $n]);
        }

        $defaults = [
            'nombre_club' => 'Club',
            'direccion_club' => '',
            'telefono_club' => '',
            'mensaje_recibo' => "Hola {tutor}! Te enviamos el recibo N° {numero} por {monto} de {jugador}. Podés verlo acá: {link}\nGracias!",
            'mensaje_deuda' => "Hola {tutor}! Te recordamos que {jugador} tiene un saldo pendiente de {monto} ({cuotas}). Cualquier consulta estamos a disposición.",
            'dias_aviso_poliza' => '30',
            'dias_plazo_denuncia' => '5',
            'subtitulo' => \App\Support\Marca::SUBTITULO,
            'paleta' => 'azul',
        ];
        foreach ($defaults as $clave => $valor) {
            Configuracion::firstOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
        Cache::forget('configuracion');
    }
}

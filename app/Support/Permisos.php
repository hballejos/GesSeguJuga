<?php

namespace App\Support;

/**
 * Catálogo de permisos, por módulo. Cada perfil tiene una lista de estas claves.
 * El perfil "admin" (Administrador) tiene siempre todos.
 */
class Permisos
{
    public const MODULOS = [
        'Inicio y consulta' => [
            'inicio.ver' => 'Ver el panel de inicio',
            'consulta.dni' => 'Consulta por DNI (celular)',
        ],
        'Jugadores' => [
            'jugadores.ver' => 'Ver jugadores y sus fichas',
            'jugadores.editar' => 'Cargar y editar jugadores, tutores, actividades, fotos y documentos',
            'jugadores.exportar' => 'Exportar el padrón a Excel',
            'jugadores.eliminar' => 'Eliminar jugadores, actividades y fotos',
            'jugadores.inicio_periodo' => 'Pasar a TODOS los jugadores a históricos (inicio de período)',
        ],
        'Cuotas y cobros' => [
            'cuotas.ver' => 'Ver cuotas, deudores y recibos',
            'cuotas.cobrar' => 'Cobrar, generar cuotas y cargar cargos manuales',
            'cuotas.anular' => 'Anular recibos y eliminar cargos',
        ],
        'Caja' => [
            'caja.ver' => 'Ver movimientos y cierres',
            'caja.cargar' => 'Cargar ingresos y egresos',
            'caja.cerrar' => 'Hacer el cierre de caja',
            'caja.anular' => 'Anular movimientos',
        ],
        'Seguros' => [
            'seguros.ver' => 'Ver altas y bajas pendientes y los listados',
            'seguros.gestionar' => 'Marcar altas y bajas en el seguro',
            'seguros.eliminar' => 'Eliminar registros de seguro (errores de carga)',
        ],
        'Siniestros' => [
            'siniestros.ver' => 'Ver siniestros y legajos',
            'siniestros.editar' => 'Cargar siniestros, atenciones, gastos y archivos',
            'siniestros.eliminar' => 'Eliminar siniestros, atenciones, gastos y archivos',
            'profesionales.gestionar' => 'Cargar y editar profesionales',
        ],
        'Informes' => [
            'informes.ver' => 'Ver e imprimir informes',
        ],
        'Configuración' => [
            'config.actividades' => 'Actividades y categorías',
            'config.tarifas' => 'Valores de cuota',
            'config.aseguradoras' => 'Aseguradoras y pólizas',
            'config.caja' => 'Tipos de ingreso y egreso',
            'config.importar' => 'Importar padrón',
            'config.club' => 'Datos del club, logo y colores',
            'config.usuarios' => 'Usuarios y perfiles',
            'config.respaldos' => 'Copias de seguridad y restauración',
            'config.auditoria' => 'Ver la auditoría (lo que hizo cada usuario)',
        ],
    ];

    /** Lo que tenían los perfiles antes de que fueran configurables */
    public const ADMINISTRATIVO = [
        'inicio.ver', 'consulta.dni', 'jugadores.ver', 'jugadores.editar', 'jugadores.exportar',
        'cuotas.ver', 'cuotas.cobrar', 'caja.ver', 'caja.cargar', 'caja.cerrar',
        'seguros.ver', 'seguros.gestionar', 'siniestros.ver', 'siniestros.editar', 'profesionales.gestionar', 'informes.ver',
    ];

    public const CONSULTA = ['consulta.dni'];

    /** @return array<string,string> clave => descripción */
    public static function todos(): array
    {
        return array_merge(...array_values(self::MODULOS));
    }

    public static function existe(string $permiso): bool
    {
        return array_key_exists($permiso, self::todos());
    }
}

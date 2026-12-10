<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Animales\Models\Animal;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Comercializacion\Models\VentaDetalle;
use App\Modules\Crianza\Models\Alimentacion;
use App\Modules\Crianza\Models\Castracion;
use App\Modules\Crianza\Models\CompraAlimento;
use App\Modules\Crianza\Models\Tratamiento;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Economia\Models\MovimientoFinanciero;
use App\Modules\Economia\Services\CosteoService;
use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Reproduccion\Models\Parto;
use Illuminate\Support\Carbon;

class InformeService
{
    public const INFORMES = [
        'rentabilidad-camadas' => 'Rentabilidad por camada',
        'costo-lechon' => 'Costo de producción por lechón',
        'alimentos' => 'Consumo y costo de alimentos',
        'veterinaria' => 'Gastos veterinarios',
        'historial-reproductivo' => 'Historial reproductivo',
        'ventas-cobros' => 'Ventas y cobros',
        'recuperacion-reproductoras' => 'Recuperación de la inversión de la reproductora',
        'flujo-caja-mensual' => 'Flujo de caja mensual',
    ];

    public function __construct(
        private readonly ?Carbon $desde = null,
        private readonly ?Carbon $hasta = null,
    ) {}

    public static function paraPeriodo(?string $desde = null, ?string $hasta = null): self
    {
        return new self(
            $desde ? Carbon::parse($desde)->startOfDay() : null,
            $hasta ? Carbon::parse($hasta)->endOfDay() : null,
        );
    }

    public function obtener(string $informe): array
    {
        return match ($informe) {
            'rentabilidad-camadas' => $this->rentabilidadCamadas(),
            'costo-lechon' => $this->costoLechon(),
            'alimentos' => $this->alimentos(),
            'veterinaria' => $this->veterinaria(),
            'historial-reproductivo' => $this->historialReproductivo(),
            'ventas-cobros' => $this->ventasCobros(),
            'recuperacion-reproductoras' => $this->recuperacionReproductoras(),
            'flujo-caja-mensual' => $this->flujoCajaMensual(),
            default => throw new \InvalidArgumentException('El informe solicitado no existe.'),
        };
    }

    public function periodo(): array
    {
        return [
            'desde' => $this->desde?->toDateString(),
            'hasta' => $this->hasta?->toDateString(),
        ];
    }

    private function rentabilidadCamadas(): array
    {
        $costeo = $this->costeo();
        $filas = [];

        foreach ($this->camadasDelPeriodo()->get() as $camada) {
            $costo = $costeo->costoProduccionCamada($camada, $this->desde, $this->hasta);
            $ingreso = $this->ingresosCamada($camada);
            $beneficio = $ingreso - (float) $costo['costo_produccion'];

            $filas[] = [
                'codigo' => $camada->codigo,
                'cerda' => $camada->cerda_identificador,
                'fecha_parto' => $camada->parto?->fecha?->toDateString(),
                'fecha_destete' => $camada->fecha_destete?->toDateString(),
                'lechones' => (int) $costo['lechones'],
                'costo_gestacion' => (float) $costo['costo_gestacion'],
                'costo_parto_lactancia' => (float) $costo['costo_parto_lactancia'],
                'costo_alimentacion' => (float) $costo['costo_alimentacion'],
                'costo_sanidad' => (float) $costo['costo_sanidad'],
                'costo_servicio_verraco' => (float) $costo['costo_servicio_verraco'],
                'costo_produccion' => (float) $costo['costo_produccion'],
                'ingreso_ventas' => round($ingreso, 2),
                'beneficio' => round($beneficio, 2),
                'margen' => $ingreso > 0 ? round(($beneficio / $ingreso) * 100, 2) : 0.0,
            ];
        }

        $totales = $this->sumar($filas, [
            'lechones', 'costo_gestacion', 'costo_parto_lactancia', 'costo_alimentacion',
            'costo_sanidad', 'costo_servicio_verraco', 'costo_produccion',
            'ingreso_ventas', 'beneficio',
        ]);

        $totales['codigo'] = 'Totales';
        $totales['margen'] = $totales['ingreso_ventas'] > 0
            ? round(($totales['beneficio'] / $totales['ingreso_ventas']) * 100, 2)
            : 0.0;

        return $this->respuesta(
            'rentabilidad-camadas',
            'Rentabilidad por camada',
            [
                $this->item('Camadas', count($filas)),
                $this->item('Lechones', $totales['lechones']),
                $this->item('Ingresos por ventas', $totales['ingreso_ventas'], 'moneda'),
                $this->item('Costo de producción', $totales['costo_produccion'], 'moneda'),
                $this->item('Beneficio', $totales['beneficio'], 'moneda'),
                $this->item('Margen', $totales['margen'], 'porcentaje'),
            ],
            [[
                'titulo' => 'Detalle por camada',
                'columnas' => [
                    $this->columna('codigo', 'Camada'),
                    $this->columna('cerda', 'Cerda'),
                    $this->columna('fecha_parto', 'Parto', 'fecha'),
                    $this->columna('fecha_destete', 'Destete', 'fecha'),
                    $this->columna('lechones', 'Lechones', 'numero', 'center'),
                    $this->columna('costo_gestacion', 'Gestación', 'moneda', 'right'),
                    $this->columna('costo_parto_lactancia', 'Parto/lactancia', 'moneda', 'right'),
                    $this->columna('costo_alimentacion', 'Alimentación', 'moneda', 'right'),
                    $this->columna('costo_sanidad', 'Sanidad', 'moneda', 'right'),
                    $this->columna('costo_servicio_verraco', 'Verraco', 'moneda', 'right'),
                    $this->columna('costo_produccion', 'Costo total', 'moneda', 'right'),
                    $this->columna('ingreso_ventas', 'Ingresos', 'moneda', 'right'),
                    $this->columna('beneficio', 'Beneficio', 'moneda', 'right'),
                    $this->columna('margen', 'Margen', 'porcentaje', 'right'),
                ],
                'filas' => $filas,
                'totales' => $totales,
            ]],
        );
    }

    private function costoLechon(): array
    {
        $costeo = $this->costeo();
        $filas = [];

        foreach ($this->camadasDelPeriodo()->get() as $camada) {
            $costo = $costeo->costoProduccionCamada($camada, $this->desde, $this->hasta);

            $filas[] = [
                'codigo' => $camada->codigo,
                'cerda' => $camada->cerda_identificador,
                'fecha_parto' => $camada->parto?->fecha?->toDateString(),
                'lechones' => (int) $costo['lechones'],
                'costo_gestacion' => (float) $costo['costo_gestacion'],
                'costo_parto_lactancia' => (float) $costo['costo_parto_lactancia'],
                'costo_alimentacion' => (float) $costo['costo_alimentacion'],
                'costo_sanidad' => (float) $costo['costo_sanidad'],
                'costo_servicio_verraco' => (float) $costo['costo_servicio_verraco'],
                'costo_produccion' => (float) $costo['costo_produccion'],
                'costo_unitario' => (float) $costo['costo_unitario'],
            ];
        }

        $totales = $this->sumar($filas, [
            'lechones', 'costo_gestacion', 'costo_parto_lactancia', 'costo_alimentacion',
            'costo_sanidad', 'costo_servicio_verraco', 'costo_produccion',
        ]);

        $totales['codigo'] = 'Totales';
        $totales['costo_unitario'] = $totales['lechones'] > 0
            ? round($totales['costo_produccion'] / $totales['lechones'], 2)
            : 0.0;

        return $this->respuesta(
            'costo-lechon',
            'Costo de producción por lechón',
            [
                $this->item('Camadas evaluadas', count($filas)),
                $this->item('Lechones', $totales['lechones']),
                $this->item('Costo total', $totales['costo_produccion'], 'moneda'),
                $this->item('Costo promedio por lechón', $totales['costo_unitario'], 'moneda'),
            ],
            [[
                'titulo' => 'Costo por camada',
                'columnas' => [
                    $this->columna('codigo', 'Camada'),
                    $this->columna('cerda', 'Cerda'),
                    $this->columna('fecha_parto', 'Parto', 'fecha'),
                    $this->columna('lechones', 'Lechones', 'numero', 'center'),
                    $this->columna('costo_gestacion', 'Gestación', 'moneda', 'right'),
                    $this->columna('costo_parto_lactancia', 'Parto/lactancia', 'moneda', 'right'),
                    $this->columna('costo_alimentacion', 'Alimentación', 'moneda', 'right'),
                    $this->columna('costo_sanidad', 'Sanidad', 'moneda', 'right'),
                    $this->columna('costo_servicio_verraco', 'Verraco', 'moneda', 'right'),
                    $this->columna('costo_produccion', 'Costo total', 'moneda', 'right'),
                    $this->columna('costo_unitario', 'Costo por lechón', 'moneda', 'right'),
                ],
                'filas' => $filas,
                'totales' => $totales,
            ]],
        );
    }

    private function alimentos(): array
    {
        $consumo = $this->filtrarFecha(Alimentacion::query())->get();
        $compras = $this->filtrarFecha(CompraAlimento::query())->get();

        $porTipo = $consumo
            ->groupBy(fn (Alimentacion $a) => $a->tipo_alimento ?: 'Sin clasificar')
            ->map(function ($grupo, $tipo) {
                $kg = (float) $grupo->sum('cantidad_kg');
                $costo = (float) $grupo->sum('costo');

                return [
                    'tipo_alimento' => $tipo,
                    'registros' => $grupo->count(),
                    'cantidad_kg' => round($kg, 2),
                    'costo' => round($costo, 2),
                    'costo_kg' => $kg > 0 ? round($costo / $kg, 2) : 0.0,
                ];
            })
            ->sortByDesc('costo')
            ->values()
            ->all();

        $porProducto = $compras
            ->groupBy(fn (CompraAlimento $c) => $c->producto ?: 'Sin clasificar')
            ->map(function ($grupo, $producto) {
                $kg = (float) $grupo->sum('cantidad_kg');
                $total = (float) $grupo->sum('total');

                return [
                    'producto' => $producto,
                    'compras' => $grupo->count(),
                    'cantidad_kg' => round($kg, 2),
                    'total' => round($total, 2),
                    'precio_kg' => $kg > 0 ? round($total / $kg, 2) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $meses = [];

        foreach ($consumo as $alimentacion) {
            if (! $alimentacion->fecha) {
                continue;
            }

            $clave = $alimentacion->fecha->format('Y-m');
            $meses[$clave] ??= ['periodo' => $clave, 'mes' => $this->mes($clave), 'kg_consumidos' => 0.0, 'costo_consumo' => 0.0, 'kg_comprados' => 0.0, 'total_compras' => 0.0];
            $meses[$clave]['kg_consumidos'] += (float) $alimentacion->cantidad_kg;
            $meses[$clave]['costo_consumo'] += (float) $alimentacion->costo;
        }

        foreach ($compras as $compra) {
            if (! $compra->fecha) {
                continue;
            }

            $clave = $compra->fecha->format('Y-m');
            $meses[$clave] ??= ['periodo' => $clave, 'mes' => $this->mes($clave), 'kg_consumidos' => 0.0, 'costo_consumo' => 0.0, 'kg_comprados' => 0.0, 'total_compras' => 0.0];
            $meses[$clave]['kg_comprados'] += (float) $compra->cantidad_kg;
            $meses[$clave]['total_compras'] += (float) $compra->total;
        }

        ksort($meses);

        $porMes = array_map(function (array $fila) {
            return [
                'periodo' => $fila['periodo'],
                'mes' => $fila['mes'],
                'kg_consumidos' => round($fila['kg_consumidos'], 2),
                'costo_consumo' => round($fila['costo_consumo'], 2),
                'kg_comprados' => round($fila['kg_comprados'], 2),
                'total_compras' => round($fila['total_compras'], 2),
            ];
        }, array_values($meses));

        $totalKgConsumo = (float) $consumo->sum('cantidad_kg');
        $totalCostoConsumo = (float) $consumo->sum('costo');
        $totalKgCompra = (float) $compras->sum('cantidad_kg');
        $totalCompras = (float) $compras->sum('total');

        return $this->respuesta(
            'alimentos',
            'Consumo y costo de alimentos',
            [
                $this->item('Kg consumidos', round($totalKgConsumo, 2), 'numero'),
                $this->item('Costo del consumo', round($totalCostoConsumo, 2), 'moneda'),
                $this->item('Kg comprados', round($totalKgCompra, 2), 'numero'),
                $this->item('Importe de compras', round($totalCompras, 2), 'moneda'),
            ],
            [
                [
                    'titulo' => 'Consumo por tipo de alimento',
                    'columnas' => [
                        $this->columna('tipo_alimento', 'Tipo de alimento'),
                        $this->columna('registros', 'Registros', 'numero', 'center'),
                        $this->columna('cantidad_kg', 'Kg', 'numero', 'right'),
                        $this->columna('costo', 'Costo', 'moneda', 'right'),
                        $this->columna('costo_kg', 'Costo/kg', 'moneda', 'right'),
                    ],
                    'filas' => $porTipo,
                    'totales' => [
                        'tipo_alimento' => 'Totales',
                        'registros' => array_sum(array_column($porTipo, 'registros')),
                        'cantidad_kg' => round($totalKgConsumo, 2),
                        'costo' => round($totalCostoConsumo, 2),
                    ],
                ],
                [
                    'titulo' => 'Compras de alimentos',
                    'columnas' => [
                        $this->columna('producto', 'Producto'),
                        $this->columna('compras', 'Compras', 'numero', 'center'),
                        $this->columna('cantidad_kg', 'Kg', 'numero', 'right'),
                        $this->columna('total', 'Importe', 'moneda', 'right'),
                        $this->columna('precio_kg', 'Precio/kg', 'moneda', 'right'),
                    ],
                    'filas' => $porProducto,
                    'totales' => [
                        'producto' => 'Totales',
                        'compras' => array_sum(array_column($porProducto, 'compras')),
                        'cantidad_kg' => round($totalKgCompra, 2),
                        'total' => round($totalCompras, 2),
                    ],
                ],
                [
                    'titulo' => 'Evolución mensual',
                    'columnas' => [
                        $this->columna('mes', 'Mes'),
                        $this->columna('kg_consumidos', 'Kg consumidos', 'numero', 'right'),
                        $this->columna('costo_consumo', 'Costo consumo', 'moneda', 'right'),
                        $this->columna('kg_comprados', 'Kg comprados', 'numero', 'right'),
                        $this->columna('total_compras', 'Compras', 'moneda', 'right'),
                    ],
                    'filas' => $porMes,
                ],
            ],
        );
    }

    private function veterinaria(): array
    {
        $tratamientos = $this->filtrarFecha(Tratamiento::with(['animal', 'camada']))->orderByDesc('fecha')->get();
        $castraciones = $this->filtrarFecha(Castracion::with('animal'))->orderByDesc('fecha')->get();
        $gastosSanidad = $this->filtrarFecha(
            Gasto::with('categoria')->whereHas('categoria', fn ($q) => $q->whereRaw('LOWER(nombre) = ?', ['sanidad'])),
        )->orderByDesc('fecha')->get();

        $porTipo = $tratamientos
            ->groupBy(fn (Tratamiento $t) => $t->tipo_label)
            ->map(fn ($grupo, $tipo) => [
                'tipo' => $tipo,
                'cantidad' => $grupo->count(),
                'costo' => round((float) $grupo->sum('costo'), 2),
            ])
            ->sortByDesc('costo')
            ->values()
            ->all();

        $detalle = $tratamientos->map(fn (Tratamiento $t) => [
            'fecha' => $t->fecha?->toDateString(),
            'animal' => $t->animal?->identificador,
            'camada' => $t->camada?->codigo,
            'tipo' => $t->tipo_label,
            'producto' => $t->producto,
            'dosis' => $t->dosis,
            'costo' => (float) $t->costo,
        ])->all();

        $detalleCastraciones = $castraciones->map(fn (Castracion $c) => [
            'fecha' => $c->fecha?->toDateString(),
            'animal' => $c->animal?->identificador,
            'costo' => (float) $c->costo,
            'notas' => $c->notas,
        ])->all();

        $detalleGastos = $gastosSanidad->map(fn (Gasto $g) => [
            'fecha' => $g->fecha?->toDateString(),
            'concepto' => $g->concepto,
            'categoria' => $g->categoria?->nombre,
            'monto' => (float) $g->monto,
        ])->all();

        $totalTratamientos = (float) $tratamientos->sum('costo');
        $totalCastraciones = (float) $castraciones->sum('costo');
        $totalVeterinario = $totalTratamientos + $totalCastraciones;

        return $this->respuesta(
            'veterinaria',
            'Gastos veterinarios',
            [
                $this->item('Tratamientos', round($totalTratamientos, 2), 'moneda'),
                $this->item('Castraciones', round($totalCastraciones, 2), 'moneda'),
                $this->item('Total veterinario', round($totalVeterinario, 2), 'moneda'),
                $this->item('Gastos de sanidad', round((float) $gastosSanidad->sum('monto'), 2), 'moneda'),
            ],
            [
                [
                    'titulo' => 'Tratamientos por tipo',
                    'columnas' => [
                        $this->columna('tipo', 'Tipo'),
                        $this->columna('cantidad', 'Cantidad', 'numero', 'center'),
                        $this->columna('costo', 'Costo', 'moneda', 'right'),
                    ],
                    'filas' => $porTipo,
                    'totales' => [
                        'tipo' => 'Totales',
                        'cantidad' => $tratamientos->count(),
                        'costo' => round($totalTratamientos, 2),
                    ],
                ],
                [
                    'titulo' => 'Detalle de tratamientos',
                    'columnas' => [
                        $this->columna('fecha', 'Fecha', 'fecha'),
                        $this->columna('animal', 'Animal'),
                        $this->columna('camada', 'Camada'),
                        $this->columna('tipo', 'Tipo'),
                        $this->columna('producto', 'Producto'),
                        $this->columna('dosis', 'Dosis'),
                        $this->columna('costo', 'Costo', 'moneda', 'right'),
                    ],
                    'filas' => $detalle,
                    'totales' => ['fecha' => 'Totales', 'costo' => round($totalTratamientos, 2)],
                ],
                [
                    'titulo' => 'Castraciones',
                    'columnas' => [
                        $this->columna('fecha', 'Fecha', 'fecha'),
                        $this->columna('animal', 'Animal'),
                        $this->columna('costo', 'Costo', 'moneda', 'right'),
                        $this->columna('notas', 'Notas'),
                    ],
                    'filas' => $detalleCastraciones,
                    'totales' => ['fecha' => 'Totales', 'costo' => round($totalCastraciones, 2)],
                ],
                [
                    'titulo' => 'Gastos de sanidad',
                    'columnas' => [
                        $this->columna('fecha', 'Fecha', 'fecha'),
                        $this->columna('concepto', 'Concepto'),
                        $this->columna('categoria', 'Categoría'),
                        $this->columna('monto', 'Monto', 'moneda', 'right'),
                    ],
                    'filas' => $detalleGastos,
                    'totales' => ['fecha' => 'Totales', 'monto' => round((float) $gastosSanidad->sum('monto'), 2)],
                ],
            ],
        );
    }

    private function historialReproductivo(): array
    {
        $filas = [];

        $reproductoras = Animal::with(['raza', 'servicios', 'gestaciones', 'partos', 'camadas'])
            ->whereIn('categoria', ['reproductora', 'reproductor', 'semental'])
            ->orderBy('identificador')
            ->get();

        foreach ($reproductoras as $animal) {
            $partos = $animal->partos;
            $vivos = (int) $partos->sum('lechones_vivos');
            $muertos = (int) $partos->sum('lechones_muertos');
            $destetados = (int) $animal->camadas->sum(fn (Camada $camada) => (int) ($camada->lechones_destetados ?? 0));
            $cantidadPartos = $partos->count();
            $ultimoParto = $partos->max('fecha');

            $filas[] = [
                'identificador' => $animal->identificador,
                'nombre' => $animal->nombre,
                'raza' => $animal->raza?->nombre,
                'estado' => $animal->estado_label,
                'servicios' => $animal->servicios->count(),
                'gestaciones' => $animal->gestaciones->count(),
                'partos' => $cantidadPartos,
                'camadas' => $animal->camadas->count(),
                'nacidos_vivos' => $vivos,
                'nacidos_muertos' => $muertos,
                'destetados' => $destetados,
                'promedio_vivos' => $cantidadPartos > 0 ? round($vivos / $cantidadPartos, 2) : 0.0,
                'ultimo_parto' => $ultimoParto?->toDateString(),
                'dias_desde_parto' => $ultimoParto ? (int) $ultimoParto->diffInDays(now()) : null,
            ];
        }

        $totales = $this->sumar($filas, [
            'servicios', 'gestaciones', 'partos', 'camadas', 'nacidos_vivos',
            'nacidos_muertos', 'destetados',
        ]);
        $totales['identificador'] = 'Totales';
        $totales['promedio_vivos'] = $totales['partos'] > 0
            ? round($totales['nacidos_vivos'] / $totales['partos'], 2)
            : 0.0;

        $partos = $this->filtrarFecha(Parto::with(['cerda', 'camada']))->orderByDesc('fecha')->get();

        $eventos = $partos->map(fn (Parto $parto) => [
            'fecha' => $parto->fecha?->toDateString(),
            'cerda' => $parto->cerda?->identificador,
            'nacidos' => (int) $parto->lechones_nacidos,
            'vivos' => (int) $parto->lechones_vivos,
            'muertos' => (int) $parto->lechones_muertos,
            'camada' => $parto->camada?->codigo,
            'destete' => $parto->camada?->fecha_destete?->toDateString(),
        ])->all();

        return $this->respuesta(
            'historial-reproductivo',
            'Historial reproductivo',
            [
                $this->item('Reproductoras', count($filas)),
                $this->item('Servicios', $totales['servicios']),
                $this->item('Partos', $totales['partos']),
                $this->item('Nacidos vivos', $totales['nacidos_vivos']),
                $this->item('Destetados', $totales['destetados']),
            ],
            [
                [
                    'titulo' => 'Resumen por reproductora',
                    'columnas' => [
                        $this->columna('identificador', 'Identificador'),
                        $this->columna('nombre', 'Nombre'),
                        $this->columna('raza', 'Raza'),
                        $this->columna('estado', 'Estado'),
                        $this->columna('servicios', 'Servicios', 'numero', 'center'),
                        $this->columna('gestaciones', 'Gestaciones', 'numero', 'center'),
                        $this->columna('partos', 'Partos', 'numero', 'center'),
                        $this->columna('camadas', 'Camadas', 'numero', 'center'),
                        $this->columna('nacidos_vivos', 'Nacidos vivos', 'numero', 'center'),
                        $this->columna('nacidos_muertos', 'Nacidos muertos', 'numero', 'center'),
                        $this->columna('destetados', 'Destetados', 'numero', 'center'),
                        $this->columna('promedio_vivos', 'Promedio vivos', 'numero', 'right'),
                        $this->columna('ultimo_parto', 'Último parto', 'fecha'),
                        $this->columna('dias_desde_parto', 'Días desde parto', 'numero', 'center'),
                    ],
                    'filas' => $filas,
                    'totales' => $totales,
                ],
                [
                    'titulo' => 'Partos recientes',
                    'columnas' => [
                        $this->columna('fecha', 'Fecha', 'fecha'),
                        $this->columna('cerda', 'Cerda'),
                        $this->columna('nacidos', 'Nacidos', 'numero', 'center'),
                        $this->columna('vivos', 'Vivos', 'numero', 'center'),
                        $this->columna('muertos', 'Muertos', 'numero', 'center'),
                        $this->columna('camada', 'Camada'),
                        $this->columna('destete', 'Destete', 'fecha'),
                    ],
                    'filas' => $eventos,
                ],
            ],
        );
    }

    private function ventasCobros(): array
    {
        $ventas = $this->filtrarFecha(Venta::with('cliente'))->orderByDesc('fecha')->get();

        $facturado = (float) $ventas->sum('total');
        $cobrado = (float) $ventas->where('estado', 'pagada')->sum('total');
        $pendiente = (float) $ventas->where('estado', 'pendiente')->sum('total');
        $anulado = (float) $ventas->where('estado', 'anulada')->sum('total');

        $detalleVentas = $ventas->map(fn (Venta $venta) => [
            'fecha' => $venta->fecha?->toDateString(),
            'cliente' => $venta->cliente?->nombre ?? 'Cliente ocasional',
            'tipo' => $venta->tipo_label,
            'estado' => $venta->estado_label,
            'total' => (float) $venta->total,
        ])->all();

        $cobros = $this->filtrarFecha(MovimientoFinanciero::where('tipo', 'ingreso'))->orderBy('fecha')->get();
        $meses = [];

        foreach ($cobros as $movimiento) {
            if (! $movimiento->fecha) {
                continue;
            }

            $clave = $movimiento->fecha->format('Y-m');
            $meses[$clave] ??= ['periodo' => $clave, 'mes' => $this->mes($clave), 'cobros_ventas' => 0.0, 'otros_ingresos' => 0.0];

            if ($movimiento->categoria === 'Venta') {
                $meses[$clave]['cobros_ventas'] += (float) $movimiento->monto;
            } else {
                $meses[$clave]['otros_ingresos'] += (float) $movimiento->monto;
            }
        }

        ksort($meses);

        $cobrosPorMes = array_map(function (array $fila) {
            return [
                'periodo' => $fila['periodo'],
                'mes' => $fila['mes'],
                'cobros_ventas' => round($fila['cobros_ventas'], 2),
                'otros_ingresos' => round($fila['otros_ingresos'], 2),
                'total' => round($fila['cobros_ventas'] + $fila['otros_ingresos'], 2),
            ];
        }, array_values($meses));

        $porTipo = $ventas
            ->groupBy(fn (Venta $venta) => $venta->tipo_label)
            ->map(fn ($grupo, $tipo) => [
                'tipo' => $tipo,
                'cantidad' => $grupo->count(),
                'total' => round((float) $grupo->sum('total'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $porCliente = $ventas
            ->groupBy(fn (Venta $venta) => $venta->cliente?->nombre ?? 'Cliente ocasional')
            ->map(fn ($grupo, $cliente) => [
                'cliente' => $cliente,
                'cantidad' => $grupo->count(),
                'total' => round((float) $grupo->sum('total'), 2),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();

        $totalCobros = (float) collect($cobrosPorMes)->sum('total');

        return $this->respuesta(
            'ventas-cobros',
            'Ventas y cobros',
            [
                $this->item('Ventas', $ventas->count()),
                $this->item('Facturado', round($facturado, 2), 'moneda'),
                $this->item('Cobrado', round($cobrado, 2), 'moneda'),
                $this->item('Pendiente', round($pendiente, 2), 'moneda'),
                $this->item('Anulado', round($anulado, 2), 'moneda'),
                $this->item('Cobros registrados', round($totalCobros, 2), 'moneda'),
            ],
            [
                [
                    'titulo' => 'Ventas del período',
                    'columnas' => [
                        $this->columna('fecha', 'Fecha', 'fecha'),
                        $this->columna('cliente', 'Cliente'),
                        $this->columna('tipo', 'Tipo'),
                        $this->columna('estado', 'Estado'),
                        $this->columna('total', 'Total', 'moneda', 'right'),
                    ],
                    'filas' => $detalleVentas,
                    'totales' => ['fecha' => 'Totales', 'total' => round($facturado, 2)],
                ],
                [
                    'titulo' => 'Cobros por mes',
                    'columnas' => [
                        $this->columna('mes', 'Mes'),
                        $this->columna('cobros_ventas', 'Cobros de ventas', 'moneda', 'right'),
                        $this->columna('otros_ingresos', 'Otros ingresos', 'moneda', 'right'),
                        $this->columna('total', 'Total', 'moneda', 'right'),
                    ],
                    'filas' => $cobrosPorMes,
                ],
                [
                    'titulo' => 'Ventas por tipo',
                    'columnas' => [
                        $this->columna('tipo', 'Tipo'),
                        $this->columna('cantidad', 'Cantidad', 'numero', 'center'),
                        $this->columna('total', 'Total', 'moneda', 'right'),
                    ],
                    'filas' => $porTipo,
                    'totales' => ['tipo' => 'Totales', 'cantidad' => array_sum(array_column($porTipo, 'cantidad')), 'total' => round($facturado, 2)],
                ],
                [
                    'titulo' => 'Ventas por cliente',
                    'columnas' => [
                        $this->columna('cliente', 'Cliente'),
                        $this->columna('cantidad', 'Cantidad', 'numero', 'center'),
                        $this->columna('total', 'Total', 'moneda', 'right'),
                    ],
                    'filas' => $porCliente,
                    'totales' => ['cliente' => 'Totales', 'cantidad' => array_sum(array_column($porCliente, 'cantidad')), 'total' => round($facturado, 2)],
                ],
            ],
        );
    }

    private function recuperacionReproductoras(): array
    {
        $costeo = $this->costeo();
        $hasta = $this->hasta ?? now();
        $filas = [];

        $reproductoras = Animal::with('raza')
            ->whereIn('categoria', ['reproductora', 'reproductor', 'semental'])
            ->orderBy('identificador')
            ->get();

        foreach ($reproductoras as $animal) {
            $valor = $costeo->valorContableReproductora($animal, $hasta);
            $desglose = $costeo->desgloseReproductora($animal, null, $hasta);
            $inversion = (float) $valor['costo_total'];
            $ingresos = (float) $desglose['ingresos_ventas'];
            $costos = (float) $desglose['total_produccion_camadas'];
            $recuperado = min($inversion, max(0.0, $ingresos));

            $filas[] = [
                'identificador' => $animal->identificador,
                'nombre' => $animal->nombre,
                'raza' => $animal->raza?->nombre,
                'estado' => $animal->estado_label,
                'adquisicion' => (float) $valor['costo_adquisicion'],
                'desarrollo' => (float) $valor['costo_desarrollo'],
                'inversion' => round($inversion, 2),
                'ingresos_ventas' => round($ingresos, 2),
                'costos_produccion' => round($costos, 2),
                'beneficio' => round($ingresos - $costos, 2),
                'recuperado' => round($recuperado, 2),
                'porcentaje' => $inversion > 0 ? round(min(100, ($recuperado / $inversion) * 100), 2) : 0.0,
                'pendiente' => round(max(0, $inversion - $recuperado), 2),
            ];
        }

        $totales = $this->sumar($filas, [
            'adquisicion', 'desarrollo', 'inversion', 'ingresos_ventas',
            'costos_produccion', 'beneficio', 'recuperado', 'pendiente',
        ]);
        $totales['identificador'] = 'Totales';
        $totales['porcentaje'] = $totales['inversion'] > 0
            ? round(min(100, ($totales['recuperado'] / $totales['inversion']) * 100), 2)
            : 0.0;

        return $this->respuesta(
            'recuperacion-reproductoras',
            'Recuperación de la inversión de la reproductora',
            [
                $this->item('Reproductoras', count($filas)),
                $this->item('Inversión total', $totales['inversion'], 'moneda'),
                $this->item('Ingresos por ventas', $totales['ingresos_ventas'], 'moneda'),
                $this->item('Recuperado', $totales['recuperado'], 'moneda'),
                $this->item('Pendiente', $totales['pendiente'], 'moneda'),
                $this->item('% recuperado', $totales['porcentaje'], 'porcentaje'),
            ],
            [[
                'titulo' => 'Recuperación por reproductora',
                'columnas' => [
                    $this->columna('identificador', 'Identificador'),
                    $this->columna('nombre', 'Nombre'),
                    $this->columna('raza', 'Raza'),
                    $this->columna('estado', 'Estado'),
                    $this->columna('adquisicion', 'Adquisición', 'moneda', 'right'),
                    $this->columna('desarrollo', 'Desarrollo', 'moneda', 'right'),
                    $this->columna('inversion', 'Inversión', 'moneda', 'right'),
                    $this->columna('ingresos_ventas', 'Ingresos', 'moneda', 'right'),
                    $this->columna('costos_produccion', 'Costos producción', 'moneda', 'right'),
                    $this->columna('beneficio', 'Beneficio', 'moneda', 'right'),
                    $this->columna('recuperado', 'Recuperado', 'moneda', 'right'),
                    $this->columna('porcentaje', '% recuperado', 'porcentaje', 'right'),
                    $this->columna('pendiente', 'Pendiente', 'moneda', 'right'),
                ],
                'filas' => $filas,
                'totales' => $totales,
            ]],
        );
    }

    private function flujoCajaMensual(): array
    {
        $saldoInicial = 0.0;

        if ($this->desde) {
            $saldoInicial = (float) MovimientoFinanciero::whereDate('fecha', '<', $this->desde->toDateString())
                ->selectRaw("COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE -monto END), 0) as neto")
                ->value('neto');
        }

        $movimientos = $this->filtrarFecha(MovimientoFinanciero::query())
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $meses = [];

        foreach ($movimientos as $movimiento) {
            if (! $movimiento->fecha) {
                continue;
            }

            $clave = $movimiento->fecha->format('Y-m');
            $meses[$clave] ??= ['periodo' => $clave, 'mes' => $this->mes($clave), 'cobros' => 0.0, 'pagos' => 0.0];

            if ($movimiento->tipo === 'ingreso') {
                $meses[$clave]['cobros'] += (float) $movimiento->monto;
            } else {
                $meses[$clave]['pagos'] += (float) $movimiento->monto;
            }
        }

        ksort($meses);

        $saldo = $saldoInicial;
        $filas = [];

        foreach ($meses as $fila) {
            $neto = $fila['cobros'] - $fila['pagos'];
            $saldo += $neto;

            $filas[] = [
                'periodo' => $fila['periodo'],
                'mes' => $fila['mes'],
                'cobros' => round($fila['cobros'], 2),
                'pagos' => round($fila['pagos'], 2),
                'neto' => round($neto, 2),
                'saldo' => round($saldo, 2),
            ];
        }

        $porCategoria = $movimientos
            ->groupBy(fn (MovimientoFinanciero $m) => ($m->tipo === 'ingreso' ? 'Ingreso' : 'Egreso').'|'.$m->categoria)
            ->map(function ($grupo) {
                /** @var MovimientoFinanciero $primero */
                $primero = $grupo->first();

                return [
                    'tipo' => $primero->tipo === 'ingreso' ? 'Ingreso' : 'Egreso',
                    'categoria' => $primero->categoria,
                    'cantidad' => $grupo->count(),
                    'total' => round((float) $grupo->sum('monto'), 2),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $totalCobros = (float) $movimientos->where('tipo', 'ingreso')->sum('monto');
        $totalPagos = (float) $movimientos->where('tipo', 'egreso')->sum('monto');
        $saldoFinal = $saldoInicial + $totalCobros - $totalPagos;

        return $this->respuesta(
            'flujo-caja-mensual',
            'Flujo de caja mensual',
            [
                $this->item('Saldo inicial', round($saldoInicial, 2), 'moneda'),
                $this->item('Cobros', round($totalCobros, 2), 'moneda'),
                $this->item('Pagos', round($totalPagos, 2), 'moneda'),
                $this->item('Flujo neto', round($totalCobros - $totalPagos, 2), 'moneda'),
                $this->item('Saldo final', round($saldoFinal, 2), 'moneda'),
            ],
            [
                [
                    'titulo' => 'Flujo mensual',
                    'columnas' => [
                        $this->columna('mes', 'Mes'),
                        $this->columna('cobros', 'Cobros', 'moneda', 'right'),
                        $this->columna('pagos', 'Pagos', 'moneda', 'right'),
                        $this->columna('neto', 'Neto', 'moneda', 'right'),
                        $this->columna('saldo', 'Saldo acumulado', 'moneda', 'right'),
                    ],
                    'filas' => $filas,
                    'totales' => [
                        'mes' => 'Totales',
                        'cobros' => round($totalCobros, 2),
                        'pagos' => round($totalPagos, 2),
                        'neto' => round($totalCobros - $totalPagos, 2),
                        'saldo' => round($saldoFinal, 2),
                    ],
                ],
                [
                    'titulo' => 'Movimientos por categoría',
                    'columnas' => [
                        $this->columna('tipo', 'Tipo'),
                        $this->columna('categoria', 'Categoría'),
                        $this->columna('cantidad', 'Cantidad', 'numero', 'center'),
                        $this->columna('total', 'Total', 'moneda', 'right'),
                    ],
                    'filas' => $porCategoria,
                ],
            ],
        );
    }

    private function respuesta(string $informe, string $titulo, array $resumen, array $secciones): array
    {
        return [
            'informe' => $informe,
            'titulo' => $titulo,
            'periodo' => $this->periodo(),
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'resumen' => $resumen,
            'secciones' => $secciones,
        ];
    }

    private function item(string $label, mixed $value, string $formato = 'numero'): array
    {
        return ['label' => $label, 'value' => $value, 'formato' => $formato];
    }

    private function columna(string $key, string $label, string $tipo = 'texto', string $align = 'left'): array
    {
        return ['key' => $key, 'label' => $label, 'tipo' => $tipo, 'align' => $align];
    }

    private function sumar(array $filas, array $claves): array
    {
        $totales = [];

        foreach ($claves as $clave) {
            $totales[$clave] = round(array_sum(array_map(
                fn (array $fila) => (float) ($fila[$clave] ?? 0),
                $filas,
            )), 2);
        }

        return $totales;
    }

    private function camadasDelPeriodo()
    {
        return Camada::with(['parto', 'cerda', 'servicio.verraco'])
            ->when($this->desde, fn ($q) => $q->whereHas(
                'parto',
                fn ($p) => $p->whereDate('fecha', '>=', $this->desde->toDateString()),
            ))
            ->when($this->hasta, fn ($q) => $q->whereHas(
                'parto',
                fn ($p) => $p->whereDate('fecha', '<=', $this->hasta->toDateString()),
            ))
            ->orderBy('id');
    }

    private function ingresosCamada(Camada $camada): float
    {
        $ids = Animal::where('camada_id', $camada->id)->pluck('id');

        if ($ids->isEmpty()) {
            return 0.0;
        }

        return (float) VentaDetalle::whereIn('animal_id', $ids)
            ->whereHas('venta', function ($query) {
                $query->where('estado', 'pagada');
                $this->filtrarFecha($query);
            })
            ->sum('subtotal');
    }

    private function filtrarFecha($query, string $columna = 'fecha')
    {
        return $query
            ->when($this->desde, fn ($q) => $q->whereDate($columna, '>=', $this->desde->toDateString()))
            ->when($this->hasta, fn ($q) => $q->whereDate($columna, '<=', $this->hasta->toDateString()));
    }

    private function costeo(): CosteoService
    {
        return CosteoService::paraPeriodo(
            $this->desde?->toDateString(),
            $this->hasta?->toDateString(),
        );
    }

    private function mes(string $periodo): string
    {
        [$anio, $mes] = explode('-', $periodo);

        return $mes.'/'.$anio;
    }
}

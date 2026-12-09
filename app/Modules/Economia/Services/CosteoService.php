<?php

namespace App\Modules\Economia\Services;

use App\Modules\Animales\Models\Animal;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Comercializacion\Models\VentaDetalle;
use App\Modules\Crianza\Models\Alimentacion;
use App\Modules\Crianza\Models\Castracion;
use App\Modules\Crianza\Models\Tratamiento;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Economia\Models\Ingreso;
use App\Modules\Economia\Models\MovimientoFinanciero;
use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Reproduccion\Models\PagoVerraco;
use App\Modules\Reproduccion\Models\Servicio;
use Illuminate\Support\Carbon;

class CosteoService
{
    private const CATEGORIAS_COSTO_DIRECTO = ['alimentación', 'alimentacion', 'sanidad', 'compra de alimentos', 'compra de animal'];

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

    public function periodo(): array
    {
        return [
            'desde' => $this->desde?->toDateString(),
            'hasta' => $this->hasta?->toDateString(),
        ];
    }

    /**
     * Costo de adquisición de una reproductora (o cualquier animal comprado).
     */
    public function costoAdquisicion(Animal $animal): float
    {
        return (float) ($animal->costo_adquisicion ?? 0);
    }

    /**
     * Costo de desarrollo desde el destete (o adquisición/nacimiento) hasta la primera monta.
     */
    public function costoDesarrollo(Animal $animal, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $inicio = $animal->fecha_destete
            ?? $animal->fecha_adquisicion
            ?? $animal->fecha_nacimiento;
        $fin = $animal->fecha_primera_monta
            ?? Servicio::where('cerda_id', $animal->id)->min('fecha');

        if (! $inicio) {
            return 0.0;
        }

        $inicioVentana = Carbon::parse($inicio)->startOfDay();
        $finVentana = $fin ? Carbon::parse($fin)->endOfDay() : now()->endOfDay();
        $desde = $this->maxFecha($inicioVentana, $desde);
        $hasta = $this->minFecha($finVentana, $hasta);

        if ($hasta->lt($desde)) {
            return 0.0;
        }

        return $this->costoDirectoAnimal($animal->id, $desde, $hasta);
    }

    /**
     * Costo de gestación: alimentación y sanidad de la cerda entre el inicio y el parto.
     */
    public function costoGestacion(Gestacion $gestacion, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $inicio = $gestacion->fecha_inicio?->copy()->startOfDay();
        $fin = $gestacion->fecha_parto_real?->copy()->endOfDay()
            ?? $gestacion->parto?->fecha?->copy()->endOfDay()
            ?? now()->endOfDay();

        if (! $inicio) {
            return 0.0;
        }

        $inicio = $this->maxFecha($inicio, $desde);
        $fin = $this->minFecha($fin, $hasta);

        if ($fin->lt($inicio)) {
            return 0.0;
        }

        return $this->costoDirectoAnimal($gestacion->cerda_id, $inicio, $fin, false);
    }

    /**
     * Costo de parto y lactancia: costos de la cerda y de la camada desde el parto hasta el destete.
     */
    public function costoPartoLactancia(Camada $camada, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        [$inicio, $fin] = $this->ventanaLactancia($camada, $desde, $hasta);

        if (! $inicio || $fin->lt($inicio)) {
            return 0.0;
        }

        return $this->costoCerdaPeriodo($camada, $inicio, $fin)
            + $this->costoDirectoCamada($camada, $inicio, $fin);
    }

    /**
     * Costo de alimentación de un lechón/animal, incluyendo su parte de alimentación compartida de camada.
     */
    public function costoAlimentacionLechon(Animal $animal, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $directo = $this->sumAlimentacion(
            Alimentacion::where('animal_id', $animal->id),
            $desde,
            $hasta,
        );

        $camada = $this->camadaDeAnimal($animal);

        if (! $camada) {
            return $directo;
        }

        $compartido = $this->sumAlimentacion(
            Alimentacion::where('camada_id', $camada->id)->whereNull('animal_id'),
            $desde,
            $hasta,
        );

        return $directo + ($compartido / $this->numeroLechones($camada));
    }

    /**
     * Costo de medicamentos, vacunas, tratamientos y castraciones de un animal.
     */
    public function costoSanidad(Animal $animal, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        return $this->sumTratamiento(Tratamiento::where('animal_id', $animal->id), $desde, $hasta)
            + $this->sumCastracion(Castracion::where('animal_id', $animal->id), $desde, $hasta);
    }

    /**
     * Costo del servicio de verraco para una camada. Se cuenta una sola vez por pago registrado.
     */
    public function costoVerraco(Camada $camada, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $query = PagoVerraco::query()
            ->where(function ($q) use ($camada) {
                $q->where('camada_id', $camada->id);

                if ($camada->servicio_id) {
                    $q->orWhere('servicio_id', $camada->servicio_id);
                }
            });

        return $this->sumPagoVerraco($query, $desde, $hasta);
    }

    /**
     * Costo total de producción de una camada, separando sus componentes.
     */
    public function costoProduccionCamada(Camada $camada, ?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $gestacion = $this->costoGestacionDeCamada($camada, $desde, $hasta);
        $partoLactancia = $this->costoPartoLactancia($camada, $desde, $hasta);
        $verraco = $this->costoVerraco($camada, $desde, $hasta);
        $total = $gestacion + $partoLactancia + $verraco;

        $lechones = $this->numeroLechones($camada);

        return [
            'camada_id' => $camada->id,
            'codigo' => $camada->codigo,
            'cerda_id' => $this->cerdaId($camada),
            'cerda_identificador' => $camada->cerda?->identificador ?? $camada->parto?->cerda?->identificador,
            'fecha_parto' => $camada->parto?->fecha?->toDateString(),
            'fecha_destete' => $camada->fecha_destete?->toDateString(),
            'lechones' => $lechones,
            'costo_gestacion' => round($gestacion, 2),
            'costo_parto_lactancia' => round($partoLactancia, 2),
            'costo_alimentacion' => round($this->costoAlimentacionCamada($camada, $desde, $hasta), 2),
            'costo_sanidad' => round($this->costoSanidadCamada($camada, $desde, $hasta), 2),
            'costo_servicio_verraco' => round($verraco, 2),
            'costo_produccion' => round($total, 2),
            'costo_unitario' => round($total / $lechones, 2),
        ];
    }

    /**
     * Costo acumulado de un animal. Para lechones incluye su parte de costos compartidos de camada.
     */
    public function costoAnimal(Animal $animal, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $base = in_array($animal->categoria, ['reproductora', 'reproductor', 'semental'], true)
            ? $this->valorContableReproductora($animal, $hasta)['valor_contable']
            : $this->costoAdquisicion($animal);

        $camada = $this->camadaDeAnimal($animal);
        $directo = $this->costoDirectoAnimal($animal->id, $desde, $hasta);

        if (! $camada) {
            return $base + $directo;
        }

        $compartido = $this->costosCompartidosCamada($camada, $desde, $hasta);

        return $base + $directo + ($compartido / $this->numeroLechones($camada));
    }

    public function costoUnitarioLechon(Camada $camada, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $total = $this->costoProduccionCamada($camada, $desde, $hasta)['costo_produccion'];

        return round($total / $this->numeroLechones($camada), 2);
    }

    public function costoVentas(?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        $query = Venta::with(['detalles.animal'])
            ->where('estado', 'pagada')
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()));

        $promedio = $this->costoPromedioLechon($desde, $hasta);
        $total = 0.0;

        foreach ($query->get() as $venta) {
            foreach ($venta->detalles as $detalle) {
                $cantidad = (float) ($detalle->cantidad ?: 1);

                if ($detalle->animal) {
                    $total += $this->costoAnimal($detalle->animal) * $cantidad;
                } elseif (in_array($venta->tipo, ['lechon', 'animal'], true)) {
                    $total += $promedio * $cantidad;
                }
            }
        }

        return round($total, 2);
    }

    public function ingresosVentas(?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        $query = Venta::where('estado', 'pagada')
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()));

        $ventas = $query->get();

        return [
            'total' => round((float) $ventas->sum('total'), 2),
            'cantidad' => $ventas->count(),
            'por_tipo' => $ventas->groupBy('tipo')->map(fn ($grupo, $tipo) => [
                'tipo' => $tipo,
                'cantidad' => $grupo->count(),
                'total' => round((float) $grupo->sum('total'), 2),
            ])->values()->all(),
        ];
    }

    public function costosIncurridos(?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        $alimentacion = $this->sumAlimentacion(Alimentacion::query(), $desde, $hasta);
        $tratamientos = $this->sumTratamiento(Tratamiento::query(), $desde, $hasta);
        $castraciones = $this->sumCastracion(Castracion::query(), $desde, $hasta);
        $verraco = $this->sumPagoVerraco(PagoVerraco::query(), $desde, $hasta);
        $depreciacion = $this->depreciacionPeriodo($desde, $hasta);

        return [
            'alimentacion' => round($alimentacion, 2),
            'tratamientos' => round($tratamientos, 2),
            'castraciones' => round($castraciones, 2),
            'servicio_verraco' => round($verraco, 2),
            'depreciacion_reproductoras' => round($depreciacion, 2),
            'total' => round($alimentacion + $tratamientos + $castraciones + $verraco + $depreciacion, 2),
        ];
    }

    public function gastosOperativos(?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        return round((float) Gasto::with('categoria')
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->get()
            ->reject(fn (Gasto $gasto) => in_array(
                mb_strtolower($gasto->categoria?->nombre ?? ''),
                self::CATEGORIAS_COSTO_DIRECTO,
                true,
            ))
            ->sum(fn (Gasto $gasto) => (float) $gasto->monto), 2);
    }

    public function beneficio(?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        $ingresosVentas = $this->ingresosVentas($desde, $hasta);
        $otrosIngresos = round((float) Ingreso::whereNull('venta_id')
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->sum('monto'), 2);

        $costoVentas = $this->costoVentas($desde, $hasta);
        $costosIncurridos = $this->costosIncurridos($desde, $hasta);
        $gastosOperativos = $this->gastosOperativos($desde, $hasta);

        $beneficioBruto = $ingresosVentas['total'] - $costoVentas;
        $beneficioNeto = $ingresosVentas['total'] + $otrosIngresos
            - $costosIncurridos['total']
            - $gastosOperativos;

        return [
            'ingresos_ventas' => $ingresosVentas['total'],
            'otros_ingresos' => $otrosIngresos,
            'ingresos_totales' => round($ingresosVentas['total'] + $otrosIngresos, 2),
            'costo_ventas' => $costoVentas,
            'beneficio_bruto' => round($beneficioBruto, 2),
            'costos_incurridos' => $costosIncurridos['total'],
            'gastos_operativos' => $gastosOperativos,
            'beneficio_neto' => round($beneficioNeto, 2),
        ];
    }

    public function flujoCaja(?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        $movimientos = MovimientoFinanciero::query()
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $ingresos = (float) $movimientos->where('tipo', 'ingreso')->sum('monto');
        $egresos = (float) $movimientos->where('tipo', 'egreso')->sum('monto');

        return [
            'cobros' => round($ingresos, 2),
            'pagos' => round($egresos, 2),
            'neto' => round($ingresos - $egresos, 2),
            'por_categoria' => $movimientos->groupBy(fn (MovimientoFinanciero $m) => $m->tipo.'|'.$m->categoria)
                ->map(function ($grupo) {
                    /** @var MovimientoFinanciero $primero */
                    $primero = $grupo->first();

                    return [
                        'tipo' => $primero->tipo,
                        'categoria' => $primero->categoria,
                        'cantidad' => $grupo->count(),
                        'total' => round((float) $grupo->sum('monto'), 2),
                    ];
                })
                ->values()
                ->all(),
            'movimientos' => $movimientos->map(fn (MovimientoFinanciero $m) => [
                'id' => $m->id,
                'fecha' => $m->fecha?->toDateString(),
                'tipo' => $m->tipo,
                'categoria' => $m->categoria,
                'concepto' => $m->concepto,
                'monto' => round((float) $m->monto, 2),
                'moneda' => $m->moneda,
            ])->all(),
        ];
    }

    public function valorContableReproductora(Animal $animal, ?Carbon $fecha = null): array
    {
        $fecha = $fecha ?? $this->hasta ?? now();
        $adquisicion = $this->costoAdquisicion($animal);
        $desarrollo = $this->costoDesarrollo($animal);
        $base = $adquisicion + $desarrollo;
        $residual = (float) ($animal->valor_residual ?? 0);
        $vidaUtil = max(1, (int) ($animal->vida_util_meses ?? config('granja.depreciacion.vida_util_meses', 36)));

        $inicio = $animal->fecha_primera_monta
            ?? $animal->fecha_adquisicion
            ?? $animal->fecha_ingreso
            ?? $animal->fecha_nacimiento;

        $meses = $inicio && $fecha->gte($inicio)
            ? $inicio->diffInDays($fecha) / 30.4375
            : 0;
        $depreciacion = $base > $residual && $meses > 0
            ? ($base - $residual) * min(1, $meses / $vidaUtil)
            : 0.0;

        return [
            'animal_id' => $animal->id,
            'identificador' => $animal->identificador,
            'categoria' => $animal->categoria,
            'costo_adquisicion' => round($adquisicion, 2),
            'costo_desarrollo' => round($desarrollo, 2),
            'costo_total' => round($base, 2),
            'valor_residual' => round($residual, 2),
            'vida_util_meses' => $vidaUtil,
            'depreciacion_acumulada' => round($depreciacion, 2),
            'valor_contable' => round(max($residual, $base - $depreciacion), 2),
        ];
    }

    public function inventario(?Carbon $fecha = null): array
    {
        $fecha = $fecha ?? $this->hasta ?? now();

        $animales = Animal::with(['camada', 'raza'])
            ->where('estado', 'activo')
            ->orderBy('identificador')
            ->get();

        $items = $animales->map(function (Animal $animal) use ($fecha) {
            $reproductor = in_array($animal->categoria, ['reproductora', 'reproductor', 'semental'], true);

            $valor = $reproductor
                ? $this->valorContableReproductora($animal, $fecha)['valor_contable']
                : $this->costoAnimal($animal);

            return [
                'animal_id' => $animal->id,
                'identificador' => $animal->identificador,
                'categoria' => $animal->categoria,
                'estado' => $animal->estado,
                'raza' => $animal->raza?->nombre,
                'camada_id' => $animal->camada_id,
                'valor' => round($valor, 2),
            ];
        });

        return [
            'fecha' => $fecha->toDateString(),
            'total' => round((float) $items->sum('valor'), 2),
            'por_categoria' => $items->groupBy('categoria')->map(fn ($grupo, $categoria) => [
                'categoria' => $categoria,
                'cantidad' => $grupo->count(),
                'valor' => round((float) $grupo->sum('valor'), 2),
            ])->values()->all(),
            'animales' => $items->all(),
        ];
    }

    public function recuperacion(?Carbon $hasta = null): array
    {
        $hasta = $hasta ?? $this->hasta ?? now();

        $reproductoras = Animal::whereIn('categoria', ['reproductora', 'reproductor', 'semental'])->get();
        $inversion = (float) $reproductoras->sum(
            fn (Animal $animal) => $this->costoAdquisicion($animal) + $this->costoDesarrollo($animal),
        );

        $flujoAcumulado = (float) MovimientoFinanciero::whereDate('fecha', '<=', $hasta->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE -monto END), 0) as neto")
            ->value('neto');

        $ventasAcumuladas = (float) Venta::where('estado', 'pagada')
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->sum('total');
        $otrosIngresosAcumulados = (float) Ingreso::whereNull('venta_id')
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->sum('monto');
        $costosAcumulados = $this->costosIncurridos(null, $hasta)['total'];
        $gastosAcumulados = $this->gastosOperativos(null, $hasta);
        $beneficioAcumulado = $ventasAcumuladas + $otrosIngresosAcumulados - $costosAcumulados - $gastosAcumulados;

        $recuperado = max(0.0, $flujoAcumulado);
        $porcentaje = $inversion > 0
            ? min(100, ($recuperado / $inversion) * 100)
            : ($flujoAcumulado >= 0 ? 100 : 0);

        return [
            'hasta' => $hasta->toDateString(),
            'inversion_inicial' => round($inversion, 2),
            'flujo_caja_acumulado' => round($flujoAcumulado, 2),
            'beneficio_acumulado' => round($beneficioAcumulado, 2),
            'recuperado' => round($recuperado, 2),
            'pendiente' => round(max(0, $inversion - $recuperado), 2),
            'porcentaje_recuperado' => round($porcentaje, 2),
        ];
    }

    public function desgloseCamada(Camada $camada, ?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $produccion = $this->costoProduccionCamada($camada, $desde, $hasta);
        $lechones = $this->lechonesDeCamada($camada);
        $compartido = $this->costosCompartidosCamada($camada, $desde, $hasta);

        $detalle = $lechones->map(function (Animal $lechon) use ($compartido, $camada, $desde, $hasta) {
            $directo = $this->costoDirectoAnimal($lechon->id, $desde, $hasta);
            $asignado = $compartido / $this->numeroLechones($camada);

            return [
                'animal_id' => $lechon->id,
                'identificador' => $lechon->identificador,
                'estado' => $lechon->estado,
                'costo_directo' => round($directo, 2),
                'costo_compartido' => round($asignado, 2),
                'costo_total' => round($directo + $asignado, 2),
            ];
        })->all();

        return $produccion + [
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'lechones_detalle' => $detalle,
        ];
    }

    public function desgloseReproductora(Animal $animal, ?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $camadas = Camada::with(['parto', 'cerda', 'servicio.verraco'])
            ->where(function ($q) use ($animal) {
                $q->where('cerda_id', $animal->id)
                    ->orWhereHas('parto', fn ($p) => $p->where('cerda_id', $animal->id));
            })
            ->orderBy('id')
            ->get();

        $detalleCamadas = $camadas->map(
            fn (Camada $camada) => $this->costoProduccionCamada($camada, $desde, $hasta),
        )->all();

        $valor = $this->valorContableReproductora($animal, $hasta);
        $alimentacion = $this->sumAlimentacion(Alimentacion::where('animal_id', $animal->id), $desde, $hasta);
        $sanidad = $this->sumTratamiento(Tratamiento::where('animal_id', $animal->id), $desde, $hasta)
            + $this->sumCastracion(Castracion::where('animal_id', $animal->id), $desde, $hasta);

        return [
            'animal_id' => $animal->id,
            'identificador' => $animal->identificador,
            'nombre' => $animal->nombre,
            'categoria' => $animal->categoria,
            'costo_adquisicion' => $valor['costo_adquisicion'],
            'costo_desarrollo' => $valor['costo_desarrollo'],
            'costo_alimentacion' => round($alimentacion, 2),
            'costo_sanidad' => round($sanidad, 2),
            'valor_contable' => $valor,
            'camadas' => $detalleCamadas,
            'total_produccion_camadas' => round((float) collect($detalleCamadas)->sum('costo_produccion'), 2),
            'ingresos_ventas' => $this->ingresosDeCamadas($camadas, $desde, $hasta),
        ];
    }

    public function desgloseAnimal(Animal $animal, ?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $camada = $this->camadaDeAnimal($animal);
        $alimentacion = $this->costoAlimentacionLechon($animal, $desde, $hasta);
        $sanidad = $this->costoSanidad($animal, $desde, $hasta);
        $castraciones = $this->sumCastracion(Castracion::where('animal_id', $animal->id), $desde, $hasta);

        return [
            'animal_id' => $animal->id,
            'identificador' => $animal->identificador,
            'nombre' => $animal->nombre,
            'categoria' => $animal->categoria,
            'estado' => $animal->estado,
            'camada_id' => $camada?->id,
            'camada_codigo' => $camada?->codigo,
            'costo_adquisicion' => round($this->costoAdquisicion($animal), 2),
            'costo_desarrollo' => in_array($animal->categoria, ['reproductora', 'reproductor', 'semental'], true)
                ? round($this->costoDesarrollo($animal, $desde, $hasta), 2)
                : 0.0,
            'costo_alimentacion' => round($alimentacion, 2),
            'costo_sanidad' => round($sanidad, 2),
            'costo_castracion' => round($castraciones, 2),
            'costo_total' => round($this->costoAnimal($animal, $desde, $hasta), 2),
            'valor_contable' => in_array($animal->categoria, ['reproductora', 'reproductor', 'semental'], true)
                ? $this->valorContableReproductora($animal, $hasta)
                : null,
            'ventas' => $this->ventasDeAnimal($animal, $desde, $hasta),
        ];
    }

    public function resumen(?Carbon $desde = null, ?Carbon $hasta = null): array
    {
        $desde = $desde ?? $this->desde;
        $hasta = $hasta ?? $this->hasta;

        $camadas = Camada::with(['parto', 'cerda', 'servicio.verraco'])
            ->when($desde, fn ($q) => $q->whereHas('parto', fn ($p) => $p->whereDate('fecha', '>=', $desde->toDateString())))
            ->when($hasta, fn ($q) => $q->whereHas('parto', fn ($p) => $p->whereDate('fecha', '<=', $hasta->toDateString())))
            ->orderBy('id')
            ->get();

        if ($camadas->isEmpty()) {
            $camadas = Camada::with(['parto', 'cerda', 'servicio.verraco'])->orderBy('id')->get();
        }

        $costosCamadas = $camadas->map(
            fn (Camada $camada) => $this->costoProduccionCamada($camada, $desde, $hasta),
        );

        $reproductoras = Animal::with('raza')
            ->whereIn('categoria', ['reproductora', 'reproductor', 'semental'])
            ->orderBy('identificador')
            ->get()
            ->map(fn (Animal $animal) => $this->desgloseReproductora($animal, $desde, $hasta));

        $totalLechones = max(1, (int) $costosCamadas->sum('lechones'));
        $costoProduccion = (float) $costosCamadas->sum('costo_produccion');
        $beneficio = $this->beneficio($desde, $hasta);
        $costosIncurridos = $this->costosIncurridos($desde, $hasta);
        $inventario = $this->inventario($hasta);
        $recuperacion = $this->recuperacion($hasta);
        $flujoCaja = $this->flujoCaja($desde, $hasta);

        $animales = Animal::with('camada')
            ->whereNotIn('categoria', ['reproductora', 'reproductor', 'semental'])
            ->orderBy('identificador')
            ->limit(200)
            ->get()
            ->map(fn (Animal $animal) => $this->desgloseAnimal($animal, $desde, $hasta));

        return [
            'moneda' => config('granja.moneda.codigo', 'CUP'),
            'periodo' => $this->periodo(),
            'indicadores' => [
                'costo_adquisicion_reproductoras' => round((float) $reproductoras->sum('costo_adquisicion'), 2),
                'costo_desarrollo_reproductoras' => round((float) $reproductoras->sum('costo_desarrollo'), 2),
                'costo_gestacion' => round((float) $costosCamadas->sum('costo_gestacion'), 2),
                'costo_parto_lactancia' => round((float) $costosCamadas->sum('costo_parto_lactancia'), 2),
                'costo_alimentacion_lechones' => round((float) $costosCamadas->sum('costo_alimentacion'), 2),
                'costo_sanidad' => round($costosIncurridos['tratamientos'] + $costosIncurridos['castraciones'], 2),
                'costo_servicio_verraco' => $costosIncurridos['servicio_verraco'],
                'costo_produccion_camadas' => round($costoProduccion, 2),
                'costo_unitario_lechon' => round($costoProduccion / $totalLechones, 2),
                'ingresos_ventas' => $beneficio['ingresos_ventas'],
                'beneficio_bruto' => $beneficio['beneficio_bruto'],
                'beneficio_neto' => $beneficio['beneficio_neto'],
            ],
            'flujo_caja' => $flujoCaja,
            'costos_incurridos' => $costosIncurridos,
            'inventario' => $inventario,
            'recuperacion' => $recuperacion,
            'beneficio' => $beneficio,
            'reproductoras' => $reproductoras->all(),
            'camadas' => $costosCamadas->all(),
            'animales' => $animales->all(),
        ];
    }

    private function costoGestacionDeCamada(Camada $camada, ?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $gestacion = $this->gestacionDeCamada($camada);

        return $gestacion ? $this->costoGestacion($gestacion, $desde, $hasta) : 0.0;
    }

    private function gestacionDeCamada(Camada $camada): ?Gestacion
    {
        if ($camada->parto?->gestacion) {
            return $camada->parto->gestacion;
        }

        if ($camada->servicio?->gestacion) {
            return $camada->servicio->gestacion;
        }

        return Gestacion::where('cerda_id', $this->cerdaId($camada))
            ->when($camada->parto?->fecha, fn ($q, $fecha) => $q->whereDate('fecha_inicio', '<=', $fecha))
            ->orderByDesc('fecha_inicio')
            ->first();
    }

    private function costoDirectoAnimal(int $animalId, ?Carbon $desde, ?Carbon $hasta, bool $incluirCastraciones = true): float
    {
        $total = $this->sumAlimentacion(Alimentacion::where('animal_id', $animalId), $desde, $hasta)
            + $this->sumTratamiento(Tratamiento::where('animal_id', $animalId), $desde, $hasta);

        if ($incluirCastraciones) {
            $total += $this->sumCastracion(Castracion::where('animal_id', $animalId), $desde, $hasta);
        }

        return $total;
    }

    private function costoDirectoCamada(Camada $camada, ?Carbon $desde, ?Carbon $hasta): float
    {
        $ids = $this->lechonesDeCamada($camada)->pluck('id')->all();

        $alimentacion = $this->sumAlimentacion(
            Alimentacion::where(fn ($q) => $this->whereCostosCamada($q, $camada, $ids)),
            $desde,
            $hasta,
        );

        $tratamientos = $this->sumTratamiento(
            Tratamiento::where(fn ($q) => $this->whereCostosCamada($q, $camada, $ids)),
            $desde,
            $hasta,
        );

        $castraciones = $ids
            ? $this->sumCastracion(Castracion::whereIn('animal_id', $ids), $desde, $hasta)
            : 0.0;

        return $alimentacion + $tratamientos + $castraciones;
    }

    private function costoAlimentacionCamada(Camada $camada, ?Carbon $desde, ?Carbon $hasta): float
    {
        $ids = $this->lechonesDeCamada($camada)->pluck('id')->all();

        return $this->sumAlimentacion(
            Alimentacion::where(fn ($q) => $this->whereCostosCamada($q, $camada, $ids)),
            $desde,
            $hasta,
        );
    }

    private function costoSanidadCamada(Camada $camada, ?Carbon $desde, ?Carbon $hasta): float
    {
        $ids = $this->lechonesDeCamada($camada)->pluck('id')->all();

        $tratamientos = $this->sumTratamiento(
            Tratamiento::where(fn ($q) => $this->whereCostosCamada($q, $camada, $ids)),
            $desde,
            $hasta,
        );

        $castraciones = $ids
            ? $this->sumCastracion(Castracion::whereIn('animal_id', $ids), $desde, $hasta)
            : 0.0;

        return $tratamientos + $castraciones;
    }

    private function costosCompartidosCamada(Camada $camada, ?Carbon $desde, ?Carbon $hasta): float
    {
        [$inicio, $fin] = $this->ventanaLactancia($camada, $desde, $hasta);

        $cerda = $inicio && $fin->gte($inicio)
            ? $this->costoCerdaPeriodo($camada, $inicio, $fin)
            : 0.0;

        $compartidoCamada = $this->sumAlimentacion(
            Alimentacion::where('camada_id', $camada->id)->whereNull('animal_id'),
            $inicio,
            $fin,
        );

        $compartidoCamada += $this->sumTratamiento(
            Tratamiento::where('camada_id', $camada->id)->whereNull('animal_id'),
            $inicio,
            $fin,
        );

        return $this->costoGestacionDeCamada($camada, $desde, $hasta)
            + $this->costoVerraco($camada, $desde, $hasta)
            + $cerda
            + $compartidoCamada;
    }

    private function costoCerdaPeriodo(Camada $camada, Carbon $inicio, Carbon $fin): float
    {
        $cerdaId = $this->cerdaId($camada);

        if (! $cerdaId) {
            return 0.0;
        }

        return $this->costoDirectoAnimal($cerdaId, $inicio, $fin);
    }

    private function ventanaLactancia(Camada $camada, ?Carbon $desde, ?Carbon $hasta): array
    {
        $inicio = $camada->parto?->fecha?->copy()->startOfDay()
            ?? $camada->created_at?->copy()->startOfDay();
        $fin = $camada->fecha_destete?->copy()->endOfDay() ?? now()->endOfDay();

        if (! $inicio) {
            return [null, $fin];
        }

        return [$this->maxFecha($inicio, $desde), $this->minFecha($fin, $hasta)];
    }

    private function lechonesDeCamada(Camada $camada)
    {
        return Animal::where('camada_id', $camada->id)->orderBy('identificador')->get();
    }

    private function camadaDeAnimal(Animal $animal): ?Camada
    {
        if ($animal->camada_id) {
            return Camada::with(['parto', 'cerda', 'servicio.verraco'])->find($animal->camada_id);
        }

        if ($animal->madre_id && $animal->fecha_nacimiento) {
            return Camada::with(['parto', 'cerda', 'servicio.verraco'])
                ->whereHas('parto', function ($q) use ($animal) {
                    $q->where('cerda_id', $animal->madre_id)
                        ->whereDate('fecha', $animal->fecha_nacimiento->toDateString());
                })
                ->first();
        }

        return null;
    }

    private function numeroLechones(Camada $camada): int
    {
        $cantidad = (int) ($camada->nacidos_vivos ?: $camada->parto?->lechones_vivos ?: 0);

        if ($cantidad <= 0) {
            $cantidad = $this->lechonesDeCamada($camada)->count();
        }

        return max(1, $cantidad);
    }

    private function cerdaId(Camada $camada): ?int
    {
        return $camada->cerda_id ?? $camada->parto?->cerda_id;
    }

    private function costoPromedioLechon(?Carbon $desde = null, ?Carbon $hasta = null): float
    {
        $camadas = Camada::all();
        $total = 0.0;
        $lechones = 0;

        foreach ($camadas as $camada) {
            $total += $this->costoProduccionCamada($camada, $desde, $hasta)['costo_produccion'];
            $lechones += $this->numeroLechones($camada);
        }

        return $lechones > 0 ? round($total / $lechones, 2) : 0.0;
    }

    private function ingresosDeCamadas($camadas, ?Carbon $desde, ?Carbon $hasta): float
    {
        $ids = $camadas->flatMap(fn (Camada $camada) => $this->lechonesDeCamada($camada)->pluck('id'))->all();

        if (! $ids) {
            return 0.0;
        }

        return round((float) VentaDetalle::whereIn('animal_id', $ids)
            ->whereHas('venta', function ($q) use ($desde, $hasta) {
                $q->where('estado', 'pagada')
                    ->when($desde, fn ($v) => $v->whereDate('fecha', '>=', $desde->toDateString()))
                    ->when($hasta, fn ($v) => $v->whereDate('fecha', '<=', $hasta->toDateString()));
            })
            ->sum('subtotal'), 2);
    }

    private function ventasDeAnimal(Animal $animal, ?Carbon $desde, ?Carbon $hasta): array
    {
        return VentaDetalle::with('venta')
            ->where('animal_id', $animal->id)
            ->whereHas('venta', function ($q) use ($desde, $hasta) {
                $q->where('estado', 'pagada')
                    ->when($desde, fn ($v) => $v->whereDate('fecha', '>=', $desde->toDateString()))
                    ->when($hasta, fn ($v) => $v->whereDate('fecha', '<=', $hasta->toDateString()));
            })
            ->get()
            ->map(fn (VentaDetalle $detalle) => [
                'venta_id' => $detalle->venta_id,
                'fecha' => $detalle->venta?->fecha?->toDateString(),
                'descripcion' => $detalle->descripcion,
                'cantidad' => (float) $detalle->cantidad,
                'subtotal' => (float) $detalle->subtotal,
            ])
            ->all();
    }

    private function depreciacionPeriodo(?Carbon $desde, ?Carbon $hasta): float
    {
        $hasta = $hasta ?? now();
        $desde = $desde ?? null;

        $animales = Animal::whereIn('categoria', ['reproductora', 'reproductor', 'semental'])->get();

        return (float) $animales->sum(function (Animal $animal) use ($desde, $hasta) {
            $acumuladaHasta = $this->valorContableReproductora($animal, $hasta)['depreciacion_acumulada'];
            $acumuladaDesde = $desde
                ? $this->valorContableReproductora($animal, $desde->copy()->subDay())['depreciacion_acumulada']
                : 0.0;

            return max(0, $acumuladaHasta - $acumuladaDesde);
        });
    }

    private function whereCostosCamada($query, Camada $camada, array $ids): void
    {
        $query->where(function ($q) use ($camada, $ids) {
            $q->where(function ($compartido) use ($camada, $ids) {
                $compartido->where('camada_id', $camada->id)
                    ->where(function ($animal) use ($ids) {
                        $animal->whereNull('animal_id');
                        if ($ids) {
                            $animal->orWhereIn('animal_id', $ids);
                        }
                    });
            });

            if ($ids) {
                $q->orWhereIn('animal_id', $ids);
            }
        });
    }

    private function sumAlimentacion($query, ?Carbon $desde, ?Carbon $hasta): float
    {
        return (float) $query
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->sum('costo');
    }

    private function sumTratamiento($query, ?Carbon $desde, ?Carbon $hasta): float
    {
        return (float) $query
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->sum('costo');
    }

    private function sumCastracion($query, ?Carbon $desde, ?Carbon $hasta): float
    {
        return (float) $query
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->sum('costo');
    }

    private function sumPagoVerraco($query, ?Carbon $desde, ?Carbon $hasta): float
    {
        return (float) $query
            ->when($desde, fn ($q) => $q->whereDate('fecha', '>=', $desde->toDateString()))
            ->when($hasta, fn ($q) => $q->whereDate('fecha', '<=', $hasta->toDateString()))
            ->sum('valor');
    }

    private function maxFecha(Carbon $fecha, ?Carbon $limite): Carbon
    {
        return $limite && $limite->gt($fecha) ? $limite->copy() : $fecha;
    }

    private function minFecha(Carbon $fecha, ?Carbon $limite): Carbon
    {
        return $limite && $limite->lt($fecha) ? $limite->copy() : $fecha;
    }
}

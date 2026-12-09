<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Animales\Models\Animal;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Crianza\Models\Alimentacion;
use App\Modules\Crianza\Models\Castracion;
use App\Modules\Crianza\Models\CompraAlimento;
use App\Modules\Crianza\Models\Tratamiento;
use App\Modules\Economia\Models\CategoriaGasto;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Economia\Models\Ingreso;
use App\Modules\Economia\Models\MovimientoFinanciero;
use App\Modules\Economia\Services\CosteoService;
use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Reproduccion\Models\PagoVerraco;
use App\Modules\Reproduccion\Models\Parto;
use App\Modules\Reproduccion\Models\Servicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CosteoTest extends TestCase
{
    use RefreshDatabase;

    public function test_calcula_costos_por_camada_animal_y_periodo_sin_doble_conteo(): void
    {
        $datos = $this->escenario();

        $service = CosteoService::paraPeriodo('2025-01-01', '2025-12-31');
        $camada = $service->costoProduccionCamada($datos['camada']);

        $this->assertSame(7000.0, $camada['costo_gestacion']);
        $this->assertSame(8000.0, $camada['costo_parto_lactancia']);
        $this->assertSame(4000.0, $camada['costo_alimentacion']);
        $this->assertSame(500.0, $camada['costo_sanidad']);
        $this->assertSame(4000.0, $camada['costo_servicio_verraco']);
        $this->assertSame(19000.0, $camada['costo_produccion']);
        $this->assertSame(1900.0, $camada['costo_unitario']);

        $this->assertSame(1200.0, $service->costoAlimentacionLechon($datos['lechon1']));
        $this->assertSame(300.0, $service->costoSanidad($datos['lechon1']));

        $this->assertSame(2950.0, $service->costoAnimal($datos['lechon1']));
        $this->assertSame(2850.0, $service->costoAnimal($datos['lechon2']));

        $this->assertSame(7000.0, $service->costoGestacion($datos['gestacion']));
        $this->assertSame(30000.0, $service->costoAdquisicion($datos['cerda']));

        $inventario = $service->inventario(Carbon::parse('2025-12-31'));
        $this->assertEqualsWithDelta(21030.8, collect($inventario['animales'])->firstWhere('identificador', 'H-100')['valor'], 0.05);
        $this->assertNull(collect($inventario['animales'])->firstWhere('identificador', 'L-010'));
    }

    public function test_inventario_no_duplica_el_costo_de_adquisicion_de_un_animal_comprado(): void
    {
        $this->seedBasico();

        Animal::create([
            'identificador' => 'L-999',
            'sexo' => 'macho',
            'categoria' => 'lechon',
            'origen' => 'comprado',
            'estado' => 'activo',
            'fecha_adquisicion' => '2025-06-01',
            'costo_adquisicion' => 1000,
        ]);

        $item = collect(CosteoService::paraPeriodo('2025-01-01', '2025-12-31')->inventario(Carbon::parse('2025-12-31'))['animales'])
            ->firstWhere('identificador', 'L-999');

        $this->assertSame(1000.0, $item['valor']);
    }

    public function test_separa_flujo_de_caja_de_costos_incurridos(): void
    {
        $this->escenario();
        $service = CosteoService::paraPeriodo('2025-01-01', '2025-12-31');

        $costos = $service->costosIncurridos();
        $flujo = $service->flujoCaja();

        $this->assertSame(13000.0, $costos['alimentacion']);
        $this->assertSame(1800.0, $costos['tratamientos']);
        $this->assertSame(200.0, $costos['castraciones']);
        $this->assertSame(4000.0, $costos['servicio_verraco']);

        $this->assertSame(44200.0, $flujo['pagos']);
        $this->assertSame(9500.0, $flujo['cobros']);
        $this->assertSame(-34700.0, $flujo['neto']);

        $compraAlimento = collect($flujo['por_categoria'])->firstWhere('categoria', 'Compra de alimentos');
        $compraAnimal = collect($flujo['por_categoria'])->firstWhere('categoria', 'Compra de animal');
        $pagoVerraco = collect($flujo['por_categoria'])->firstWhere('categoria', 'Pago de verraco');
        $this->assertSame(12000.0, $compraAlimento['total']);
        $this->assertSame(30000.0, $compraAnimal['total']);
        $this->assertNull($pagoVerraco);

        $beneficio = $service->beneficio();
        $this->assertSame(9000.0, $beneficio['ingresos_ventas']);
        $this->assertSame(5800.0, $beneficio['costo_ventas']);
        $this->assertSame(3200.0, $beneficio['beneficio_bruto']);
        $this->assertSame(2000.0, $beneficio['gastos_operativos']);
    }

    public function test_no_cuenta_dos_veces_el_lechon_entregado_al_verraco(): void
    {
        $datos = $this->escenario();
        $service = CosteoService::paraPeriodo('2025-01-01', '2025-12-31');

        $this->assertSame(4000.0, $service->costoVerraco($datos['camada']));
        $this->assertSame('transferido', $datos['lechon10']->fresh()->estado);
        $this->assertSame(0, Venta::whereHas('detalles', fn ($q) => $q->where('animal_id', $datos['lechon10']->id))->count());
        $this->assertSame(9000.0, $service->ingresosVentas()['total']);
    }

    public function test_calcula_costo_de_desarrollo_desde_destete_hasta_primera_monta(): void
    {
        $this->seedBasico();

        $cerda = Animal::create([
            'identificador' => 'H-200',
            'sexo' => 'hembra',
            'categoria' => 'reproductora',
            'origen' => 'nacido',
            'estado' => 'activo',
            'fecha_nacimiento' => '2024-01-01',
            'fecha_destete' => '2024-02-01',
            'fecha_primera_monta' => '2024-08-01',
        ]);

        Alimentacion::create([
            'animal_id' => $cerda->id,
            'fecha' => '2024-03-01',
            'tipo_alimento' => 'Pienso desarrollo',
            'cantidad_kg' => 20,
            'costo' => 2000,
        ]);

        Tratamiento::create([
            'animal_id' => $cerda->id,
            'fecha' => '2024-04-01',
            'tipo' => 'vacuna',
            'producto' => 'Vacuna',
            'costo' => 500,
        ]);

        Alimentacion::create([
            'animal_id' => $cerda->id,
            'fecha' => '2024-09-01',
            'tipo_alimento' => 'Pienso gestación',
            'cantidad_kg' => 10,
            'costo' => 1000,
        ]);

        $service = CosteoService::paraPeriodo('2024-01-01', '2024-12-31');
        $this->assertSame(2500.0, $service->costoDesarrollo($cerda));
    }

    public function test_api_de_costos_permite_consultar_por_reproductora_camada_animal_y_periodo(): void
    {
        $datos = $this->escenario();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/costos/resumen?desde=2025-01-01&hasta=2025-12-31')
            ->assertOk()
            ->assertJsonPath('indicadores.costo_gestacion', 7000)
            ->assertJsonPath('indicadores.costo_unitario_lechon', 1900)
            ->assertJsonPath('indicadores.costo_sanidad', 2000)
            ->assertJsonPath('indicadores.ingresos_ventas', 9000);

        $this->getJson('/api/costos/camadas/'.$datos['camada']->id.'?desde=2025-01-01&hasta=2025-12-31')
            ->assertOk()
            ->assertJsonPath('data.costo_produccion', 19000)
            ->assertJsonPath('data.costo_unitario', 1900);

        $this->getJson('/api/costos/animales/'.$datos['lechon1']->id.'?desde=2025-01-01&hasta=2025-12-31')
            ->assertOk()
            ->assertJsonPath('data.costo_total', 2950);

        $this->getJson('/api/costos/reproductoras/'.$datos['cerda']->id.'?desde=2025-01-01&hasta=2025-12-31')
            ->assertOk()
            ->assertJsonPath('data.costo_adquisicion', 30000)
            ->assertJsonPath('data.camadas.0.costo_produccion', 19000);

        $this->getJson('/api/costos/flujo-caja?desde=2025-01-01&hasta=2025-12-31')
            ->assertOk()
            ->assertJsonPath('data.neto', -34700);

        $this->getJson('/api/costos/recuperacion')
            ->assertOk()
            ->assertJsonPath('data.inversion_inicial', 30000);
    }

    public function test_pago_de_verraco_por_api_transfiere_el_lechon_y_lo_revierte_al_eliminar(): void
    {
        $datos = $this->escenario();
        Sanctum::actingAs(User::factory()->create());

        $respuesta = $this->postJson('/api/pagos-verraco', [
            'camada_id' => $datos['camada']->id,
            'servicio_id' => $datos['servicio']->id,
            'verraco_id' => $datos['verraco']->id,
            'animal_id' => $datos['lechon3']->id,
            'fecha' => '2025-06-21',
            'valor' => 500,
        ])->assertCreated();

        $this->assertSame('transferido', $datos['lechon3']->fresh()->estado);

        $this->deleteJson('/api/pagos-verraco/'.$respuesta->json('data.id'))->assertOk();

        $this->assertSame('activo', $datos['lechon3']->fresh()->estado);
    }

    public function test_pago_de_verraco_en_efectivo_si_afecta_el_flujo_de_caja(): void
    {
        $datos = $this->escenario();

        PagoVerraco::create([
            'camada_id' => $datos['camada']->id,
            'servicio_id' => $datos['servicio']->id,
            'verraco_id' => $datos['verraco']->id,
            'fecha' => '2025-06-21',
            'valor' => 700,
        ]);

        $service = CosteoService::paraPeriodo('2025-01-01', '2025-12-31');

        $this->assertSame(4700.0, $service->costosIncurridos()['servicio_verraco']);
        $this->assertSame(1, MovimientoFinanciero::where('categoria', 'Pago de verraco')->count());
        $this->assertSame(-35400.0, $service->flujoCaja()['neto']);
    }

    public function test_compra_de_alimento_calcula_el_total_si_no_se_envia(): void
    {
        $this->seedBasico();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/compras-alimentos', [
            'fecha' => '2025-06-01',
            'producto' => 'Pienso',
            'cantidad_kg' => 10,
            'precio_unitario' => 5,
        ])->assertCreated()->assertJsonPath('data.total', '50.00');
    }

    private function escenario(): array
    {
        $this->seedBasico();

        $cerda = Animal::create([
            'identificador' => 'H-100',
            'nombre' => 'Cerda de prueba',
            'sexo' => 'hembra',
            'categoria' => 'reproductora',
            'origen' => 'comprado',
            'estado' => 'activo',
            'fecha_nacimiento' => '2023-01-01',
            'fecha_adquisicion' => '2025-01-01',
            'fecha_primera_monta' => '2025-01-01',
            'costo_adquisicion' => 30000,
            'valor_residual' => 3000,
            'vida_util_meses' => 36,
        ]);

        $verraco = Animal::create([
            'identificador' => 'S-100',
            'sexo' => 'macho',
            'categoria' => 'semental',
            'origen' => 'comprado',
            'estado' => 'activo',
        ]);

        $servicio = Servicio::create([
            'cerda_id' => $cerda->id,
            'verraco_id' => $verraco->id,
            'tipo' => 'natural',
            'fecha' => '2025-02-01',
            'resultado' => 'gestante',
        ]);

        $gestacion = Gestacion::create([
            'cerda_id' => $cerda->id,
            'servicio_id' => $servicio->id,
            'fecha_inicio' => '2025-02-01',
            'fecha_parto_estimada' => '2025-05-26',
            'fecha_parto_real' => '2025-05-26',
            'estado' => 'parida',
        ]);

        $parto = Parto::create([
            'gestacion_id' => $gestacion->id,
            'cerda_id' => $cerda->id,
            'fecha' => '2025-05-26',
            'lechones_nacidos' => 10,
            'lechones_vivos' => 10,
            'lechones_muertos' => 0,
        ]);

        $camada = Camada::create([
            'parto_id' => $parto->id,
            'cerda_id' => $cerda->id,
            'servicio_id' => $servicio->id,
            'codigo' => 'CAM-TEST-001',
            'nacidos_vivos' => 10,
            'nacidos_muertos' => 0,
            'fecha_destete' => '2025-06-23',
            'lechones_destetados' => 10,
        ]);

        $lechones = [];
        foreach (range(1, 10) as $i) {
            $lechones[] = Animal::create([
                'identificador' => 'L-0'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'sexo' => $i % 2 === 0 ? 'macho' : 'hembra',
                'categoria' => 'lechon',
                'origen' => 'nacido',
                'estado' => 'activo',
                'fecha_nacimiento' => '2025-05-26',
                'madre_id' => $cerda->id,
                'padre_id' => $verraco->id,
                'camada_id' => $camada->id,
            ]);
        }

        Alimentacion::create([
            'animal_id' => $cerda->id,
            'fecha' => '2025-03-15',
            'tipo_alimento' => 'Pienso gestación',
            'cantidad_kg' => 50,
            'costo' => 6000,
        ]);

        Tratamiento::create([
            'animal_id' => $cerda->id,
            'fecha' => '2025-04-01',
            'tipo' => 'vacuna',
            'producto' => 'Vacuna gestación',
            'costo' => 1000,
        ]);

        Alimentacion::create([
            'animal_id' => $cerda->id,
            'fecha' => '2025-06-01',
            'tipo_alimento' => 'Pienso lactancia',
            'cantidad_kg' => 30,
            'costo' => 3000,
        ]);

        Tratamiento::create([
            'animal_id' => $cerda->id,
            'fecha' => '2025-06-05',
            'tipo' => 'tratamiento',
            'producto' => 'Antibiótico',
            'costo' => 500,
        ]);

        Alimentacion::create([
            'animal_id' => $lechones[0]->id,
            'fecha' => '2025-06-10',
            'tipo_alimento' => 'Pienso lechón',
            'cantidad_kg' => 5,
            'costo' => 1000,
        ]);

        Alimentacion::create([
            'animal_id' => $lechones[1]->id,
            'fecha' => '2025-06-10',
            'tipo_alimento' => 'Pienso lechón',
            'cantidad_kg' => 5,
            'costo' => 1000,
        ]);

        Alimentacion::create([
            'camada_id' => $camada->id,
            'fecha' => '2025-06-12',
            'tipo_alimento' => 'Pienso camada',
            'cantidad_kg' => 10,
            'costo' => 2000,
        ]);

        Tratamiento::create([
            'animal_id' => $lechones[0]->id,
            'fecha' => '2025-06-08',
            'tipo' => 'desparasitacion',
            'producto' => 'Desparasitante',
            'costo' => 300,
        ]);

        Castracion::create([
            'animal_id' => $lechones[1]->id,
            'fecha' => '2025-06-09',
            'costo' => 200,
            'moneda' => 'CUP',
        ]);

        CompraAlimento::create([
            'fecha' => '2025-06-01',
            'proveedor' => 'Proveedor',
            'producto' => 'Pienso',
            'cantidad_kg' => 120,
            'precio_unitario' => 100,
            'total' => 12000,
            'moneda' => 'CUP',
        ]);

        PagoVerraco::create([
            'camada_id' => $camada->id,
            'servicio_id' => $servicio->id,
            'verraco_id' => $verraco->id,
            'animal_id' => $lechones[9]->id,
            'fecha' => '2025-06-20',
            'valor' => 4000,
            'moneda' => 'CUP',
        ]);

        $venta = Venta::create([
            'fecha' => '2025-07-01',
            'tipo' => 'lechon',
            'estado' => 'pagada',
            'moneda' => 'CUP',
            'total' => 0,
        ]);

        foreach ([$lechones[0], $lechones[1]] as $lechon) {
            $venta->detalles()->create([
                'animal_id' => $lechon->id,
                'descripcion' => 'Lechón '.$lechon->identificador,
                'cantidad' => 1,
                'precio_unitario' => 4500,
                'subtotal' => 4500,
            ]);
            $lechon->update(['estado' => 'vendido']);
        }
        $venta->update(['total' => 9000]);

        $categoria = CategoriaGasto::create(['nombre' => 'Mano de obra', 'tipo' => 'fijo']);
        Gasto::create([
            'categoria_gasto_id' => $categoria->id,
            'fecha' => '2025-07-02',
            'concepto' => 'Pago de operario',
            'monto' => 2000,
            'moneda' => 'CUP',
        ]);

        Ingreso::create([
            'fecha' => '2025-07-03',
            'concepto' => 'Ingreso misceláneo',
            'monto' => 500,
            'moneda' => 'CUP',
        ]);

        return [
            'cerda' => $cerda,
            'verraco' => $verraco,
            'servicio' => $servicio,
            'gestacion' => $gestacion,
            'parto' => $parto,
            'camada' => $camada,
            'lechon1' => $lechones[0],
            'lechon2' => $lechones[1],
            'lechon10' => $lechones[9],
            'lechon3' => $lechones[2],
        ];
    }

    private function seedBasico(): void
    {
        // Sin catálogos obligatorios: todos los FK del escenario son opcionales.
    }
}

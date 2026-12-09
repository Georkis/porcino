<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Animales\Models\Animal;
use App\Modules\Catalogos\Models\Corral;
use App\Modules\Catalogos\Models\Raza;
use App\Modules\Comercializacion\Models\Cliente;
use App\Modules\Comercializacion\Models\Venta;
use App\Modules\Crianza\Models\Alimentacion;
use App\Modules\Crianza\Models\Castracion;
use App\Modules\Crianza\Models\CompraAlimento;
use App\Modules\Crianza\Models\Tratamiento;
use App\Modules\Economia\Models\CategoriaGasto;
use App\Modules\Economia\Models\Gasto;
use App\Modules\Reproduccion\Models\Camada;
use App\Modules\Reproduccion\Models\Celo;
use App\Modules\Reproduccion\Models\Gestacion;
use App\Modules\Reproduccion\Models\PagoVerraco;
use App\Modules\Reproduccion\Models\Parto;
use App\Modules\Reproduccion\Models\Servicio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@granja.test'],
            ['name' => 'Administrador', 'password' => Hash::make('password')]
        );

        $razas = collect([
            ['nombre' => 'Criollo', 'descripcion' => 'Raza autóctona, rústica y resistente.'],
            ['nombre' => 'Landrace', 'descripcion' => 'Excelente aptitud materna.'],
            ['nombre' => 'Yorkshire', 'descripcion' => 'Buena producción de leche y camadas numerosas.'],
            ['nombre' => 'Duroc', 'descripcion' => 'Elevada ganancia de peso y rusticidad.'],
            ['nombre' => 'Hampshire', 'descripcion' => 'Buena calidad de canal y magro.'],
        ])->mapWithKeys(fn ($r) => [$r['nombre'] => Raza::updateOrCreate(['nombre' => $r['nombre']], $r)]);

        $corrales = collect([
            ['nombre' => 'Paridera 1', 'tipo' => 'paridera', 'capacidad' => 6],
            ['nombre' => 'Paridera 2', 'tipo' => 'paridera', 'capacidad' => 6],
            ['nombre' => 'Gestación', 'tipo' => 'gestacion', 'capacidad' => 12],
            ['nombre' => 'Engorde A', 'tipo' => 'engorde', 'capacidad' => 40],
            ['nombre' => 'Engorde B', 'tipo' => 'engorde', 'capacidad' => 40],
            ['nombre' => 'Cuarentena', 'tipo' => 'cuarentena', 'capacidad' => 5],
        ])->mapWithKeys(fn ($c) => [$c['nombre'] => Corral::updateOrCreate(['nombre' => $c['nombre']], $c)]);

        collect([
            ['nombre' => 'Alimentación', 'tipo' => 'variable'],
            ['nombre' => 'Sanidad', 'tipo' => 'variable'],
            ['nombre' => 'Mano de obra', 'tipo' => 'fijo'],
            ['nombre' => 'Energía', 'tipo' => 'fijo'],
            ['nombre' => 'Transporte', 'tipo' => 'variable'],
            ['nombre' => 'Mantenimiento', 'tipo' => 'variable'],
            ['nombre' => 'Otros', 'tipo' => 'variable'],
        ])->each(fn ($c) => CategoriaGasto::updateOrCreate(['nombre' => $c['nombre']], $c));

        $semental = Animal::updateOrCreate(['identificador' => 'S-001'], [
            'nombre' => 'Rayo',
            'sexo' => 'macho',
            'raza_id' => $razas['Duroc']->id,
            'corral_id' => $corrales['Engorde A']->id,
            'categoria' => 'semental',
            'fecha_nacimiento' => Carbon::now()->subYears(2)->toDateString(),
            'origen' => 'comprado',
            'estado' => 'activo',
            'fecha_ingreso' => Carbon::now()->subMonths(18)->toDateString(),
            'costo_adquisicion' => 45000,
            'fecha_adquisicion' => Carbon::now()->subMonths(18)->toDateString(),
            'valor_residual' => 4500,
            'vida_util_meses' => 48,
            'fecha_primera_monta' => Carbon::now()->subMonths(16)->toDateString(),
        ]);

        $reproductoras = collect();
        foreach (['H-001' => 'Landrace', 'H-002' => 'Yorkshire', 'H-003' => 'Landrace', 'H-004' => 'Criollo'] as $identificador => $raza) {
            $comprada = $identificador === 'H-001';

            $reproductoras->push(Animal::updateOrCreate(['identificador' => $identificador], [
                'nombre' => 'Cerda '.$identificador,
                'sexo' => 'hembra',
                'raza_id' => $razas[$raza]->id,
                'corral_id' => $corrales['Gestación']->id,
                'categoria' => 'reproductora',
                'fecha_nacimiento' => Carbon::now()->subYears(2)->subMonths(3)->toDateString(),
                'origen' => $comprada ? 'comprado' : 'nacido',
                'estado' => 'activo',
                'fecha_ingreso' => Carbon::now()->subYears(2)->toDateString(),
                'costo_adquisicion' => $comprada ? 35000 : null,
                'fecha_adquisicion' => $comprada ? Carbon::now()->subYears(2)->toDateString() : null,
                'valor_residual' => $comprada ? 3500 : 0,
                'vida_util_meses' => $comprada ? 36 : null,
                'fecha_destete' => $comprada ? null : Carbon::now()->subYears(2)->subMonths(2)->toDateString(),
                'fecha_primera_monta' => Carbon::now()->subMonths(18)->toDateString(),
            ]));
        }

        $madre = $reproductoras->first();

        foreach (range(1, 6) as $i) {
            Animal::updateOrCreate(['identificador' => 'L-00'.$i], [
                'nombre' => 'Lechón '.$i,
                'sexo' => $i % 2 === 0 ? 'macho' : 'hembra',
                'raza_id' => $madre->raza_id,
                'corral_id' => $corrales['Paridera 1']->id,
                'categoria' => 'lechon',
                'fecha_nacimiento' => Carbon::now()->subDays(20)->toDateString(),
                'peso_nacimiento' => 1.4,
                'origen' => 'nacido',
                'madre_id' => $madre->id,
                'padre_id' => $semental->id,
                'estado' => 'activo',
                'fecha_ingreso' => Carbon::now()->subDays(20)->toDateString(),
            ]);
        }

        foreach (range(1, 4) as $i) {
            Animal::updateOrCreate(['identificador' => 'E-00'.$i], [
                'nombre' => 'Engorde '.$i,
                'sexo' => $i % 2 === 0 ? 'hembra' : 'macho',
                'raza_id' => $razas['Duroc']->id,
                'corral_id' => $corrales['Engorde A']->id,
                'categoria' => 'engorde',
                'fecha_nacimiento' => Carbon::now()->subMonths(4)->toDateString(),
                'origen' => 'nacido',
                'estado' => 'activo',
                'fecha_ingreso' => Carbon::now()->subMonths(4)->toDateString(),
            ]);
        }

        Celo::updateOrCreate(['cerda_id' => $reproductoras[1]->id, 'fecha_inicio' => Carbon::now()->subDays(40)->toDateString()], [
            'fecha_fin' => Carbon::now()->subDays(37)->toDateString(),
            'detectado_por' => 'Operario',
        ]);

        $servicio = Servicio::updateOrCreate(
            ['cerda_id' => $reproductoras[0]->id, 'fecha' => Carbon::now()->subDays(100)->toDateString()],
            ['verraco_id' => $semental->id, 'tipo' => 'natural', 'resultado' => 'gestante']
        );

        Gestacion::updateOrCreate(
            ['cerda_id' => $reproductoras[0]->id, 'fecha_inicio' => Carbon::now()->subDays(100)->toDateString()],
            [
                'servicio_id' => $servicio->id,
                'fecha_parto_estimada' => Carbon::now()->addDays(14)->toDateString(),
                'estado' => 'en_curso',
            ]
        );

        Gestacion::updateOrCreate(
            ['cerda_id' => $reproductoras[2]->id, 'fecha_inicio' => Carbon::now()->subDays(60)->toDateString()],
            [
                'fecha_parto_estimada' => Carbon::now()->addDays(54)->toDateString(),
                'estado' => 'en_curso',
            ]
        );

        $servicioCamada = Servicio::updateOrCreate(
            ['cerda_id' => $reproductoras[1]->id, 'fecha' => Carbon::now()->subDays(134)->toDateString()],
            ['verraco_id' => $semental->id, 'tipo' => 'natural', 'resultado' => 'gestante']
        );

        $gestacionCamada = Gestacion::updateOrCreate(
            ['cerda_id' => $reproductoras[1]->id, 'fecha_inicio' => Carbon::now()->subDays(134)->toDateString()],
            [
                'servicio_id' => $servicioCamada->id,
                'fecha_parto_estimada' => Carbon::now()->subDays(20)->toDateString(),
                'fecha_parto_real' => Carbon::now()->subDays(20)->toDateString(),
                'estado' => 'parida',
            ]
        );

        $parto = Parto::updateOrCreate(
            ['cerda_id' => $reproductoras[1]->id, 'fecha' => Carbon::now()->subDays(20)->toDateString()],
            [
                'gestacion_id' => $gestacionCamada->id,
                'lechones_nacidos' => 11,
                'lechones_vivos' => 10,
                'lechones_muertos' => 1,
                'peso_total_camada' => 15.4,
            ]
        );

        $camada = Camada::updateOrCreate(['parto_id' => $parto->id], [
            'cerda_id' => $reproductoras[1]->id,
            'servicio_id' => $servicioCamada->id,
            'codigo' => 'CAM-'.Carbon::now()->format('Y').'-001',
            'nacidos_vivos' => 10,
            'nacidos_muertos' => 1,
            'lechones_destetados' => null,
        ]);

        foreach (range(1, 6) as $i) {
            Animal::where('identificador', 'L-00'.$i)->update(['camada_id' => $camada->id]);
        }

        Alimentacion::updateOrCreate(
            ['animal_id' => $reproductoras[1]->id, 'fecha' => Carbon::now()->subDays(80)->toDateString(), 'tipo_alimento' => 'Pienso gestación'],
            ['camada_id' => $camada->id, 'cantidad_kg' => 50, 'costo' => 4000, 'notas' => 'Alimentación durante la gestación']
        );
        Alimentacion::updateOrCreate(
            ['animal_id' => $reproductoras[1]->id, 'fecha' => Carbon::now()->subDays(10)->toDateString(), 'tipo_alimento' => 'Pienso lactancia'],
            ['camada_id' => $camada->id, 'cantidad_kg' => 30, 'costo' => 3000, 'notas' => 'Alimentación durante la lactancia']
        );
        Alimentacion::updateOrCreate(
            ['animal_id' => Animal::where('identificador', 'L-004')->value('id'), 'fecha' => Carbon::now()->subDays(5)->toDateString(), 'tipo_alimento' => 'Pienso lechón'],
            ['camada_id' => $camada->id, 'cantidad_kg' => 10, 'costo' => 1000, 'notas' => 'Consumo directo del lechón']
        );
        Alimentacion::updateOrCreate(
            ['animal_id' => Animal::where('identificador', 'L-005')->value('id'), 'fecha' => Carbon::now()->subDays(5)->toDateString(), 'tipo_alimento' => 'Pienso lechón'],
            ['camada_id' => $camada->id, 'cantidad_kg' => 10, 'costo' => 1000, 'notas' => 'Consumo directo del lechón']
        );

        Tratamiento::updateOrCreate(
            ['animal_id' => $reproductoras[1]->id, 'fecha' => Carbon::now()->subDays(90)->toDateString(), 'producto' => 'Vacuna gestación'],
            ['camada_id' => $camada->id, 'tipo' => 'vacuna', 'dosis' => '2 ml', 'costo' => 1500]
        );
        Tratamiento::updateOrCreate(
            ['animal_id' => Animal::where('identificador', 'L-001')->value('id'), 'fecha' => Carbon::now()->subDays(5)->toDateString(), 'producto' => 'Desparasitante'],
            ['camada_id' => $camada->id, 'tipo' => 'desparasitacion', 'dosis' => '1 ml', 'costo' => 300]
        );

        Castracion::updateOrCreate(
            ['animal_id' => Animal::where('identificador', 'L-002')->value('id'), 'fecha' => Carbon::now()->subDays(3)->toDateString()],
            ['costo' => 200, 'moneda' => 'CUP']
        );

        CompraAlimento::updateOrCreate(
            ['fecha' => Carbon::now()->subDays(8)->toDateString(), 'producto' => 'Pienso de lechón'],
            [
                'proveedor' => 'Empresa de Piensos',
                'cantidad_kg' => 200,
                'precio_unitario' => 75,
                'total' => 15000,
                'moneda' => 'CUP',
            ]
        );

        PagoVerraco::updateOrCreate(
            ['camada_id' => $camada->id, 'servicio_id' => $servicioCamada->id, 'animal_id' => Animal::where('identificador', 'L-006')->value('id')],
            [
                'verraco_id' => $semental->id,
                'fecha' => Carbon::now()->subDays(2)->toDateString(),
                'valor' => 4500,
                'moneda' => 'CUP',
                'notas' => 'Pago en especie: lechón entregado al propietario del verraco',
            ]
        );

        $cliente = Cliente::updateOrCreate(['nombre' => 'Juan Pérez'], [
            'telefono' => '5555-1234',
            'direccion' => 'Camino Real #12',
        ]);

        $carniceria = Cliente::updateOrCreate(['nombre' => 'Carnicería El Cerdo Feliz'], [
            'telefono' => '5555-9876',
            'direccion' => 'Mercado Central',
        ]);

        if (! Venta::where('cliente_id', $cliente->id)->exists()) {
            $venta = Venta::create([
                'cliente_id' => $cliente->id,
                'fecha' => Carbon::now()->subDays(5)->toDateString(),
                'tipo' => 'lechon',
                'estado' => 'pagada',
                'moneda' => 'CUP',
                'total' => 0,
            ]);
            foreach (['L-004', 'L-005'] as $identificador) {
                $venta->detalles()->create([
                    'animal_id' => Animal::where('identificador', $identificador)->value('id'),
                    'descripcion' => 'Lechón destetado '.$identificador,
                    'cantidad' => 1,
                    'peso_kg' => 9,
                    'precio_unitario' => 4500,
                    'subtotal' => 4500,
                ]);
            }
            $venta->update(['total' => 9000]);
        }

        if (! Venta::where('cliente_id', $carniceria->id)->exists()) {
            $venta = Venta::create([
                'cliente_id' => $carniceria->id,
                'fecha' => Carbon::now()->subDays(2)->toDateString(),
                'tipo' => 'carne',
                'estado' => 'pagada',
                'moneda' => 'CUP',
                'total' => 0,
            ]);
            $venta->detalles()->create([
                'descripcion' => 'Carne en pie (kg)',
                'cantidad' => 120,
                'peso_kg' => 120,
                'precio_unitario' => 85,
                'subtotal' => 10200,
            ]);
            $venta->update(['total' => 10200]);
        }

        $catSanidad = CategoriaGasto::where('nombre', 'Sanidad')->first();
        $catMano = CategoriaGasto::where('nombre', 'Mano de obra')->first();

        Gasto::updateOrCreate(
            ['concepto' => 'Vacunas y desparasitantes', 'fecha' => Carbon::now()->subDays(12)->toDateString()],
            ['categoria_gasto_id' => $catSanidad->id, 'monto' => 3500, 'moneda' => 'CUP']
        );
        Gasto::updateOrCreate(
            ['concepto' => 'Pago de operario', 'fecha' => Carbon::now()->subDays(3)->toDateString()],
            ['categoria_gasto_id' => $catMano->id, 'monto' => 20000, 'moneda' => 'CUP']
        );
    }
}

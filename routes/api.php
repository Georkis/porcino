<?php

use App\Modules\Animales\Http\Controllers\AnimalController;
use App\Modules\Animales\Http\Controllers\PesajeController;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Catalogos\Http\Controllers\CorralController;
use App\Modules\Catalogos\Http\Controllers\RazaController;
use App\Modules\Comercializacion\Http\Controllers\ClienteController;
use App\Modules\Comercializacion\Http\Controllers\VentaController;
use App\Modules\Crianza\Http\Controllers\AlimentacionController;
use App\Modules\Crianza\Http\Controllers\CastracionController;
use App\Modules\Crianza\Http\Controllers\CompraAlimentoController;
use App\Modules\Crianza\Http\Controllers\TratamientoController;
use App\Modules\Dashboard\Http\Controllers\DashboardController;
use App\Modules\Dashboard\Http\Controllers\ReporteController;
use App\Modules\Dashboard\Services\InformeService;
use App\Modules\Economia\Http\Controllers\CategoriaGastoController;
use App\Modules\Economia\Http\Controllers\CostoController;
use App\Modules\Economia\Http\Controllers\GastoController;
use App\Modules\Economia\Http\Controllers\IngresoController;
use App\Modules\Reproduccion\Http\Controllers\CamadaController;
use App\Modules\Reproduccion\Http\Controllers\CeloController;
use App\Modules\Reproduccion\Http\Controllers\GestacionController;
use App\Modules\Reproduccion\Http\Controllers\PagoVerracoController;
use App\Modules\Reproduccion\Http\Controllers\PartoController;
use App\Modules\Reproduccion\Http\Controllers\ServicioController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    Route::get('dashboard', DashboardController::class);
    Route::get('reportes/resumen', [ReporteController::class, 'resumen']);
    Route::get('reportes/{informe}/exportar', [ReporteController::class, 'exportar'])
        ->whereIn('informe', array_keys(InformeService::INFORMES));
    Route::get('reportes/{informe}', [ReporteController::class, 'informe'])
        ->whereIn('informe', array_keys(InformeService::INFORMES));

    Route::get('costos/resumen', [CostoController::class, 'resumen']);
    Route::get('costos/flujo-caja', [CostoController::class, 'flujoCaja']);
    Route::get('costos/inventario', [CostoController::class, 'inventario']);
    Route::get('costos/recuperacion', [CostoController::class, 'recuperacion']);
    Route::get('costos/reproductoras/{id}', [CostoController::class, 'reproductora']);
    Route::get('costos/camadas/{id}', [CostoController::class, 'camada']);
    Route::get('costos/animales/{id}', [CostoController::class, 'animal']);

    Route::apiResource('razas', RazaController::class)->parameters(['razas' => 'id']);
    Route::apiResource('corrales', CorralController::class)->parameters(['corrales' => 'id']);

    Route::apiResource('animales', AnimalController::class)->parameters(['animales' => 'id']);
    Route::apiResource('pesajes', PesajeController::class)->parameters(['pesajes' => 'id']);

    Route::apiResource('celos', CeloController::class)->parameters(['celos' => 'id']);
    Route::apiResource('servicios', ServicioController::class)->parameters(['servicios' => 'id']);
    Route::apiResource('gestaciones', GestacionController::class)->parameters(['gestaciones' => 'id']);
    Route::apiResource('partos', PartoController::class)->parameters(['partos' => 'id']);
    Route::apiResource('camadas', CamadaController::class)->parameters(['camadas' => 'id']);

    Route::apiResource('alimentaciones', AlimentacionController::class)->parameters(['alimentaciones' => 'id']);
    Route::apiResource('tratamientos', TratamientoController::class)->parameters(['tratamientos' => 'id']);
    Route::apiResource('compras-alimentos', CompraAlimentoController::class)->parameters(['compras-alimentos' => 'id']);
    Route::apiResource('castraciones', CastracionController::class)->parameters(['castraciones' => 'id']);
    Route::apiResource('pagos-verraco', PagoVerracoController::class)->parameters(['pagos-verraco' => 'id']);

    Route::apiResource('clientes', ClienteController::class)->parameters(['clientes' => 'id']);
    Route::apiResource('ventas', VentaController::class)->parameters(['ventas' => 'id']);

    Route::apiResource('categorias-gasto', CategoriaGastoController::class)->parameters(['categorias-gasto' => 'id']);
    Route::apiResource('gastos', GastoController::class)->parameters(['gastos' => 'id']);
    Route::apiResource('ingresos', IngresoController::class)->parameters(['ingresos' => 'id']);
});

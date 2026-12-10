<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Dashboard\Services\InformeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use ZipArchive;

class ReportesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_dashboard_expone_las_metricas_solicitadas(): void
    {
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'panorama' => [
                    'moneda',
                    'fecha_corte',
                    'dinero_invertido',
                    'gastos_acumulados',
                    'ingresos_ventas',
                    'beneficio_neto',
                    'valor_contable_reproductoras',
                    'inventario_animales' => ['cantidad', 'valor'],
                    'camadas_activas',
                    'animales_proximos_45kg' => ['cantidad', 'peso_objetivo', 'margen', 'rango', 'animales'],
                    'capital_disponible',
                ],
            ])
            ->assertJsonPath('panorama.moneda', 'CUP')
            ->assertJsonPath('panorama.camadas_activas', 1);
    }

    public function test_todos_los_informes_responden_con_la_estructura_comun(): void
    {
        foreach (array_keys(InformeService::INFORMES) as $informe) {
            $respuesta = $this->getJson("/api/reportes/{$informe}?desde=2026-01-01&hasta=2026-12-31")
                ->assertOk()
                ->assertJsonPath('informe', $informe)
                ->assertJsonStructure([
                    'informe',
                    'titulo',
                    'periodo' => ['desde', 'hasta'],
                    'moneda',
                    'resumen',
                    'secciones',
                ]);

            $this->assertNotEmpty($respuesta->json('titulo'));
        }
    }

    public function test_exporta_un_informe_a_xlsx_valido(): void
    {
        $respuesta = $this->get('/api/reportes/flujo-caja-mensual/exportar?desde=2026-01-01&hasta=2026-12-31');

        $respuesta->assertOk();
        $respuesta->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $ruta = $respuesta->getFile()->getPathname();
        $this->assertFileExists($ruta);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($ruta) === true);
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
        $zip->close();

        @unlink($ruta);
    }

    public function test_valida_el_rango_de_fechas(): void
    {
        $this->getJson('/api/reportes/flujo-caja-mensual?desde=2026-12-31&hasta=2026-01-01')
            ->assertStatus(422);
    }
}

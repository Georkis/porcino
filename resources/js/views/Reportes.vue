<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Informes</h1>
                <p>Rentabilidad, costos, reproducción, ventas y flujo de caja</p>
            </div>

            <div class="report-actions">
                <el-date-picker
                    v-model="rango"
                    type="daterange"
                    unlink-panels
                    range-separator="a"
                    start-placeholder="Desde"
                    end-placeholder="Hasta"
                    value-format="YYYY-MM-DD"
                    format="DD/MM/YYYY"
                    @change="consultar"
                />
                <el-button size="small" @click="rangoMesActual">Mes actual</el-button>
                <el-button size="small" @click="rangoMesAnterior">Mes anterior</el-button>
                <el-button size="small" @click="rangoAnioActual">Año actual</el-button>
                <el-button size="small" @click="rangoTodo">Todo</el-button>
                <el-button type="primary" :icon="Search" @click="consultar">Consultar</el-button>
                <el-button type="success" :icon="Download" :loading="exporting" @click="exportar">
                    Exportar Excel
                </el-button>
            </div>
        </div>

        <div class="tab-card">
            <el-tabs v-model="activeTab" class="reporte-tabs">
                <el-tab-pane
                    v-for="tab in tabs"
                    :key="tab.name"
                    :label="tab.label"
                    :name="tab.name"
                    lazy
                >
                    <ReportePanel
                        :informe="tab.name"
                        :desde="desde"
                        :hasta="hasta"
                        :refresh-key="refreshKey"
                    />
                </el-tab-pane>
            </el-tabs>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Download, Search } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import api, { showApiError } from '../api';
import { dateOnly } from '../utils/format';
import { descargarBlob, nombreDesdeCabecera } from '../utils/download';
import ReportePanel from '../components/reportes/ReportePanel.vue';

const tabs = [
    { name: 'rentabilidad-camadas', label: 'Rentabilidad por camada' },
    { name: 'costo-lechon', label: 'Costo por lechón' },
    { name: 'alimentos', label: 'Consumo y costo de alimentos' },
    { name: 'veterinaria', label: 'Gastos veterinarios' },
    { name: 'historial-reproductivo', label: 'Historial reproductivo' },
    { name: 'ventas-cobros', label: 'Ventas y cobros' },
    { name: 'recuperacion-reproductoras', label: 'Recuperación de reproductoras' },
    { name: 'flujo-caja-mensual', label: 'Flujo de caja mensual' },
];

const activeTab = ref('rentabilidad-camadas');
const exporting = ref(false);
const refreshKey = ref(0);

const hoy = new Date();
const inicioMes = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
const rango = ref([dateOnly(inicioMes.toISOString()), dateOnly(hoy.toISOString())]);

const desde = computed(() => rango.value?.[0] || '');
const hasta = computed(() => rango.value?.[1] || '');

function params() {
    const data = {};
    if (desde.value) data.desde = desde.value;
    if (hasta.value) data.hasta = hasta.value;
    return data;
}

function consultar() {
    refreshKey.value += 1;
}

function aplicarRango(desdeFecha, hastaFecha) {
    rango.value = [dateOnly(desdeFecha.toISOString()), dateOnly(hastaFecha.toISOString())];
    consultar();
}

function rangoMesActual() {
    const ahora = new Date();
    aplicarRango(new Date(ahora.getFullYear(), ahora.getMonth(), 1), ahora);
}

function rangoMesAnterior() {
    const ahora = new Date();
    aplicarRango(
        new Date(ahora.getFullYear(), ahora.getMonth() - 1, 1),
        new Date(ahora.getFullYear(), ahora.getMonth(), 0)
    );
}

function rangoAnioActual() {
    const ahora = new Date();
    aplicarRango(new Date(ahora.getFullYear(), 0, 1), ahora);
}

function rangoTodo() {
    rango.value = [];
    consultar();
}

async function exportar() {
    exporting.value = true;
    try {
        const { data, headers } = await api.get(`/reportes/${activeTab.value}/exportar`, {
            params: params(),
            responseType: 'blob',
        });

        const nombre = nombreDesdeCabecera(
            headers['content-disposition'],
            `informe-${activeTab.value}.xlsx`
        );

        descargarBlob(data, nombre);
        ElMessage.success('Informe exportado correctamente.');
    } catch (error) {
        if (error.response?.data instanceof Blob) {
            try {
                const texto = await error.response.data.text();
                error.response.data = JSON.parse(texto);
            } catch (parseError) {
                // Se mantiene el mensaje genérico si no es JSON.
            }
        }
        showApiError(error);
    } finally {
        exporting.value = false;
    }
}
</script>

<style scoped>
.report-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
}

.reporte-tabs :deep(.el-tabs__content) {
    padding-top: 6px;
}

@media (max-width: 900px) {
    .report-actions {
        width: 100%;
        justify-content: flex-start;
    }

    .report-actions :deep(.el-date-editor) {
        width: 100%;
    }

    .report-actions :deep(.el-button) {
        flex: 1 1 auto;
    }
}

@media (max-width: 640px) {
    .report-actions :deep(.el-button) {
        flex: 1 1 calc(50% - 8px);
        margin-left: 0;
    }
}
</style>

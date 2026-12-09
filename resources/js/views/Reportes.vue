<template>
    <div class="page" v-loading="loading">
        <div class="page-header">
            <div>
                <h1>Reportes</h1>
                <p>Resumen económico por período</p>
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
                    @change="load"
                />
                <el-button type="primary" :icon="Search" @click="load">Consultar</el-button>
            </div>
        </div>

        <div class="grid-cards">
            <div class="stat-card">
                <span class="stat-label">Ventas</span>
                <span class="stat-value money">{{ formatMoney(totales.ventas) }}</span>
                <span class="stat-hint">{{ periodo }}</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Otros ingresos</span>
                <span class="stat-value money">{{ formatMoney(totales.otros_ingresos) }}</span>
                <span class="stat-hint">Ingresos no comerciales</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Ingresos totales</span>
                <span class="stat-value text-success money">{{ formatMoney(totales.ingresos) }}</span>
                <span class="stat-hint">{{ moneda }}</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Gastos</span>
                <span class="stat-value text-danger money">{{ formatMoney(totales.gastos) }}</span>
                <span class="stat-hint">Costos del período</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Utilidad</span>
                <span class="stat-value money" :class="totales.utilidad >= 0 ? 'text-success' : 'text-danger'">
                    {{ formatMoney(totales.utilidad) }}
                </span>
                <span class="stat-hint">Ingresos − gastos</span>
            </div>
        </div>

        <el-row :gutter="18">
            <el-col :xs="24" :md="12">
                <div class="section-card">
                    <h3 class="section-title">Ventas por tipo</h3>
                    <el-table :data="ventasPorTipo" size="small" empty-text="Sin ventas en el período">
                        <el-table-column label="Tipo">
                            <template #default="{ row }">{{ tipoLabel(row.tipo) }}</template>
                        </el-table-column>
                        <el-table-column prop="cantidad" label="Cantidad" width="110" align="center" />
                        <el-table-column label="Total" align="right" width="170">
                            <template #default="{ row }">
                                <span class="money">{{ formatMoney(row.total) }}</span>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>
            </el-col>

            <el-col :xs="24" :md="12">
                <div class="section-card">
                    <h3 class="section-title">Gastos por categoría</h3>
                    <el-table :data="gastosPorCategoria" size="small" empty-text="Sin gastos en el período">
                        <el-table-column prop="categoria" label="Categoría" />
                        <el-table-column prop="cantidad" label="Cantidad" width="110" align="center" />
                        <el-table-column label="Total" align="right" width="170">
                            <template #default="{ row }">
                                <span class="money">{{ formatMoney(row.total) }}</span>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>
            </el-col>
        </el-row>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Search } from '@element-plus/icons-vue';
import api, { showApiError } from '../api';
import { dateOnly, formatMoney } from '../utils/format';

const loading = ref(false);
const totales = ref({ ventas: 0, otros_ingresos: 0, ingresos: 0, gastos: 0, utilidad: 0 });
const ventasPorTipo = ref([]);
const gastosPorCategoria = ref([]);
const periodoData = ref({ desde: '', hasta: '' });
const moneda = ref('CUP');

const hoy = new Date();
const inicioMes = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
const rango = ref([dateOnly(inicioMes.toISOString()), dateOnly(hoy.toISOString())]);

const periodo = computed(() =>
    periodoData.value.desde
        ? `${periodoData.value.desde.split('-').reverse().join('/')} — ${periodoData.value.hasta.split('-').reverse().join('/')}`
        : ''
);

const tipoMap = { animal: 'Animal', carne: 'Carne', lechon: 'Lechón', otro: 'Otro' };
function tipoLabel(tipo) {
    return tipoMap[tipo] || tipo;
}

async function load() {
    loading.value = true;
    try {
        const params = {};
        if (rango.value?.[0]) params.desde = rango.value[0];
        if (rango.value?.[1]) params.hasta = rango.value[1];
        const { data } = await api.get('/reportes/resumen', { params });
        totales.value = data.totales;
        ventasPorTipo.value = data.ventas_por_tipo;
        gastosPorCategoria.value = data.gastos_por_categoria;
        periodoData.value = data.periodo;
        moneda.value = data.moneda;
    } catch (error) {
        showApiError(error);
    } finally {
        loading.value = false;
    }
}

onMounted(load);
</script>

<style scoped>
.section-title {
    margin: 0 0 14px;
    font-size: 15px;
    color: #14352a;
}

.report-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

:deep(.el-col) {
    margin-bottom: 18px;
}

@media (max-width: 640px) {
    .report-actions {
        width: 100%;
    }

    .report-actions :deep(.el-date-editor) {
        width: 100%;
    }

    .report-actions :deep(.el-button) {
        flex: 1;
    }
}
</style>

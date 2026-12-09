<template>
    <div class="page" v-loading="loading">
        <div class="page-header">
            <div>
                <h1>Panel de control</h1>
                <p>Resumen general de la explotación porcina · {{ hoy }}</p>
            </div>
            <el-button :icon="Refresh" @click="load">Actualizar</el-button>
        </div>

        <div class="grid-cards">
            <div class="stat-card" v-for="item in tarjetas" :key="item.label">
                <div class="stat-icon">
                    <el-icon><component :is="item.icon" /></el-icon>
                </div>
                <span class="stat-label">{{ item.label }}</span>
                <span class="stat-value">{{ item.value }}</span>
                <span class="stat-hint">{{ item.hint }}</span>
            </div>
        </div>

        <div class="section-card">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">Economía del mes</h3>
                <span class="currency-badge">$ {{ economia.moneda }}</span>
            </div>
            <div class="grid-cards">
                <div class="stat-card">
                    <span class="stat-label">Ingresos</span>
                    <span class="stat-value text-success money">{{ formatMoney(economia.ingresos_mes) }}</span>
                    <span class="stat-hint">Ventas + otros ingresos</span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Ventas</span>
                    <span class="stat-value money">{{ formatMoney(economia.ventas_mes) }}</span>
                    <span class="stat-hint">Ventas cobradas del mes</span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Gastos</span>
                    <span class="stat-value text-danger money">{{ formatMoney(economia.gastos_mes) }}</span>
                    <span class="stat-hint">Costos y gastos del mes</span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Utilidad</span>
                    <span class="stat-value money" :class="economia.utilidad_mes >= 0 ? 'text-success' : 'text-danger'">
                        {{ formatMoney(economia.utilidad_mes) }}
                    </span>
                    <span class="stat-hint">Ingresos − gastos</span>
                </div>
            </div>
        </div>

        <el-row :gutter="18">
            <el-col :xs="24" :md="14">
                <div class="section-card">
                    <div class="flex-between" style="margin-bottom: 14px">
                        <h3 class="section-title">Próximos partos</h3>
                        <router-link to="/reproduccion">
                            <el-button text type="primary" size="small">Ver reproducción</el-button>
                        </router-link>
                    </div>
                    <el-table :data="proximosPartos" size="small" :empty-text="'Sin partos programados'">
                        <el-table-column prop="cerda_identificador" label="Cerda" width="110" />
                        <el-table-column label="Parto estimado">
                            <template #default="{ row }">{{ formatDate(row.fecha_parto_estimada) }}</template>
                        </el-table-column>
                        <el-table-column label="Días" width="90" align="center">
                            <template #default="{ row }">
                                <el-tag :type="row.dias_gestacion >= 110 ? 'danger' : 'success'" size="small">
                                    {{ row.dias_gestacion }} d
                                </el-tag>
                            </template>
                        </el-table-column>
                    </el-table>
                </div>
            </el-col>

            <el-col :xs="24" :md="10">
                <div class="section-card">
                    <div class="flex-between" style="margin-bottom: 14px">
                        <h3 class="section-title">Animales por categoría</h3>
                    </div>
                    <div class="categoria-list">
                        <div v-for="cat in categorias" :key="cat.categoria" class="categoria-item">
                            <div class="categoria-head">
                                <span>{{ cat.label }}</span>
                                <strong>{{ cat.total }}</strong>
                            </div>
                            <div class="categoria-bar">
                                <div class="categoria-fill" :style="{ width: cat.percent + '%' }" />
                            </div>
                        </div>
                        <el-empty v-if="!categorias.length" :image-size="60" description="Sin datos" />
                    </div>
                </div>
            </el-col>
        </el-row>

        <div class="section-card">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">Últimas ventas</h3>
                <router-link to="/comercializacion">
                    <el-button text type="primary" size="small">Ver comercialización</el-button>
                </router-link>
            </div>
            <el-table :data="ultimasVentas" size="small" :empty-text="'Sin ventas registradas'">
                <el-table-column label="Fecha">
                    <template #default="{ row }">{{ formatDate(row.fecha) }}</template>
                </el-table-column>
                <el-table-column prop="cliente_nombre" label="Cliente">
                    <template #default="{ row }">{{ row.cliente_nombre || 'Cliente ocasional' }}</template>
                </el-table-column>
                <el-table-column prop="tipo_label" label="Tipo" width="110" />
                <el-table-column label="Estado" width="110">
                    <template #default="{ row }">
                        <el-tag :type="row.estado === 'pagada' ? 'success' : (row.estado === 'anulada' ? 'info' : 'warning')" size="small">
                            {{ row.estado_label }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="Total" align="right" width="150">
                    <template #default="{ row }">
                        <span class="money">{{ formatMoney(row.total) }}</span>
                    </template>
                </el-table-column>
            </el-table>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { Refresh } from '@element-plus/icons-vue';
import api, { showApiError } from '../api';
import { formatDate, formatMoney } from '../utils/format';

const loading = ref(false);
const resumen = ref({});
const economia = ref({ moneda: 'CUP' });
const porCategoria = ref([]);
const proximosPartos = ref([]);
const ultimasVentas = ref([]);

const hoy = new Date().toLocaleDateString('es-ES', { day: '2-digit', month: 'long', year: 'numeric' });

const etiquetasCategoria = {
    lechon: 'Lechones',
    destete: 'Destetes',
    engorde: 'Engorde',
    reproductor: 'Reproductores',
    reproductora: 'Reproductoras',
    semental: 'Sementales',
};

const tarjetas = computed(() => [
    { label: 'Animales activos', value: resumen.value.animales_activos ?? 0, hint: 'En la explotación', icon: 'Management' },
    { label: 'Reproductoras', value: resumen.value.reproductoras ?? 0, hint: 'Cerdas activas', icon: 'Female' },
    { label: 'Gestaciones', value: resumen.value.gestaciones_en_curso ?? 0, hint: 'En curso', icon: 'Connection' },
    { label: 'Camadas por destetar', value: resumen.value.camadas_por_destetar ?? 0, hint: 'Pendientes', icon: 'Box' },
    { label: 'Partos del mes', value: resumen.value.partos_mes ?? 0, hint: 'Este mes', icon: 'Calendar' },
    { label: 'Lechones vivos (mes)', value: resumen.value.lechones_vivos_mes ?? 0, hint: 'Nacidos vivos', icon: 'Star' },
]);

const categorias = computed(() => {
    const total = porCategoria.value.reduce((sum, item) => sum + item.total, 0) || 1;
    return porCategoria.value.map((item) => ({
        ...item,
        label: etiquetasCategoria[item.categoria] || item.categoria,
        percent: Math.round((item.total / total) * 100),
    }));
});

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/dashboard');
        resumen.value = data.resumen;
        economia.value = data.economia;
        porCategoria.value = data.animales_por_categoria;
        proximosPartos.value = data.proximos_partos;
        ultimasVentas.value = data.ultimas_ventas;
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
    margin: 0;
    font-size: 15px;
    color: #14352a;
}

.categoria-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding-top: 4px;
}

.categoria-head {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    color: #4b5563;
    margin-bottom: 6px;
}

.categoria-bar {
    height: 8px;
    background: #eef2ef;
    border-radius: 999px;
    overflow: hidden;
}

.categoria-fill {
    height: 100%;
    background: linear-gradient(90deg, #4f9d74, #2f855a);
    border-radius: 999px;
    transition: width 0.4s ease;
}

:deep(.el-col) {
    margin-bottom: 18px;
}
</style>

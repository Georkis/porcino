<template>
    <div class="page" v-loading="loading">
        <div class="page-header">
            <div>
                <h1>Panel de control</h1>
                <p>Resumen general de la explotación porcina · {{ hoy }}</p>
            </div>
            <el-button :icon="Refresh" @click="load">Actualizar</el-button>
        </div>

        <div class="section-card">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">Panorama económico</h3>
                <span class="currency-badge">$ {{ panorama.moneda }}</span>
            </div>
            <div class="grid-cards grid-cards-5">
                <div class="stat-card" v-for="item in tarjetasEconomicas" :key="item.label">
                    <div class="stat-icon">
                        <el-icon><component :is="item.icon" /></el-icon>
                    </div>
                    <span class="stat-label">{{ item.label }}</span>
                    <span class="stat-value money" :class="item.class">{{ item.value }}</span>
                    <span class="stat-hint">{{ item.hint }}</span>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">Patrimonio y producción</h3>
                <span class="stat-hint">Corte al {{ formatDate(panorama.fecha_corte) }}</span>
            </div>
            <div class="grid-cards grid-cards-4">
                <div class="stat-card" v-for="item in tarjetasProduccion" :key="item.label">
                    <div class="stat-icon">
                        <el-icon><component :is="item.icon" /></el-icon>
                    </div>
                    <span class="stat-label">{{ item.label }}</span>
                    <span class="stat-value" :class="item.class">{{ item.value }}</span>
                    <span class="stat-hint">{{ item.hint }}</span>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">Animales próximos a {{ pesoObjetivo }} kg</h3>
                <el-tag type="warning" effect="light">
                    Rango {{ rangoProximos }}
                </el-tag>
            </div>
            <el-table :data="proximosAnimales" size="small" empty-text="Sin animales en el rango de peso">
                <el-table-column prop="identificador" label="Identificador" width="140" />
                <el-table-column prop="nombre" label="Nombre">
                    <template #default="{ row }">{{ row.nombre || '—' }}</template>
                </el-table-column>
                <el-table-column prop="categoria_label" label="Categoría" width="130" />
                <el-table-column prop="raza" label="Raza" width="130">
                    <template #default="{ row }">{{ row.raza || '—' }}</template>
                </el-table-column>
                <el-table-column label="Peso" align="right" width="120">
                    <template #default="{ row }">
                        <strong>{{ row.peso }} kg</strong>
                    </template>
                </el-table-column>
                <el-table-column label="Último pesaje" width="140">
                    <template #default="{ row }">{{ formatDate(row.fecha_pesaje) }}</template>
                </el-table-column>
            </el-table>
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
const panorama = ref({
    moneda: 'CUP',
    inventario_animales: { cantidad: 0, valor: 0 },
    animales_proximos_45kg: { cantidad: 0, animales: [], rango: [0, 0], peso_objetivo: 45 },
});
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

const pesoObjetivo = computed(() => panorama.value.animales_proximos_45kg?.peso_objetivo ?? 45);
const rangoProximos = computed(() => {
    const rango = panorama.value.animales_proximos_45kg?.rango || [0, 0];
    return `${rango[0]} – ${rango[1]} kg`;
});
const proximosAnimales = computed(() => panorama.value.animales_proximos_45kg?.animales || []);

const tarjetasEconomicas = computed(() => [
    {
        label: 'Dinero invertido',
        value: formatMoney(panorama.value.dinero_invertido),
        hint: 'Egresos acumulados de la explotación',
        icon: 'Money',
    },
    {
        label: 'Gastos acumulados',
        value: formatMoney(panorama.value.gastos_acumulados),
        hint: 'Gastos operativos registrados',
        icon: 'Wallet',
    },
    {
        label: 'Ingresos por ventas',
        value: formatMoney(panorama.value.ingresos_ventas),
        hint: 'Ventas cobradas acumuladas',
        icon: 'ShoppingCart',
        class: 'text-success',
    },
    {
        label: 'Beneficio neto',
        value: formatMoney(panorama.value.beneficio_neto),
        hint: 'Ingresos − costos y gastos',
        icon: 'TrendCharts',
        class: panorama.value.beneficio_neto >= 0 ? 'text-success' : 'text-danger',
    },
    {
        label: 'Capital disponible',
        value: formatMoney(panorama.value.capital_disponible),
        hint: 'Cobros − pagos acumulados',
        icon: 'Coin',
        class: panorama.value.capital_disponible >= 0 ? 'text-success' : 'text-danger',
    },
]);

const tarjetasProduccion = computed(() => [
    {
        label: 'Valor contable de reproductoras',
        value: formatMoney(panorama.value.valor_contable_reproductoras),
        hint: 'Valor neto de reproductoras y sementales',
        icon: 'Management',
        class: 'text-success',
    },
    {
        label: 'Inventario de animales',
        value: panorama.value.inventario_animales?.cantidad ?? 0,
        hint: `Valor: ${formatMoney(panorama.value.inventario_animales?.valor)}`,
        icon: 'Box',
    },
    {
        label: 'Camadas activas',
        value: panorama.value.camadas_activas ?? 0,
        hint: 'Camadas pendientes de destete',
        icon: 'Calendar',
    },
    {
        label: 'Animales próximos a 45 kg',
        value: panorama.value.animales_proximos_45kg?.cantidad ?? 0,
        hint: 'Candidatos a venta por peso',
        icon: 'Warning',
    },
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
        panorama.value = data.panorama;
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

.grid-cards-5 {
    grid-template-columns: repeat(5, minmax(0, 1fr));
}

.grid-cards-4 {
    grid-template-columns: repeat(4, minmax(0, 1fr));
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

@media (max-width: 1200px) {
    .grid-cards-5 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .grid-cards-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .grid-cards-5,
    .grid-cards-4 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 480px) {
    .grid-cards-5,
    .grid-cards-4 {
        grid-template-columns: 1fr;
    }
}
</style>

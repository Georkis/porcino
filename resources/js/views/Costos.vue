<template>
    <div class="page" v-loading="loading">
        <div class="page-header">
            <div>
                <h1>Costos y rentabilidad</h1>
                <p>Costeo por reproductora, camada, animal y período</p>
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
                />
                <el-select v-model="filtroTipo" style="width: 160px">
                    <el-option label="Resumen general" value="general" />
                    <el-option label="Reproductora" value="reproductora" />
                    <el-option label="Camada" value="camada" />
                    <el-option label="Animal" value="animal" />
                </el-select>
                <el-select
                    v-if="filtroTipo !== 'general'"
                    v-model="filtroId"
                    filterable
                    clearable
                    placeholder="Seleccione"
                    style="width: 230px"
                >
                    <el-option
                        v-for="item in entidades"
                        :key="item.value"
                        :label="item.label"
                        :value="item.value"
                    />
                </el-select>
                <el-button type="primary" :icon="Search" @click="consultar">Consultar</el-button>
            </div>
        </div>

        <div class="grid-cards grid-cards-6">
            <div class="stat-card">
                <span class="stat-label">Costo de adquisición</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_adquisicion_reproductoras) }}</span>
                <span class="stat-hint">Reproductoras y sementales</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Costo de desarrollo</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_desarrollo_reproductoras) }}</span>
                <span class="stat-hint">Destete → primera monta</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Costo de gestación</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_gestacion) }}</span>
                <span class="stat-hint">Alimentación y sanidad</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Costo de parto y lactancia</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_parto_lactancia) }}</span>
                <span class="stat-hint">Cerda + camada</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Alimentación de lechones</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_alimentacion_lechones) }}</span>
                <span class="stat-hint">Consumo imputado a lechones</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Medicamentos y veterinaria</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_sanidad) }}</span>
                <span class="stat-hint">Vacunas, tratamientos y castraciones</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Servicio de verraco</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_servicio_verraco) }}</span>
                <span class="stat-hint">Valorado por el lechón entregado</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Costo de producción por camada</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_produccion_camadas) }}</span>
                <span class="stat-hint">{{ resumen.camadas?.length || 0 }} camadas</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Costo unitario por lechón</span>
                <span class="stat-value money">{{ formatMoney(indicadores.costo_unitario_lechon) }}</span>
                <span class="stat-hint">Producción / lechones</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Ingresos por ventas</span>
                <span class="stat-value text-success money">{{ formatMoney(indicadores.ingresos_ventas) }}</span>
                <span class="stat-hint">Ventas cobradas</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Beneficio bruto</span>
                <span class="stat-value money" :class="indicadores.beneficio_bruto >= 0 ? 'text-success' : 'text-danger'">
                    {{ formatMoney(indicadores.beneficio_bruto) }}
                </span>
                <span class="stat-hint">Ventas − costo de ventas</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Beneficio neto</span>
                <span class="stat-value money" :class="indicadores.beneficio_neto >= 0 ? 'text-success' : 'text-danger'">
                    {{ formatMoney(indicadores.beneficio_neto) }}
                </span>
                <span class="stat-hint">Ingresos − costos y gastos</span>
            </div>
        </div>

        <div class="section-card" v-if="detalle">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">Detalle seleccionado</h3>
                <el-tag type="success" effect="light">{{ detalleTitulo }}</el-tag>
            </div>
            <el-descriptions :column="3" border size="small">
                <el-descriptions-item v-for="item in detalleItems" :key="item.label" :label="item.label">
                    {{ item.value }}
                </el-descriptions-item>
            </el-descriptions>
            <el-table
                v-if="detalle.lechones_detalle"
                :data="detalle.lechones_detalle"
                size="small"
                style="margin-top: 16px"
                empty-text="Sin lechones vinculados"
            >
                <el-table-column prop="identificador" label="Lechón" width="140" />
                <el-table-column prop="estado" label="Estado" width="130" />
                <el-table-column label="Costo directo" align="right">
                    <template #default="{ row }">{{ formatMoney(row.costo_directo) }}</template>
                </el-table-column>
                <el-table-column label="Costo compartido" align="right">
                    <template #default="{ row }">{{ formatMoney(row.costo_compartido) }}</template>
                </el-table-column>
                <el-table-column label="Costo total" align="right">
                    <template #default="{ row }">{{ formatMoney(row.costo_total) }}</template>
                </el-table-column>
            </el-table>
            <el-table
                v-if="detalle.camadas"
                :data="detalle.camadas"
                size="small"
                style="margin-top: 16px"
                empty-text="Sin camadas"
            >
                <el-table-column prop="codigo" label="Camada" width="150" />
                <el-table-column prop="fecha_parto" label="Parto" width="120" />
                <el-table-column prop="lechones" label="Lechones" width="100" align="center" />
                <el-table-column label="Producción" align="right">
                    <template #default="{ row }">{{ formatMoney(row.costo_produccion) }}</template>
                </el-table-column>
                <el-table-column label="Costo unitario" align="right">
                    <template #default="{ row }">{{ formatMoney(row.costo_unitario) }}</template>
                </el-table-column>
            </el-table>
        </div>

        <div class="tab-card">
            <el-tabs v-model="tab">
                <el-tab-pane label="Flujo de caja" name="flujo">
                    <div class="grid-cards">
                        <div class="stat-card">
                            <span class="stat-label">Cobros</span>
                            <span class="stat-value text-success money">{{ formatMoney(flujo.cobros) }}</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Pagos</span>
                            <span class="stat-value text-danger money">{{ formatMoney(flujo.pagos) }}</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Flujo neto</span>
                            <span class="stat-value money" :class="flujo.neto >= 0 ? 'text-success' : 'text-danger'">
                                {{ formatMoney(flujo.neto) }}
                            </span>
                        </div>
                    </div>
                    <el-table :data="flujo.movimientos || []" size="small" empty-text="Sin movimientos en el período">
                        <el-table-column prop="fecha" label="Fecha" width="120" />
                        <el-table-column prop="tipo" label="Tipo" width="100" />
                        <el-table-column prop="categoria" label="Categoría" width="170" />
                        <el-table-column prop="concepto" label="Concepto" />
                        <el-table-column label="Monto" align="right" width="150">
                            <template #default="{ row }">{{ formatMoney(row.monto) }}</template>
                        </el-table-column>
                    </el-table>
                </el-tab-pane>

                <el-tab-pane label="Costos incurridos" name="costos">
                    <el-table :data="costosIncurridosRows" size="small">
                        <el-table-column prop="concepto" label="Concepto" />
                        <el-table-column label="Monto" align="right" width="180">
                            <template #default="{ row }">{{ formatMoney(row.monto) }}</template>
                        </el-table-column>
                    </el-table>
                    <el-divider />
                    <el-descriptions :column="2" border size="small">
                        <el-descriptions-item label="Ingresos por ventas">{{ formatMoney(beneficio.ingresos_ventas) }}</el-descriptions-item>
                        <el-descriptions-item label="Otros ingresos">{{ formatMoney(beneficio.otros_ingresos) }}</el-descriptions-item>
                        <el-descriptions-item label="Costo de ventas">{{ formatMoney(beneficio.costo_ventas) }}</el-descriptions-item>
                        <el-descriptions-item label="Beneficio bruto">{{ formatMoney(beneficio.beneficio_bruto) }}</el-descriptions-item>
                        <el-descriptions-item label="Costos incurridos">{{ formatMoney(beneficio.costos_incurridos) }}</el-descriptions-item>
                        <el-descriptions-item label="Gastos operativos">{{ formatMoney(beneficio.gastos_operativos) }}</el-descriptions-item>
                        <el-descriptions-item label="Beneficio neto">{{ formatMoney(beneficio.beneficio_neto) }}</el-descriptions-item>
                    </el-descriptions>
                </el-tab-pane>

                <el-tab-pane label="Inventario" name="inventario">
                    <div class="grid-cards">
                        <div class="stat-card">
                            <span class="stat-label">Valor del inventario</span>
                            <span class="stat-value money">{{ formatMoney(inventario.total) }}</span>
                            <span class="stat-hint">{{ inventario.fecha }}</span>
                        </div>
                    </div>
                    <el-table :data="inventario.por_categoria || []" size="small" empty-text="Sin animales activos">
                        <el-table-column prop="categoria" label="Categoría" />
                        <el-table-column prop="cantidad" label="Animales" width="120" align="center" />
                        <el-table-column label="Valor" align="right" width="180">
                            <template #default="{ row }">{{ formatMoney(row.valor) }}</template>
                        </el-table-column>
                    </el-table>
                </el-tab-pane>

                <el-tab-pane label="Reproductoras" name="reproductoras">
                    <el-table :data="resumen.reproductoras || []" size="small" empty-text="Sin reproductoras">
                        <el-table-column prop="identificador" label="Identificador" width="130" />
                        <el-table-column prop="categoria" label="Categoría" width="130" />
                        <el-table-column label="Adquisición" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_adquisicion) }}</template>
                        </el-table-column>
                        <el-table-column label="Desarrollo" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_desarrollo) }}</template>
                        </el-table-column>
                        <el-table-column label="Valor contable" align="right">
                            <template #default="{ row }">{{ formatMoney(row.valor_contable?.valor_contable) }}</template>
                        </el-table-column>
                        <el-table-column label="Producción camadas" align="right">
                            <template #default="{ row }">{{ formatMoney(row.total_produccion_camadas) }}</template>
                        </el-table-column>
                    </el-table>
                    <el-divider />
                    <el-descriptions :column="4" border size="small">
                        <el-descriptions-item label="Inversión inicial">{{ formatMoney(recuperacion.inversion_inicial) }}</el-descriptions-item>
                        <el-descriptions-item label="Flujo acumulado">{{ formatMoney(recuperacion.flujo_caja_acumulado) }}</el-descriptions-item>
                        <el-descriptions-item label="Recuperado">{{ formatMoney(recuperacion.recuperado) }}</el-descriptions-item>
                        <el-descriptions-item label="% recuperado">{{ recuperacion.porcentaje_recuperado }} %</el-descriptions-item>
                    </el-descriptions>
                </el-tab-pane>

                <el-tab-pane label="Camadas" name="camadas">
                    <el-table :data="resumen.camadas || []" size="small" empty-text="Sin camadas">
                        <el-table-column prop="codigo" label="Camada" width="150" />
                        <el-table-column prop="cerda_identificador" label="Cerda" width="120" />
                        <el-table-column prop="fecha_parto" label="Parto" width="120" />
                        <el-table-column prop="lechones" label="Lechones" width="100" align="center" />
                        <el-table-column label="Gestación" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_gestacion) }}</template>
                        </el-table-column>
                        <el-table-column label="Parto/lactancia" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_parto_lactancia) }}</template>
                        </el-table-column>
                        <el-table-column label="Verraco" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_servicio_verraco) }}</template>
                        </el-table-column>
                        <el-table-column label="Producción" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_produccion) }}</template>
                        </el-table-column>
                        <el-table-column label="Unitario" align="right">
                            <template #default="{ row }">{{ formatMoney(row.costo_unitario) }}</template>
                        </el-table-column>
                    </el-table>
                </el-tab-pane>
            </el-tabs>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Search } from '@element-plus/icons-vue';
import api, { showApiError } from '../api';
import { dateOnly, formatMoney } from '../utils/format';

const loading = ref(false);
const tab = ref('flujo');
const rango = ref([]);
const resumen = ref({ indicadores: {}, flujo_caja: {}, inventario: {}, beneficio: {}, recuperacion: {}, reproductoras: [], camadas: [] });
const animales = ref([]);
const camadas = ref([]);
const filtroTipo = ref('general');
const filtroId = ref(null);
const detalle = ref(null);

const hoy = new Date();
const inicioMes = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
rango.value = [dateOnly(inicioMes.toISOString()), dateOnly(hoy.toISOString())];

const indicadores = computed(() => resumen.value.indicadores || {});
const flujo = computed(() => resumen.value.flujo_caja || {});
const inventario = computed(() => resumen.value.inventario || {});
const beneficio = computed(() => resumen.value.beneficio || {});
const recuperacion = computed(() => resumen.value.recuperacion || {});

const costosIncurridosRows = computed(() => {
    const data = resumen.value.costos_incurridos || {};
    return [
        { concepto: 'Alimentación consumida', monto: data.alimentacion },
        { concepto: 'Tratamientos y sanidad', monto: data.tratamientos },
        { concepto: 'Castraciones', monto: data.castraciones },
        { concepto: 'Servicio de verraco', monto: data.servicio_verraco },
        { concepto: 'Depreciación de reproductoras', monto: data.depreciacion_reproductoras },
        { concepto: 'Total', monto: data.total },
    ];
});

const entidades = computed(() => {
    if (filtroTipo.value === 'reproductora') {
        return animales.value
            .filter((a) => ['reproductora', 'reproductor', 'semental'].includes(a.categoria))
            .map((a) => ({ label: a.nombre ? `${a.identificador} · ${a.nombre}` : a.identificador, value: a.id }));
    }
    if (filtroTipo.value === 'camada') {
        return camadas.value.map((c) => ({ label: `${c.codigo} · ${c.cerda_identificador || 'sin cerda'}`, value: c.id }));
    }
    if (filtroTipo.value === 'animal') {
        return animales.value.map((a) => ({
            label: a.nombre ? `${a.identificador} · ${a.nombre}` : a.identificador,
            value: a.id,
        }));
    }
    return [];
});

const detalleTitulo = computed(() => {
    if (!detalle.value) return '';
    return detalle.value.codigo || detalle.value.identificador || `#${detalle.value.animal_id || detalle.value.camada_id}`;
});

const detalleItems = computed(() => {
    if (!detalle.value) return [];
    const d = detalle.value;
    const items = [];
    const moneyFields = [
        ['costo_adquisicion', 'Adquisición'],
        ['costo_desarrollo', 'Desarrollo'],
        ['costo_gestacion', 'Gestación'],
        ['costo_parto_lactancia', 'Parto/lactancia'],
        ['costo_alimentacion', 'Alimentación'],
        ['costo_sanidad', 'Sanidad'],
        ['costo_servicio_verraco', 'Servicio verraco'],
        ['costo_produccion', 'Producción camada'],
        ['costo_unitario', 'Costo unitario'],
        ['costo_total', 'Costo total'],
        ['total_produccion_camadas', 'Producción camadas'],
        ['ingresos_ventas', 'Ingresos por ventas'],
    ];
    moneyFields.forEach(([key, label]) => {
        if (d[key] !== undefined && d[key] !== null) items.push({ label, value: formatMoney(d[key]) });
    });
    if (d.valor_contable) {
        items.push({ label: 'Valor contable reproductora', value: formatMoney(d.valor_contable.valor_contable) });
        items.push({ label: 'Depreciación acumulada', value: formatMoney(d.valor_contable.depreciacion_acumulada) });
    }
    if (d.lechones !== undefined) items.push({ label: 'Lechones', value: d.lechones });
    if (d.estado) items.push({ label: 'Estado', value: d.estado });
    if (d.camada_codigo) items.push({ label: 'Camada', value: d.camada_codigo });
    return items;
});

function params() {
    const data = {};
    if (rango.value?.[0]) data.desde = rango.value[0];
    if (rango.value?.[1]) data.hasta = rango.value[1];
    return data;
}

async function loadCatalogos() {
    try {
        const [animalesRes, camadasRes] = await Promise.all([api.get('/animales'), api.get('/camadas')]);
        animales.value = animalesRes.data.data;
        camadas.value = camadasRes.data.data;
    } catch (error) {
        showApiError(error);
    }
}

async function consultar() {
    loading.value = true;
    detalle.value = null;
    try {
        const { data } = await api.get('/costos/resumen', { params: params() });
        resumen.value = data;
    } catch (error) {
        showApiError(error);
    } finally {
        loading.value = false;
    }

    if (filtroTipo.value === 'general' || !filtroId.value) return;

    loading.value = true;
    try {
        const endpoint = {
            reproductora: `/costos/reproductoras/${filtroId.value}`,
            camada: `/costos/camadas/${filtroId.value}`,
            animal: `/costos/animales/${filtroId.value}`,
        }[filtroTipo.value];
        const { data } = await api.get(endpoint, { params: params() });
        detalle.value = data.data;
    } catch (error) {
        showApiError(error);
    } finally {
        loading.value = false;
    }
}

watch(filtroTipo, () => {
    filtroId.value = null;
    detalle.value = null;
});

onMounted(() => {
    loadCatalogos();
    consultar();
});
</script>

<style scoped>
.report-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

@media (max-width: 900px) {
    .report-actions {
        width: 100%;
    }

    .report-actions :deep(.el-date-editor),
    .report-actions :deep(.el-select) {
        width: 100% !important;
    }

    .report-actions :deep(.el-button) {
        flex: 1;
    }
}

.grid-cards-6 {
    grid-template-columns: repeat(6, minmax(0, 1fr));
}

@media (max-width: 1200px) {
    .grid-cards-6 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 700px) {
    .grid-cards-6 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>

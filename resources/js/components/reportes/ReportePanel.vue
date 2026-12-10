<template>
    <div class="reporte-panel" v-loading="loading">
        <div v-if="datos.resumen?.length" class="reporte-resumen">
            <div class="stat-card" v-for="item in datos.resumen" :key="item.label">
                <span class="stat-label">{{ item.label }}</span>
                <span class="stat-value" :class="{ 'text-success': item.formato === 'moneda' && Number(item.value) >= 0 }">
                    {{ formatearResumen(item) }}
                </span>
            </div>
        </div>

        <div v-for="(seccion, indice) in datos.secciones" :key="indice" class="section-card reporte-seccion">
            <div class="flex-between" style="margin-bottom: 14px">
                <h3 class="section-title">{{ seccion.titulo }}</h3>
                <el-tag type="info" effect="light">{{ (seccion.filas || []).length }} registros</el-tag>
            </div>

            <el-table
                :data="filasConTotales(seccion)"
                size="small"
                border
                stripe
                :row-class-name="claseFila"
                :empty-text="'Sin datos para el período seleccionado'"
                style="width: 100%"
            >
                <el-table-column
                    v-for="columna in seccion.columnas"
                    :key="columna.key"
                    :label="columna.label"
                    :align="columna.align || 'left'"
                    :min-width="anchoColumna(columna)"
                >
                    <template #default="{ row }">
                        <span v-if="esMoneda(columna)" class="money" :class="claseValor(row, columna)">
                            {{ formatearValor(row[columna.key], columna) }}
                        </span>
                        <span v-else-if="columna.tipo === 'porcentaje'" class="money" :class="claseValor(row, columna)">
                            {{ formatearValor(row[columna.key], columna) }}
                        </span>
                        <span v-else-if="columna.tipo === 'numero'" class="money">
                            {{ formatearValor(row[columna.key], columna) }}
                        </span>
                        <span v-else>{{ formatearValor(row[columna.key], columna) }}</span>
                    </template>
                </el-table-column>
            </el-table>
        </div>

        <el-empty
            v-if="!loading && !datos.secciones?.length"
            description="No hay información disponible para este informe"
        />
    </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue';
import api, { showApiError } from '../../api';
import { formatDate, formatMoney, toNumber } from '../../utils/format';

const props = defineProps({
    informe: { type: String, required: true },
    desde: { type: String, default: '' },
    hasta: { type: String, default: '' },
    refreshKey: { type: Number, default: 0 },
});

const loading = ref(false);
const datos = ref({ resumen: [], secciones: [] });

const esMoneda = (columna) => columna.tipo === 'moneda';

function formatearResumen(item) {
    if (item.value === null || item.value === undefined) return '—';
    if (item.formato === 'moneda') return formatMoney(item.value);
    if (item.formato === 'porcentaje') return `${toNumber(item.value).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} %`;
    if (item.formato === 'numero') return toNumber(item.value).toLocaleString('es-ES');
    return item.value;
}

function formatearValor(valor, columna) {
    if (valor === null || valor === undefined || valor === '') return '—';

    if (columna.tipo === 'moneda') return formatMoney(valor);
    if (columna.tipo === 'porcentaje') {
        return `${toNumber(valor).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} %`;
    }
    if (columna.tipo === 'numero') {
        return toNumber(valor).toLocaleString('es-ES', { maximumFractionDigits: 2 });
    }
    if (columna.tipo === 'fecha') return formatDate(valor);

    return valor;
}

function claseValor(fila, columna) {
    if (fila.__total) return 'text-total';
    if (['moneda', 'porcentaje'].includes(columna.tipo) && toNumber(fila[columna.key]) < 0) {
        return 'text-danger';
    }
    return '';
}

function claseFila({ row }) {
    return row.__total ? 'fila-total' : '';
}

function anchoColumna(columna) {
    if (columna.tipo === 'moneda' || columna.tipo === 'porcentaje') return 140;
    if (columna.tipo === 'fecha') return 115;
    if (columna.tipo === 'numero') return 110;
    return 140;
}

function filasConTotales(seccion) {
    const filas = [...(seccion.filas || [])];

    if (!seccion.totales || !Object.keys(seccion.totales).length) return filas;

    const filaTotal = { __total: true };

    (seccion.columnas || []).forEach((columna, indice) => {
        if (seccion.totales[columna.key] !== undefined) {
            filaTotal[columna.key] = seccion.totales[columna.key];
        } else if (indice === 0) {
            filaTotal[columna.key] = 'Totales';
        }
    });

    return [...filas, filaTotal];
}

function params() {
    const data = {};
    if (props.desde) data.desde = props.desde;
    if (props.hasta) data.hasta = props.hasta;
    return data;
}

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get(`/reportes/${props.informe}`, { params: params() });
        datos.value = data;
    } catch (error) {
        showApiError(error);
        datos.value = { resumen: [], secciones: [] };
    } finally {
        loading.value = false;
    }
}

watch(
    () => [props.desde, props.hasta, props.refreshKey],
    () => load()
);

onMounted(load);
</script>

<style scoped>
.reporte-panel {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.reporte-resumen {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    gap: 14px;
    margin-bottom: 4px;
}

.reporte-seccion {
    overflow: hidden;
}

.section-title {
    margin: 0;
    font-size: 15px;
    color: #14352a;
}

:deep(.fila-total) {
    background: #e3f1e8 !important;
    font-weight: 700;
}

:deep(.fila-total td) {
    color: #14352a;
}

:deep(.el-table) {
    --el-table-border-color: #e8eeea;
}

@media (max-width: 640px) {
    .reporte-resumen {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
}

@media (max-width: 420px) {
    .reporte-resumen {
        grid-template-columns: 1fr;
    }
}
</style>

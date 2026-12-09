<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Economía</h1>
                <p>Control de gastos, ingresos y categorías</p>
            </div>
            <span class="currency-badge">$ CUP</span>
        </div>

        <div class="tab-card">
            <el-tabs v-model="tab">
                <el-tab-pane label="Gastos" name="gastos" lazy>
                    <CrudTable
                        endpoint="/gastos"
                        title="Gastos"
                        title-singular="gasto"
                        add-label="Nuevo gasto"
                        :columns="gastoColumns"
                        :fields="gastoFields"
                        :options="options"
                        :defaults="{ moneda: 'CUP' }"
                        @changed="loadCategorias"
                    />
                </el-tab-pane>

                <el-tab-pane label="Otros ingresos" name="ingresos" lazy>
                    <CrudTable
                        endpoint="/ingresos"
                        title="Otros ingresos"
                        title-singular="ingreso"
                        add-label="Nuevo ingreso"
                        :columns="ingresoColumns"
                        :fields="ingresoFields"
                        :defaults="{ moneda: 'CUP' }"
                    />
                </el-tab-pane>

                <el-tab-pane label="Categorías de gasto" name="categorias" lazy>
                    <CrudTable
                        endpoint="/categorias-gasto"
                        title="Categorías de gasto"
                        title-singular="categoría"
                        add-label="Nueva categoría"
                        :columns="categoriaColumns"
                        :fields="categoriaFields"
                        :defaults="{ tipo: 'variable' }"
                        @changed="loadCategorias"
                    />
                </el-tab-pane>
            </el-tabs>
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import CrudTable from '../components/CrudTable.vue';
import api, { showApiError } from '../api';

const tab = ref('gastos');
const categorias = ref([]);

const options = computed(() => ({
    categorias: categorias.value.map((c) => ({ label: c.nombre, value: c.id })),
}));

const gastoColumns = [
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'concepto', label: 'Concepto' },
    { prop: 'categoria_nombre', label: 'Categoría', width: 160 },
    { prop: 'monto', label: 'Monto', type: 'money', width: 160, align: 'right' },
    { prop: 'moneda', label: 'Moneda', width: 90 },
];

const gastoFields = [
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'concepto', label: 'Concepto', required: true },
    { prop: 'categoria_gasto_id', label: 'Categoría', type: 'select', optionsKey: 'categorias' },
    { prop: 'monto', label: 'Monto', type: 'money', required: true },
    { prop: 'moneda', label: 'Moneda' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const ingresoColumns = [
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'concepto', label: 'Concepto' },
    { prop: 'monto', label: 'Monto', type: 'money', width: 160, align: 'right' },
    { prop: 'moneda', label: 'Moneda', width: 90 },
    { prop: 'notas', label: 'Notas' },
];

const ingresoFields = [
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'concepto', label: 'Concepto', required: true },
    { prop: 'monto', label: 'Monto', type: 'money', required: true },
    { prop: 'moneda', label: 'Moneda' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const categoriaColumns = [
    { prop: 'nombre', label: 'Nombre' },
    {
        prop: 'tipo',
        label: 'Tipo',
        width: 130,
        type: 'tag',
        tagMap: {
            fijo: { label: 'Fijo', type: 'primary' },
            variable: { label: 'Variable', type: 'warning' },
        },
    },
    { prop: 'descripcion', label: 'Descripción' },
];

const categoriaFields = [
    { prop: 'nombre', label: 'Nombre', required: true },
    {
        prop: 'tipo',
        label: 'Tipo',
        type: 'select',
        required: true,
        options: [
            { label: 'Fijo', value: 'fijo' },
            { label: 'Variable', value: 'variable' },
        ],
    },
    { prop: 'descripcion', label: 'Descripción', span: 24 },
];

async function loadCategorias() {
    try {
        const { data } = await api.get('/categorias-gasto');
        categorias.value = data.data;
    } catch (error) {
        showApiError(error);
    }
}

onMounted(loadCategorias);
</script>

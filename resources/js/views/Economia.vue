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

                <el-tab-pane label="Compras de alimentos" name="compras" lazy>
                    <CrudTable
                        endpoint="/compras-alimentos"
                        title="Compras de alimentos"
                        title-singular="compra"
                        add-label="Nueva compra"
                        :columns="compraColumns"
                        :fields="compraFields"
                        :defaults="{ moneda: 'CUP' }"
                    />
                </el-tab-pane>

                <el-tab-pane label="Castraciones" name="castraciones" lazy>
                    <CrudTable
                        endpoint="/castraciones"
                        title="Castraciones"
                        title-singular="castración"
                        add-label="Nueva castración"
                        :columns="castracionColumns"
                        :fields="castracionFields"
                        :options="options"
                        :defaults="{ moneda: 'CUP' }"
                    />
                </el-tab-pane>

                <el-tab-pane label="Pagos de verraco" name="pagos" lazy>
                    <CrudTable
                        endpoint="/pagos-verraco"
                        title="Pagos de verraco"
                        title-singular="pago de verraco"
                        add-label="Nuevo pago"
                        :columns="pagoColumns"
                        :fields="pagoFields"
                        :options="options"
                        :defaults="{ moneda: 'CUP' }"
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
const animales = ref([]);
const camadas = ref([]);
const servicios = ref([]);
const verracos = ref([]);

function labelAnimal(a) {
    return a.nombre ? `${a.identificador} · ${a.nombre}` : a.identificador;
}

const options = computed(() => ({
    categorias: categorias.value.map((c) => ({ label: c.nombre, value: c.id })),
    animales: animales.value.map((a) => ({ label: labelAnimal(a), value: a.id })),
    lechones: animales.value
        .filter((a) => ['lechon', 'destete', 'engorde'].includes(a.categoria))
        .map((a) => ({ label: labelAnimal(a), value: a.id })),
    verracos: verracos.value.map((a) => ({ label: labelAnimal(a), value: a.id })),
    camadas: camadas.value.map((c) => ({ label: `${c.codigo} · ${c.cerda_identificador || 'sin cerda'}`, value: c.id })),
    servicios: servicios.value.map((s) => ({ label: `Servicio #${s.id} · ${s.fecha}`, value: s.id })),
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

const compraColumns = [
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'proveedor', label: 'Proveedor' },
    { prop: 'producto', label: 'Producto' },
    { prop: 'cantidad_kg', label: 'Cantidad (kg)', width: 130, align: 'right' },
    { prop: 'precio_unitario', label: 'Precio unitario', type: 'money', width: 150, align: 'right' },
    { prop: 'total', label: 'Total', type: 'money', width: 150, align: 'right' },
];

const compraFields = [
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'proveedor', label: 'Proveedor' },
    { prop: 'producto', label: 'Producto', required: true },
    { prop: 'cantidad_kg', label: 'Cantidad (kg)', type: 'number', precision: 2, required: true },
    { prop: 'precio_unitario', label: 'Precio unitario', type: 'money', required: true },
    { prop: 'total', label: 'Total (vacío = cantidad × precio)', type: 'money' },
    { prop: 'moneda', label: 'Moneda' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const castracionColumns = [
    { prop: 'animal_identificador', label: 'Animal', width: 140 },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'costo', label: 'Costo', type: 'money', width: 150, align: 'right' },
    { prop: 'moneda', label: 'Moneda', width: 90 },
];

const castracionFields = [
    { prop: 'animal_id', label: 'Animal', type: 'select', optionsKey: 'animales', required: true },
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'costo', label: 'Costo', type: 'money', required: true },
    { prop: 'moneda', label: 'Moneda' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const pagoColumns = [
    { prop: 'camada_codigo', label: 'Camada', width: 140 },
    { prop: 'verraco_identificador', label: 'Verraco', width: 120 },
    { prop: 'lechon_identificador', label: 'Lechón entregado', width: 150 },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'valor', label: 'Valor', type: 'money', width: 150, align: 'right' },
];

const pagoFields = [
    { prop: 'camada_id', label: 'Camada', type: 'select', optionsKey: 'camadas' },
    { prop: 'servicio_id', label: 'Servicio', type: 'select', optionsKey: 'servicios' },
    { prop: 'verraco_id', label: 'Verraco', type: 'select', optionsKey: 'verracos' },
    { prop: 'animal_id', label: 'Lechón entregado (si es en especie)', type: 'select', optionsKey: 'lechones' },
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'valor', label: 'Valor', type: 'money', required: true },
    { prop: 'moneda', label: 'Moneda' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

async function loadCatalogos() {
    try {
        const [animalesRes, camadasRes, serviciosRes] = await Promise.all([
            api.get('/animales'),
            api.get('/camadas'),
            api.get('/servicios'),
        ]);
        animales.value = animalesRes.data.data;
        camadas.value = camadasRes.data.data;
        servicios.value = serviciosRes.data.data;
        verracos.value = animales.value.filter((a) => a.sexo === 'macho');
    } catch (error) {
        showApiError(error);
    }
}

async function loadCategorias() {
    try {
        const { data } = await api.get('/categorias-gasto');
        categorias.value = data.data;
    } catch (error) {
        showApiError(error);
    }
}

onMounted(() => {
    loadCategorias();
    loadCatalogos();
});
</script>

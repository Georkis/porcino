<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Reproducción</h1>
                <p>Celos, servicios, gestaciones, partos y camadas</p>
            </div>
        </div>

        <div class="tab-card">
            <el-tabs v-model="tab">
                <el-tab-pane label="Celos" name="celos" lazy>
                    <CrudTable
                        endpoint="/celos"
                        title="Celos registrados"
                        title-singular="celo"
                        add-label="Registrar celo"
                        :columns="celoColumns"
                        :fields="celoFields"
                        :options="options"
                        @changed="loadAll"
                    />
                </el-tab-pane>

                <el-tab-pane label="Servicios" name="servicios" lazy>
                    <CrudTable
                        endpoint="/servicios"
                        title="Servicios / montas"
                        title-singular="servicio"
                        add-label="Registrar servicio"
                        :columns="servicioColumns"
                        :fields="servicioFields"
                        :options="options"
                        :defaults="{ tipo: 'natural', resultado: 'pendiente' }"
                        @changed="loadAll"
                    />
                </el-tab-pane>

                <el-tab-pane label="Gestaciones" name="gestaciones" lazy>
                    <CrudTable
                        endpoint="/gestaciones"
                        title="Gestaciones"
                        title-singular="gestación"
                        add-label="Nueva gestación"
                        :columns="gestacionColumns"
                        :fields="gestacionFields"
                        :options="options"
                        :defaults="{ estado: 'en_curso' }"
                        @changed="loadAll"
                    />
                </el-tab-pane>

                <el-tab-pane label="Partos" name="partos" lazy>
                    <CrudTable
                        endpoint="/partos"
                        title="Partos"
                        title-singular="parto"
                        add-label="Registrar parto"
                        :columns="partoColumns"
                        :fields="partoFields"
                        :options="options"
                        :defaults="{ lechones_nacidos: 0, lechones_vivos: 0, lechones_muertos: 0 }"
                        @changed="loadAll"
                    />
                </el-tab-pane>

                <el-tab-pane label="Camadas" name="camadas" lazy>
                    <CrudTable
                        endpoint="/camadas"
                        title="Camadas"
                        title-singular="camada"
                        add-label="Nueva camada"
                        :columns="camadaColumns"
                        :fields="camadaFields"
                        :options="options"
                        @changed="loadAll"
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
import { formatDate } from '../utils/format';

const tab = ref('celos');

const animales = ref([]);
const servicios = ref([]);
const gestaciones = ref([]);
const partos = ref([]);

const extra = {};

function labelAnimal(a) {
    return a.nombre ? `${a.identificador} · ${a.nombre}` : a.identificador;
}

const options = computed(() => ({
    cerdas: animales.value
        .filter((a) => a.sexo === 'hembra')
        .map((a) => ({ label: labelAnimal(a), value: a.id })),
    verracos: animales.value
        .filter((a) => a.sexo === 'macho')
        .map((a) => ({ label: labelAnimal(a), value: a.id })),
    servicios: servicios.value.map((s) => ({
        label: `${s.cerda_identificador} · ${formatDate(s.fecha)} (${s.resultado_label})`,
        value: s.id,
    })),
    gestaciones: gestaciones.value.map((g) => ({
        label: `${g.cerda_identificador} · ${formatDate(g.fecha_inicio)} (${g.estado_label})`,
        value: g.id,
    })),
    partos: partos.value.map((p) => ({
        label: `${p.cerda_identificador} · ${formatDate(p.fecha)} (${p.lechones_vivos} vivos)`,
        value: p.id,
    })),
}));

const celoColumns = [
    { prop: 'cerda_identificador', label: 'Cerda', width: 140 },
    { prop: 'fecha_inicio', label: 'Inicio', type: 'date', width: 130 },
    { prop: 'fecha_fin', label: 'Fin', type: 'date', width: 130 },
    { prop: 'detectado_por', label: 'Detectado por' },
];

const celoFields = [
    { prop: 'cerda_id', label: 'Cerda', type: 'select', optionsKey: 'cerdas', required: true },
    { prop: 'fecha_inicio', label: 'Fecha de inicio', type: 'date', required: true },
    { prop: 'fecha_fin', label: 'Fecha de fin', type: 'date' },
    { prop: 'detectado_por', label: 'Detectado por' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const servicioColumns = [
    { prop: 'cerda_identificador', label: 'Cerda', width: 130 },
    { prop: 'verraco_identificador', label: 'Verraco', width: 120 },
    { prop: 'tipo_label', label: 'Tipo' },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    {
        prop: 'resultado',
        label: 'Resultado',
        width: 130,
        type: 'tag',
        tagMap: {
            pendiente: { label: 'Pendiente', type: 'warning' },
            gestante: { label: 'Gestante', type: 'success' },
            vacia: { label: 'Vacía', type: 'info' },
        },
    },
];

const servicioFields = [
    { prop: 'cerda_id', label: 'Cerda', type: 'select', optionsKey: 'cerdas', required: true },
    { prop: 'verraco_id', label: 'Verraco', type: 'select', optionsKey: 'verracos' },
    {
        prop: 'tipo',
        label: 'Tipo de servicio',
        type: 'select',
        required: true,
        options: [
            { label: 'Monta natural', value: 'natural' },
            { label: 'Inseminación artificial', value: 'artificial' },
        ],
    },
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    {
        prop: 'resultado',
        label: 'Resultado',
        type: 'select',
        required: true,
        options: [
            { label: 'Pendiente', value: 'pendiente' },
            { label: 'Gestante', value: 'gestante' },
            { label: 'Vacía', value: 'vacia' },
        ],
    },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const gestacionColumns = [
    { prop: 'cerda_identificador', label: 'Cerda', width: 130 },
    { prop: 'fecha_inicio', label: 'Inicio', type: 'date', width: 120 },
    { prop: 'fecha_parto_estimada', label: 'Parto estimado', type: 'date', width: 140 },
    { prop: 'dias_gestacion', label: 'Días', width: 90, align: 'center' },
    {
        prop: 'estado',
        label: 'Estado',
        width: 120,
        type: 'tag',
        tagMap: {
            en_curso: { label: 'En curso', type: 'success' },
            parida: { label: 'Parida', type: 'info' },
            abortada: { label: 'Abortada', type: 'danger' },
        },
    },
];

const gestacionFields = [
    { prop: 'cerda_id', label: 'Cerda', type: 'select', optionsKey: 'cerdas', required: true },
    { prop: 'servicio_id', label: 'Servicio', type: 'select', optionsKey: 'servicios' },
    { prop: 'fecha_inicio', label: 'Fecha de inicio', type: 'date', required: true },
    { prop: 'fecha_parto_estimada', label: 'Parto estimado (opcional)', type: 'date' },
    {
        prop: 'estado',
        label: 'Estado',
        type: 'select',
        required: true,
        options: [
            { label: 'En curso', value: 'en_curso' },
            { label: 'Parida', value: 'parida' },
            { label: 'Abortada', value: 'abortada' },
        ],
    },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const partoColumns = [
    { prop: 'cerda_identificador', label: 'Cerda', width: 130 },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'lechones_nacidos', label: 'Nacidos', width: 100, align: 'center' },
    { prop: 'lechones_vivos', label: 'Vivos', width: 90, align: 'center' },
    { prop: 'lechones_muertos', label: 'Muertos', width: 100, align: 'center' },
    { prop: 'peso_total_camada', label: 'Peso camada', type: 'money', width: 140 },
];

const partoFields = [
    { prop: 'gestacion_id', label: 'Gestación', type: 'select', optionsKey: 'gestaciones' },
    { prop: 'cerda_id', label: 'Cerda', type: 'select', optionsKey: 'cerdas', required: true },
    { prop: 'fecha', label: 'Fecha del parto', type: 'date', required: true },
    { prop: 'lechones_nacidos', label: 'Lechones nacidos', type: 'number', required: true },
    { prop: 'lechones_vivos', label: 'Lechones vivos', type: 'number', required: true },
    { prop: 'lechones_muertos', label: 'Lechones muertos', type: 'number', required: true },
    { prop: 'peso_total_camada', label: 'Peso total de la camada (kg)', type: 'money' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const camadaColumns = [
    { prop: 'codigo', label: 'Código', width: 150 },
    { prop: 'cerda_identificador', label: 'Cerda', width: 130 },
    { prop: 'fecha_parto', label: 'Parto', type: 'date', width: 120 },
    { prop: 'fecha_destete', label: 'Destete', type: 'date', width: 120 },
    { prop: 'lechones_destetados', label: 'Destetados', width: 120, align: 'center' },
    { prop: 'peso_promedio_destete', label: 'Peso prom. (kg)', type: 'money', width: 140 },
];

const camadaFields = [
    { prop: 'parto_id', label: 'Parto', type: 'select', optionsKey: 'partos', required: true },
    { prop: 'codigo', label: 'Código de camada', required: true },
    { prop: 'fecha_destete', label: 'Fecha de destete', type: 'date' },
    { prop: 'lechones_destetados', label: 'Lechones destetados', type: 'number' },
    { prop: 'peso_promedio_destete', label: 'Peso promedio al destete (kg)', type: 'number', precision: 2 },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

async function loadAll() {
    try {
        const [animalesRes, serviciosRes, gestacionesRes, partosRes] = await Promise.all([
            api.get('/animales'),
            api.get('/servicios'),
            api.get('/gestaciones'),
            api.get('/partos'),
        ]);
        animales.value = animalesRes.data.data;
        servicios.value = serviciosRes.data.data;
        gestaciones.value = gestacionesRes.data.data;
        partos.value = partosRes.data.data;
    } catch (error) {
        showApiError(error);
    }
}

onMounted(loadAll);
</script>

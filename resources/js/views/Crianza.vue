<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Crianza</h1>
                <p>Alimentación, sanidad y control de peso</p>
            </div>
        </div>

        <div class="tab-card">
            <el-tabs v-model="tab">
                <el-tab-pane label="Alimentación" name="alimentacion" lazy>
                    <CrudTable
                        endpoint="/alimentaciones"
                        title="Registro de alimentación"
                        title-singular="alimentación"
                        add-label="Registrar alimentación"
                        :columns="alimentacionColumns"
                        :fields="alimentacionFields"
                        :options="options"
                    />
                </el-tab-pane>

                <el-tab-pane label="Sanidad" name="sanidad" lazy>
                    <CrudTable
                        endpoint="/tratamientos"
                        title="Tratamientos y sanidad"
                        title-singular="tratamiento"
                        add-label="Registrar tratamiento"
                        :columns="tratamientoColumns"
                        :fields="tratamientoFields"
                        :options="options"
                        :defaults="{ tipo: 'tratamiento' }"
                    />
                </el-tab-pane>

                <el-tab-pane label="Pesajes" name="pesajes" lazy>
                    <CrudTable
                        endpoint="/pesajes"
                        title="Control de peso"
                        title-singular="pesaje"
                        add-label="Registrar pesaje"
                        :columns="pesajeColumns"
                        :fields="pesajeFields"
                        :options="options"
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

const tab = ref('alimentacion');
const animales = ref([]);
const corrales = ref([]);

function labelAnimal(a) {
    return a.nombre ? `${a.identificador} · ${a.nombre}` : a.identificador;
}

const options = computed(() => ({
    animales: animales.value.map((a) => ({ label: labelAnimal(a), value: a.id })),
    corrales: corrales.value.map((c) => ({ label: c.nombre, value: c.id })),
}));

const alimentacionColumns = [
    { prop: 'animal_identificador', label: 'Animal', width: 130 },
    { prop: 'corral_nombre', label: 'Corral', width: 130 },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    { prop: 'tipo_alimento', label: 'Tipo de alimento' },
    { prop: 'cantidad_kg', label: 'Cantidad (kg)', width: 130, align: 'right' },
    { prop: 'costo', label: 'Costo', type: 'money', width: 150, align: 'right' },
];

const alimentacionFields = [
    { prop: 'animal_id', label: 'Animal', type: 'select', optionsKey: 'animales' },
    { prop: 'corral_id', label: 'Corral', type: 'select', optionsKey: 'corrales' },
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'tipo_alimento', label: 'Tipo de alimento', required: true, placeholder: 'Ej. Pienso de engorde' },
    { prop: 'cantidad_kg', label: 'Cantidad (kg)', type: 'number', precision: 2, required: true },
    { prop: 'costo', label: 'Costo', type: 'money' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const tratamientoColumns = [
    { prop: 'animal_identificador', label: 'Animal', width: 130 },
    { prop: 'corral_nombre', label: 'Corral', width: 130 },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 120 },
    {
        prop: 'tipo',
        label: 'Tipo',
        width: 150,
        type: 'tag',
        tagMap: {
            vacuna: { label: 'Vacuna', type: 'success' },
            desparasitacion: { label: 'Desparasitación', type: 'warning' },
            tratamiento: { label: 'Tratamiento', type: 'danger' },
            vitamina: { label: 'Vitamina', type: 'primary' },
            otro: { label: 'Otro', type: 'info' },
        },
    },
    { prop: 'producto', label: 'Producto' },
    { prop: 'dosis', label: 'Dosis' },
    { prop: 'costo', label: 'Costo', type: 'money', width: 150, align: 'right' },
];

const tratamientoFields = [
    { prop: 'animal_id', label: 'Animal', type: 'select', optionsKey: 'animales' },
    { prop: 'corral_id', label: 'Corral', type: 'select', optionsKey: 'corrales' },
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    {
        prop: 'tipo',
        label: 'Tipo',
        type: 'select',
        required: true,
        options: [
            { label: 'Vacuna', value: 'vacuna' },
            { label: 'Desparasitación', value: 'desparasitacion' },
            { label: 'Tratamiento', value: 'tratamiento' },
            { label: 'Vitamina', value: 'vitamina' },
            { label: 'Otro', value: 'otro' },
        ],
    },
    { prop: 'producto', label: 'Producto', required: true },
    { prop: 'dosis', label: 'Dosis' },
    { prop: 'costo', label: 'Costo', type: 'money' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const pesajeColumns = [
    { prop: 'animal_identificador', label: 'Animal', width: 150 },
    { prop: 'fecha', label: 'Fecha', type: 'date', width: 140 },
    { prop: 'peso', label: 'Peso (kg)', width: 140, align: 'right' },
    { prop: 'notas', label: 'Notas' },
];

const pesajeFields = [
    { prop: 'animal_id', label: 'Animal', type: 'select', optionsKey: 'animales', required: true },
    { prop: 'fecha', label: 'Fecha', type: 'date', required: true },
    { prop: 'peso', label: 'Peso (kg)', type: 'number', precision: 2, required: true },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

async function loadCatalogs() {
    try {
        const [animalesRes, corralesRes] = await Promise.all([api.get('/animales'), api.get('/corrales')]);
        animales.value = animalesRes.data.data;
        corrales.value = corralesRes.data.data;
    } catch (error) {
        showApiError(error);
    }
}

onMounted(loadCatalogs);
</script>

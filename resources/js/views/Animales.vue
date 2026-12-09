<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Animales</h1>
                <p>Registro e inventario del rebaño porcino</p>
            </div>
        </div>

        <div class="section-card">
            <CrudTable
                ref="tabla"
                endpoint="/animales"
                title="Inventario de animales"
                title-singular="animal"
                add-label="Nuevo animal"
                :columns="columns"
                :fields="fields"
                :options="options"
                :defaults="defaults"
                form-width="760px"
                @changed="loadOptions"
            />
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import CrudTable from '../components/CrudTable.vue';
import api, { showApiError } from '../api';

const razas = ref([]);
const corrales = ref([]);
const animales = ref([]);
const camadas = ref([]);

const tabla = ref();

const defaults = {
    sexo: 'hembra',
    categoria: 'lechon',
    origen: 'nacido',
    estado: 'activo',
};

const columns = [
    { prop: 'identificador', label: 'Identificador', width: 130 },
    { prop: 'nombre', label: 'Nombre' },
    {
        prop: 'sexo',
        label: 'Sexo',
        width: 100,
        type: 'tag',
        tagMap: { hembra: { label: 'Hembra', type: 'warning' }, macho: { label: 'Macho', type: 'primary' } },
    },
    { prop: 'raza_nombre', label: 'Raza' },
    { prop: 'categoria_label', label: 'Categoría' },
    { prop: 'corral_nombre', label: 'Corral' },
    { prop: 'fecha_nacimiento', label: 'Nacimiento', type: 'date', width: 130 },
    { prop: 'costo_adquisicion', label: 'Adquisición', type: 'money', width: 140, align: 'right' },
    {
        prop: 'estado',
        label: 'Estado',
        width: 120,
        type: 'tag',
        tagMap: {
            activo: { label: 'Activo', type: 'success' },
            vendido: { label: 'Vendido', type: 'info' },
            muerto: { label: 'Muerto', type: 'danger' },
            descartado: { label: 'Descartado', type: 'warning' },
            transferido: { label: 'Transferido a verraco', type: 'success' },
        },
    },
];

const fields = [
    { prop: 'identificador', label: 'Identificador / arete', required: true, placeholder: 'Ej. H-001' },
    { prop: 'nombre', label: 'Nombre' },
    {
        prop: 'sexo',
        label: 'Sexo',
        type: 'select',
        required: true,
        options: [
            { label: 'Hembra', value: 'hembra' },
            { label: 'Macho', value: 'macho' },
        ],
    },
    {
        prop: 'categoria',
        label: 'Categoría',
        type: 'select',
        required: true,
        options: [
            { label: 'Lechón', value: 'lechon' },
            { label: 'Destete', value: 'destete' },
            { label: 'Engorde', value: 'engorde' },
            { label: 'Reproductor', value: 'reproductor' },
            { label: 'Reproductora', value: 'reproductora' },
            { label: 'Semental', value: 'semental' },
        ],
    },
    { prop: 'raza_id', label: 'Raza', type: 'select', optionsKey: 'razas' },
    { prop: 'corral_id', label: 'Corral', type: 'select', optionsKey: 'corrales' },
    { prop: 'fecha_nacimiento', label: 'Fecha de nacimiento', type: 'date' },
    { prop: 'peso_nacimiento', label: 'Peso al nacer (kg)', type: 'number', precision: 2, min: 0 },
    {
        prop: 'origen',
        label: 'Origen',
        type: 'select',
        required: true,
        options: [
            { label: 'Nacido en la granja', value: 'nacido' },
            { label: 'Comprado', value: 'comprado' },
        ],
    },
    { prop: 'madre_id', label: 'Madre', type: 'select', optionsKey: 'hembras' },
    { prop: 'padre_id', label: 'Padre', type: 'select', optionsKey: 'machos' },
    {
        prop: 'estado',
        label: 'Estado',
        type: 'select',
        required: true,
        options: [
            { label: 'Activo', value: 'activo' },
            { label: 'Vendido', value: 'vendido' },
            { label: 'Muerto', value: 'muerto' },
            { label: 'Descartado', value: 'descartado' },
            { label: 'Transferido a verraco', value: 'transferido' },
        ],
    },
    { prop: 'fecha_ingreso', label: 'Fecha de ingreso', type: 'date' },
    { prop: 'costo_adquisicion', label: 'Costo de adquisición', type: 'money' },
    { prop: 'fecha_adquisicion', label: 'Fecha de adquisición', type: 'date' },
    { prop: 'valor_residual', label: 'Valor residual', type: 'money' },
    { prop: 'vida_util_meses', label: 'Vida útil (meses)', type: 'number', precision: 0, min: 1 },
    { prop: 'fecha_destete', label: 'Fecha de destete', type: 'date' },
    { prop: 'fecha_primera_monta', label: 'Fecha de primera monta', type: 'date' },
    { prop: 'camada_id', label: 'Camada de nacimiento', type: 'select', optionsKey: 'camadas' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

const options = computed(() => ({
    razas: razas.value.map((r) => ({ label: r.nombre, value: r.id })),
    corrales: corrales.value.map((c) => ({ label: c.nombre, value: c.id })),
    camadas: camadas.value.map((c) => ({ label: `${c.codigo} · ${c.cerda_identificador || 'sin cerda'}`, value: c.id })),
    hembras: animales.value
        .filter((a) => a.sexo === 'hembra')
        .map((a) => ({ label: labelAnimal(a), value: a.id })),
    machos: animales.value
        .filter((a) => a.sexo === 'macho')
        .map((a) => ({ label: labelAnimal(a), value: a.id })),
}));

function labelAnimal(a) {
    return a.nombre ? `${a.identificador} · ${a.nombre}` : a.identificador;
}

async function loadOptions() {
    try {
        const [razasRes, corralesRes, animalesRes, camadasRes] = await Promise.all([
            api.get('/razas'),
            api.get('/corrales'),
            api.get('/animales'),
            api.get('/camadas'),
        ]);
        razas.value = razasRes.data.data;
        corrales.value = corralesRes.data.data;
        animales.value = animalesRes.data.data;
        camadas.value = camadasRes.data.data;
    } catch (error) {
        showApiError(error);
    }
}

onMounted(loadOptions);
</script>

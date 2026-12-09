<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Catálogos</h1>
                <p>Razas y corrales de la explotación</p>
            </div>
        </div>

        <div class="tab-card">
            <el-tabs v-model="tab">
                <el-tab-pane label="Razas" name="razas">
                    <CrudTable
                        endpoint="/razas"
                        title="Razas"
                        title-singular="raza"
                        add-label="Nueva raza"
                        :columns="razaColumns"
                        :fields="razaFields"
                    />
                </el-tab-pane>

                <el-tab-pane label="Corrales" name="corrales" lazy>
                    <CrudTable
                        endpoint="/corrales"
                        title="Corrales"
                        title-singular="corral"
                        add-label="Nuevo corral"
                        :columns="corralColumns"
                        :fields="corralFields"
                        :defaults="{ tipo: 'general', capacidad: 0, activo: true }"
                    />
                </el-tab-pane>
            </el-tabs>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import CrudTable from '../components/CrudTable.vue';

const tab = ref('razas');

const razaColumns = [
    { prop: 'nombre', label: 'Nombre' },
    { prop: 'descripcion', label: 'Descripción' },
];

const razaFields = [
    { prop: 'nombre', label: 'Nombre', required: true },
    { prop: 'descripcion', label: 'Descripción', type: 'textarea', span: 24 },
];

const corralColumns = [
    { prop: 'nombre', label: 'Nombre' },
    { prop: 'tipo_label', label: 'Tipo', width: 150 },
    { prop: 'capacidad', label: 'Capacidad', width: 120, align: 'center' },
    { prop: 'activo', label: 'Activo', width: 100, type: 'bool' },
    { prop: 'notas', label: 'Notas' },
];

const corralFields = [
    { prop: 'nombre', label: 'Nombre', required: true },
    {
        prop: 'tipo',
        label: 'Tipo',
        type: 'select',
        required: true,
        options: [
            { label: 'General', value: 'general' },
            { label: 'Paridera', value: 'paridera' },
            { label: 'Gestación', value: 'gestacion' },
            { label: 'Engorde', value: 'engorde' },
            { label: 'Cuarentena', value: 'cuarentena' },
        ],
    },
    { prop: 'capacidad', label: 'Capacidad', type: 'number' },
    { prop: 'activo', label: 'Activo', type: 'switch' },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];
</script>

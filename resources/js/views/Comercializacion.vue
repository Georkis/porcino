<template>
    <div class="page">
        <div class="page-header">
            <div>
                <h1>Comercialización</h1>
                <p>Clientes y ventas de animales, carne y lechones</p>
            </div>
            <span class="currency-badge">$ CUP</span>
        </div>

        <div class="tab-card">
            <el-tabs v-model="tab">
                <el-tab-pane label="Ventas" name="ventas">
                    <VentaManager :clientes="clientes" :animales="animales" @changed="loadCatalogs" />
                </el-tab-pane>

                <el-tab-pane label="Clientes" name="clientes" lazy>
                    <CrudTable
                        endpoint="/clientes"
                        title="Cartera de clientes"
                        title-singular="cliente"
                        add-label="Nuevo cliente"
                        :columns="clienteColumns"
                        :fields="clienteFields"
                        @changed="loadCatalogs"
                    />
                </el-tab-pane>
            </el-tabs>
        </div>
    </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import CrudTable from '../components/CrudTable.vue';
import VentaManager from '../components/VentaManager.vue';
import api, { showApiError } from '../api';

const tab = ref('ventas');
const clientes = ref([]);
const animales = ref([]);

const clienteColumns = [
    { prop: 'nombre', label: 'Nombre' },
    { prop: 'telefono', label: 'Teléfono', width: 160 },
    { prop: 'direccion', label: 'Dirección' },
    { prop: 'notas', label: 'Notas' },
];

const clienteFields = [
    { prop: 'nombre', label: 'Nombre', required: true },
    { prop: 'telefono', label: 'Teléfono' },
    { prop: 'direccion', label: 'Dirección', span: 24 },
    { prop: 'notas', label: 'Notas', type: 'textarea', span: 24 },
];

async function loadCatalogs() {
    try {
        const [clientesRes, animalesRes] = await Promise.all([api.get('/clientes'), api.get('/animales')]);
        clientes.value = clientesRes.data.data;
        animales.value = animalesRes.data.data;
    } catch (error) {
        showApiError(error);
    }
}

onMounted(loadCatalogs);
</script>

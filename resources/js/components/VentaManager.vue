<template>
    <div>
        <div class="table-toolbar">
            <div class="crud-title">Ventas registradas</div>
            <div class="spacer" />
            <el-input v-model="search" placeholder="Buscar cliente o nota..." clearable class="crud-search" />
            <el-button :icon="Refresh" :loading="loading" @click="load">Actualizar</el-button>
            <el-button type="primary" :icon="Plus" @click="openCreate">Nueva venta</el-button>
        </div>

        <el-table v-loading="loading" :data="filtered" border stripe empty-text="Sin ventas registradas" style="width: 100%">
            <el-table-column label="Fecha" width="120">
                <template #default="{ row }">{{ formatDate(row.fecha) }}</template>
            </el-table-column>
            <el-table-column label="Cliente">
                <template #default="{ row }">{{ row.cliente_nombre || 'Cliente ocasional' }}</template>
            </el-table-column>
            <el-table-column prop="tipo_label" label="Tipo" width="110" />
            <el-table-column label="Estado" width="120">
                <template #default="{ row }">
                    <el-tag :type="estadoTag(row.estado).type" size="small" effect="light">
                        {{ estadoTag(row.estado).label }}
                    </el-tag>
                </template>
            </el-table-column>
            <el-table-column label="Total" width="160" align="right">
                <template #default="{ row }">
                    <span class="money">{{ formatMoney(row.total) }}</span>
                </template>
            </el-table-column>
            <el-table-column label="Acciones" width="120" align="center" fixed="right">
                <template #default="{ row }">
                    <div class="row-actions">
                        <el-button text type="primary" :icon="Edit" @click="openEdit(row)" />
                        <el-button text type="danger" :icon="Delete" @click="remove(row)" />
                    </div>
                </template>
            </el-table-column>
        </el-table>

        <el-dialog
            v-model="dialogVisible"
            :title="editingId ? 'Editar venta' : 'Nueva venta'"
            width="900px"
            append-to-body
            destroy-on-close
        >
            <el-form :model="form" label-position="top">
                <el-row :gutter="16">
                    <el-col :xs="24" :sm="12">
                        <el-form-item label="Cliente">
                            <el-select v-model="form.cliente_id" clearable filterable placeholder="Cliente ocasional" style="width: 100%">
                                <el-option v-for="c in clientes" :key="c.id" :label="c.nombre" :value="c.id" />
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :xs="24" :sm="12">
                        <el-form-item label="Fecha" required>
                            <el-date-picker v-model="form.fecha" type="date" value-format="YYYY-MM-DD" format="DD/MM/YYYY" style="width: 100%" />
                        </el-form-item>
                    </el-col>
                    <el-col :xs="24" :sm="8">
                        <el-form-item label="Tipo">
                            <el-select v-model="form.tipo" style="width: 100%">
                                <el-option label="Animal" value="animal" />
                                <el-option label="Carne" value="carne" />
                                <el-option label="Lechón" value="lechon" />
                                <el-option label="Otro" value="otro" />
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :xs="24" :sm="8">
                        <el-form-item label="Estado">
                            <el-select v-model="form.estado" style="width: 100%">
                                <el-option label="Pendiente" value="pendiente" />
                                <el-option label="Pagada" value="pagada" />
                                <el-option label="Anulada" value="anulada" />
                            </el-select>
                        </el-form-item>
                    </el-col>
                    <el-col :xs="24" :sm="8">
                        <el-form-item label="Moneda">
                            <el-input v-model="form.moneda" />
                        </el-form-item>
                    </el-col>
                    <el-col :span="24">
                        <el-form-item label="Notas">
                            <el-input v-model="form.notas" type="textarea" :rows="2" />
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>

            <div class="flex-between" style="margin: 6px 0 10px">
                <strong style="font-size: 14px; color: #14352a">Detalles de la venta</strong>
                <el-button size="small" :icon="Plus" @click="addDetalle">Añadir línea</el-button>
            </div>

            <el-table :data="detalles" border size="small" empty-text="Añada al menos una línea">
                <el-table-column label="Descripción" min-width="180">
                    <template #default="{ row }">
                        <el-input v-model="row.descripcion" size="small" placeholder="Descripción" />
                    </template>
                </el-table-column>
                <el-table-column label="Animal" width="160">
                    <template #default="{ row }">
                        <el-select v-model="row.animal_id" size="small" clearable filterable placeholder="Opcional" style="width: 100%">
                            <el-option
                                v-for="a in animales"
                                :key="a.id"
                                :label="a.identificador"
                                :value="a.id"
                            />
                        </el-select>
                    </template>
                </el-table-column>
                <el-table-column label="Cant." width="90">
                    <template #default="{ row }">
                        <el-input-number v-model="row.cantidad" :min="0" :precision="2" size="small" controls-position="right" style="width: 100%" />
                    </template>
                </el-table-column>
                <el-table-column label="Peso (kg)" width="100">
                    <template #default="{ row }">
                        <el-input-number v-model="row.peso_kg" :min="0" :precision="2" size="small" controls-position="right" style="width: 100%" />
                    </template>
                </el-table-column>
                <el-table-column label="Precio unit." width="130">
                    <template #default="{ row }">
                        <el-input-number v-model="row.precio_unitario" :min="0" :precision="2" size="small" controls-position="right" style="width: 100%" />
                    </template>
                </el-table-column>
                <el-table-column label="Subtotal" width="130" align="right">
                    <template #default="{ row }">
                        <span class="detail-subtotal">{{ formatMoney(subtotal(row), false) }}</span>
                    </template>
                </el-table-column>
                <el-table-column width="60" align="center">
                    <template #default="{ $index }">
                        <el-button text type="danger" :icon="Delete" @click="detalles.splice($index, 1)" />
                    </template>
                </el-table-column>
            </el-table>

            <div class="venta-total">
                <span>Total:</span>
                <strong>{{ formatMoney(total) }}</strong>
            </div>

            <template #footer>
                <el-button @click="dialogVisible = false">Cancelar</el-button>
                <el-button type="primary" :loading="submitting" @click="save">Guardar venta</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { Refresh, Plus, Edit, Delete } from '@element-plus/icons-vue';
import api, { showApiError } from '../api';
import { dateOnly, formatDate, formatMoney, toNumber } from '../utils/format';

const props = defineProps({
    clientes: { type: Array, default: () => [] },
    animales: { type: Array, default: () => [] },
});

const emit = defineEmits(['changed']);

const ventas = ref([]);
const loading = ref(false);
const search = ref('');
const dialogVisible = ref(false);
const submitting = ref(false);
const editingId = ref(null);
const detalles = ref([]);

const form = reactive({
    cliente_id: null,
    fecha: dateOnly(new Date().toISOString()),
    tipo: 'animal',
    estado: 'pagada',
    moneda: 'CUP',
    notas: '',
});

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return ventas.value;
    return ventas.value.filter((v) =>
        `${v.cliente_nombre || ''} ${v.notas || ''}`.toLowerCase().includes(q)
    );
});

const total = computed(() => detalles.value.reduce((sum, d) => sum + subtotal(d), 0));

function subtotal(row) {
    return Math.round(toNumber(row.cantidad) * toNumber(row.precio_unitario) * 100) / 100;
}

function estadoTag(estado) {
    return {
        pagada: { label: 'Pagada', type: 'success' },
        pendiente: { label: 'Pendiente', type: 'warning' },
        anulada: { label: 'Anulada', type: 'info' },
    }[estado] || { label: estado, type: 'info' };
}

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/ventas');
        ventas.value = data.data;
    } catch (error) {
        showApiError(error);
    } finally {
        loading.value = false;
    }
}

function addDetalle() {
    detalles.value.push({ descripcion: '', animal_id: null, cantidad: 1, peso_kg: null, precio_unitario: 0 });
}

function openCreate() {
    editingId.value = null;
    Object.assign(form, {
        cliente_id: null,
        fecha: dateOnly(new Date().toISOString()),
        tipo: 'animal',
        estado: 'pagada',
        moneda: 'CUP',
        notas: '',
    });
    detalles.value = [{ descripcion: '', animal_id: null, cantidad: 1, peso_kg: null, precio_unitario: 0 }];
    dialogVisible.value = true;
}

function openEdit(row) {
    editingId.value = row.id;
    Object.assign(form, {
        cliente_id: row.cliente_id ?? null,
        fecha: dateOnly(row.fecha),
        tipo: row.tipo,
        estado: row.estado,
        moneda: row.moneda || 'CUP',
        notas: row.notas || '',
    });
    detalles.value = (row.detalles || []).map((d) => ({
        descripcion: d.descripcion,
        animal_id: d.animal_id ?? null,
        cantidad: toNumber(d.cantidad),
        peso_kg: d.peso_kg === null || d.peso_kg === undefined ? null : toNumber(d.peso_kg),
        precio_unitario: toNumber(d.precio_unitario),
    }));
    dialogVisible.value = true;
}

async function save() {
    if (!form.fecha) {
        ElMessage.warning('Indique la fecha de la venta');
        return;
    }
    if (!detalles.value.length || detalles.value.some((d) => !d.descripcion)) {
        ElMessage.warning('Cada línea necesita una descripción');
        return;
    }

    submitting.value = true;
    try {
        const payload = {
            cliente_id: form.cliente_id || null,
            fecha: form.fecha,
            tipo: form.tipo,
            estado: form.estado,
            moneda: form.moneda || 'CUP',
            notas: form.notas || null,
            detalles: detalles.value.map((d) => ({
                animal_id: d.animal_id || null,
                descripcion: d.descripcion,
                cantidad: toNumber(d.cantidad),
                peso_kg: d.peso_kg === null || d.peso_kg === '' ? null : toNumber(d.peso_kg),
                precio_unitario: toNumber(d.precio_unitario),
            })),
        };

        if (editingId.value) {
            await api.put(`/ventas/${editingId.value}`, payload);
            ElMessage.success('Venta actualizada');
        } else {
            await api.post('/ventas', payload);
            ElMessage.success('Venta registrada');
        }
        dialogVisible.value = false;
        await load();
        emit('changed');
    } catch (error) {
        showApiError(error);
    } finally {
        submitting.value = false;
    }
}

async function remove(row) {
    try {
        await ElMessageBox.confirm('¿Eliminar esta venta y sus detalles?', 'Confirmar eliminación', {
            type: 'warning',
            confirmButtonText: 'Eliminar',
            cancelButtonText: 'Cancelar',
        });
    } catch (error) {
        return;
    }

    try {
        await api.delete(`/ventas/${row.id}`);
        ElMessage.success('Venta eliminada');
        await load();
        emit('changed');
    } catch (error) {
        showApiError(error);
    }
}

onMounted(load);

defineExpose({ load });
</script>

<style scoped>
.crud-title {
    font-size: 15px;
    font-weight: 600;
    color: #14352a;
}

.crud-search {
    width: 240px;
}

.venta-total {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    margin-top: 14px;
    font-size: 16px;
    color: #14352a;
}

.venta-total strong {
    font-size: 20px;
    font-variant-numeric: tabular-nums;
}

.row-actions {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 2px;
}

.row-actions :deep(.el-button) {
    margin-left: 0;
}

@media (max-width: 640px) {
    .crud-title {
        width: 100%;
    }

    .crud-search {
        width: 100%;
    }

    .table-toolbar .spacer {
        display: none;
    }

    .table-toolbar :deep(.el-button) {
        flex: 1;
        margin-left: 0;
    }
}
</style>

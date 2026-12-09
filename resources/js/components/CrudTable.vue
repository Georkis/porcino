<template>
    <div class="crud-table">
        <div class="table-toolbar">
            <div v-if="title" class="crud-title">{{ title }}</div>
            <div class="spacer" />
            <el-input
                v-if="searchable"
                v-model="search"
                placeholder="Buscar..."
                clearable
                class="crud-search"
                :prefix-icon="Search"
            />
            <el-button :icon="Refresh" @click="load" :loading="loading">Actualizar</el-button>
            <el-button type="primary" :icon="Plus" @click="openCreate">
                {{ addLabel }}
            </el-button>
        </div>

        <el-table
            v-loading="loading"
            :data="filteredRows"
            border
            stripe
            :empty-text="emptyText"
            style="width: 100%"
        >
            <el-table-column
                v-for="col in columns"
                :key="col.prop"
                :prop="col.prop"
                :label="col.label"
                :width="col.width"
                :min-width="col.minWidth || 110"
                :align="col.align || 'left'"
            >
                <template #default="scope">
                    <span v-if="col.type === 'money'" class="money">
                        {{ formatMoney(scope.row[col.prop]) }}
                    </span>
                    <span v-else-if="col.type === 'date'">{{ formatDate(scope.row[col.prop]) }}</span>
                    <el-tag
                        v-else-if="col.type === 'tag'"
                        :type="tagInfo(col, scope.row[col.prop]).type"
                        size="small"
                        effect="light"
                    >
                        {{ tagInfo(col, scope.row[col.prop]).label }}
                    </el-tag>
                    <el-tag
                        v-else-if="col.type === 'bool'"
                        :type="scope.row[col.prop] ? 'success' : 'info'"
                        size="small"
                        effect="light"
                    >
                        {{ scope.row[col.prop] ? 'Sí' : 'No' }}
                    </el-tag>
                    <template v-else-if="col.format">
                        <span>{{ col.format(scope.row[col.prop], scope.row) }}</span>
                    </template>
                    <span v-else-if="scope.row[col.prop] !== null && scope.row[col.prop] !== '' && scope.row[col.prop] !== undefined">
                        {{ scope.row[col.prop] }}
                    </span>
                    <span v-else class="muted">—</span>
                </template>
            </el-table-column>

            <el-table-column label="Acciones" width="120" align="center" fixed="right">
                <template #default="scope">
                    <div class="row-actions">
                        <el-button text type="primary" :icon="Edit" @click="openEdit(scope.row)" />
                        <el-button
                            v-if="canDelete"
                            text
                            type="danger"
                            :icon="Delete"
                            @click="remove(scope.row)"
                        />
                    </div>
                </template>
            </el-table-column>
        </el-table>

        <el-dialog
            v-model="dialogVisible"
            :title="editingId ? `Editar ${titleSingular}` : `Nuevo ${titleSingular}`"
            :width="formWidth"
            destroy-on-close
            append-to-body
        >
            <el-form ref="formRef" :model="form" :rules="formRules" label-position="top">
                <el-row :gutter="16">
                    <el-col v-for="field in fields" :key="field.prop" :xs="24" :sm="field.span || 12">
                        <el-form-item :label="field.label" :prop="field.prop">
                            <el-input
                                v-if="!field.type || field.type === 'input'"
                                v-model="form[field.prop]"
                                :placeholder="field.placeholder"
                                clearable
                            />
                            <el-input
                                v-else-if="field.type === 'textarea'"
                                v-model="form[field.prop]"
                                type="textarea"
                                :rows="field.rows || 3"
                                :placeholder="field.placeholder"
                            />
                            <el-input-number
                                v-else-if="field.type === 'number' || field.type === 'money'"
                                v-model="form[field.prop]"
                                :min="field.min ?? 0"
                                :max="field.max"
                                :step="field.step || (field.type === 'money' ? 1 : 1)"
                                :precision="field.type === 'money' ? 2 : (field.precision ?? 0)"
                                controls-position="right"
                                style="width: 100%"
                            />
                            <el-date-picker
                                v-else-if="field.type === 'date'"
                                v-model="form[field.prop]"
                                type="date"
                                value-format="YYYY-MM-DD"
                                format="DD/MM/YYYY"
                                :placeholder="field.placeholder || 'Seleccione una fecha'"
                                style="width: 100%"
                            />
                            <el-select
                                v-else-if="field.type === 'select'"
                                v-model="form[field.prop]"
                                :placeholder="field.placeholder || 'Seleccione'"
                                clearable
                                filterable
                                style="width: 100%"
                            >
                                <el-option
                                    v-for="opt in resolveOptions(field)"
                                    :key="opt.value"
                                    :label="opt.label"
                                    :value="opt.value"
                                />
                            </el-select>
                            <el-switch
                                v-else-if="field.type === 'switch'"
                                v-model="form[field.prop]"
                            />
                        </el-form-item>
                    </el-col>
                </el-row>
            </el-form>

            <template #footer>
                <el-button @click="dialogVisible = false">Cancelar</el-button>
                <el-button type="primary" :loading="submitting" @click="submit">Guardar</el-button>
            </template>
        </el-dialog>
    </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { Search, Refresh, Plus, Edit, Delete } from '@element-plus/icons-vue';
import api, { showApiError } from '../api';
import { dateOnly, formatDate, formatMoney, toNumber } from '../utils/format';

const props = defineProps({
    endpoint: { type: String, required: true },
    columns: { type: Array, default: () => [] },
    fields: { type: Array, default: () => [] },
    options: { type: Object, default: () => ({}) },
    title: { type: String, default: '' },
    titleSingular: { type: String, default: 'registro' },
    addLabel: { type: String, default: 'Nuevo registro' },
    defaults: { type: Object, default: () => ({}) },
    rowKey: { type: String, default: 'id' },
    formWidth: { type: String, default: '680px' },
    searchable: { type: Boolean, default: true },
    canDelete: { type: Boolean, default: true },
    emptyText: { type: String, default: 'Sin registros' },
});

const emit = defineEmits(['saved', 'changed']);

const rows = ref([]);
const loading = ref(false);
const search = ref('');
const dialogVisible = ref(false);
const submitting = ref(false);
const editingId = ref(null);
const formRef = ref();
const form = ref({});

const filteredRows = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return rows.value;
    return rows.value.filter((row) =>
        props.columns.some((col) => String(row[col.prop] ?? '').toLowerCase().includes(q))
    );
});

const formRules = computed(() => {
    const rules = {};
    props.fields.forEach((field) => {
        if (field.required) {
            rules[field.prop] = [
                {
                    required: true,
                    message: field.requiredMessage || `El campo ${field.label} es obligatorio`,
                    trigger: field.type === 'select' ? 'change' : 'blur',
                },
            ];
        }
    });
    return rules;
});

function normalizeOptions(list) {
    return (list || []).map((opt) => {
        if (opt && typeof opt === 'object' && 'value' in opt) return opt;
        return { label: String(opt), value: opt };
    });
}

function resolveOptions(field) {
    if (field.options) return normalizeOptions(field.options);
    if (field.optionsKey) return normalizeOptions(props.options[field.optionsKey]);
    return [];
}

function tagInfo(col, value) {
    if (value === null || value === undefined || value === '') {
        return { label: '—', type: 'info' };
    }
    const map = col.tagMap || {};
    const entry = typeof map === 'function' ? map(value) : map[value];
    if (!entry) return { label: value, type: 'info' };
    if (typeof entry === 'string') return { label: entry, type: 'info' };
    return { label: entry.label ?? value, type: entry.type ?? 'info' };
}

function defaultValue(field) {
    if (field.default !== undefined) return field.default;
    if (props.defaults[field.prop] !== undefined) return props.defaults[field.prop];
    if (field.type === 'switch') return false;
    if (field.type === 'number' || field.type === 'money') return null;
    return '';
}

function emptyForm() {
    const data = {};
    props.fields.forEach((field) => {
        data[field.prop] = defaultValue(field);
    });
    return data;
}

function normalizeForForm(row) {
    const data = {};
    props.fields.forEach((field) => {
        let value = row[field.prop];
        if (field.type === 'date') value = dateOnly(value);
        if (field.type === 'number' || field.type === 'money') value = value === null || value === undefined || value === '' ? null : toNumber(value);
        if (field.type === 'switch') value = Boolean(value);
        data[field.prop] = value ?? (field.type === 'switch' ? false : '');
        if (data[field.prop] === null) data[field.prop] = field.type === 'switch' ? false : '';
    });
    return data;
}

function buildPayload() {
    const payload = {};
    props.fields.forEach((field) => {
        let value = form.value[field.prop];
        if (value === '' || value === undefined) value = null;
        if (field.type === 'number' || field.type === 'money') {
            value = value === null ? null : Number(value);
        }
        if (field.type === 'switch') value = Boolean(value);
        payload[field.prop] = value;
    });
    return payload;
}

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get(props.endpoint);
        rows.value = data.data ?? data;
    } catch (error) {
        showApiError(error);
    } finally {
        loading.value = false;
    }
}

function openCreate() {
    editingId.value = null;
    form.value = emptyForm();
    dialogVisible.value = true;
}

function openEdit(row) {
    editingId.value = row[props.rowKey];
    form.value = normalizeForForm(row);
    dialogVisible.value = true;
}

async function submit() {
    const valid = await formRef.value?.validate().catch(() => false);
    if (!valid) return;

    submitting.value = true;
    try {
        const payload = buildPayload();
        if (editingId.value) {
            await api.put(`${props.endpoint}/${editingId.value}`, payload);
            ElMessage.success('Registro actualizado');
        } else {
            await api.post(props.endpoint, payload);
            ElMessage.success('Registro creado');
        }
        dialogVisible.value = false;
        await load();
        emit('saved');
        emit('changed');
    } catch (error) {
        showApiError(error);
    } finally {
        submitting.value = false;
    }
}

async function remove(row) {
    try {
        await ElMessageBox.confirm('¿Seguro que desea eliminar este registro?', 'Confirmar eliminación', {
            type: 'warning',
            confirmButtonText: 'Eliminar',
            cancelButtonText: 'Cancelar',
        });
    } catch (error) {
        return;
    }

    try {
        await api.delete(`${props.endpoint}/${row[props.rowKey]}`);
        ElMessage.success('Registro eliminado');
        await load();
        emit('changed');
    } catch (error) {
        showApiError(error);
    }
}

onMounted(load);

defineExpose({ load, openCreate });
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

.muted {
    color: #b0b7bd;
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

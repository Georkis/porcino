<template>
    <div class="login-page">
        <div class="login-panel">
            <div class="login-brand">
                <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 9a7 7 0 0 1 14 0v3a5 5 0 0 1-5 5h-4a5 5 0 0 1-5-5z" />
                    <circle cx="9.5" cy="10" r="1" />
                    <circle cx="14.5" cy="10" r="1" />
                    <path d="M10 14h4" />
                    <path d="M7 9 4 7" />
                    <path d="M17 9l3-2" />
                    <path d="M12 17v3" />
                </svg>
                <div>
                    <h1>Granja Porcina</h1>
                    <span>Administración integral de la explotación</span>
                </div>
            </div>

            <el-form ref="formRef" :model="form" :rules="rules" label-position="top" @submit.prevent="onSubmit">
                <el-form-item label="Correo electrónico" prop="email">
                    <el-input v-model="form.email" size="large" placeholder="admin@granja.test" autocomplete="username">
                        <template #prefix><el-icon><Message /></el-icon></template>
                    </el-input>
                </el-form-item>
                <el-form-item label="Contraseña" prop="password">
                    <el-input
                        v-model="form.password"
                        size="large"
                        type="password"
                        show-password
                        placeholder="••••••••"
                        autocomplete="current-password"
                        @keyup.enter="onSubmit"
                    >
                        <template #prefix><el-icon><Lock /></el-icon></template>
                    </el-input>
                </el-form-item>

                <el-button type="primary" size="large" class="login-btn" :loading="auth.loading" @click="onSubmit">
                    Iniciar sesión
                </el-button>
            </el-form>

            <el-alert
                class="login-hint"
                type="info"
                :closable="false"
                show-icon
                title="Acceso de demostración"
                description="Correo: admin@granja.test · Contraseña: password"
            />
        </div>

        <footer class="login-footer">
            <span class="currency-badge">$ CUP</span>
            <span>Moneda principal · Pesos cubanos</span>
        </footer>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { ElMessage } from 'element-plus';
import { useAuthStore } from '../stores/auth';
import { showApiError } from '../api';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const formRef = ref();
const form = reactive({
    email: 'admin@granja.test',
    password: 'password',
});

const rules = {
    email: [
        { required: true, message: 'Ingrese su correo', trigger: 'blur' },
        { type: 'email', message: 'Correo no válido', trigger: 'blur' },
    ],
    password: [{ required: true, message: 'Ingrese su contraseña', trigger: 'blur' }],
};

async function onSubmit() {
    const valid = await formRef.value?.validate().catch(() => false);
    if (!valid) return;

    try {
        await auth.login({ email: form.email, password: form.password });
        ElMessage.success('Bienvenido a Granja Porcina');
        router.push(route.query.redirect || { name: 'dashboard' });
    } catch (error) {
        showApiError(error);
    }
}
</script>

<style scoped>
.login-page {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 22px;
    padding: 24px;
    background:
        radial-gradient(circle at 15% 20%, rgba(47, 133, 90, 0.18), transparent 42%),
        radial-gradient(circle at 85% 80%, rgba(47, 133, 90, 0.12), transparent 45%),
        #f4f6f5;
}

.login-panel {
    width: 100%;
    max-width: 420px;
    background: #fff;
    border-radius: 18px;
    padding: 32px;
    box-shadow: 0 24px 60px rgba(15, 61, 44, 0.14);
    border: 1px solid #e8eeea;
}

.login-brand {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 26px;
    color: #2f855a;
}

.login-brand svg {
    background: #e3f1e8;
    border-radius: 14px;
    padding: 8px;
    width: 54px;
    height: 54px;
}

.login-brand h1 {
    margin: 0;
    font-size: 22px;
    color: #14352a;
}

.login-brand span {
    font-size: 12px;
    color: #6b7280;
}

.login-btn {
    width: 100%;
    margin-top: 6px;
}

.login-hint {
    margin-top: 22px;
}

.login-footer {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #6b7280;
    font-size: 12px;
}

@media (max-width: 480px) {
    .login-page {
        padding: 16px;
    }

    .login-panel {
        padding: 22px;
        border-radius: 14px;
    }

    .login-brand h1 {
        font-size: 19px;
    }
}
</style>

<template>
    <el-container class="layout">
        <div v-if="isMobile && mobileOpen" class="sidebar-backdrop" @click="mobileOpen = false" />

        <el-aside
            class="sidebar"
            :class="{ 'is-mobile': isMobile, 'is-open': mobileOpen }"
            :width="collapsed && !isMobile ? '68px' : '236px'"
        >
            <div class="brand" :class="{ collapsed: collapsed && !isMobile }">
                <div class="brand-logo">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 9a7 7 0 0 1 14 0v3a5 5 0 0 1-5 5h-4a5 5 0 0 1-5-5z" />
                        <circle cx="9.5" cy="10" r="1" />
                        <circle cx="14.5" cy="10" r="1" />
                        <path d="M10 14h4" />
                        <path d="M7 9 4 7" />
                        <path d="M17 9l3-2" />
                        <path d="M12 17v3" />
                    </svg>
                </div>
                <div v-show="!collapsed || isMobile" class="brand-text">
                    <strong>Granja Porcina</strong>
                    <span>Administración integral</span>
                </div>
            </div>

            <el-menu
                :default-active="activeMenu"
                class="sidebar-menu"
                :collapse="collapsed && !isMobile"
                :collapse-transition="false"
                router
                @select="mobileOpen = false"
            >
                <el-menu-item v-for="item in menu" :key="item.path" :index="item.path">
                    <el-icon><component :is="item.icon" /></el-icon>
                    <template #title>{{ item.label }}</template>
                </el-menu-item>
            </el-menu>

            <div v-show="!collapsed || isMobile" class="sidebar-footer">
                <span class="currency-badge">$ CUP</span>
                <small>Moneda principal</small>
            </div>
        </el-aside>

        <el-container class="main-wrap">
            <el-header class="topbar">
                <div class="topbar-left">
                    <el-button text circle @click="toggleSidebar">
                        <el-icon :size="20"><component :is="collapsed && !isMobile ? 'Expand' : 'Fold'" /></el-icon>
                    </el-button>
                    <div class="topbar-title">
                        <span class="crumb">Granja Porcina</span>
                        <h2>{{ pageTitle }}</h2>
                    </div>
                </div>

                <div class="topbar-right">
                    <el-dropdown trigger="click" @command="onCommand">
                        <span class="user-chip">
                            <el-avatar :size="32" class="user-avatar">
                                {{ inicial }}
                            </el-avatar>
                            <span class="user-name">{{ auth.nombreUsuario }}</span>
                            <el-icon><ArrowDown /></el-icon>
                        </span>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item disabled>{{ auth.user?.email }}</el-dropdown-item>
                                <el-dropdown-item command="logout" divided>
                                    <el-icon><SwitchButton /></el-icon> Cerrar sesión
                                </el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                </div>
            </el-header>

            <el-main class="content">
                <router-view v-slot="{ Component }">
                    <transition name="fade" mode="out-in">
                        <component :is="Component" />
                    </transition>
                </router-view>
            </el-main>
        </el-container>
    </el-container>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ElMessage } from 'element-plus';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const collapsed = ref(false);
const isMobile = ref(typeof window !== 'undefined' && window.innerWidth < 900);
const mobileOpen = ref(false);
let mediaQuery;

const menu = [
    { path: '/dashboard', label: 'Panel', icon: 'Odometer' },
    { path: '/animales', label: 'Animales', icon: 'Management' },
    { path: '/reproduccion', label: 'Reproducción', icon: 'Connection' },
    { path: '/crianza', label: 'Crianza', icon: 'Box' },
    { path: '/comercializacion', label: 'Comercialización', icon: 'ShoppingCart' },
    { path: '/economia', label: 'Economía', icon: 'Money' },
    { path: '/costos', label: 'Costos', icon: 'TrendCharts' },
    { path: '/reportes', label: 'Reportes', icon: 'DataLine' },
    { path: '/catalogos', label: 'Catálogos', icon: 'Setting' },
];

const activeMenu = computed(() => route.path);
const pageTitle = computed(() => route.meta.title || 'Panel de control');
const inicial = computed(() => (auth.nombreUsuario || 'U').charAt(0).toUpperCase());

function toggleSidebar() {
    if (isMobile.value) {
        mobileOpen.value = !mobileOpen.value;
    } else {
        collapsed.value = !collapsed.value;
    }
}

function onCommand(command) {
    if (command === 'logout') {
        auth.logout().finally(() => {
            ElMessage.success('Sesión cerrada');
            router.push({ name: 'login' });
        });
    }
}

watch(
    () => route.path,
    () => {
        mobileOpen.value = false;
    }
);

function applyMediaQuery() {
    isMobile.value = mediaQuery.matches;
    mobileOpen.value = false;
    if (!isMobile.value) collapsed.value = false;
}

onMounted(() => {
    mediaQuery = window.matchMedia('(max-width: 899px)');
    applyMediaQuery();
    mediaQuery.addEventListener('change', applyMediaQuery);
});

onBeforeUnmount(() => {
    mediaQuery?.removeEventListener('change', applyMediaQuery);
});
</script>

<style scoped>
.layout {
    height: 100vh;
    overflow: hidden;
}

.sidebar {
    background: var(--granja-sidebar);
    display: flex;
    flex-direction: column;
    transition: width 0.2s ease;
    overflow: hidden;
}

.sidebar.is-mobile {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    z-index: 2001;
    transform: translateX(-100%);
    transition: transform 0.25s ease;
}

.sidebar.is-mobile.is-open {
    transform: translateX(0);
    box-shadow: 0 0 44px rgba(0, 0, 0, 0.4);
}

.sidebar-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    z-index: 2000;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 16px;
    color: #eaf6ef;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.brand.collapsed {
    justify-content: center;
    padding: 18px 8px;
}

.brand-logo {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.12);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.2;
}

.brand-text strong {
    font-size: 15px;
}

.brand-text span {
    font-size: 11px;
    color: #a9c9b6;
}

.sidebar-menu {
    border-right: none;
    background: transparent;
    flex: 1;
    padding-top: 10px;
    --el-menu-bg-color: transparent;
    --el-menu-text-color: #c8ddcf;
    --el-menu-hover-bg-color: rgba(255, 255, 255, 0.08);
    --el-menu-active-color: #ffffff;
}

.sidebar-menu :deep(.el-menu-item) {
    margin: 2px 10px;
    border-radius: 10px;
    height: 46px;
}

.sidebar-menu :deep(.el-menu-item.is-active) {
    background: var(--granja-sidebar-active);
    color: #fff;
    font-weight: 600;
}

.sidebar-footer {
    padding: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    flex-direction: column;
    gap: 6px;
    color: #a9c9b6;
}

.main-wrap {
    overflow: hidden;
}

.topbar {
    background: #fff;
    border-bottom: 1px solid #e8eeea;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    height: 68px;
}

.topbar-left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.topbar-title .crumb {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #9ca3af;
}

.topbar-title h2 {
    margin: 2px 0 0;
    font-size: 18px;
    color: #14352a;
}

.topbar-right {
    display: flex;
    align-items: center;
    gap: 16px;
}

.user-chip {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    padding: 4px 10px 4px 4px;
    border-radius: 999px;
    transition: background 0.15s ease;
}

.user-chip:hover {
    background: #f1f5f2;
}

.user-avatar {
    background: var(--el-color-primary);
    color: #fff;
    font-weight: 600;
}

.user-name {
    font-size: 14px;
    font-weight: 500;
    color: #374151;
}

.content {
    padding: 22px;
    overflow-y: auto;
    background: var(--granja-bg);
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.18s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

@media (max-width: 768px) {
    .user-name {
        display: none;
    }

    .topbar {
        height: 60px;
        padding: 0 12px;
    }

    .topbar-title h2 {
        font-size: 16px;
    }

    .topbar-title .crumb {
        font-size: 10px;
    }

    .content {
        padding: 14px;
    }
}

@media (max-width: 480px) {
    .topbar-title .crumb {
        display: none;
    }

    .topbar-left {
        gap: 6px;
    }

    .content {
        padding: 10px;
    }
}
</style>

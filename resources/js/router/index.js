import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const MainLayout = () => import('../layouts/MainLayout.vue');

const routes = [
    {
        path: '/login',
        name: 'login',
        component: () => import('../views/Login.vue'),
        meta: { title: 'Iniciar sesión' },
    },
    {
        path: '/',
        component: MainLayout,
        meta: { requiresAuth: true },
        children: [
            { path: '', redirect: { name: 'dashboard' } },
            {
                path: 'dashboard',
                name: 'dashboard',
                component: () => import('../views/Dashboard.vue'),
                meta: { title: 'Panel de control' },
            },
            {
                path: 'animales',
                name: 'animales',
                component: () => import('../views/Animales.vue'),
                meta: { title: 'Animales' },
            },
            {
                path: 'reproduccion',
                name: 'reproduccion',
                component: () => import('../views/Reproduccion.vue'),
                meta: { title: 'Reproducción' },
            },
            {
                path: 'crianza',
                name: 'crianza',
                component: () => import('../views/Crianza.vue'),
                meta: { title: 'Crianza' },
            },
            {
                path: 'comercializacion',
                name: 'comercializacion',
                component: () => import('../views/Comercializacion.vue'),
                meta: { title: 'Comercialización' },
            },
            {
                path: 'economia',
                name: 'economia',
                component: () => import('../views/Economia.vue'),
                meta: { title: 'Economía' },
            },
            {
                path: 'costos',
                name: 'costos',
                component: () => import('../views/Costos.vue'),
                meta: { title: 'Costos y rentabilidad' },
            },
            {
                path: 'reportes',
                name: 'reportes',
                component: () => import('../views/Reportes.vue'),
                meta: { title: 'Reportes' },
            },
            {
                path: 'catalogos',
                name: 'catalogos',
                component: () => import('../views/Catalogos.vue'),
                meta: { title: 'Catálogos' },
            },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'dashboard' } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (auth.isAuthenticated && !auth.user) {
        try {
            await auth.fetchUser();
        } catch (error) {
            await auth.logout();
            return { name: 'login' };
        }
    }

    if (to.name === 'login' && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    return true;
});

router.afterEach((to) => {
    const base = 'Granja Porcina';
    document.title = to.meta.title ? `${to.meta.title} · ${base}` : base;
});

export default router;

import axios from 'axios';
import { ElMessage } from 'element-plus';

export const TOKEN_KEY = 'granja_token';

const api = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem(TOKEN_KEY);
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401 && !error.config?.url?.includes('/login')) {
            localStorage.removeItem(TOKEN_KEY);
            if (window.location.pathname !== '/login') {
                window.location.assign('/login');
            }
        }
        return Promise.reject(error);
    }
);

export function showApiError(error) {
    const response = error?.response;
    if (response?.status === 422 && response.data?.errors) {
        const first = Object.values(response.data.errors)[0];
        ElMessage.error(Array.isArray(first) ? first[0] : String(first));
        return;
    }
    ElMessage.error(response?.data?.message || 'Ocurrió un error inesperado.');
}

export default api;

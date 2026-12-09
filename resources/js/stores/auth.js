import { defineStore } from 'pinia';
import api, { TOKEN_KEY } from '../api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: localStorage.getItem(TOKEN_KEY) || null,
        user: null,
        loading: false,
    }),
    getters: {
        isAuthenticated: (state) => Boolean(state.token),
        nombreUsuario: (state) => state.user?.name || 'Usuario',
    },
    actions: {
        async login(credentials) {
            this.loading = true;
            try {
                const { data } = await api.post('/login', credentials);
                this.token = data.token;
                this.user = data.user;
                localStorage.setItem(TOKEN_KEY, data.token);
                return data;
            } finally {
                this.loading = false;
            }
        },
        async fetchUser() {
            if (!this.token) return null;
            const { data } = await api.get('/me');
            this.user = data.user;
            return this.user;
        },
        async logout() {
            try {
                if (this.token) await api.post('/logout');
            } catch (error) {
                // Ignoramos errores de cierre de sesión.
            } finally {
                this.token = null;
                this.user = null;
                localStorage.removeItem(TOKEN_KEY);
            }
        },
    },
});

import { defineStore } from 'pinia'
import api, { TOKEN_KEY } from '../lib/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem(TOKEN_KEY),
    loading: false,
  }),

  getters: {
    isLoggedIn: (state) => Boolean(state.token),
    isOwner: (state) => state.user?.role === 'owner',
  },

  actions: {
    async login(email, password) {
      const { data } = await api.post('/login', { email, password })

      if (data.user.role !== 'owner') {
        throw new Error('Halaman ini hanya untuk pemilik lapangan.')
      }

      this.token = data.token
      this.user = data.user
      localStorage.setItem(TOKEN_KEY, data.token)
    },

    async fetchUser() {
      if (!this.token) return

      this.loading = true

      try {
        const { data } = await api.get('/me')
        this.user = data.user
      } finally {
        this.loading = false
      }
    },

    async logout() {
      try {
        await api.post('/logout')
      } catch {
        // Token mungkin sudah tidak berlaku; tetap bersihkan sisi web.
      }

      this.token = null
      this.user = null
      localStorage.removeItem(TOKEN_KEY)
    },
  },
})
import axios from 'axios'

export const TOKEN_KEY = 'lapangku_token'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    // Token tidak berlaku lagi: bersihkan dan kembali ke halaman masuk.
    if (error.response?.status === 401) {
      localStorage.removeItem(TOKEN_KEY)

      if (window.location.pathname !== '/masuk') {
        window.location.href = '/masuk'
      }
    }

    return Promise.reject(error)
  },
)

/** Ambil pesan kesalahan yang layak ditampilkan ke pengguna. */
export function errorMessage(error, fallback = 'Terjadi kesalahan. Coba lagi.') {
  const data = error.response?.data

  if (data?.errors) {
    return Object.values(data.errors).flat()[0] ?? fallback
  }

  return data?.message ?? fallback
}

export default api
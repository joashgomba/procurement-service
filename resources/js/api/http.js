import axios from 'axios'

export const http = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  headers: { 'X-Requested-With': 'XMLHttpRequest' },
})

http.interceptors.request.use((config) => {
  const payloadB64 = localStorage.getItem('auth_payload_b64')
  if (payloadB64) config.headers['X-Auth-Payload'] = payloadB64

  const token = localStorage.getItem('access_token')
  if (token) config.headers['Authorization'] = `Bearer ${token}`

  return config
})

http.interceptors.response.use(
  (r) => r,
  (err) => {
    if (err?.response?.status === 401) {
      // keep UI usable in local dev
      console.warn('Unauthenticated API call. Visit /dev/login or /auth/consume.')
    }
    return Promise.reject(err)
  },
)

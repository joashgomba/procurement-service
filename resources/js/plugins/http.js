import axios from 'axios'

export const http = axios.create({
  baseURL: '/api/v1',
  withCredentials: true,
  headers: { Accept: 'application/json' },
})

http.interceptors.response.use(
  (r) => r,
  (err) => {
    const status = err?.response?.status
    const msg = err?.response?.data?.message || ''
    if (status === 401 && msg.includes('Tenant not resolved')) {
      window.location.href = '/dev/login'
    }
    return Promise.reject(err)
  }
)
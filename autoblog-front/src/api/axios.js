import axios from 'axios'
import { useAuth } from '../composables/auth'

const api = axios.create({
    baseURL: 'http://127.0.0.1:8000/api'
})

api.interceptors.request.use((config) => {
    const { token } = useAuth()

    if (token.value) {
        config.headers.Authorization = `Bearer ${token.value}`
    }

    return config
})

export default api
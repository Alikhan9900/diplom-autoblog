import { computed, ref } from 'vue'

const token = ref(localStorage.getItem('token') || '')
const user = ref(null)

function setToken(newToken) {
    token.value = newToken || ''

    if (newToken) {
        localStorage.setItem('token', newToken)
    } else {
        localStorage.removeItem('token')
    }
}

function clearToken() {
    token.value = ''
    user.value = null
    localStorage.removeItem('token')
}

function setUser(newUser) {
    user.value = newUser || null
}

const isAuthenticated = computed(() => !!token.value)
const isAdmin = computed(() => user.value?.roles?.includes('ROLE_ADMIN'))

export function useAuth() {
    return {
        token,
        user,
        isAuthenticated,
        isAdmin,
        setToken,
        clearToken,
        setUser
    }
}
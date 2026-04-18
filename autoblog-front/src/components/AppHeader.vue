<template>
  <header class="header">
    <div class="header-inner">
      <router-link to="/" class="logo">Автоблог</router-link>

      <nav class="nav">
        <router-link to="/">Головна</router-link>

        <template v-if="isAuthenticated">
          <router-link to="/create-post">Створити пост</router-link>
          <router-link to="/my-posts">Мої пости</router-link>
          <router-link to="/profile">Профіль</router-link>

          <router-link v-if="isAdmin" to="/admin/categories">
            Категорії
          </router-link>

          <button @click="logout" class="logout-btn">Вийти</button>
        </template>

        <template v-else>
          <router-link to="/register">Реєстрація</router-link>
          <router-link to="/login">Логін</router-link>
        </template>
      </nav>
    </div>
  </header>
</template>

<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api/axios'
import { useAuth } from '../composables/auth'

const router = useRouter()
const { isAuthenticated, isAdmin, clearToken, setUser } = useAuth()

async function fetchUser() {
  if (!isAuthenticated.value) {
    setUser(null)
    return
  }

  try {
    const response = await api.get('/me')
    setUser(response.data)
  } catch (error) {
    clearToken()
    setUser(null)
  }
}

function logout() {
  clearToken()
  router.push('/login')
}

onMounted(async () => {
  await fetchUser()
})
</script>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 1000;
  background: #111827;
  color: white;
  padding: 16px 20px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
}

.header-inner {
  max-width: 1100px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  gap: 20px;
  align-items: center;
}

.logo {
  font-size: 24px;
  font-weight: bold;
}

.nav {
  display: flex;
  gap: 16px;
  align-items: center;
  flex-wrap: wrap;
}

.nav a.router-link-active {
  font-weight: bold;
  color: #93c5fd;
}

.logout-btn {
  border: none;
  background: #ef4444;
  color: white;
  padding: 8px 12px;
  border-radius: 6px;
}
</style>
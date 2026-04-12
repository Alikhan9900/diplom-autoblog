<template>
  <header class="header">
    <div class="header-inner">
      <router-link to="/" class="logo">Автоблог</router-link>

      <nav class="nav">
        <router-link to="/">Головна</router-link>

        <template v-if="hasToken">
          <router-link to="/create-post">Створити пост</router-link>
          <router-link to="/profile">Профіль</router-link>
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
import { computed, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()
const token = ref('')

function updateToken() {
  token.value = localStorage.getItem('token') || ''
}

const hasToken = computed(() => !!token.value)

function logout() {
  localStorage.removeItem('token')
  updateToken()
  router.push('/login')
}

onMounted(() => {
  updateToken()
  window.addEventListener('storage', updateToken)
})
</script>

<style scoped>
.header {
  background: #111827;
  color: white;
  padding: 16px 20px;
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

.logout-btn {
  border: none;
  background: #ef4444;
  color: white;
  padding: 8px 12px;
  border-radius: 6px;
}
</style>
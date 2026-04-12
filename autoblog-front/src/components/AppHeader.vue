<template>
  <header class="header">
    <div class="header-inner">
      <router-link to="/" class="logo">Автоблог</router-link>

      <nav class="nav">
        <router-link to="/">Головна</router-link>
        <router-link to="/register">Реєстрація</router-link>
        <router-link to="/login">Логін</router-link>
        <router-link to="/profile">Профіль</router-link>

        <button v-if="token" @click="logout" class="logout-btn">
          Вийти
        </button>
      </nav>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'

const router = useRouter()

const token = computed(() => localStorage.getItem('token'))

function logout() {
  localStorage.removeItem('token')
  router.push('/login')
}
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
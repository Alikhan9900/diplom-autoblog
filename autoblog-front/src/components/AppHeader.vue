<template>
  <header class="header">
    <div class="header-inner">
      <router-link to="/" class="logo">
        <span class="logo-badge">A</span>
        <span>Автомайданчик</span>
      </router-link>

      <nav class="nav">
        <router-link to="/">Головна</router-link>
        <router-link to="/blog">Блог</router-link>
        <router-link to="/cars">Авто</router-link>
        <router-link to="/comparison">
          Порівняння
          <span v-if="comparisonCount" class="compare-count">
                {{ comparisonCount }}
          </span>
        </router-link>

        <template v-if="isAuthenticated">
          <router-link to="/create-post">Створити пост</router-link>
          <router-link to="/my-posts">Мої пости</router-link>
          <router-link to="/my-orders">Мої заявки</router-link>
          <router-link to="/favorites">Обране</router-link>
          <router-link to="/notifications">
            Повідомлення
            <span v-if="unreadCount" class="notify-count">
    {{ unreadCount }}
  </span>
          </router-link>
          <router-link to="/profile">Профіль</router-link>

          <router-link v-if="isAdmin" to="/admin">
            Адмін-панель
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
import { useComparison } from '../composables/comparison'
import { useNotificationsApi } from '../composables/notificationsApi'

const router = useRouter()
const { isAuthenticated, isAdmin, clearToken, setUser } = useAuth()
const { comparisonCount } = useComparison()
const { unreadCount, fetchNotifications } = useNotificationsApi()

async function fetchUser() {
  if (!isAuthenticated.value) {
    setUser(null)
    return
  }

  try {
    const response = await api.get('/me')
    setUser(response.data)
  } catch {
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

  if (isAuthenticated.value) {
    await fetchNotifications()
  }
})
</script>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 1000;
  backdrop-filter: blur(10px);
  background: rgba(17, 24, 39, 0.92);
  color: white;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.header-inner {
  max-width: 1140px;
  margin: 0 auto;
  padding: 14px 16px;
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: center;
}

.logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 22px;
  font-weight: 700;
}

.logo-badge {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, #2563eb, #60a5fa);
  color: white;
  font-weight: 700;
}

.nav {
  display: flex;
  gap: 14px;
  align-items: center;
  flex-wrap: wrap;
}

.nav a {
  padding: 8px 10px;
  border-radius: 8px;
  color: #e5e7eb;
  transition: background 0.2s ease, color 0.2s ease;
}

.nav a:hover {
  background: rgba(255, 255, 255, 0.08);
  color: white;
}

.nav a.router-link-active {
  background: rgba(37, 99, 235, 0.18);
  color: #bfdbfe;
}

.logout-btn {
  border: none;
  background: #ef4444;
  color: white;
  padding: 9px 12px;
  border-radius: 8px;
}

@media (max-width: 768px) {
  .header-inner {
    align-items: flex-start;
    flex-direction: column;
  }
}
.compare-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  margin-left: 4px;
  padding: 0 6px;
  border-radius: 999px;
  background: #2563eb;
  color: white;
  font-size: 12px;
  font-weight: 700;
}
.notify-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  margin-left: 4px;
  padding: 0 6px;
  border-radius: 999px;
  background: #ef4444;
  color: white;
  font-size: 12px;
  font-weight: 700;
}
</style>
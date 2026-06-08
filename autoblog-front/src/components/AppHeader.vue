<template>
  <header class="header">
    <div class="header-inner">
      <router-link to="/" class="logo">
        <span class="logo-badge">A</span>
        <span>Автомайданчик</span>
      </router-link>

      <nav class="nav">
        <router-link to="/">Головна</router-link>
        <router-link to="/about">Про платформу</router-link>
        <router-link to="/blog">Блог</router-link>
        <router-link to="/cars">Авто</router-link>
        <router-link to="/comparison">
          Порівняння
          <span v-if="comparisonCount" class="compare-count">
            {{ comparisonCount }}
          </span>
        </router-link>

        <router-link v-if="isAdmin" to="/admin">
          Адмін-панель
        </router-link>

        <template v-if="isAuthenticated">
          <div class="profile-dropdown">
            <button class="profile-button" type="button">
              Профіль
              <span v-if="unreadCount" class="notify-dot">
                {{ unreadCount }}
              </span>
              <span class="arrow">▾</span>
            </button>

            <div class="dropdown-menu">
              <router-link to="/profile">
                Мій профіль
              </router-link>

              <router-link to="/create-post">
                Створити пост
              </router-link>

              <router-link to="/my-posts">
                Мої пости
              </router-link>

              <router-link to="/my-orders">
                Мої заявки
              </router-link>

              <router-link to="/favorites">
                Обране
              </router-link>

              <router-link to="/saved-searches">
                Збережені пошуки
              </router-link>

              <router-link to="/notifications">
                Повідомлення
                <span v-if="unreadCount" class="dropdown-count">
                  {{ unreadCount }}
                </span>
              </router-link>
              <button @click="logout" class="logout-btn">
                Вийти
              </button>
            </div>
          </div>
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
import { onBeforeUnmount, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api/axios'
import { useAuth } from '../composables/auth'
import { useComparison } from '../composables/comparison'
import { useNotificationsApi } from '../composables/notificationsApi'

const router = useRouter()

const {
  user,
  isAuthenticated,
  isAdmin,
  clearToken,
  setUser
} = useAuth()

const { comparisonCount, refreshComparison } = useComparison()

const {
  unreadCount,
  fetchNotifications,
  clearNotificationsState
} = useNotificationsApi()

let notificationsInterval = null

async function loadNotificationsIfAuthenticated() {
  if (!isAuthenticated.value) {
    return
  }

  try {
    await fetchNotifications()
  } catch {
  }
}

function startNotificationsPolling() {
  stopNotificationsPolling()

  notificationsInterval = setInterval(() => {
    loadNotificationsIfAuthenticated()
  }, 10000)
}

function stopNotificationsPolling() {
  if (notificationsInterval) {
    clearInterval(notificationsInterval)
    notificationsInterval = null
  }
}

async function fetchUser() {
  if (!isAuthenticated.value) {
    setUser(null)
    clearNotificationsState()
    refreshComparison()
    return
  }

  try {
    const response = await api.get('/me')

    setUser(response.data)
    refreshComparison()

    await fetchNotifications()
  } catch {
    clearToken()
    setUser(null)
    clearNotificationsState()
    refreshComparison()
  }
}

function logout() {
  clearToken()
  setUser(null)
  clearNotificationsState()
  refreshComparison()
  stopNotificationsPolling()
  router.push('/login')
}

function handleVisibilityChange() {
  if (document.visibilityState === 'visible') {
    loadNotificationsIfAuthenticated()
  }
}

onMounted(async () => {
  await fetchUser()

  startNotificationsPolling()

  document.addEventListener('visibilitychange', handleVisibilityChange)
})

onBeforeUnmount(() => {
  stopNotificationsPolling()
  document.removeEventListener('visibilitychange', handleVisibilityChange)
})
</script>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 1000;
  backdrop-filter: blur(10px);
  background: rgba(17, 24, 39, 0.94);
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
  color: white;
  white-space: nowrap;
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
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}

.nav a,
.profile-button {
  padding: 8px 10px;
  border-radius: 8px;
  color: #e5e7eb;
  transition: background 0.2s ease, color 0.2s ease;
  font-size: 15px;
}

.nav a:hover,
.profile-button:hover {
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
  cursor: pointer;
}

.profile-dropdown {
  position: relative;
}

.profile-button {
  border: none;
  background: transparent;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.arrow {
  font-size: 12px;
  color: #cbd5e1;
}

.dropdown-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  min-width: 220px;
  display: none;
  flex-direction: column;
  padding: 8px;
  background: #ffffff;
  color: #111827;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 18px 35px rgba(0, 0, 0, 0.16);
}

.profile-dropdown:hover .dropdown-menu,
.profile-dropdown:focus-within .dropdown-menu {
  display: flex;
}

.dropdown-menu a {
  color: #111827;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 10px;
}

.dropdown-menu a:hover {
  background: #eff6ff;
  color: #1d4ed8;
}

.compare-count,
.notify-dot,
.dropdown-count {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 999px;
  color: white;
  font-size: 12px;
  font-weight: 700;
}

.compare-count {
  margin-left: 4px;
  background: #2563eb;
}

.notify-dot {
  background: #ef4444;
}

.dropdown-count {
  background: #ef4444;
}

@media (max-width: 900px) {
  .header-inner {
    align-items: flex-start;
    flex-direction: column;
  }

  .nav {
    width: 100%;
  }

  .dropdown-menu {
    left: 0;
    right: auto;
  }
}
</style>
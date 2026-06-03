<template>
  <div>
    <div class="page-head">
      <div>
        <h1 class="page-title">Збережені пошуки</h1>
        <p class="meta-text page-description">
          Тут зберігаються ваші фільтри пошуку автомобілів. Можна швидко застосувати пошук
          або увімкнути email-сповіщення про нові авто.
        </p>
      </div>

      <router-link to="/cars" class="btn">
        Перейти до каталогу
      </router-link>
    </div>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <div v-else-if="savedSearches.length === 0" class="empty-state card">
      <div class="empty-icon">🔎</div>
      <h2>Збережених пошуків поки немає</h2>
      <p>
        Відкрийте каталог авто, налаштуйте фільтри та натисніть “Зберегти пошук”.
      </p>

      <router-link to="/cars" class="btn">
        До каталогу авто
      </router-link>
    </div>

    <div v-else class="searches-list">
      <article
          v-for="search in savedSearches"
          :key="search.id"
          class="card search-card"
      >
        <div class="search-main">
          <div class="search-title-row">
            <h2>{{ search.name }}</h2>

            <span
                class="email-badge"
                :class="{ enabled: search.emailNotificationsEnabled }"
            >
              {{ search.emailNotificationsEnabled ? 'Email увімкнено' : 'Email вимкнено' }}
            </span>
          </div>

          <div class="tags">
            <span v-if="search.brand">Марка: {{ search.brand }}</span>
            <span v-if="search.model">Модель: {{ search.model }}</span>
            <span v-if="search.bodyType">Кузов: {{ bodyTypeLabel(search.bodyType) }}</span>
            <span v-if="search.fuelType">Паливо: {{ fuelLabel(search.fuelType) }}</span>
            <span v-if="search.transmission">КПП: {{ transmissionLabel(search.transmission) }}</span>
            <span v-if="search.driveType">Привід: {{ driveLabel(search.driveType) }}</span>
            <span v-if="search.priceFrom">Ціна від: {{ search.priceFrom }}</span>
            <span v-if="search.priceTo">Ціна до: {{ search.priceTo }}</span>
            <span v-if="search.yearFrom">Рік від: {{ search.yearFrom }}</span>
            <span v-if="search.yearTo">Рік до: {{ search.yearTo }}</span>
            <span v-if="search.mileageTo">Пробіг до: {{ search.mileageTo }}</span>
            <span v-if="search.carLot">Майданчик: {{ search.carLot.name }}</span>
          </div>

          <p class="meta-text">
            Створено: {{ formatDate(search.createdAt) }}
          </p>

          <p v-if="search.lastNotifiedAt" class="meta-text">
            Останнє сповіщення: {{ formatDate(search.lastNotifiedAt) }}
          </p>
        </div>

        <div class="search-actions">
          <label class="checkbox-row">
            <input
                :checked="search.emailNotificationsEnabled"
                type="checkbox"
                @change="toggleEmail(search, $event.target.checked)"
            />

            <span>Email-сповіщення</span>
          </label>

          <button class="btn" @click="applySearch(search)">
            Застосувати
          </button>

          <button class="btn btn-danger" @click="deleteSearch(search.id)">
            Видалити
          </button>
        </div>
      </article>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api/axios'
import { useNotifications } from '../composables/notifications'

const router = useRouter()
const { notifySuccess, notifyError } = useNotifications()

const savedSearches = ref([])
const loading = ref(true)
const error = ref('')

async function fetchSavedSearches() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/saved-car-searches')
    savedSearches.value = response.data
  } catch {
    error.value = 'Не вдалося завантажити збережені пошуки.'
  } finally {
    loading.value = false
  }
}

async function toggleEmail(search, enabled) {
  try {
    const response = await api.patch(`/saved-car-searches/${search.id}/toggle-email`, {
      emailNotificationsEnabled: enabled
    })

    const index = savedSearches.value.findIndex((item) => item.id === search.id)

    if (index !== -1) {
      savedSearches.value[index] = response.data.search
    }

    notifySuccess(response.data.message)
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося оновити email-сповіщення.')
  }
}

async function deleteSearch(id) {
  const confirmed = window.confirm('Видалити цей збережений пошук?')

  if (!confirmed) return

  try {
    await api.delete(`/saved-car-searches/${id}`)
    savedSearches.value = savedSearches.value.filter((item) => item.id !== id)
    notifySuccess('Збережений пошук видалено.')
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося видалити пошук.')
  }
}

function applySearch(search) {
  const query = {}

  const fields = [
    'brand',
    'model',
    'status',
    'fuelType',
    'transmission',
    'driveType',
    'bodyType',
    'color',
    'yearFrom',
    'yearTo',
    'priceFrom',
    'priceTo',
    'mileageFrom',
    'mileageTo',
    'engineVolumeFrom',
    'engineVolumeTo',
    'powerHpFrom',
    'powerHpTo'
  ]

  fields.forEach((field) => {
    if (search[field] !== null && search[field] !== undefined && search[field] !== '') {
      query[field] = search[field]
    }
  })

  if (search.carLot?.id) {
    query.carLotId = search.carLot.id
  }

  router.push({
    path: '/cars',
    query
  })
}

function formatDate(date) {
  if (!date) return '—'
  return new Date(date).toLocaleString('uk-UA')
}

function bodyTypeLabel(value) {
  const labels = {
    sedan: 'Седан',
    wagon: 'Універсал',
    SUV: 'SUV / Кросовер',
    hatchback: 'Хетчбек',
    liftback: 'Ліфтбек',
    coupe: 'Купе',
    minivan: 'Мінівен',
    pickup: 'Пікап'
  }

  return labels[value] || value
}

function fuelLabel(value) {
  const labels = {
    petrol: 'Бензин',
    diesel: 'Дизель',
    hybrid: 'Гібрид',
    electric: 'Електро',
    gas: 'Газ'
  }

  return labels[value] || value
}

function transmissionLabel(value) {
  const labels = {
    manual: 'Механіка',
    automatic: 'Автомат',
    robot: 'Робот',
    variator: 'Варіатор'
  }

  return labels[value] || value
}

function driveLabel(value) {
  const labels = {
    fwd: 'Передній',
    rwd: 'Задній',
    awd: 'Повний'
  }

  return labels[value] || value
}

onMounted(() => {
  fetchSavedSearches()
})
</script>

<style scoped>
.page-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
  margin-bottom: 24px;
}

.page-description {
  margin-top: -10px;
  line-height: 1.6;
  max-width: 760px;
}

.empty-state {
  padding: 36px 24px;
  text-align: center;
}

.empty-icon {
  font-size: 56px;
  margin-bottom: 12px;
}

.empty-state h2 {
  margin: 0 0 10px;
}

.empty-state p {
  margin-bottom: 20px;
  color: #6b7280;
}

.searches-list {
  display: grid;
  gap: 16px;
}

.search-card {
  padding: 20px;
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
  align-items: flex-start;
}

.search-title-row {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  align-items: center;
  margin-bottom: 12px;
}

.search-title-row h2 {
  margin: 0;
}

.email-badge {
  border-radius: 999px;
  padding: 6px 10px;
  background: #fee2e2;
  color: #991b1b;
  font-size: 13px;
  font-weight: 700;
}

.email-badge.enabled {
  background: #dcfce7;
  color: #166534;
}

.tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 12px;
}

.tags span {
  border-radius: 999px;
  padding: 6px 10px;
  background: #f3f4f6;
  font-size: 13px;
  color: #374151;
}

.search-actions {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 180px;
}

.checkbox-row {
  display: flex;
  gap: 8px;
  align-items: center;
  color: #374151;
}

@media (max-width: 850px) {
  .page-head,
  .search-card {
    grid-template-columns: 1fr;
    flex-direction: column;
  }

  .search-actions {
    min-width: 0;
  }
}
</style>
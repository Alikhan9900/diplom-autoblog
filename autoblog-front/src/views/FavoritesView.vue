<template>
  <div>
    <h1 class="page-title">Обрані автомобілі</h1>

    <p class="meta-text page-description">
      Тут зберігаються автомобілі, які ви додали в обране для швидкого перегляду.
    </p>

    <div v-if="loading" class="message">Завантаження...</div>

    <div v-else-if="error" class="message message-error">
      {{ error }}
    </div>

    <EmptyState
        v-else-if="favorites.length === 0"
        icon="⭐"
        title="У вас ще немає обраних авто"
        description="Перейдіть до каталогу автомобілів і додайте цікаві варіанти в обране, щоб швидко повернутися до них пізніше."
        to="/cars"
        button-text="Перейти до каталогу"
    />

    <div v-else class="favorites-grid">
      <div
          v-for="favorite in favorites"
          :key="favorite.id"
          class="favorite-item"
      >
        <CarCard
            v-if="favorite.car"
            :car="favorite.car"
        />

        <button
            v-if="favorite.car"
            class="btn btn-danger remove-btn"
            @click="removeFavorite(favorite.car.id)"
        >
          Прибрати з обраного
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios'
import CarCard from '../components/CarCard.vue'
import { useNotifications } from '../composables/notifications'
import EmptyState from '../components/EmptyState.vue'

const { notifySuccess, notifyError } = useNotifications()

const favorites = ref([])
const loading = ref(true)
const error = ref('')

async function fetchFavorites() {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/my-favorites')
    favorites.value = response.data
  } catch {
    error.value = 'Не вдалося завантажити обрані авто.'
  } finally {
    loading.value = false
  }
}

async function removeFavorite(carId) {
  try {
    const response = await api.delete(`/cars/${carId}/favorite`)
    favorites.value = favorites.value.filter((item) => item.car?.id !== carId)
    notifySuccess(response.data.message)
  } catch (err) {
    notifyError(err.response?.data?.message || 'Не вдалося прибрати авто з обраного.')
  }
}

onMounted(() => {
  fetchFavorites()
})
</script>

<style scoped>
.page-description {
  margin-top: -10px;
  margin-bottom: 24px;
  line-height: 1.6;
}

.favorites-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
  gap: 22px;
}

.favorite-item {
  display: grid;
  gap: 12px;
}

.remove-btn {
  width: fit-content;
}
</style>
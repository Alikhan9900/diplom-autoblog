<template>
  <div>
    <div class="page-head">
      <div>
        <h1 class="page-title">Порівняння автомобілів</h1>
        <p class="meta-text page-description">
          Додайте до 3 автомобілів, щоб порівняти їхні технічні та комерційні параметри.
        </p>
      </div>

      <button
          v-if="comparedCars.length"
          class="btn btn-danger"
          @click="clearAll"
      >
        Очистити порівняння
      </button>
    </div>

    <div v-if="comparedCars.length === 0" class="empty-state card">
      <div class="empty-icon">🚗</div>

      <h2>Порівняння поки порожнє</h2>

      <p>
        Перейдіть до каталогу авто та натисніть “Порівняти” біля потрібних автомобілів.
      </p>

      <router-link to="/cars" class="btn">
        Перейти до каталогу
      </router-link>
    </div>

    <div v-else class="comparison-wrap card">
      <div class="comparison-table">
        <div class="row header-row">
          <div class="cell label-cell">Параметр</div>

          <div
              v-for="car in comparedCars"
              :key="car.id"
              class="cell car-header"
          >
            <div class="car-image-box">
              <img
                  v-if="car.mainImageUrl"
                  :src="fullImageUrl(car.mainImageUrl)"
                  alt="car image"
              />

              <div v-else class="placeholder">🚗</div>
            </div>

            <h3>{{ car.brand }} {{ car.model }}</h3>

            <p>{{ car.year }} рік</p>

            <button
                class="remove-small"
                @click="removeCar(car.id)"
            >
              Прибрати
            </button>
          </div>
        </div>

        <div
            v-for="row in rows"
            :key="row.label"
            class="row"
        >
          <div class="cell label-cell">
            {{ row.label }}
          </div>

          <div
              v-for="car in comparedCars"
              :key="car.id + row.key"
              class="cell"
          >
            {{ row.value(car) }}
          </div>
        </div>
      </div>
    </div>

    <div v-if="comparedCars.length < 3" class="add-more">
      <router-link to="/cars" class="btn">
        Додати ще авто
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { useComparison } from '../composables/comparison'
import { useNotifications } from '../composables/notifications'

const {
  comparedCars,
  removeFromComparison,
  clearComparison
} = useComparison()

const { notifySuccess } = useNotifications()

const rows = [
  {
    key: 'price',
    label: 'Ціна',
    value: (car) => formatPrice(car.price, car.currency)
  },
  {
    key: 'status',
    label: 'Статус',
    value: (car) => car.statusLabel || '—'
  },
  {
    key: 'year',
    label: 'Рік',
    value: (car) => car.year || '—'
  },
  {
    key: 'mileage',
    label: 'Пробіг',
    value: (car) => car.mileage ? `${Number(car.mileage).toLocaleString('uk-UA')} км` : '—'
  },
  {
    key: 'fuelType',
    label: 'Паливо',
    value: (car) => car.fuelType || '—'
  },
  {
    key: 'transmission',
    label: 'КПП',
    value: (car) => car.transmission || '—'
  },
  {
    key: 'driveType',
    label: 'Привід',
    value: (car) => car.driveType || '—'
  },
  {
    key: 'engineVolume',
    label: 'Обʼєм двигуна',
    value: (car) => car.engineVolume ? `${car.engineVolume} л` : '—'
  },
  {
    key: 'powerHp',
    label: 'Потужність',
    value: (car) => car.powerHp ? `${car.powerHp} к.с.` : '—'
  },
  {
    key: 'bodyType',
    label: 'Кузов',
    value: (car) => car.bodyType || '—'
  },
  {
    key: 'color',
    label: 'Колір',
    value: (car) => car.color || '—'
  },
  {
    key: 'daysOnLot',
    label: 'Днів на майданчику',
    value: (car) => `${car.daysOnLot || 0} дн.`
  },
  {
    key: 'carLot',
    label: 'Майданчик',
    value: (car) => car.carLot ? `${car.carLot.name}, ${car.carLot.city}` : '—'
  }
]

function fullImageUrl(url) {
  return `http://127.0.0.1:8000${url}`
}

function formatPrice(price, currency) {
  if (!price) return '—'
  return `${Number(price).toLocaleString('uk-UA')} ${currency || 'USD'}`
}

function removeCar(carId) {
  const result = removeFromComparison(carId)
  notifySuccess(result.message)
}

function clearAll() {
  clearComparison()
  notifySuccess('Порівняння очищено.')
}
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
}

.empty-state {
  padding: 36px 24px;
  text-align: center;
}

.empty-icon {
  font-size: 64px;
  margin-bottom: 12px;
}

.empty-state h2 {
  margin: 0 0 10px;
}

.empty-state p {
  color: #6b7280;
  line-height: 1.6;
  margin-bottom: 20px;
}

.comparison-wrap {
  overflow-x: auto;
}

.comparison-table {
  min-width: 760px;
}

.row {
  display: grid;
  grid-template-columns: 220px repeat(3, minmax(180px, 1fr));
  border-bottom: 1px solid #e5e7eb;
}

.row:last-child {
  border-bottom: none;
}

.cell {
  padding: 16px;
  border-right: 1px solid #e5e7eb;
}

.cell:last-child {
  border-right: none;
}

.label-cell {
  background: #f9fafb;
  font-weight: 700;
}

.header-row {
  background: white;
}

.car-header h3 {
  margin: 10px 0 4px;
}

.car-header p {
  margin: 0 0 10px;
  color: #6b7280;
}

.car-image-box {
  height: 120px;
  border-radius: 12px;
  overflow: hidden;
  background: #eff6ff;
}

.car-image-box img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.placeholder {
  height: 100%;
  display: grid;
  place-items: center;
  font-size: 44px;
}

.remove-small {
  border: none;
  background: #dc2626;
  color: white;
  border-radius: 8px;
  padding: 8px 10px;
}

.add-more {
  margin-top: 20px;
}

@media (max-width: 768px) {
  .page-head {
    flex-direction: column;
  }
}
</style>
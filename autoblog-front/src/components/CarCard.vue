<template>
  <article class="car-card">
    <div class="car-image-wrap">
      <img
          v-if="car.mainImageUrl"
          :src="fullImageUrl(car.mainImageUrl)"
          alt="car image"
          class="car-image"
      />

      <div v-else class="car-image-placeholder">
        🚗
      </div>
    </div>

    <div class="car-body">
      <div class="car-top">
        <span class="status-badge" :class="`status-${car.status}`">
          {{ car.statusLabel }}
        </span>
        <span class="price">{{ formatPrice(car.price, car.currency) }}</span>
      </div>

      <h2>{{ car.brand }} {{ car.model }}</h2>

      <p class="meta-text">
        {{ car.year }} рік · {{ car.mileage || 0 }} км · {{ car.fuelType || '—' }}
      </p>

      <div class="specs">
        <span>{{ car.transmission || '—' }}</span>
        <span>{{ car.driveType || '—' }}</span>
        <span>{{ car.bodyType || '—' }}</span>
      </div>

      <p class="meta-text">
        На майданчику: {{ car.daysOnLot }} дн.
      </p>

      <p v-if="car.carLot" class="meta-text">
        Майданчик: {{ car.carLot.name }}, {{ car.carLot.city }}
      </p>

      <div class="card-actions">
        <router-link
            :to="{ name: 'car-details', params: { id: car.id } }"
            class="btn details-btn"
        >
          Детальніше
        </router-link>

        <button
            v-if="!isInComparison(car.id)"
            class="compare-btn"
            @click="handleAddToComparison"
        >
          Порівняти
        </button>

        <button
            v-else
            class="compare-btn remove"
            @click="handleRemoveFromComparison"
        >
          Прибрати
        </button>
      </div>
    </div>
  </article>
</template>

<script setup>
import { useComparison } from '../composables/comparison'
import { useNotifications } from '../composables/notifications'

const props = defineProps({
  car: {
    type: Object,
    required: true
  }
})

const {
  isInComparison,
  addToComparison,
  removeFromComparison
} = useComparison()

const { notifySuccess, notifyError } = useNotifications()

function fullImageUrl(url) {
  return `http://127.0.0.1:8000${url}`
}

function formatPrice(price, currency) {
  if (!price) return 'Ціна не вказана'
  return `${Number(price).toLocaleString('uk-UA')} ${currency || 'USD'}`
}

function handleAddToComparison() {
  const result = addToComparison(props.car)

  if (result.success) {
    notifySuccess(result.message)
  } else {
    notifyError(result.message)
  }
}

function handleRemoveFromComparison() {
  const result = removeFromComparison(props.car.id)
  notifySuccess(result.message)
}
</script>

<style scoped>
.car-card {
  overflow: hidden;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 16px;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
}

.car-image-wrap {
  height: 210px;
  background: #eff6ff;
}

.car-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.car-image-placeholder {
  height: 100%;
  display: grid;
  place-items: center;
  font-size: 64px;
  background: linear-gradient(135deg, #eff6ff, #dbeafe);
}

.car-body {
  padding: 18px;
}

.car-top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  margin-bottom: 12px;
}

.status-badge {
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 13px;
  font-weight: 700;
  background: #e5e7eb;
  color: #374151;
}

.status-available {
  background: #dcfce7;
  color: #166534;
}

.status-under_order {
  background: #fef3c7;
  color: #92400e;
}

.status-sold {
  background: #fee2e2;
  color: #991b1b;
}

.status-in_transit {
  background: #dbeafe;
  color: #1d4ed8;
}

.status-reserved {
  background: #ede9fe;
  color: #5b21b6;
}

.price {
  font-weight: 800;
  color: #111827;
}

h2 {
  margin: 0 0 10px;
  font-size: 22px;
}

.specs {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin: 14px 0;
}

.specs span {
  background: #f3f4f6;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 13px;
}

.card-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 14px;
}

.details-btn {
  display: inline-flex;
}

.compare-btn {
  border: none;
  background: #111827;
  color: white;
  border-radius: 10px;
  padding: 12px 16px;
}

.compare-btn.remove {
  background: #6b7280;
}
</style>
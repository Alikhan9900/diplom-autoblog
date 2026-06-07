<template>
  <div class="card filters-card">
    <div class="filters-header">
      <div>
        <h2>Фільтри пошуку</h2>
        <p class="meta-text">
          Підберіть автомобіль за технічними та комерційними параметрами.
        </p>
      </div>

      <button
          type="button"
          class="toggle-btn"
          @click="isAdvancedOpen = !isAdvancedOpen"
      >
        {{ isAdvancedOpen ? 'Сховати детальні фільтри' : 'Детальні фільтри' }}
      </button>
    </div>

    <div class="filters-grid">
      <input
          :value="filters.search"
          @input="update('search', $event.target.value)"
          class="input"
          placeholder="Пошук: BMW, X5, VIN..."
      />

      <input
          :value="filters.brand"
          @input="update('brand', $event.target.value)"
          class="input"
          placeholder="Марка"
      />

      <input
          :value="filters.model"
          @input="update('model', $event.target.value)"
          class="input"
          placeholder="Модель"
      />

      <select
          :value="filters.carLotId"
          @change="update('carLotId', $event.target.value)"
          class="select"
      >
        <option value="">Усі майданчики</option>
        <option
            v-for="lot in carLots"
            :key="lot.id"
            :value="lot.id"
        >
          {{ lot.name }} — {{ lot.city }}
        </option>
      </select>

      <select
          :value="filters.status"
          @change="update('status', $event.target.value)"
          class="select"
      >
        <option value="">Усі статуси</option>
        <option value="available">В наявності</option>
        <option value="under_order">Під замовлення</option>
        <option value="sold">Продано</option>
        <option value="in_transit">В дорозі</option>
        <option value="reserved">Заброньовано</option>
      </select>

      <select
          :value="filters.bodyType"
          @change="update('bodyType', $event.target.value)"
          class="select"
      >
        <option value="">Усі типи кузова</option>
        <option value="sedan">Седан</option>
        <option value="wagon">Універсал</option>
        <option value="SUV">SUV / Кросовер</option>
        <option value="hatchback">Хетчбек</option>
        <option value="liftback">Ліфтбек</option>
        <option value="coupe">Купе</option>
        <option value="minivan">Мінівен</option>
        <option value="pickup">Пікап</option>
      </select>

      <input
          :value="filters.yearFrom"
          @input="update('yearFrom', $event.target.value)"
          class="input"
          placeholder="Рік від"
          type="number"
      />

      <input
          :value="filters.yearTo"
          @input="update('yearTo', $event.target.value)"
          class="input"
          placeholder="Рік до"
          type="number"
      />

      <input
          :value="filters.priceFrom"
          @input="update('priceFrom', $event.target.value)"
          class="input"
          placeholder="Ціна від"
          type="number"
      />

      <input
          :value="filters.priceTo"
          @input="update('priceTo', $event.target.value)"
          class="input"
          placeholder="Ціна до"
          type="number"
      />

      <select
          :value="filters.sort"
          @change="update('sort', $event.target.value)"
          class="select"
      >
        <option value="newest">Спочатку нові</option>
        <option value="oldest">Спочатку старі</option>
        <option value="price_asc">Ціна ↑</option>
        <option value="price_desc">Ціна ↓</option>
        <option value="year_desc">Рік ↓</option>
        <option value="year_asc">Рік ↑</option>
        <option value="days_on_lot_desc">Довше стоять на майданчику</option>
        <option value="days_on_lot_asc">Нещодавно на майданчику</option>
      </select>
    </div>

    <div v-if="isAdvancedOpen" class="advanced-box">
      <h3>Детальні параметри</h3>

      <div class="filters-grid">
        <select
            :value="filters.fuelType"
            @change="update('fuelType', $event.target.value)"
            class="select"
        >
          <option value="">Усі типи палива</option>
          <option value="petrol">Бензин</option>
          <option value="diesel">Дизель</option>
          <option value="hybrid">Гібрид</option>
          <option value="electric">Електро</option>
          <option value="gas">Газ</option>
        </select>

        <select
            :value="filters.transmission"
            @change="update('transmission', $event.target.value)"
            class="select"
        >
          <option value="">Усі КПП</option>
          <option value="manual">Механіка</option>
          <option value="automatic">Автомат</option>
          <option value="robot">Робот</option>
          <option value="variator">Варіатор</option>
        </select>

        <select
            :value="filters.driveType"
            @change="update('driveType', $event.target.value)"
            class="select"
        >
          <option value="">Усі приводи</option>
          <option value="fwd">Передній</option>
          <option value="rwd">Задній</option>
          <option value="awd">Повний</option>
        </select>

        <input
            :value="filters.color"
            @input="update('color', $event.target.value)"
            class="input"
            placeholder="Колір"
        />

        <input
            :value="filters.mileageFrom"
            @input="update('mileageFrom', $event.target.value)"
            class="input"
            placeholder="Пробіг від"
            type="number"
        />

        <input
            :value="filters.mileageTo"
            @input="update('mileageTo', $event.target.value)"
            class="input"
            placeholder="Пробіг до"
            type="number"
        />

        <input
            :value="filters.engineVolumeFrom"
            @input="update('engineVolumeFrom', $event.target.value)"
            class="input"
            placeholder="Обʼєм від"
            type="number"
            step="0.1"
        />

        <input
            :value="filters.engineVolumeTo"
            @input="update('engineVolumeTo', $event.target.value)"
            class="input"
            placeholder="Обʼєм до"
            type="number"
            step="0.1"
        />

        <input
            :value="filters.powerHpFrom"
            @input="update('powerHpFrom', $event.target.value)"
            class="input"
            placeholder="Потужність від"
            type="number"
        />

        <input
            :value="filters.powerHpTo"
            @input="update('powerHpTo', $event.target.value)"
            class="input"
            placeholder="Потужність до"
            type="number"
        />
      </div>
    </div>

    <div class="filter-actions">
      <button @click="$emit('reset')" class="reset-btn">
        Очистити фільтри
      </button>

      <button
          v-if="isAuthenticated"
          type="button"
          class="save-btn"
          @click="$emit('save-search')"
      >
        Зберегти пошук
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuth } from '../composables/auth'

defineProps({
  filters: {
    type: Object,
    required: true
  },
  carLots: {
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['update:filters', 'reset', 'save-search'])

const { isAuthenticated } = useAuth()

const isAdvancedOpen = ref(false)

function update(key, value) {
  emit('update:filters', { key, value })
}
</script>

<style scoped>
.filters-card {
  padding: 18px;
  margin-bottom: 22px;
}

.filters-header {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
  margin-bottom: 16px;
}

.filters-header h2 {
  margin: 0 0 6px;
}

.filters-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 12px;
}

.advanced-box {
  margin-top: 18px;
  padding: 16px;
  border-radius: 14px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
}

.advanced-box h3 {
  margin: 0 0 14px;
}

.filter-actions {
  margin-top: 14px;
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

.reset-btn,
.save-btn,
.toggle-btn {
  border: none;
  color: white;
  padding: 10px 14px;
  border-radius: 10px;
  cursor: pointer;
}

.reset-btn {
  background: #6b7280;
}

.save-btn {
  background: #2563eb;
}

.toggle-btn {
  background: #111827;
}
</style>
<template>
  <div class="card filters-card">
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
      </select>
    </div>

    <button @click="$emit('reset')" class="reset-btn">
      Очистити фільтри
    </button>
  </div>
</template>

<script setup>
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

const emit = defineEmits(['update:filters', 'reset'])

function update(key, value) {
  emit('update:filters', { key, value })
}
</script>

<style scoped>
.filters-card {
  padding: 18px;
  margin-bottom: 22px;
}

.filters-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 12px;
}

.reset-btn {
  margin-top: 14px;
  border: none;
  background: #6b7280;
  color: white;
  padding: 10px 14px;
  border-radius: 10px;
}
</style>
<template>
  <div class="filter-box">
    <label for="category">Фільтр за категорією:</label>

    <select id="category" :value="modelValue" @change="onChange">
      <option value="">Усі категорії</option>
      <option
          v-for="category in categories"
          :key="category.id"
          :value="category.id"
      >
        {{ category.name }}
      </option>
    </select>
  </div>
</template>

<script setup>
defineProps({
  categories: {
    type: Array,
    required: true
  },
  modelValue: {
    type: [String, Number],
    default: ''
  }
})

const emit = defineEmits(['update:modelValue'])

function onChange(event) {
  const value = event.target.value
  emit('update:modelValue', value === '' ? '' : Number(value))
}
</script>

<style scoped>
.filter-box {
  margin-bottom: 20px;
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}

select {
  padding: 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
}
</style>
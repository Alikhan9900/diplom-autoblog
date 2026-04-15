<template>
  <div class="filters-box">
    <input
        :value="search"
        @input="$emit('update:search', $event.target.value)"
        type="text"
        placeholder="Пошук постів..."
    />

    <select :value="sort" @change="$emit('update:sort', $event.target.value)">
      <option value="newest">Спочатку нові</option>
      <option value="oldest">Спочатку старі</option>
      <option value="title_asc">Назва A-Z</option>
      <option value="title_desc">Назва Z-A</option>
    </select>
  </div>
</template>

<script setup>
defineProps({
  search: {
    type: String,
    default: ''
  },
  sort: {
    type: String,
    default: 'newest'
  }
})

defineEmits(['update:search', 'update:sort'])
</script>

<style scoped>
.filters-box {
  display: flex;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

input,
select {
  padding: 12px;
  border: 1px solid #ccc;
  border-radius: 6px;
}
</style>
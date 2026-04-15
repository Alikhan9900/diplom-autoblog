<template>
  <div v-if="pages > 1" class="pagination">
    <button :disabled="page <= 1" @click="$emit('change', page - 1)">
      Назад
    </button>

    <span>Сторінка {{ page }} з {{ pages }}</span>

    <button :disabled="page >= pages" @click="$emit('change', page + 1)">
      Вперед
    </button>
  </div>
</template>

<script setup>
defineProps({
  page: {
    type: Number,
    required: true
  },
  pages: {
    type: Number,
    required: true
  }
})

defineEmits(['change'])
</script>

<style scoped>
.pagination {
  margin-top: 24px;
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: center;
}

button {
  border: none;
  background: #2563eb;
  color: white;
  padding: 10px 14px;
  border-radius: 6px;
}

button:disabled {
  background: #9ca3af;
}
</style>
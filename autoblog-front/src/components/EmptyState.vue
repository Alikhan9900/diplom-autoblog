<template>
  <div class="empty-state card">
    <div class="empty-icon">
      {{ icon }}
    </div>

    <h2>{{ title }}</h2>

    <p v-if="description">
      {{ description }}
    </p>

    <router-link
        v-if="to && buttonText"
        :to="to"
        class="btn"
    >
      {{ buttonText }}
    </router-link>

    <button
        v-else-if="buttonText"
        class="btn"
        type="button"
        @click="$emit('action')"
    >
      {{ buttonText }}
    </button>
  </div>
</template>

<script setup>
defineProps({
  icon: {
    type: String,
    default: '📭'
  },
  title: {
    type: String,
    required: true
  },
  description: {
    type: String,
    default: ''
  },
  to: {
    type: [String, Object],
    default: null
  },
  buttonText: {
    type: String,
    default: ''
  }
})

defineEmits(['action'])
</script>

<style scoped>
.empty-state {
  padding: 38px 24px;
  text-align: center;
  display: grid;
  justify-items: center;
  gap: 12px;
}

.empty-icon {
  width: 74px;
  height: 74px;
  display: grid;
  place-items: center;
  border-radius: 22px;
  background: #eff6ff;
  font-size: 40px;
}

.empty-state h2 {
  margin: 6px 0 0;
  font-size: 24px;
}

.empty-state p {
  max-width: 520px;
  margin: 0 0 8px;
  color: #6b7280;
  line-height: 1.7;
}
</style>
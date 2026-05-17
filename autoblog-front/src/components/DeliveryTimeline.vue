<template>
  <div class="timeline">
    <div
        v-for="stage in stages"
        :key="stage.value"
        class="timeline-item"
        :class="{
        active: stage.value === currentStage,
        completed: isCompleted(stage.value)
      }"
    >
      <div class="dot"></div>

      <div>
        <strong>{{ stage.label }}</strong>
        <p v-if="stage.value === currentStage">Поточний етап</p>
        <p v-else-if="isCompleted(stage.value)">Завершено</p>
        <p v-else>Очікує</p>
      </div>
    </div>
  </div>
</template>

<script setup>
const props = defineProps({
  stages: {
    type: Array,
    required: true
  },
  currentStage: {
    type: String,
    required: true
  }
})

function isCompleted(stageValue) {
  const currentIndex = props.stages.findIndex((item) => item.value === props.currentStage)
  const stageIndex = props.stages.findIndex((item) => item.value === stageValue)

  return stageIndex < currentIndex
}
</script>

<style scoped>
.timeline {
  display: grid;
  gap: 14px;
}

.timeline-item {
  display: grid;
  grid-template-columns: 22px 1fr;
  gap: 12px;
  align-items: flex-start;
  color: #6b7280;
}

.dot {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  margin-top: 2px;
  background: #d1d5db;
  border: 3px solid white;
  box-shadow: 0 0 0 2px #d1d5db;
}

.timeline-item strong {
  color: #374151;
}

.timeline-item p {
  margin: 4px 0 0;
  font-size: 14px;
}

.timeline-item.completed .dot {
  background: #16a34a;
  box-shadow: 0 0 0 2px #16a34a;
}

.timeline-item.active .dot {
  background: #2563eb;
  box-shadow: 0 0 0 2px #2563eb;
}

.timeline-item.active strong {
  color: #2563eb;
}
</style>
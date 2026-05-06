<template>
  <div class="toast-container">
    <div
        v-for="item in notifications"
        :key="item.id"
        class="toast"
        :class="{
        'toast-success': item.type === 'success',
        'toast-error': item.type === 'error',
        'toast-info': item.type === 'info'
      }"
    >
      <span>{{ item.message }}</span>
      <button @click="removeNotification(item.id)" class="toast-close">×</button>
    </div>
  </div>
</template>

<script setup>
import { useNotifications } from '../composables/notifications.js'

const { notifications, removeNotification } = useNotifications()
</script>

<style scoped>
.toast-container {
  position: fixed;
  top: 86px;
  right: 16px;
  z-index: 2000;
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-width: 360px;
}

.toast {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 12px;
  color: white;
  box-shadow: 0 14px 28px rgba(0, 0, 0, 0.18);
  animation: slideIn 0.2s ease;
}

.toast-success {
  background: #16a34a;
}

.toast-error {
  background: #dc2626;
}

.toast-info {
  background: #2563eb;
}

.toast-close {
  border: none;
  background: transparent;
  color: white;
  font-size: 22px;
  line-height: 1;
  padding: 0;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(16px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

@media (max-width: 768px) {
  .toast-container {
    left: 12px;
    right: 12px;
    max-width: none;
  }
}
</style>
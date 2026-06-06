<template>
  <span class="status-badge" :class="badgeClass">
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: {
    type: String,
    required: true
  },
  label: {
    type: String,
    default: ''
  },
  type: {
    type: String,
    default: 'car'
  }
})

const badgeClass = computed(() => {
  return `status-${props.status}`
})
</script>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  width: fit-content;
  border-radius: 999px;
  padding: 7px 11px;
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

.status-new {
  background: #dbeafe;
  color: #1d4ed8;
}

.status-processing {
  background: #fef3c7;
  color: #92400e;
}

.status-approved {
  background: #dcfce7;
  color: #166534;
}

.status-cancelled {
  background: #fee2e2;
  color: #991b1b;
}

.status-completed {
  background: #ede9fe;
  color: #5b21b6;
}

.status-pending {
  background: #f3f4f6;
  color: #374151;
}

.status-in_progress {
  background: #dbeafe;
  color: #1d4ed8;
}
</style>
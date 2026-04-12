<template>
  <div class="comments-section">
    <h2>Коментарі</h2>

    <div v-if="comments.length === 0">Коментарів поки немає.</div>

    <div v-else class="comments-list">
      <div v-for="comment in comments" :key="comment.id" class="comment-card">
        <p class="comment-meta">
          <strong>{{ comment.author?.name }}</strong>
          <span> | {{ comment.createdAt }}</span>
        </p>

        <p>{{ comment.content }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  comments: {
    type: Array,
    required: true
  }
})
</script>

<style scoped>
.comments-section {
  margin-top: 30px;
}

.comments-list {
  display: grid;
  gap: 12px;
}

.comment-card {
  background: #f9fafb;
  padding: 16px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}

.comment-meta {
  color: #555;
  font-size: 14px;
  margin-bottom: 8px;
}
</style>
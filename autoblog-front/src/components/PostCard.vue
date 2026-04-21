<template>
  <article class="post-card">
    <div class="image-wrap" v-if="post.imageUrl">
      <img
          :src="fullImageUrl(post.imageUrl)"
          alt="post image"
          class="post-image"
      />
    </div>

    <div class="post-body">
      <div class="post-top">
        <span class="category-badge">
          {{ post.category?.name || 'Без категорії' }}
        </span>
        <span class="meta-small">❤️ {{ post.likesCount }}</span>
      </div>

      <h2 class="post-title">{{ post.title }}</h2>

      <p class="meta">
        Автор: {{ post.author?.name }} · {{ formatDate(post.createdAt) }}
      </p>

      <p class="content">
        {{ shortContent }}
      </p>

      <router-link
          :to="{ name: 'post', params: { id: post.id } }"
          class="read-more"
      >
        Читати далі
      </router-link>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  post: {
    type: Object,
    required: true
  }
})

const shortContent = computed(() => {
  if (!props.post.content) return ''
  return props.post.content.length > 150
      ? props.post.content.slice(0, 150) + '...'
      : props.post.content
})

function fullImageUrl(imageUrl) {
  return `http://127.0.0.1:8000${imageUrl}`
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleDateString('uk-UA')
}
</script>

<style scoped>
.post-card {
  overflow: hidden;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 16px;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
  transition: transform 0.18s ease, box-shadow 0.18s ease;
}

.post-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 16px 30px rgba(0, 0, 0, 0.1);
}

.image-wrap {
  width: 100%;
  height: 220px;
  overflow: hidden;
  background: #f3f4f6;
}

.post-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.post-body {
  padding: 18px;
}

.post-top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: center;
  margin-bottom: 12px;
}

.category-badge {
  display: inline-block;
  background: #eff6ff;
  color: #1d4ed8;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 13px;
  font-weight: 600;
}

.meta-small {
  color: #6b7280;
  font-size: 13px;
}

.post-title {
  margin: 0 0 10px;
  font-size: 22px;
  line-height: 1.3;
}

.meta {
  margin: 0 0 12px;
  color: #6b7280;
  font-size: 14px;
}

.content {
  margin: 0 0 16px;
  line-height: 1.6;
  color: #374151;
}

.read-more {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #2563eb;
  color: white;
  padding: 10px 14px;
  border-radius: 10px;
}
</style>
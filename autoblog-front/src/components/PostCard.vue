<template>
  <div class="post-card">
    <img
        v-if="post.imageUrl"
        :src="fullImageUrl(post.imageUrl)"
        alt="post image"
        class="post-image"
    />

    <h2>{{ post.title }}</h2>

    <p class="meta">
      Автор: {{ post.author?.name }} |
      Категорія: {{ post.category?.name }} |
      Лайки: {{ post.likesCount }}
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
</script>

<style scoped>
.post-card {
  background: white;
  border-radius: 10px;
  padding: 20px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.post-image {
  width: 100%;
  max-height: 250px;
  object-fit: cover;
  border-radius: 8px;
  margin-bottom: 16px;
}

.meta {
  color: #666;
  font-size: 14px;
  margin-bottom: 12px;
}

.content {
  margin-bottom: 16px;
  line-height: 1.5;
}

.read-more {
  display: inline-block;
  background: #2563eb;
  color: white;
  padding: 10px 14px;
  border-radius: 6px;
}
</style>
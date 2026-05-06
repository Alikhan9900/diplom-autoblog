<template>
  <div class="not-found card">
    <div class="code">404</div>
    <h1>Сторінку не знайдено</h1>
    <p>
      Можливо, посилання неправильне або ця сторінка була видалена.
    </p>

    <router-link to="/" class="btn home-btn">
      Повернутися на головну
    </router-link>
  </div>
</template>

<style scoped>
.not-found {
  max-width: 700px;
  margin: 40px auto;
  padding: 40px 24px;
  text-align: center;
}

.code {
  font-size: 72px;
  font-weight: 800;
  color: #2563eb;
  margin-bottom: 12px;
}

h1 {
  margin: 0 0 12px;
}

p {
  color: #6b7280;
  margin: 0 0 24px;
  line-height: 1.6;
}

.home-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
</style>
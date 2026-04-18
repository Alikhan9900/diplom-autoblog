<template>
  <footer class="footer">
    <div class="footer-inner">
      <div>
        <strong>Автоблог</strong>
        <p>Платформа для публікації та обговорення автомобільного контенту.</p>
      </div>

      <div class="footer-links">
        <router-link to="/">Головна</router-link>
        <router-link to="/register">Реєстрація</router-link>
        <router-link to="/login">Логін</router-link>
      </div>
    </div>

    <div class="footer-bottom">
      © 2026 Автоблог. Усі права захищені.
    </div>
  </footer>
</template>

<style scoped>
.footer {
  background: #111827;
  color: white;
  margin-top: 40px;
  padding: 30px 20px 15px;
}

.footer-inner {
  max-width: 1100px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  gap: 30px;
  flex-wrap: wrap;
}

.footer-links {
  display: flex;
  gap: 16px;
  flex-wrap: wrap;
  align-items: flex-start;
}

.footer-bottom {
  max-width: 1100px;
  margin: 20px auto 0;
  padding-top: 15px;
  border-top: 1px solid rgba(255, 255, 255, 0.15);
  font-size: 14px;
  color: #d1d5db;
}
</style>
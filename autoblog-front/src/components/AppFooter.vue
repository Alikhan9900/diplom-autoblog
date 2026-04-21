<template>
  <footer class="footer">
    <div class="footer-inner">
      <div class="footer-col">
        <h3>Автоблог</h3>
        <p>
          Вебплатформа для публікації, перегляду та обговорення
          автомобільного контенту.
        </p>
      </div>

      <div class="footer-col">
        <h4>Навігація</h4>
        <div class="footer-links">
          <router-link to="/">Головна</router-link>
          <router-link to="/register">Реєстрація</router-link>
          <router-link to="/login">Логін</router-link>
        </div>
      </div>

      <div class="footer-col">
        <h4>Проєкт</h4>
        <p>Дипломна робота на тему “Вебплатформа Автоблог”.</p>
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
  padding: 34px 16px 16px;
}

.footer-inner {
  max-width: 1140px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1.3fr 1fr 1fr;
  gap: 24px;
}

.footer-col h3,
.footer-col h4 {
  margin: 0 0 10px;
}

.footer-col p {
  margin: 0;
  color: #d1d5db;
  line-height: 1.6;
}

.footer-links {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.footer-links a {
  color: #dbeafe;
}

.footer-bottom {
  max-width: 1140px;
  margin: 22px auto 0;
  padding-top: 14px;
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  color: #9ca3af;
  font-size: 14px;
}

@media (max-width: 768px) {
  .footer-inner {
    grid-template-columns: 1fr;
  }
}
</style>
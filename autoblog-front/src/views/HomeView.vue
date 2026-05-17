<template>
  <div class="home-page">
    <section class="hero card">
      <div class="hero-content">
        <span class="hero-label">Вебплатформа для автомобільних майданчиків</span>

        <h1>
          Каталог авто, заявки, доставка та аналітика в одній системі
        </h1>

        <p>
          Платформа дозволяє керувати автомобілями на майданчику,
          публікувати автомобільний контент, приймати заявки від клієнтів
          та відстежувати процес доставки авто під замовлення.
        </p>

        <div class="hero-actions">
          <router-link to="/cars" class="btn">
            Перейти до каталогу авто
          </router-link>

          <router-link to="/blog" class="btn secondary-btn">
            Перейти до блогу
          </router-link>
        </div>
      </div>

      <div class="hero-visual">
        <div class="car-icon">🚗</div>
        <div class="hero-stat">
          <strong>{{ carsPreview.length }}</strong>
          <span>останні авто в каталозі</span>
        </div>
      </div>
    </section>

    <section class="features-grid">
      <div class="card feature-card">
        <div class="feature-icon">🚘</div>
        <h3>Облік автомобілів</h3>
        <p>
          Збереження технічних і комерційних параметрів авто,
          статусів, дати надходження та терміну перебування на майданчику.
        </p>
      </div>

      <div class="card feature-card">
        <div class="feature-icon">📦</div>
        <h3>Доставка під замовлення</h3>
        <p>
          Відстеження етапів доставки: аукціон, викуп, відправка,
          митниця, доставка та завершення процесу.
        </p>
      </div>

      <div class="card feature-card">
        <div class="feature-icon">📊</div>
        <h3>Аналітика</h3>
        <p>
          Статистика авто, заявок, популярних моделей,
          статусів і середнього терміну продажу.
        </p>
      </div>

      <div class="card feature-card">
        <div class="feature-icon">📝</div>
        <h3>Автоблог</h3>
        <p>
          Окрема сторінка з новинами, оглядами та корисним автомобільним контентом.
        </p>
      </div>
    </section>

    <section class="section-head">
      <div>
        <h2>Останні автомобілі</h2>
        <p class="meta-text">
          Нові авто, додані до каталогу автомобільного майданчика.
        </p>
      </div>

      <router-link to="/cars" class="section-link">
        Усі авто →
      </router-link>
    </section>

    <div v-if="carsLoading" class="message">Завантаження авто...</div>

    <div v-else-if="carsError" class="message message-error">
      {{ carsError }}
    </div>

    <div v-else-if="carsPreview.length === 0" class="message">
      Автомобілі поки не додані.
    </div>

    <div v-else class="cars-grid">
      <CarCard
          v-for="car in carsPreview"
          :key="car.id"
          :car="car"
      />
    </div>

    <section class="blog-cta card">
      <div>
        <h2>Автомобільний блог</h2>
        <p>
          Читайте новини, огляди, поради щодо вибору авто та матеріали
          про автомобільний ринок.
        </p>
      </div>

      <router-link to="/blog" class="btn">
        Відкрити блог
      </router-link>
    </section>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '../api/axios'
import CarCard from '../components/CarCard.vue'

const carsPreview = ref([])
const carsLoading = ref(true)
const carsError = ref('')

async function fetchCarsPreview() {
  carsLoading.value = true
  carsError.value = ''

  try {
    const response = await api.get('/cars?limit=3&sort=newest')
    carsPreview.value = response.data.items
  } catch {
    carsError.value = 'Не вдалося завантажити автомобілі.'
  } finally {
    carsLoading.value = false
  }
}

onMounted(() => {
  fetchCarsPreview()
})
</script>

<style scoped>
.home-page {
  display: grid;
  gap: 34px;
}

.hero {
  overflow: hidden;
  padding: 34px;
  display: grid;
  grid-template-columns: 1.3fr 0.7fr;
  gap: 30px;
  align-items: center;
  background:
      radial-gradient(circle at top right, rgba(37, 99, 235, 0.16), transparent 32%),
      linear-gradient(135deg, #ffffff, #eff6ff);
}

.hero-label {
  display: inline-block;
  margin-bottom: 14px;
  background: #dbeafe;
  color: #1d4ed8;
  font-weight: 700;
  border-radius: 999px;
  padding: 8px 12px;
  font-size: 14px;
}

.hero h1 {
  margin: 0 0 16px;
  font-size: 44px;
  line-height: 1.12;
  letter-spacing: -0.03em;
}

.hero p {
  margin: 0;
  max-width: 680px;
  color: #4b5563;
  font-size: 17px;
  line-height: 1.75;
}

.hero-actions {
  margin-top: 24px;
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.secondary-btn {
  background: #111827;
}

.secondary-btn:hover {
  background: #374151;
}

.hero-visual {
  display: grid;
  place-items: center;
  gap: 18px;
}

.car-icon {
  width: 220px;
  height: 220px;
  display: grid;
  place-items: center;
  border-radius: 32px;
  font-size: 92px;
  background: linear-gradient(135deg, #dbeafe, #bfdbfe);
  box-shadow: 0 20px 40px rgba(37, 99, 235, 0.2);
}

.hero-stat {
  width: 220px;
  padding: 18px;
  text-align: center;
  border-radius: 18px;
  background: white;
  border: 1px solid #e5e7eb;
}

.hero-stat strong {
  display: block;
  font-size: 34px;
}

.hero-stat span {
  color: #6b7280;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
}

.feature-card {
  padding: 22px;
}

.feature-icon {
  width: 46px;
  height: 46px;
  display: grid;
  place-items: center;
  border-radius: 14px;
  background: #eff6ff;
  font-size: 24px;
  margin-bottom: 14px;
}

.feature-card h3 {
  margin: 0 0 10px;
}

.feature-card p {
  margin: 0;
  color: #6b7280;
  line-height: 1.65;
}

.section-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-end;
}

.section-head h2 {
  margin: 0 0 6px;
  font-size: 28px;
}

.section-link {
  color: #2563eb;
  font-weight: 700;
}

.cars-grid {
  display: grid;
  gap: 22px;
  grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
}

.blog-cta {
  padding: 28px;
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: center;
  background:
      radial-gradient(circle at top right, rgba(37, 99, 235, 0.12), transparent 30%),
      white;
}

.blog-cta h2 {
  margin: 0 0 8px;
}

.blog-cta p {
  margin: 0;
  color: #6b7280;
  line-height: 1.6;
}

@media (max-width: 950px) {
  .hero {
    grid-template-columns: 1fr;
  }

  .features-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .hero h1 {
    font-size: 34px;
  }
}

@media (max-width: 620px) {
  .hero {
    padding: 24px;
  }

  .features-grid {
    grid-template-columns: 1fr;
  }

  .section-head,
  .blog-cta {
    align-items: flex-start;
    flex-direction: column;
  }

  .car-icon,
  .hero-stat {
    width: 100%;
  }
}
</style>
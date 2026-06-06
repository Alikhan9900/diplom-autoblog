<template>
  <div>
    <h1 class="page-title">Адмін-панель</h1>

    <p class="meta-text page-description">
      Панель адміністратора для керування автомобілями, заявками, доставкою,
      аналітикою та категоріями блогу.
    </p>

    <div class="admin-grid">
      <router-link to="/admin/cars" class="card admin-card">
        <div class="icon">🚘</div>
        <h2>Керування авто</h2>
        <p>
          Додавання, редагування, видалення авто, керування фото,
          статусами та історією змін.
        </p>
      </router-link>

      <router-link to="/admin/car-lots" class="card admin-card">
        <div class="icon">🏢</div>
        <h2>Майданчики</h2>
        <p>
          Керування філіями автомобільного бізнесу: місто, адреса,
          контакти, графік роботи та кількість авто.
        </p>
      </router-link>

      <router-link to="/admin/orders" class="card admin-card">
        <div class="icon">📋</div>
        <h2>Заявки</h2>
        <p>
          Перегляд заявок користувачів, зміна статусів і керування процесом продажу.
        </p>
      </router-link>

      <router-link to="/admin/analytics" class="card admin-card">
        <div class="icon">📊</div>
        <h2>Аналітика</h2>
        <p>
          Статистика автомобілів, заявок, популярних моделей і терміну продажу.
        </p>
      </router-link>

      <router-link to="/admin/posts" class="card admin-card">
        <div class="icon">📰</div>
        <h2>Керування постами</h2>
        <p>
          Перегляд, пошук, редагування та видалення публікацій автоблогу.
        </p>
      </router-link>

      <router-link to="/admin/comments" class="card admin-card">
        <div class="icon">💬</div>
        <h2>Коментарі блогу</h2>
        <p>
          Перегляд, пошук і видалення коментарів користувачів під публікаціями блогу.
        </p>
      </router-link>

      <router-link to="/admin/categories" class="card admin-card">
        <div class="icon">🏷️</div>
        <h2>Категорії блогу</h2>
        <p>
          Створення, редагування та видалення категорій для публікацій автоблогу.
        </p>
      </router-link>
    </div>
  </div>
</template>

<style scoped>
.page-description {
  margin-top: -10px;
  margin-bottom: 24px;
  max-width: 760px;
  line-height: 1.7;
}

.admin-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  gap: 20px;
}

.admin-card {
  padding: 24px;
  transition: transform 0.18s ease, box-shadow 0.18s ease;
}

.admin-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 16px 30px rgba(0, 0, 0, 0.1);
}

.icon {
  width: 54px;
  height: 54px;
  display: grid;
  place-items: center;
  border-radius: 16px;
  background: #eff6ff;
  font-size: 28px;
  margin-bottom: 16px;
}

.admin-card h2 {
  margin: 0 0 10px;
  font-size: 22px;
}

.admin-card p {
  margin: 0;
  color: #6b7280;
  line-height: 1.65;
}
</style>
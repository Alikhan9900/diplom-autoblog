<template>
  <div class="app">
    <AppHeader />
    <ToastContainer />

    <main class="container main-content">
      <router-view />
    </main>

    <AppFooter />
  </div>
</template>

<script setup>
import AppHeader from './components/AppHeader.vue'
import AppFooter from './components/AppFooter.vue'
import ToastContainer from './components/ToastContainer.vue'
</script>

<style>
:root {
  --bg: #f3f4f6;
  --surface: #ffffff;
  --surface-2: #f9fafb;
  --text: #111827;
  --muted: #6b7280;
  --border: #e5e7eb;
  --primary: #2563eb;
  --primary-hover: #1d4ed8;
  --danger: #dc2626;
  --success: #16a34a;
  --shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
  --radius: 14px;
}

* {
  box-sizing: border-box;
}

html,
body,
#app {
  margin: 0;
  min-height: 100%;
  font-family: Arial, sans-serif;
  background: var(--bg);
  color: var(--text);
}

body {
  min-height: 100vh;
}

a {
  text-decoration: none;
  color: inherit;
}

button,
input,
textarea,
select {
  font: inherit;
}

button {
  cursor: pointer;
}

.app {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.main-content {
  flex: 1;
}

.container {
  max-width: 1140px;
  margin: 0 auto;
  padding: 24px 16px;
  width: 100%;
}

.page-title {
  margin: 0 0 20px;
  font-size: 32px;
  font-weight: 700;
}

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
}

.form-card {
  max-width: 760px;
  margin: 0 auto;
  padding: 24px;
}

.form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.input,
.textarea,
.select {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid var(--border);
  border-radius: 10px;
  background: white;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.input:focus,
.textarea:focus,
.select:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
}

.textarea {
  min-height: 180px;
  resize: vertical;
}

.btn {
  border: none;
  border-radius: 10px;
  padding: 12px 16px;
  color: white;
  background: var(--primary);
  transition: background 0.2s ease, transform 0.1s ease;
}

.btn:hover {
  background: var(--primary-hover);
}

.btn:active {
  transform: translateY(1px);
}

.btn-danger {
  background: var(--danger);
}

.btn-success {
  background: var(--success);
}

.message {
  margin-top: 14px;
  padding: 12px 14px;
  border-radius: 10px;
  font-size: 14px;
}

.message-error {
  background: #fef2f2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.message-success {
  background: #f0fdf4;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.meta-text {
  color: var(--muted);
  font-size: 14px;
}

.grid {
  display: grid;
  gap: 20px;
}

@media (max-width: 768px) {
  .page-title {
    font-size: 26px;
  }

  .container {
    padding: 18px 12px;
  }

  .form-card {
    padding: 18px;
  }
}
</style>
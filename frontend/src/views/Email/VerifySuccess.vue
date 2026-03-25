<template>
  <div class="verify-success-page">
    <div class="success-card">
      <div class="icon-circle">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
          class="check-icon">
          <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
        </svg>
      </div>

      <h1>Email Verified!</h1>
      <p>
        Your account is now active. Welcome to <strong>BezRab</strong>!
        Let's set up your profile to help you connect with others.
      </p>

      <div class="action-wrapper">
        <router-link v-if="userStore.user?.role === 'user'" :to="{ name: 'EditClientProfile' }" class="btn-primary">
          Complete your profile
        </router-link>

        <router-link v-else :to="{ name: 'EditProfile' }" class="btn-primary">
          Complete your profile
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useUserStore } from '@/stores/userStore.js'
import { useRoute, useRouter } from 'vue-router'
import { onMounted } from 'vue'

const userStore = useUserStore()
const route = useRoute()
const router = useRouter()

onMounted(async () => {
  const token = route.query.token

  if (!token) {
    router.push('/login')
    return
  }

  userStore.setToken(token)
  await userStore.loadUser()
})
</script>

<style scoped>
.verify-success-page {
  --success: #10b981;
  --primary: #7c3aed;
  --primary-hover: #6d28d9;
  --bg-page: #f8f9fb;
  --bg-card: #ffffff;
  --text-main: #1f2937;
  --text-muted: #6b7280;

  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  background: var(--bg-page);
  padding: 20px;
}

@media (prefers-color-scheme: dark) {
  .verify-success-page {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-muted: #94a3b8;
  }
}

.success-card {
  background: var(--bg-card);
  padding: 48px 32px;
  border-radius: 24px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
  text-align: center;
  max-width: 440px;
  width: 100%;
  animation: slideUp 0.5s ease-out;
}

.icon-circle {
  width: 80px;
  height: 80px;
  background: rgba(16, 185, 129, 0.1);
  color: var(--success);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 24px;
}

.check-icon {
  width: 40px;
  height: 40px;
}

h1 {
  font-size: 2rem;
  font-weight: 800;
  color: var(--text-main);
  margin-bottom: 12px;
  letter-spacing: -0.025em;
}

p {
  color: var(--text-muted);
  line-height: 1.6;
  margin-bottom: 32px;
}

.action-wrapper {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.btn-primary {
  background: var(--primary);
  color: white;
  padding: 14px 24px;
  border-radius: 12px;
  text-decoration: none;
  font-weight: 600;
  transition: all 0.2s ease;
  display: block;
}

.btn-primary:hover {
  background: var(--primary-hover);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
}

.btn-secondary {
  color: var(--text-muted);
  padding: 12px;
  text-decoration: none;
  font-size: 0.95rem;
  font-weight: 500;
  transition: color 0.2s;
}

.btn-secondary:hover {
  color: var(--primary);
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (max-width: 480px) {
  .success-card {
    padding: 32px 20px;
  }
}
</style>

<template>
  <div class="verify-email-page">
    <div class="verify-card">
      <div class="icon-wrapper">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="mail-icon">
          <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
        </svg>
      </div>

      <h1>Check Your Email</h1>
      <p class="description">
        We've sent a verification link to <strong>{{ email || 'your email' }}</strong>.
        Please click the link to confirm your account.
      </p>

      <div class="actions">
        <button @click="resendVerification" :disabled="loading" class="resend-btn">
          <span v-if="!loading">Resend Verification Email</span>
          <span v-else class="loader-text">Sending...</span>
        </button>
      </div>

      <Transition name="fade">
        <p v-if="message" :class="['status-message', { 'error': message.includes('Error') }]">
          {{ message }}
        </p>
      </Transition>

      <router-link to="/login" class="back-link">Back to Login</router-link>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/axios'

const loading = ref(false)
const message = ref('')
const route = useRoute()
const email = ref('')

onMounted(() => {
  email.value = route.query.email || ''
})

const resendVerification = async () => {
  if (!email.value) {
    message.value = 'Email not found. Please register again.'
    return
  }
  loading.value = true
  message.value = ''
  try {
    await api.post('/email/verification-notification', { email: email.value })
    message.value = 'Email resent successfully!'
  } catch {
    message.value = 'Error sending email. Please try again later.'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.verify-email-page {
  --primary: #7c3aed;
  --primary-hover: #6d28d9;
  --bg-container: #f8fafc;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-muted: #64748b;

  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: var(--bg-container);
  padding: 20px;
  transition: all 0.3s ease;
}

@media (prefers-color-scheme: dark) {
  .verify-email-page {
    --bg-container: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-muted: #94a3b8;
  }
}

.verify-card {
  max-width: 450px;
  width: 100%;
  background: var(--bg-card);
  padding: 40px;
  border-radius: 24px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
  text-align: center;
}

.icon-wrapper {
  width: 70px;
  height: 70px;
  background: rgba(124, 58, 237, 0.1);
  border-radius: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 24px;
  color: var(--primary);
}

.mail-icon {
  width: 35px;
  height: 35px;
}

h1 {
  font-size: 24px;
  font-weight: 700;
  color: var(--text-main);
  margin-bottom: 12px;
}

.description {
  color: var(--text-muted);
  line-height: 1.6;
  margin-bottom: 32px;
}

.resend-btn {
  width: 100%;
  padding: 12px 24px;
  background: var(--primary);
  color: white;
  border: none;
  border-radius: 12px;
  font-weight: 600;
  font-size: 16px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.resend-btn:hover:not(:disabled) {
  background: var(--primary-hover);
  transform: translateY(-1px);
}

.resend-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.status-message {
  margin-top: 20px;
  font-size: 14px;
  color: #10b981;
  font-weight: 500;
}

.status-message.error {
  color: #ef4444;
}

.back-link {
  display: inline-block;
  margin-top: 24px;
  color: var(--text-muted);
  text-decoration: none;
  font-size: 14px;
  transition: color 0.2s;
}

.back-link:hover {
  color: var(--primary);
}

.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

@media (max-width: 480px) {
  .verify-card {
    padding: 30px 20px;
  }
}
</style>

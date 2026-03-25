<template>
  <div class="profile-layout">
    <ClientSidebar />

    <div class="support-page">
      <h1>Support</h1>
      <p class="subtitle">Need help? Send us a message and we'll get back to you.</p>

      <form @submit.prevent="sendSupportMessage" class="support-form">
        <label>
          Subject
          <input v-model="subject" required />
        </label>

        <label>
          Message
          <textarea v-model="description" rows="6" required></textarea>
        </label>

        <div class="actions">
          <button class="primary-btn" @click="sendTicket">Send</button>
        </div>

        <p v-if="sent" class="notice">Thanks! We'll reply soon.</p>
      </form>
    </div>
  </div>
</template>

<script>
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'

export default {
  name: 'ClientSupport',
  components: { ClientSidebar },
  data() {
    return { subject: '', description: '', sent: false, notifications: useNotificationStore() }
  },
  methods: {
    async sendTicket() {
      try {
        await api.post('/tickets', { subject: this.subject, description: this.description })
        this.sent = true
        this.subject = ''
        this.description = ''
      } catch (e) {
        console.error('Failed to send support message', e)
        this.notifications.error('Failed to send message')
      }
    },
  },
}
</script>

<style scoped>
.profile-layout {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b4b8a;
  --input-bg: #ffffff;
  --success: #22c55e;

  display: flex;
  min-height: 100vh;
  background: var(--bg-page);
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .profile-layout {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --input-bg: #0f172a;
  }
}

.support-page {
  flex: 1;
  max-width: 800px;
  padding: 40px 20px;
  margin: 0 auto;
}

h1 {
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 8px;
}

.subtitle {
  color: var(--text-sub);
  margin-bottom: 30px;
  font-size: 15px;
  line-height: 1.5;
}

.support-form {
  background: var(--bg-card);
  padding: 30px;
  border-radius: 20px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  gap: 20px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
}

input,
textarea {
  width: 100%;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text-main);
  font-family: inherit;
  font-size: 15px;
  transition: all 0.2s ease;
}

textarea {
  resize: vertical;
  min-height: 150px;
}

input:focus,
textarea:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
}

.actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 10px;
}

.primary-btn {
  padding: 12px 32px;
  background: var(--primary);
  color: white;
  border: none;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: opacity 0.2s, transform 0.1s;
}

.primary-btn:hover {
  opacity: 0.9;
}

.primary-btn:active {
  transform: scale(0.98);
}

.notice {
  color: var(--success);
  background: rgba(34, 197, 94, 0.1);
  padding: 12px;
  border-radius: 10px;
  text-align: center;
  font-weight: 600;
  margin-top: 10px;
}

@media (max-width: 768px) {
  .profile-layout {
    flex-direction: column;
  }

  .support-page {
    width: 100%;
    padding: 20px 16px;
  }

  .support-form {
    padding: 20px;
  }

  .primary-btn {
    width: 100%;
  }
}
</style>

<template>
  <div class="page-layout">
    <SidebarMenu />

    <div class="content">
      <h1>Support</h1>

      <div class="support-card">
        <p class="subtitle">
          If you have any issues or questions, contact our support team.
        </p>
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
  </div>
</template>

<script>
import SidebarMenu from '@/components/FreelancerPageMenu/SidebarMenu.vue'
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'
export default {
  name: 'FreelancerSupport',
  components: { SidebarMenu },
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
.page-layout {
  display: flex;
  min-height: 100vh;
  background: #f7f6ff;
}

.content {
  flex: 1;
  padding: 40px;
}

h1 {
  font-size: 32px;
  margin-bottom: 16px;
}

.subtitle {
  margin-bottom: 20px;
  font-size: 14px;
  color: #555;
}

.support-card {
  background: #e9e3ff;
  border-radius: 30px;
  padding: 40px;
  max-width: 600px;
}

.support-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.support-form input,
.support-form textarea {
  padding: 10px;
  border-radius: 8px;
  border: 1px solid #ddd;
}

.primary-btn {
  padding: 10px 14px;
  border-radius: 8px;
  background: #5b4b8a;
  color: white;
  border: none;
  cursor: pointer;
}

.notice {
  color: #22c55e;
  margin-top: 12px;
}

@media (prefers-color-scheme: dark) {
  .page-layout {
    background: #13111f;
  }

  .content h1 {
    color: #f0eeff;
  }

  .support-card {
    background: #2a2540;
  }

  .subtitle {
    color: #7a74a0;
  }

  .support-form label {
    color: #c5bfde;
  }

  .support-form input,
  .support-form textarea {
    background: #1e1b2e;
    border-color: #3a3260;
    color: #d4cef0;
  }

  .support-form input::placeholder,
  .support-form textarea::placeholder {
    color: #7a74a0;
  }

  .primary-btn {
    background: #7b65c0;
  }

  .primary-btn:hover {
    background: #9478d8;
  }
}

@media (max-width: 768px) {
  .page-layout {
    flex-direction: column;
  }

  .content {
    padding: 24px 16px;
  }

  .support-card {
    padding: 24px;
    border-radius: 20px;
    max-width: 100%;
  }
}

@media (max-width: 480px) {
  .content h1 {
    font-size: 24px;
  }

  .support-card {
    padding: 16px;
    border-radius: 16px;
  }

  .support-form input,
  .support-form textarea {
    font-size: 16px;
  }

  .primary-btn {
    width: 100%;
  }
}
</style>

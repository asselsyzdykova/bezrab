<template>
  <div class="profile-layout">
    <ClientSidebar />

    <div class="settings-page">
      <h1>Settings</h1>
      <p class="subtitle">Change your account details and password</p>

      <div class="card">
        <h3>Profile</h3>
        <form @submit.prevent="saveProfile">
          <label>
            Name
            <input v-model="form.name" required />
          </label>

          <label>
            Language
            <select v-model="form.language">
              <option value="en">English</option>
              <option value="ru">Russian</option>
              <option value="sk">Slovak</option>
            </select>
          </label>

          <div class="actions">
            <button class="primary-btn">Save profile</button>
          </div>
        </form>
      </div>

      <div class="card">
        <h3>Change password</h3>
        <form @submit.prevent="changePassword">
          <label>
            Current password
            <input v-model="password.current" type="password" required />
          </label>

          <label>
            New password
            <input v-model="password.new" type="password" required />
          </label>

          <label>
            Confirm new password
            <input v-model="password.confirm" type="password" required />
          </label>

          <div class="actions">
            <button class="primary-btn">Change password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'

export default {
  name: 'ClientSettings',
  components: { ClientSidebar },
  data() {
    return {
      form: {
        name: '',
        language: 'en',
      },
      password: {
        current: '',
        new: '',
        confirm: '',
      },
      notifications: useNotificationStore(),
    }
  },
  async mounted() {
    try {
      const res = await api.get('/client/profile')
      this.form = { ...this.form, ...res.data }
    } catch (e) {
      console.warn('Could not load profile', e)
    }
    try {
      const me = await api.get('/me')
      if (me && me.data && me.data.name) {
        this.form.name = me.data.name
      }
    } catch (e) {
      console.warn('Could not load user info', e)
    }
  },
  methods: {
    async saveProfile() {
      try {
        const formData = new FormData()
        formData.append('name', this.form.name)
        formData.append('language', this.form.language)

        await api.post('/client/profile', formData)
        this.notifications.success('Profile updated')
      } catch (e) {
        console.error('Failed to save profile', e)
        this.notifications.error('Failed to save profile')
      }
    },

    async changePassword() {
      if (this.password.new !== this.password.confirm) {
        this.notifications.warning("New passwords don't match")
        return
      }

      try {
        await api.post('/change-password', {
          current_password: this.password.current,
          new_password: this.password.new,
        })

        this.notifications.success('Password changed')
        this.password = { current: '', new: '', confirm: '' }
      } catch (e) {
        console.error('Failed to change password', e)
        this.notifications.error('Failed to change password')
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

.settings-page {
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
  margin-bottom: 32px;
  font-size: 15px;
}

.card {
  background: var(--bg-card);
  padding: 24px;
  border-radius: 20px;
  margin-bottom: 24px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.card h3 {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 20px;
  padding-bottom: 12px;
  border-bottom: 1px solid var(--border);
}

form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  font-size: 14px;
  font-weight: 600;
  color: var(--text-main);
}

input,
select {
  width: 100%;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text-main);
  font-family: inherit;
  font-size: 15px;
  transition: border-color 0.2s, box-shadow 0.2s;
}

input:focus,
select:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
}

.actions {
  margin-top: 8px;
  display: flex;
  justify-content: flex-end;
}

.primary-btn {
  padding: 12px 24px;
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

@media (max-width: 768px) {
  .profile-layout {
    flex-direction: column;
  }

  .settings-page {
    width: 100%;
    padding: 20px 16px;
  }

  .card {
    padding: 20px;
  }

  .primary-btn {
    width: 100%;
  }
}
</style>

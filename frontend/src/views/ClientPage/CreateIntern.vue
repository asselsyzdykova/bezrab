<template>
  <div class="create-project">
    <h1>Create New Internship</h1>
    <p class="subtitle">Publish an internship offer</p>
    <form class="card" @submit.prevent="createIntern">
      <div class="field">
        <label>Internship title</label>
        <input v-model="intern.title" type="text" required />
      </div>

      <div class="field">
        <label>Company Name</label>
        <input v-model="intern.company" type="text" required />
      </div>

      <div class="field">
        <label>Description</label>
        <textarea v-model="intern.description" rows="4" required></textarea>
      </div>

      <div class="field">
        <label>Monthly Stipend</label>
        <div class="stipend-options">
          <label class="radio-option">
            <input v-model="intern.stipendType" type="radio" value="paid" />
            <span>Paid</span>
          </label>
          <label class="radio-option">
            <input v-model="intern.stipendType" type="radio" value="unpaid" />
            <span>Unpaid</span>
          </label>
        </div>
        <input v-if="intern.stipendType === 'paid'" v-model="intern.price" type="text" placeholder="€500 – €1000"
          required />
      </div>

      <div class="field">
        <label>Duration</label>
        <input v-model="intern.time" type="text" placeholder="e.g. 3 months" required />
      </div>

      <div class="field">
        <label>Number of Positions</label>
        <input v-model="intern.number" type="number" placeholder="e.g. 2" required />
      </div>

      <div class="actions">
        <button type="submit" class="primary">Publish Internship</button>
        <RouterLink :to="{ name: 'ClientProfile' }" exact-active-class="active" class="secondary">Cancel</RouterLink>
      </div>
    </form>
  </div>
</template>
<script setup>
import { reactive } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'

const router = useRouter()
const notifications = useNotificationStore()

const intern = reactive({
  title: '',
  company: '',
  description: '',
  stipendType: 'paid',
  price: '',
  time: '',
  number: '',
})

const createIntern = async () => {
  try {
    await api.post('/internships', intern)
    notifications.success('Internship created successfully!')
    router.push({ name: 'ClientProfile' })
  } catch (error) {
    console.error(error.response?.data || error)
    notifications.error('Failed to create internship.')
  }
}
</script>
<style scoped>
.create-project {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b3df5;
  --primary-hover: #4a2ed4;
  --input-bg: #ffffff;
  --secondary: #e2e8f0;
  --secondary-text: #475569;

  max-width: 800px;
  margin: 0 auto;
  padding: 40px 24px;
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .create-project {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --input-bg: #0f172a;
    --secondary: #334155;
    --secondary-text: #f1f5f9;
  }
}

h1 {
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 8px;
}

.subtitle {
  color: var(--text-sub);
  margin-bottom: 32px;
}

.card {
  background: var(--bg-card);
  border-radius: 24px;
  padding: 32px;
  border: 1px solid var(--border);
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
}

.field {
  margin-bottom: 24px;
}

label {
  display: block;
  font-weight: 600;
  margin-bottom: 8px;
  font-size: 14px;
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

input:focus,
textarea:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
}

textarea {
  resize: vertical;
}

.stipend-options {
  display: flex;
  gap: 24px;
  margin-bottom: 16px;
  padding: 12px;
  background: var(--bg-page);
  border-radius: 12px;
  width: fit-content;
}

.radio-option {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  font-weight: 600;
  font-size: 14px;
  color: var(--text-main);
}

.radio-option input[type="radio"] {
  width: 18px;
  height: 18px;
  accent-color: var(--primary);
  cursor: pointer;
}

.actions {
  display: flex;
  gap: 16px;
  margin-top: 40px;
}

.primary {
  flex: 2;
  background: var(--primary);
  color: white;
  border: none;
  padding: 14px;
  border-radius: 14px;
  font-weight: 700;
  font-size: 16px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.primary:hover {
  background: var(--primary-hover);
  transform: translateY(-1px);
}

.primary:active {
  transform: translateY(0);
}

.secondary {
  flex: 1;
  background: var(--secondary);
  color: var(--secondary-text);
  border: none;
  padding: 14px;
  border-radius: 14px;
  font-weight: 600;
  text-decoration: none;
  text-align: center;
  transition: opacity 0.2s;
}

.secondary:hover {
  opacity: 0.8;
}

@media (max-width: 640px) {
  .card {
    padding: 20px;
  }

  .actions {
    flex-direction: column;
  }

  .primary, .secondary {
    width: 100%;
  }

  .stipend-options {
    width: 100%;
    justify-content: space-around;
  }
}
</style>

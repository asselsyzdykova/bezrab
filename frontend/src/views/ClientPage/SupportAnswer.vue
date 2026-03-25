<template>
  <div class="answer-page">
    <h2>Support Ticket Response</h2>

    <div v-if="loading" class="loading">Loading...</div>

    <div v-else-if="ticket">
      <h3 class="ticket-title">{{ ticket.subject }}</h3>
      <p class="ticket-status">Status: <strong>{{ ticket.status }}</strong></p>

      <div class="response" v-if="ticket.response">
        <h4>Support Response:</h4>
        <p>{{ ticket.response }}</p>
        <small class="time">Answered at: {{ formatDate(ticket.updated_at) }}</small>
        <small v-if="ticket.manager && ticket.manager.user" class="manager">
          Answered by: {{ ticket.manager.user.name }}
        </small>
        <small v-if="ticket.manager && ticket.manager.user" class="manager">
          Email: {{ ticket.manager.user.email }}
        </small>
      </div>

      <div v-else class="no-response">
        <p>This ticket has not been answered yet.</p>
      </div>

      <div v-if="ticket.manager" class="report-button">
        <button v-if="user && user.role !== 'admin'" @click="showModal = true">Report Manager</button>
      </div>

      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal">
          <h3>Report Manager</h3>
          <textarea v-model="reportDescription" placeholder="Describe the issue..." rows="4"></textarea>
          <div class="modal-actions">
            <button @click="submitReport">Submit</button>
            <button @click="showModal = false" class="cancel">Cancel</button>
          </div>
        </div>
      </div>
    </div>

    <div v-else class="empty">Ticket not found.</div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'

const route = useRoute()
const ticketId = route.params.id
const notifications = useNotificationStore()

const ticket = ref(null)
const loading = ref(true)
const showModal = ref(false)
const reportDescription = ref('')

const loadTicket = async () => {
  try {
    const res = await api.get(`/tickets/${ticketId}`)
    ticket.value = res.data
  } catch (err) {
    console.error('Failed to load ticket:', err)
  } finally {
    loading.value = false
  }
}

const formatDate = (date) => new Date(date).toLocaleString()

const submitReport = async () => {
  if (!ticket.value?.manager) return

  try {
    await api.post('/reports', {
      reported_user_id: ticket.value.manager.user.id,
      ticket_id: ticket.value.id,
      reason: 'Issue with manager',
      description: reportDescription.value
    })
    notifications.success('Report submitted successfully!')
    reportDescription.value = ''
    showModal.value = false
  } catch (err) {
    console.error('Failed to submit report:', err)
    notifications.error('Failed to submit report')
  }
}

onMounted(() => {
  loadTicket()
})
</script>

<style scoped>
.answer-page {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b4b8a;
  --danger: #ef4444;
  --danger-hover: #dc2626;
  --warning-bg: #fffbeb;
  --warning-text: #92400e;

  max-width: 800px;
  margin: 0 auto;
  padding: 40px 24px;
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .answer-page {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --warning-bg: rgba(251, 191, 36, 0.1);
    --warning-text: #fbbf24;
  }
}

.ticket-title {
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 12px;
  line-height: 1.2;
}

.ticket-status {
  font-size: 14px;
  color: var(--text-sub);
  margin-bottom: 32px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.ticket-status strong {
  color: var(--primary);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.response {
  background: var(--bg-card);
  padding: 32px;
  border-radius: 20px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.response h4 {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 16px;
  color: var(--primary);
}

.response p {
  font-size: 16px;
  line-height: 1.6;
  color: var(--text-main);
  white-space: pre-line;
}

.time,
.manager {
  display: block;
  margin-top: 16px;
  font-size: 13px;
  color: var(--text-sub);
}

.manager {
  margin-top: 4px;
  padding-top: 4px;
}

.no-response {
  background: var(--warning-bg);
  padding: 20px;
  border-radius: 16px;
  color: var(--warning-text);
  font-weight: 500;
  text-align: center;
  border: 1px solid var(--border);
}

.report-button {
  margin-top: 24px;
  display: flex;
  justify-content: flex-end;
}

.report-button button {
  background: transparent;
  color: var(--danger);
  border: 1px solid var(--danger);
  padding: 10px 20px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.report-button button:hover {
  background: var(--danger);
  color: white;
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.7);
  backdrop-filter: blur(4px);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1000;
  padding: 20px;
}

.modal {
  background: var(--bg-card);
  padding: 32px;
  border-radius: 24px;
  max-width: 450px;
  width: 100%;
  border: 1px solid var(--border);
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

.modal h3 {
  font-size: 20px;
  font-weight: 700;
  margin-bottom: 16px;
}

.modal textarea {
  width: 100%;
  padding: 14px;
  margin: 16px 0;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--bg-page);
  color: var(--text-main);
  font-family: inherit;
  resize: none;
  transition: border-color 0.2s;
}

.modal textarea:focus {
  outline: none;
  border-color: var(--danger);
}

.modal-actions {
  display: flex;
  gap: 12px;
}

.modal-actions button {
  flex: 1;
  padding: 12px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  border: none;
  transition: all 0.2s;
}

.modal-actions button.cancel {
  background: var(--secondary);
  color: var(--secondary-text);
}

.modal-actions button:not(.cancel) {
  background: var(--danger);
  color: #fff;
}

.modal-actions button:not(.cancel):hover {
  background: var(--danger-hover);
  transform: translateY(-1px);
}

@media (max-width: 640px) {
  .ticket-title {
    font-size: 22px;
  }

  .response {
    padding: 20px;
  }

  .modal-actions {
    flex-direction: column-reverse;
  }
}
</style>

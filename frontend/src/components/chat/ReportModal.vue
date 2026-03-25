<template>
  <div v-if="modelValue" class="report-modal" @click.self="close">
    <div class="report-box">
      <h3>Report User</h3>

      <label class="report-label">Reason</label>
      <select v-model="reportReason" class="report-select">
        <option disabled value="">Select reason</option>
        <option>Spam</option>
        <option>Offensive behavior</option>
        <option>Fraud</option>
        <option>Inappropriate content</option>
        <option>Violation of terms</option>
        <option>Other</option>
      </select>

      <label class="report-label">Description</label>
      <textarea v-model="reportDescription" placeholder="Describe the problem..." rows="3"
        class="report-textarea"></textarea>

      <div class="report-actions">
        <button class="cancel-btn" @click="close">Cancel</button>
        <button class="submit-btn" @click="submitReport">Submit</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'


const props = defineProps({
  reportedUserId: {
    type: [String, Number],
    required: true
  },
  modelValue: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:modelValue', 'submitted'])

const reportReason = ref('')
const reportDescription = ref('')

const notifications = useNotificationStore()

const close = () => {
  emit('update:modelValue', false)
  reportReason.value = ''
  reportDescription.value = ''
}

const submitReport = async () => {
  if (!reportReason.value) {
    notifications.error('Please select a reason')
    return
  }

  try {
    await api.post('/reports', {
      reported_user_id: props.reportedUserId,
      reason: reportReason.value,
      description: reportDescription.value
    })

    notifications.success('Report submitted successfully')
    emit('submitted')
    close()
  } catch (e) {
    console.error(e)
    notifications.error('Failed to submit report')
  }
}
</script>

<style scoped>
.report-modal {
  --bg: #ffffff;
  --text: #1e293b;
  --label: #64748b;
  --input-bg: #ffffff;
  --input-border: #e2e8f0;
  --overlay: rgba(15, 23, 42, 0.6);

  position: fixed;
  inset: 0;
  background: var(--overlay);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  padding: 16px;
}

@media (prefers-color-scheme: dark) {
  .report-modal {
    --bg: #1e293b;
    --text: #f1f5f9;
    --label: #94a3b8;
    --input-bg: #0f172a;
    --input-border: #334155;
    --overlay: rgba(0, 0, 0, 0.7);
  }
}

.report-box {
  background: var(--bg);
  color: var(--text);
  padding: 24px;
  border-radius: 20px;
  width: 100%;
  max-width: 400px;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
}

h3 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
}

.report-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--label);
  margin-bottom: -10px;
}

.report-select,
.report-textarea {
  width: 100%;
  padding: 12px;
  border-radius: 12px;
  border: 1px solid var(--input-border);
  background: var(--input-bg);
  color: var(--text);
  font-family: inherit;
  font-size: 16px !important; /* Убирает авто-зум на iOS */
  box-sizing: border-box;
  outline: none;
  transition: border-color 0.2s;
}

.report-select:focus,
.report-textarea:focus {
  border-color: #ef4444;
}

.report-textarea {
  resize: none;
}

.report-actions {
  display: flex;
  gap: 12px;
  margin-top: 8px;
}

.cancel-btn,
.submit-btn {
  flex: 1;
  padding: 12px;
  border-radius: 12px;
  font-weight: 600;
  font-size: 15px;
  cursor: pointer;
  transition: 0.2s;
  border: none;
}

.cancel-btn {
  background: transparent;
  border: 1px solid var(--input-border);
  color: var(--text);
}

.submit-btn {
  background: #ef4444;
  color: white;
}

.submit-btn:active {
  transform: scale(0.96);
}

@media (max-width: 480px) {
  .report-modal {
    align-items: flex-end;
    padding: 0;
  }

  .report-box {
    border-radius: 24px 24px 0 0;
    padding: 24px 20px 40px;
    animation: slideUp 0.3s ease-out;
  }
}

@keyframes slideUp {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}
</style>

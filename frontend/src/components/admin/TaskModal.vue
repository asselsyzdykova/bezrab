<template>
  <div class="modal-overlay-task" @click.self="$emit('close')">
    <div class="modal-task">
      <div class="modal-header">
        <h2>Create Task for {{ manager?.name }}</h2>
        <button @click="$emit('close')" class="close-btn">✖</button>
      </div>

      <div class="form-group">
        <label>Task title</label>
        <input v-model="form.title" placeholder="Enter a task title..." />
      </div>

      <div class="form-group">
        <label>Description</label>
        <textarea v-model="form.description" rows="4"></textarea>
      </div>

      <div class="form-group">
        <label>Deadline</label>
        <input ref="deadlineInput" placeholder="Select deadline" class="date-input" />
      </div>

      <div class="modal-actions">
        <button class="btn primary" :disabled="loading" @click="submit">
          {{ loading ? 'Creating...' : 'Create Task' }}
        </button>
        <button class="btn ghost" @click="$emit('close')">Cancel</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.min.css'

const props = defineProps(['manager', 'loading'])
const emit = defineEmits(['close', 'submit'])

const deadlineInput = ref(null)
const form = reactive({
  title: '',
  description: '',
  deadline: ''
})

onMounted(() => {
  flatpickr(deadlineInput.value, {
    dateFormat: "Y-m-d",
    minDate: "today",
    disableMobile: "true",
    onChange: (_, dateStr) => form.deadline = dateStr
  })
})

const submit = () => emit('submit', { ...form, manager_id: props.manager.id })
</script>
<style scoped>
:root {
  --modal-bg: #ffffff;
  --modal-text: #1e293b;
  --label-text: #334155;
  --input-bg: #ffffff;
  --input-border: #e2e8f0;
  --overlay: rgba(15, 23, 42, 0.55);
  --primary: #5b3df5;
}

@media (prefers-color-scheme: dark) {
  .modal-overlay-task {
    --modal-bg: #13111f;
    --modal-text: #f1f5f9;
    --label-text: #94a3b8;
    --input-bg: #13111f;
    --input-border: #334155;
    --overlay: rgba(0, 0, 0, 0.7);
  }
}

.modal-overlay-task {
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

.modal-task {
  width: 100%;
  max-width: 500px;
  max-height: 90vh;
  overflow-y: auto;
  background: var(--modal-bg);
  color: var(--modal-text);
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 25px 60px rgba(0, 0, 0, 0.2);
  -webkit-overflow-scrolling: touch;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
}

.modal-header h2 {
  font-size: 18px;
  font-weight: 600;
  margin: 0;
}

.close-btn {
  background: none;
  border: none;
  font-size: 20px;
  cursor: pointer;
  color: var(--label-text);
}

.form-group {
  display: flex;
  flex-direction: column;
  margin-bottom: 18px;
}

.form-group label {
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 6px;
  color: var(--label-text);
}

.form-group input,
.form-group textarea {
  padding: 12px;
  background: var(--input-bg);
  color: var(--modal-text);
  border: 1px solid var(--input-border);
  border-radius: 10px;
  font-size: 16px !important;
  width: 100%;
  box-sizing: border-box;
}

.form-group input:focus,
.form-group textarea:focus {
  border-color: var(--primary);
  outline: none;
  box-shadow: 0 0 0 3px rgba(91, 61, 245, 0.15);
}

.modal-actions {
  display: flex;
  gap: 12px;
  margin-top: 24px;
}

.btn {
  padding: 14px 20px;
  border-radius: 12px;
  border: none;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  flex: 1;
}

.btn.primary {
  background: var(--primary);
  color: white;
}

.btn.ghost {
  background: transparent;
  border: 1px solid var(--input-border);
  color: var(--modal-text);
}

@media (max-width: 480px) {
  .modal-overlay-task {
    align-items: flex-end;
    padding: 0;
  }

  .modal-task {
    border-radius: 20px 20px 0 0;
    max-height: 92vh;
    padding: 24px 20px 34px;
    animation: slideUp 0.3s ease-out;
  }

  .modal-actions {
    flex-direction: column;
  }

  .btn.primary { order: 1; }
  .btn.ghost { order: 2; }
}

@media (min-width: 481px) and (max-width: 1024px) {
  .modal-task {
    max-width: 80%;
  }
}

@keyframes slideUp {
  from { transform: translateY(100%); }
  to { transform: translateY(0); }
}

:deep(.flatpickr-calendar) {
  border-radius: 12px;
}

@media (prefers-color-scheme: dark) {
  :deep(.flatpickr-calendar) {
    background: #13111f;
    border: 1px solid #13111f;
    color: #f1f5f9;
  }
  :deep(.flatpickr-day), :deep(.flatpickr-month), :deep(.flatpickr-weekday) {
    color: #f1f5f9 !important;
  }
}
</style>

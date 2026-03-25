<template>
  <div class="form-group">
    <label>Portfolio Links</label>
    <div class="portfolio-input">
      <input v-model="newLink" type="url" placeholder="https://github.com/yourproject" />
      <button type="button" @click="addLink">+ Add</button>
    </div>
    <p class="portfolio-hint">Press "+ Add" to save the link before submitting</p>
    <div class="portfolio-links">
      <div v-for="(link, i) in modelValue" :key="i" class="portfolio-link">
        <a :href="link" target="_blank">{{ link }}</a>
        <button type="button" class="remove-link" @click="removeLink(i)">×</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useNotificationStore } from '@/stores/notificationStore'

const props = defineProps({
  modelValue: { type: Array, default: () => [] }
})
const emit = defineEmits(['update:modelValue'])
const notifications = useNotificationStore()
const newLink = ref('')

const addLink = () => {
  const url = newLink.value.trim()
  if (!url) return
  if (!url.startsWith('http')) {
    notifications.error('Please enter a valid URL')
    return
  }
  if (!props.modelValue.includes(url)) {
    emit('update:modelValue', [...props.modelValue, url])
  }
  newLink.value = ''
}

const removeLink = (index) => {
  const updated = [...props.modelValue]
  updated.splice(index, 1)
  emit('update:modelValue', updated)
}
</script>

<style scoped>
.form-group {
  margin-bottom: 16px;
  display: flex;
  flex-direction: column;
}

.portfolio-input {
  display: flex;
  gap: 10px;
  margin-bottom: 6px;
}

.portfolio-input input {
  flex: 1;
  padding: 10px;
  border-radius: 10px;
  border: 1px solid #ddd;
  font-size: 14px;
}

.portfolio-input button {
  padding: 10px 16px;
  background: #7b65c0;
  color: white;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  font-size: 13px;
  white-space: nowrap;
  transition: opacity 0.2s;
}

.portfolio-input button:hover {
  opacity: 0.85;
}

.portfolio-hint {
  font-size: 12px;
  color: #9d96c0;
  margin: 0 0 10px;
}

.portfolio-links {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 8px;
}

.portfolio-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 10px 14px;
  background: #efeaff;
  border-radius: 10px;
}

.portfolio-link a {
  color: #5b3df5;
  font-size: 13px;
  text-decoration: none;
  word-break: break-all;
  flex: 1;
}

.portfolio-link a:hover {
  text-decoration: underline;
}

.remove-link {
  background: #fee2e2;
  color: #dc2626;
  border: none;
  border-radius: 8px;
  width: 28px;
  height: 28px;
  padding: 0;
  font-size: 16px;
  cursor: pointer;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: opacity 0.2s;
}

.remove-link:hover {
  opacity: 0.8;
}

label {
  font-weight: 600;
  margin-bottom: 8px;
  font-size: 14px;
}

@media (prefers-color-scheme: dark) {
  .portfolio-input input {
    background: #1e1b2e;
    border-color: #3a3260;
    color: #d4cef0;
  }

  .portfolio-input input::placeholder {
    color: #7a74a0;
  }

  .portfolio-link {
    background: #2a2540;
  }

  .portfolio-link a {
    color: #a48fd8;
  }

  .portfolio-hint {
    color: #7a74a0;
  }

  .remove-link {
    background: rgba(239, 68, 68, 0.15);
    color: #fca5a5;
  }

  label {
    color: #d4cef0;
  }
}
</style>

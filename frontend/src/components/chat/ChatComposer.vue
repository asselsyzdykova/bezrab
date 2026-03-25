<template>
  <form @submit.prevent="handleSend" class="composer">
    <div class="input-area">
      <textarea
        v-model="body"
        placeholder="Write a message..."
        rows="1"
        :disabled="isSending"
        @keydown.enter.exact.prevent="addNewLine"
        @keydown.ctrl.enter.prevent="handleSend"
        @keydown.meta.enter.prevent="handleSend"
      ></textarea>

      <span v-if="attachmentName" class="file-name">📎 {{ attachmentName }}</span>
    </div>

    <label class="file-button" :class="{ disabled: isSending }">
      <input ref="fileInput" type="file" @change="onFileChange" :disabled="isSending" />
      📎
    </label>

    <button type="submit" :disabled="isSending">
      <span v-if="isSending" class="spinner"></span>
      <span v-else>Send</span>
    </button>
  </form>
</template>

<script setup>
import { ref, defineEmits, defineProps } from 'vue'

const props = defineProps({
  initialBody: { type: String, default: '' }
})

const emit = defineEmits(['send'])

const body = ref(props.initialBody)
const attachmentFile = ref(null)
const attachmentName = ref('')
const fileInput = ref(null)
const isSending = ref(false)

const handleSend = async () => {
  if (!body.value.trim() && !attachmentFile.value) return
  if (isSending.value) return

  isSending.value = true
  try {
    await new Promise((resolve, reject) => {
      emit('send', { body: body.value, file: attachmentFile.value, resolve, reject })
    })
    body.value = ''
    attachmentFile.value = null
    attachmentName.value = ''
    if (fileInput.value) fileInput.value.value = ''
  } catch {
    //ign
  } finally {
    isSending.value = false
  }
}

const addNewLine = () => {
  body.value += '\n'
}

const onFileChange = (event) => {
  const file = event.target.files?.[0]
  if (!file) return
  attachmentFile.value = file
  attachmentName.value = file.name
}
</script>

<style scoped>
.composer {
  --bg: #ffffff;
  --input-bg: #fafafa;
  --border: #e5e7eb;
  --text: #1f2937;
  --secondary-text: #6b7280;
  --primary: #5b3df5;
  --shadow: rgba(0, 0, 0, 0.08);
}

@media (prefers-color-scheme: dark) {
  .composer {
    --bg: #1e293b;
    --input-bg: #0f172a;
    --border: #334155;
    --text: #f1f5f9;
    --secondary-text: #94a3b8;
    --shadow: rgba(0, 0, 0, 0.3);
  }
}

.composer {
  display: flex;
  gap: 10px;
  align-items: flex-end;
  background: var(--bg);
  padding: 12px;
  border-radius: 16px;
  box-shadow: 0 8px 20px var(--shadow);
  transition: background 0.3s ease;
  width: 100%;
  box-sizing: border-box;
}

.input-area {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.composer textarea {
  width: 100%;
  padding: 10px 14px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text);
  resize: none;
  font-family: inherit;
  font-size: 16px !important;
  line-height: 1.5;
  min-height: 42px;
  max-height: 150px;
  overflow-y: auto;
  box-sizing: border-box;
  transition: all 0.2s ease;
}

.composer textarea:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(91, 61, 245, 0.15);
}

.composer textarea:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.file-name {
  font-size: 12px;
  color: var(--secondary-text);
  background: var(--input-bg);
  padding: 3px 10px;
  border-radius: 8px;
  border: 1px solid var(--border);
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.file-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  min-width: 42px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text);
  cursor: pointer;
  transition: 0.2s;
  flex-shrink: 0;
}

.file-button.disabled {
  opacity: 0.5;
  cursor: not-allowed;
  pointer-events: none;
}

.file-button input {
  display: none;
}

.composer button[type="submit"] {
  padding: 10px 18px;
  height: 42px;
  min-width: 72px;
  border-radius: 12px;
  background: var(--primary);
  color: white;
  border: none;
  font-weight: 600;
  font-size: 15px;
  cursor: pointer;
  transition: transform 0.1s, opacity 0.2s;
  box-shadow: 0 4px 12px rgba(91, 61, 245, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.composer button[type="submit"]:active:not(:disabled) {
  transform: scale(0.96);
}

.composer button[type="submit"]:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
  display: inline-block;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 480px) {
  .composer {
    gap: 8px;
    padding: 10px;
    border-radius: 0;
    padding-bottom: env(safe-area-inset-bottom, 10px);
  }

  .composer button[type="submit"] {
    padding: 10px 14px;
    font-size: 14px;
    min-width: 60px;
  }

  .file-button {
    width: 40px;
    height: 40px;
    min-width: 40px;
  }
}

@media (min-width: 481px) and (max-width: 1024px) {
  .composer {
    max-width: 90%;
    margin: 0 auto;
  }
}
</style>

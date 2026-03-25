<template>
  <div :class="['message', message.sender_id === userId ? 'out' : 'in']">
    <div class="meta">{{ message.sender.name }} • {{ formattedDate }}</div>

    <div class="body" v-if="message.body">{{ message.body }}</div>

    <div class="attachment" v-if="message.attachment_url">
      <button
        v-if="isImage(message.attachment_url)"
        class="attachment-image-button"
        @click="$emit('open-attachment', message.attachment_url)"
      >
        <img :src="message.attachment_url" alt="Attachment" />
      </button>

      <div v-else class="attachment-file" @click="$emit('download', message)">
        <span class="attachment-icon">📄</span>
        <span class="attachment-filename">{{ message.attachment_name || 'File' }}</span>
      </div>

      <a
        class="attachment-download"
        :href="message.attachment_url"
        :download="message.attachment_name || ''"
      >
        Download
      </a>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  message: { type: Object, required: true },
  userId: { type: [Number, String], required: true }
})

const formattedDate = computed(() => {
  return new Date(props.message.created_at).toLocaleString()
})

const isImage = (url) => /\.(png|jpe?g|gif|webp)$/i.test(String(url))
</script>

<style scoped>
.message {
  --in-bg: #ffffff;
  --out-bg: #ece6ff;
  --text: #2f2f2f;
  --meta: #6b7280;
  --border-in: rgba(0, 0, 0, 0.04);
  --border-out: rgba(91, 61, 245, 0.12);
  --file-bg: #ffffff;
  --file-border: #e5e7eb;
  --accent: #4f46e5;

  padding: 12px 14px;
  border-radius: 16px;
  max-width: 85%;
  display: flex;
  flex-direction: column;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  word-break: break-word;
  overflow-wrap: anywhere;
  transition: background 0.3s ease;
}

@media (prefers-color-scheme: dark) {
  .message {
    --in-bg: #1e293b;
    --out-bg: #312e81;
    --text: #f1f5f9;
    --meta: #94a3b8;
    --border-in: #334155;
    --border-out: #4338ca;
    --file-bg: #0f172a;
    --file-border: #334155;
    --accent: #818cf8;
  }
}

.message.in {
  background: var(--in-bg);
  align-self: flex-start;
  border: 1px solid var(--border-in);
  border-bottom-left-radius: 4px;
}

.message.out {
  background: var(--out-bg);
  align-self: flex-end;
  border: 1px solid var(--border-out);
  border-bottom-right-radius: 4px;
  margin-left: auto;
}

.meta {
  font-size: 11px;
  font-weight: 500;
  color: var(--meta);
  margin-bottom: 6px;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.body {
  font-size: 15px;
  line-height: 1.5;
  color: var(--text);
}

.attachment {
  margin-top: 10px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.attachment img {
  width: 100%;
  max-width: 280px;
  max-height: 200px;
  object-fit: cover;
  border-radius: 10px;
  display: block;
}

.attachment-image-button {
  background: none;
  border: none;
  padding: 0;
  cursor: pointer;
  overflow: hidden;
  border-radius: 10px;
}

.attachment-file {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: 12px;
  background: var(--file-bg);
  border: 1px solid var(--file-border);
  cursor: pointer;
}

.attachment-filename {
  font-size: 14px;
  font-weight: 500;
  color: var(--accent);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.attachment-download {
  font-size: 12px;
  color: var(--accent);
  text-decoration: none;
  font-weight: 600;
  opacity: 0.8;
  margin-top: 4px;
}

.attachment-download:hover {
  opacity: 1;
}

@media (max-width: 480px) {
  .message {
    max-width: 90%;
    padding: 10px 12px;
  }
  .attachment img {
    max-width: 100%;
  }
}

@media (min-width: 481px) and (max-width: 1024px) {
  .message {
    max-width: 75%;
  }
}
</style>

<template>
  <div class="page-layout">
    <SidebarMenu v-if="user.role === 'freelancer'" :userName="user.name" />
    <ClientSidebar v-if="user.role === 'user'" />

    <div class="chat-page">
      <div class="header-chat">
        <h1>Chat with {{ partner?.name || '...' }}</h1>
        <div class="header-actions">
          <button v-if="user.role != 'admin'" class="btn btn-danger" @click="showReportModal = true">Report</button>
          <button v-if="user.role === 'freelancer'" class="btn btn-primary" @click="openModal = true">Create Project</button>
        </div>
      </div>

      <ReportModal v-model="showReportModal" :reportedUserId="route.params.id" />

      <div class="messages" ref="messagesContainer">
        <button v-if="hasMore" class="btn btn-ghost load-more" @click="loadMore" :disabled="isLoadingMore">
          {{ isLoadingMore ? 'Loading...' : 'Load older messages' }}
        </button>
        <MessageItem
          v-for="m in messages"
          :key="m.id"
          :message="m"
          :user-id="user.id"
          @open-attachment="selectedAttachment = $event"
        />
      </div>

      <AttachmentModal :url="selectedAttachment" :visible="!!selectedAttachment" @close="closeAttachment" />
      <ChatComposer @send="handleSendMessage" />
    </div>

    <!-- Create Project Modal -->
    <div v-if="openModal" class="modal-overlay" @click.self="openModal = false">
      <div class="modal-cont">
        <h2>Create Project</h2>

        <input v-model="name" class="field" placeholder="Project Name" />
        <textarea v-model="description" class="field field-textarea" placeholder="Description"></textarea>

        <div class="form-group">
          <label class="field-label">Deadline</label>
          <input ref="deadlineInput" placeholder="Select deadline" class="field" />
        </div>

        <div class="milestones-header">
          <h3>Milestones</h3>
        </div>

        <div v-for="(milestone, index) in milestones" :key="index" class="milestone-row">
          <input v-model="milestone.title" class="field" placeholder="Milestone name" />
          <input v-model="milestone.price" type="number" class="field field-price" placeholder="Price €" />
          <button v-if="milestones.length > 1" class="btn-remove" @click="removeMilestone(index)">✕</button>
        </div>

        <button class="btn-add-milestone" @click="addMilestone">+ Add milestone</button>

        <p class="total">
          Total: <strong>{{ milestones.reduce((t, m) => t + Number(m.price || 0), 0) }} €</strong>
        </p>

        <div class="modal-actions">
          <button class="btn btn-ghost" @click="openModal = false">Cancel</button>
          <button class="btn btn-primary" @click="createProject">Create Project</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, nextTick, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/axios'
import SidebarMenu from '@/components/FreelancerPageMenu/SidebarMenu.vue'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'
import ReportModal from '@/components/chat/ReportModal.vue'
import AttachmentModal from '@/components/chat/AttachmentModal.vue'
import MessageItem from '@/components/chat/MessageItem.vue'
import ChatComposer from '@/components/chat/ChatComposer.vue'
import { useNotificationStore } from '@/stores/notificationStore'
import flatpickr from 'flatpickr'
import 'flatpickr/dist/flatpickr.min.css'

const notifications = useNotificationStore()
const route = useRoute()
const messages = ref([])
const selectedAttachment = ref(null)
const currentPage = ref(1)
const hasMore = ref(false)
const isLoadingMore = ref(false)
const user = ref({})
const partner = ref(null)
let channel = null
let pollInterval = null

const showReportModal = ref(false)
const messagesContainer = ref(null)
const shouldScrollToBottom = ref(true)
const openModal = ref(false)
const name = ref('')
const description = ref('')
const deadlineInput = ref(null)
const deadline = ref('')

const milestones = ref([{ title: '', price: '' }])

const addMilestone = () => milestones.value.push({ title: '', price: '' })
const removeMilestone = (index) => milestones.value.splice(index, 1)

const createProject = async () => {
  try {
    await api.post('/freelancer-projects', {
      name: name.value,
      description: description.value,
      deadline: deadline.value,
      client_id: route.params.id,
      milestones: milestones.value
    })
    notifications.success('Project created')
    openModal.value = false
  } catch (e) {
    console.error(e)
    notifications.error('Failed to create project')
  }
}

const scrollToBottom = async (smooth = true) => {
  await nextTick()
  if (!messagesContainer.value) return
  const container = messagesContainer.value
  const distanceToBottom = container.scrollHeight - container.scrollTop - container.clientHeight
  if (shouldScrollToBottom.value || distanceToBottom < 200) {
    container.scrollTo({ top: container.scrollHeight, behavior: smooth ? 'smooth' : 'auto' })
  }
}

const handleSendMessage = async ({ body, file }) => {
  if (!body.trim() && !file) return
  try {
    let res
    if (file) {
      const formData = new FormData()
      formData.append('receiver_id', Number(route.params.id))
      if (body.trim()) formData.append('body', body)
      formData.append('attachment', file)
      res = await api.post('/messages', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    } else {
      res = await api.post('/messages', {
        receiver_id: Number(route.params.id),
        body: body.trim(),
      })
    }
    messages.value.push(res.data)
    nextTick(() => scrollToBottom(true))
  } catch (e) {
    console.error(e)
    notifications.error('Failed to send message')
  }
}

const markConversationRead = async (partnerId) => {
  try {
    await api.post(`/messages/${partnerId}/read`)
  } catch (e) {
    console.error('Failed to mark messages as read', e)
  }
}

const fetchMessages = async (page = 1, append = true) => {
  const partnerId = route.params.id
  const res = await api.get(`/messages/${partnerId}`, { params: { page, per_page: 20 } })
  const data = res.data?.data || []
  if (append) {
    messages.value = [...data, ...messages.value]
  } else {
    messages.value = data
  }
  const meta = res.data?.meta
  hasMore.value = meta ? meta.current_page < meta.last_page : false
}

const fetchNewMessagesSilently = async () => {
  if (!messages.value.length) return
  const lastMessageId = messages.value[messages.value.length - 1].id
  try {
    const res = await api.get(`/messages/${route.params.id}`, { params: { page: 1, per_page: 20 } })
    const data = res.data?.data || []
    const newMessages = data.filter(m => m.id > lastMessageId)
    if (newMessages.length > 0) {
      messages.value.push(...newMessages)
      await markConversationRead(route.params.id)
      scrollToBottom(true)
    }
  } catch { /* ignore */ }
}

const loadMore = async () => {
  if (!hasMore.value || isLoadingMore.value) return
  isLoadingMore.value = true
  try {
    currentPage.value += 1
    await fetchMessages(currentPage.value, true)
  } catch (e) {
    console.error(e)
  } finally {
    isLoadingMore.value = false
  }
}

const closeAttachment = () => { selectedAttachment.value = null }

onMounted(async () => {
  try {
    const meRes = await api.get('/me')
    user.value = meRes.data
    const partnerRes = await api.get(`/users/${route.params.id}`)
    partner.value = partnerRes.data
    currentPage.value = 1
    await fetchMessages(currentPage.value, false)
    await markConversationRead(route.params.id)
    shouldScrollToBottom.value = true
    await scrollToBottom(false)
    pollInterval = setInterval(fetchNewMessagesSilently, 3000)
    try {
      const echoModule = await import('@/services/echo')
      const echo = echoModule.initEcho ? echoModule.initEcho() : echoModule.default?.initEcho
      if (echo) {
        channel = echo.private(`user.${user.value.id}`)
        channel.listen('MessageSent', async (payload) => {
          if (payload.sender_id === Number(route.params.id)) {
            if (!messages.value.find(m => m.id === payload.id)) {
              messages.value.push(payload)
              await markConversationRead(route.params.id)
              scrollToBottom(true)
            }
          }
        })
      }
    } catch (err) {
      console.warn('Echo not available, relying on polling', err)
    }
  } catch (e) {
    console.error(e)
  }
  messagesContainer.value?.addEventListener('scroll', () => {
    if (!messagesContainer.value) return
    const container = messagesContainer.value
    const atBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 100
    shouldScrollToBottom.value = atBottom
  })
})

watch(openModal, (val) => {
  if (val) {
    nextTick(() => {
      flatpickr(deadlineInput.value, {
        minDate: 'today',
        dateFormat: 'Y-m-d',
        onChange: (_, dateStr) => { deadline.value = dateStr }
      })
    })
  }
})

onBeforeUnmount(() => {
  if (channel) channel.stopListening('MessageSent')
  if (pollInterval) clearInterval(pollInterval)
})
</script>

<style scoped>
.page-layout {
  --bg-page:       #f7f6ff;
  --bg-card:       #ffffff;
  --text-main:     #2b2b2b;
  --text-sub:      #666666;
  --border:        #e5e7eb;
  --input-bg:      #fafafa;
  --overlay:       rgba(0, 0, 0, 0.45);

  --primary:       #5b3df5;
  --primary-hover: #4a2ed4;
  --danger:        #ef4444;
  --danger-hover:  #dc2626;

  --radius-sm:     8px;
  --radius-md:     12px;
  --radius-lg:     16px;

  display: flex;
  min-height: 100vh;
  background: var(--bg-page);
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .page-layout {
    --bg-page:   #0f172a;
    --bg-card:   #1e293b;
    --text-main: #f1f5f9;
    --text-sub:  #94a3b8;
    --border:    #334155;
    --input-bg:  #0f172a;
    --overlay:   rgba(0, 0, 0, 0.7);
    --primary:   #818cf8;
    --primary-hover: #6366f1;
  }
}

.chat-page {
  flex: 1;
  max-width: 1200px;
  margin: 32px auto;
  padding: 0 28px 40px;
  width: 100%;
}

.header-chat {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
}

.chat-page h1 {
  font-size: 28px;
  font-weight: 800;
  margin: 0;
}

.header-actions {
  display: flex;
  gap: 10px;
  align-items: center;
}

.messages {
  max-height: 62vh;
  overflow-y: auto;
  padding: 18px;
  background: var(--bg-page);
  border-radius: var(--radius-lg);
  margin-bottom: 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  box-shadow: inset 0 0 0 1px var(--border);
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 9px 18px;
  border-radius: var(--radius-sm);
  font-size: 14px;
  font-weight: 600;
  line-height: 1;
  white-space: nowrap;
  border: none;
  cursor: pointer;
  transition: background 0.18s, opacity 0.18s, transform 0.12s;
}

.btn:active:not(:disabled) {
  transform: scale(0.97);
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary {
  background: var(--primary);
  color: #fff;
}

.btn-primary:hover:not(:disabled) {
  background: var(--primary-hover);
}

.btn-danger {
  background: var(--danger);
  color: #fff;
}

.btn-danger:hover:not(:disabled) {
  background: var(--danger-hover);
}

.btn-ghost {
  background: transparent;
  color: var(--text-sub);
  border: 1px solid var(--border);
}

.btn-ghost:hover:not(:disabled) {
  background: var(--input-bg);
}

.load-more {
  align-self: center;
  font-size: 13px;
  padding: 7px 14px;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: var(--overlay);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.modal-cont {
  background: var(--bg-card);
  color: var(--text-main);
  padding: 28px;
  border-radius: var(--radius-lg);
  width: 500px;
  max-height: 90vh;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 12px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.modal-cont h2 {
  font-size: 20px;
  font-weight: 800;
  margin: 0;
}

.modal-cont h3 {
  font-size: 14px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-sub);
  margin: 4px 0 0;
}

.field {
  width: 100%;
  background: var(--input-bg);
  color: var(--text-main);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 10px 12px;
  font-size: 14px;
  font-family: inherit;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s;
}

.field:focus {
  border-color: var(--primary);
}

.field-textarea {
  height: 90px;
  resize: vertical;
}

.field-price {
  width: 110px;
  flex-shrink: 0;
}

.field-label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--text-sub);
  margin-bottom: 6px;
}

.form-group {
  display: flex;
  flex-direction: column;
}

.milestones-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.milestone-row {
  display: flex;
  gap: 8px;
  align-items: center;
}

.milestone-row .field:first-child {
  flex: 1;
}

.btn-remove {
  flex-shrink: 0;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: transparent;
  color: var(--text-sub);
  font-size: 13px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.15s, color 0.15s;
}

.btn-remove:hover {
  background: #fee2e2;
  color: #991b1b;
  border-color: #fca5a5;
}

.btn-add-milestone {
  display: flex;
  align-items: center;
  gap: 6px;
  width: 100%;
  padding: 10px;
  background: transparent;
  color: var(--text-sub);
  border: 1px dashed var(--border);
  border-radius: var(--radius-sm);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: border-color 0.2s, color 0.2s;
}

.btn-add-milestone:hover {
  border-color: var(--primary);
  color: var(--primary);
}

.total {
  font-size: 14px;
  color: var(--text-sub);
  margin: 0;
}

.total strong {
  color: var(--primary);
  font-size: 16px;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 4px;
}

@media (max-width: 768px) {
  .page-layout {
    flex-direction: column;
  }

  .chat-page {
    margin: 16px auto;
    padding: 0 16px 24px;
  }

  .modal-cont {
    width: 95%;
    padding: 20px;
  }

  .milestone-row {
    flex-wrap: wrap;
  }

  .field-price {
    width: 100%;
  }

  .header-chat {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
}

@media (max-width: 480px) {
  .modal-actions {
    flex-direction: column;
  }

  .modal-actions .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

<template>
  <div class="profile-layout">
    <ClientSidebar />

    <div class="chats-page">
      <h1>Chats</h1>
      <p class="subtitle">Your conversations with freelancers</p>

      <div v-if="loading" class="empty">Loading...</div>

      <div v-else>
        <template v-if="conversations.length">
          <div class="list">
            <div class="conversation" v-for="conv in conversations" :key="conv.partner.id" @click="openChat(conv)">
              <div class="left">
                <div class="avatar-placeholder">{{ initials(conv.partner.name) }}</div>
              </div>
              <div class="content">
                <p class="title">{{ conv.partner.name || conv.partner.email }}</p>
                <p class="body">{{ conv.last_message.body }}</p>
              </div>
              <div class="meta">
                <span v-if="conv.unread_count" class="unread-count">{{ conv.unread_count }}</span>
                <span class="time">{{ formatDate(conv.last_message.created_at) }}</span>
              </div>
            </div>
          </div>

          <div class="pagination" v-if="totalPages > 1">
            <button :disabled="currentPage === 1" @click="currentPage--">Prev</button>

            <span class="page-info">
              Page {{ currentPage }} of {{ totalPages }}
            </span>

            <button :disabled="currentPage === totalPages" @click="currentPage++">Next</button>
          </div>
        </template>

        <p v-else class="empty">No conversations yet</p>
      </div>
    </div>
  </div>
</template>

<script>
import api from '@/services/axios'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'

export default {
  name: 'ClientChats',

  components: {
    ClientSidebar,
  },

  data() {
    return {
      conversations: [],
      loading: true,
      currentPage: 1,
      totalPages: 1,
      pageSize: 8,
    }
  },

  async mounted() {
    this.loadConversations()
  },

  methods: {
    async loadConversations() {
      this.loading = true
      try {
        const res = await api.get('/conversations', {
          params: { page: this.currentPage, per_page: this.pageSize },
        })
        this.conversations = res.data?.data || []
        this.totalPages = res.data?.meta?.last_page || 1
      } catch (e) {
        console.error('Failed to load conversations', e)
        this.conversations = []
        this.totalPages = 1
      } finally {
        this.loading = false
      }
    },

    async openChat(conv) {
      try {
        await api.post(`/messages/${conv.partner.id}/read`)
        conv.unread_count = 0
      } catch (e) {
        console.error('Failed to mark messages as read', e)
      }
      this.$router.push({ name: 'Chat', params: { id: conv.partner.id } })
    },

    initials(name) {
      if (!name) return 'U'
      return name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
    },

    formatDate(date) {
      return new Date(date).toLocaleString()
    },
  },

  watch: {
    currentPage() {
      this.loadConversations()
    },
  },
}
</script>
<style scoped>
.profile-layout {
  --bg-page: #ffffff;
  --bg-item: #f9f9f9;
  --bg-hover: #f1f0f7;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b3df5;
  --avatar-bg: #e2e8f0;

  display: flex;
  min-height: 100vh;
  background: var(--bg-page);
}

@media (prefers-color-scheme: dark) {
  .profile-layout {
    --bg-page: #0f172a;
    --bg-item: #1e293b;
    --bg-hover: #334155;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --avatar-bg: #334155;
  }
}

.chats-page {
  flex: 1;
  max-width: 800px;
  padding: 30px 20px;
  margin: 0 auto;
  color: var(--text-main);
}

h1 {
  font-size: 24px;
  font-weight: 700;
  margin-bottom: 8px;
}

.subtitle {
  color: var(--text-sub);
  margin-bottom: 30px;
}

.list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.conversation {
  display: grid;
  grid-template-columns: 48px 1fr auto;
  align-items: center;
  gap: 16px;
  padding: 16px;
  border-radius: 16px;
  background: var(--bg-item);
  border: 1px solid var(--border);
  cursor: pointer;
  transition: all 0.2s ease;
}

.conversation:hover {
  background: var(--bg-hover);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.avatar-placeholder {
  width: 48px;
  height: 48px;
  background: var(--avatar-bg);
  color: var(--text-main);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 14px;
}

.title {
  font-weight: 600;
  margin: 0 0 4px 0;
  color: var(--text-main);
}

.body {
  font-size: 14px;
  color: var(--text-sub);
  margin: 0;
  display: -webkit-box;
  -webkit-line-clamp: 1;
  line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.meta {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8px;
}

.unread-count {
  background: #ff3b30;
  color: white;
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.time {
  font-size: 11px;
  color: var(--text-sub);
  white-space: nowrap;
}

.empty {
  color: var(--text-sub);
  text-align: center;
  margin-top: 60px;
  font-size: 15px;
}

.pagination {
  margin-top: 40px;
  display: flex;
  gap: 12px;
  justify-content: center;
  align-items: center;
}

.page-info {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-main);
}

.pagination button {
  padding: 10px 16px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--bg-item);
  color: var(--text-main);
  cursor: pointer;
  font-weight: 600;
  transition: 0.2s;
}

.pagination button:not(:disabled):hover {
  border-color: var(--primary);
  color: var(--primary);
}

.pagination button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

@media (max-width: 768px) {
  .profile-layout {
    flex-direction: column;
  }

  .chats-page {
    width: 100%;
    padding: 20px;
  }

  .conversation {
    padding: 12px;
    gap: 12px;
  }

  .avatar-placeholder {
    width: 42px;
    height: 42px;
  }

  .time {
    display: none;
  }
}
</style>

<template>
  <div class="inbox-page">
    <h1>Inbox</h1>
    <p class="subtitle">Messages and notifications from freelancers</p>

    <template v-if="notifications.length">
      <div class="list">
        <div class="notification" v-for="note in notifications" :key="note.id" :class="{ unread: !note.is_read }"
          @click="openNotification(note)">
          <div class="left">
            <span v-if="!note.is_read" class="dot"></span>
          </div>

          <div class="content">
            <p class="title">{{ note.title }}</p>
            <p class="body">{{ note.body }}</p>
          </div>

          <div class="time">
            {{ formatDate(note.created_at) }}
          </div>
        </div>
      </div>
      <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />
    </template>

    <p v-else class="empty">Inbox is empty</p>
  </div>

</template>

<script>
import AppPagination from '@/components/UI/AppPagination.vue';
import api from '@/services/axios'

export default {
  name: 'ClientInbox',
  components:{
    AppPagination
  },

  data() {
    return {
      notifications: [],
      currentPage: 1,
      totalPages: 1,
      pageSize: 10,
    }
  },

  mounted() {
    this.loadNotifications()
  },

  methods: {
    async loadNotifications() {
      try {
        const res = await api.get('/notifications', {
          params: { page: this.currentPage, per_page: this.pageSize },
        })
        this.notifications = res.data?.data || []
        this.totalPages = res.data?.meta?.last_page || 1
      } catch (e) {
        console.error('Failed to load inbox', e)
      }
    },

    async openNotification(note) {
      try {
        if (!note.is_read) {
          await api.post(`/notifications/${note.id}/read`)
          note.is_read = true
        }

        if (note.link) {
          if (note.link.startsWith('/application-details/') && note.related_id) {
            this.$router.push({ name: 'ApplicationDetails', params: { id: note.related_id } })
            return
          }

          const resolved = this.$router.resolve(note.link)
          if (resolved && resolved.matched && resolved.matched.length) {
            this.$router.push(note.link)
            return
          }

          if (note.link.startsWith('/projects/')) {
            this.$router.push({ name: 'projects' })
            return
          }
        }

        if (note.type === 'project_application') {
          if (note.related_id) {
            this.$router.push({ name: 'ApplicationDetails', params: { id: note.related_id } })
            return
          }
        }

        if (note.type === 'support_response') {
          if (note.related_id) {
            this.$router.push({ name: 'SupportAnswer', params: { id: note.related_id } })
            return
          }
        }

        console.warn('No route for this notification')
      } catch (e) {
        console.error('Failed to open notification', e)
      }
    },

    formatDate(date) {
      return new Date(date).toLocaleString()
    },
  },

  watch: {
    currentPage() {
      this.loadNotifications()
    },
  },
}
</script>

<style scoped>
.inbox-page {
  --bg-page: #ffffff;
  --bg-item: #f9f9f9;
  --bg-unread: #f0f7ff;
  --bg-hover: #f1f1f1;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #3b82f6;

  max-width: 1000px;
  margin: 0 auto;
  padding: 30px 20px 80px;
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .inbox-page {
    --bg-page: #0f172a;
    --bg-item: #1e293b;
    --bg-unread: rgba(59, 130, 246, 0.15);
    --bg-hover: #334155;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
  }
}

h1 {
  font-size: 24px;
  font-weight: 700;
  margin-bottom: 8px;
}

.subtitle {
  color: var(--text-sub);
  margin-bottom: 30px;
  font-size: 15px;
}

.list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.notification {
  display: grid;
  grid-template-columns: 12px 1fr auto;
  align-items: center;
  gap: 16px;
  padding: 16px 20px;
  border-radius: 16px;
  background: var(--bg-item);
  border: 1px solid var(--border);
  cursor: pointer;
  transition: all 0.2s ease;
}

.notification:hover {
  background: var(--bg-hover);
  transform: translateX(4px);
}

.notification.unread {
  background: var(--bg-unread);
  border-color: var(--primary);
}

.dot {
  width: 10px;
  height: 10px;
  background: #22c55e;
  border-radius: 50%;
  box-shadow: 0 0 8px rgba(34, 197, 94, 0.5);
}

.content {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.title {
  font-weight: 600;
  font-size: 15px;
  color: var(--text-main);
}

.body {
  font-size: 14px;
  color: var(--text-sub);
  line-height: 1.4;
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

@media (max-width: 640px) {
  .inbox-page {
    padding: 20px 16px;
  }

  .notification {
    grid-template-columns: 10px 1fr;
    padding: 14px;
  }

  .time {
    grid-column: 2;
    margin-top: 4px;
    text-align: left;
  }

  .notification:hover {
    transform: none;
  }
}
</style>

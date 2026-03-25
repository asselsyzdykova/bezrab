<template>
  <div class="profile-layout">
    <ClientSidebar v-if="client" :userName="client.user?.name" />

    <div class="client-content">
      <div class="top-bar">
        <div class="inbox-icon" @click="goToInbox">
          📩
          <span v-if="hasUnread" class="unread-dot"></span>
        </div>
      </div>

      <BaseModal v-if="showDeleteModal" title="Delete project?" @close="closeDeleteModal">
        <p>This action can’t be undone.</p>
        <template #actions>
          <button class="secondary" @click="closeDeleteModal">Cancel</button>
          <button class="danger" @click="confirmDelete">Delete</button>
        </template>
      </BaseModal>

      <BaseModal v-if="showResultModal" :title="resultTitle" :type="resultType" @close="closeResultModal">
        <p>{{ resultMessage }}</p>
        <template #actions>
          <button class="primary-btn" @click="closeResultModal">OK</button>
        </template>
      </BaseModal>

      <h1>CLIENT PROFILE</h1>

      <ClientHeaderCard v-if="client" :client="client" :stats="stats" :userCreatedAt="userCreatedAt" />

      <section v-if="client?.about" class="about-section">
        <h2>About</h2>
        <p class="about-text">{{ client.about }}</p>
      </section>

      <section class="intern">
        <div class="intern-header">
          <h3>Would you like to offer an internship?</h3>
          <RouterLink :to="{ name: 'CreateIntern' }" exact-active-class="active" class="primary-btn">Create Internship
          </RouterLink>
        </div>
      </section>

      <section class="projects">
        <h2>ACTIVE PROJECTS</h2>

        <template v-if="projects.length">
          <div class="projects-list">
            <ActiveProjectCard v-for="project in projects" :key="project.id" :project="project" @delete="deleteProject"
              @view="viewProposals" />
          </div>
          <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />
        </template>

        <p v-else class="empty">No active projects yet</p>
      </section>

      <section class="reviews-section">
        <h2>Reviews</h2>
        <div v-if="reviews.length" class="reviews-list">
          <div v-for="review in reviews" :key="review.id" class="review-card">
            <div class="review-header">
              <div class="reviewer-info">
                <img :src="review.avatar || '/default-avatar.png'" class="reviewer-avatar" />
                <div>
                  <span class="reviewer-name">{{ review.name }}</span>
                  <span class="review-date">{{ new Date(review.created_at).toLocaleDateString('en-US', {
                    year:
                      'numeric',
                    month: 'long'
                  }) }}</span>
                </div>
              </div>
              <span class="review-stars">{{ '★'.repeat(review.rating) + '☆'.repeat(5 - review.rating) }}</span>
            </div>
            <p class="review-text">{{ review.comment }}</p>
          </div>
          <AppPagination v-model="reviewsPage" :totalPages="reviewsTotalPages" mode="simple" />
        </div>
        <p v-else class="empty">No reviews yet</p>
      </section>
    </div>
  </div>
</template>

<script>
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'
import ActiveProjectCard from '@/components/ClientPageMenu/ActiveProjectCard.vue'
import BaseModal from '@/components/ClientPageMenu/BaseModal.vue'
import ClientHeaderCard from '@/components/ClientPageMenu/ClientHeaderCard.vue'
import AppPagination from '@/components/UI/AppPagination.vue'

export default {
  name: 'ClientProfile',

  components: {
    ClientSidebar,
    ActiveProjectCard,
    BaseModal,
    ClientHeaderCard,
    AppPagination
  },

  data() {
    return {
      client: null,
      projects: [],
      stats: {
        posted: 0,
        active: 0,
        completed: 0,
      },
      notifications: [],
      notify: useNotificationStore(),
      showDeleteModal: false,
      pendingDeleteId: null,
      showResultModal: false,
      resultTitle: '',
      resultMessage: '',
      resultType: 'success',
      currentPage: 1,
      totalPages: 1,
      pageSize: 3,
      notificationTimer: null,
      userCreatedAt: null,
      reviews: [],
      reviewsPage: 1,
      reviewsTotalPages: 1,
    }
  },

  mounted() {
    this.loadClientProfile()
    this.loadUserMeta()
    this.loadClientProjects()
    this.loadNotifications()
    this.loadReviews()

    this.notificationTimer = setInterval(() => {
      this.loadNotifications()
    }, 15000)
  },

  beforeUnmount() {
    window.removeEventListener('projectCreated', this.loadClientProjects)
    if (this.notificationTimer) {
      clearInterval(this.notificationTimer)
      this.notificationTimer = null
    }
  },

  computed: {
    hasUnread() {
      return this.notifications.some((n) => !n.is_read)
    },
  },

  methods: {
    goToInbox() {
      this.$router.push({ name: 'ClientInbox' })
    },

    async loadClientProfile() {
      try {
        const res = await api.get('/client/profile')
        this.client = res.data
        if (res.data?.user?.created_at) {
          this.userCreatedAt = res.data.user.created_at
        }
      } catch (e) {
        console.error('Failed to load client profile', e)
      }
    },

    async loadUserMeta() {
      try {
        const res = await api.get('/me')
        this.userCreatedAt = res.data?.created_at || res.data?.user?.created_at || this.userCreatedAt
      } catch (e) {
        console.error('Failed to load user meta', e)
      }
    },

    async loadClientProjects() {
      try {
        const res = await api.get('/client/projects', {
          params: { page: this.currentPage, per_page: this.pageSize },
        })
        this.projects = res.data?.data || []
        this.totalPages = res.data?.meta?.last_page || 1

        const stats = res.data?.meta?.stats
        this.stats.posted = stats?.posted ?? 0
        this.stats.active = stats?.active ?? 0
        this.stats.completed = stats?.completed ?? 0
      } catch (e) {
        console.warn('Projects not loaded yet (backend later)')
        console.error(e)
      }
    },
    viewProposals(projectId) {
      this.$router.push({ name: 'ClientProjectProposals', params: { id: projectId } })
    },

    async deleteProject(projectId) {
      this.pendingDeleteId = projectId
      this.showDeleteModal = true
    },

    closeDeleteModal() {
      this.showDeleteModal = false
      this.pendingDeleteId = null
    },

    async confirmDelete() {
      if (!this.pendingDeleteId) return

      try {
        await api.delete(`/client/projects/${this.pendingDeleteId}`)
        this.openResultModal('Success', 'Project deleted successfully!', 'success')
        await this.loadClientProjects()
      } catch (e) {
        console.error('Failed to delete project', e)
        this.openResultModal('Failed', 'Failed to delete project.', 'error')
      } finally {
        this.closeDeleteModal()
      }
    },
    openResultModal(title, message, type) {
      this.resultTitle = title
      this.resultMessage = message
      this.resultType = type
      this.showResultModal = true
    },

    closeResultModal() {
      this.showResultModal = false
      this.resultTitle = ''
      this.resultMessage = ''
      this.resultType = 'success'
    },

    async loadNotifications() {
      try {
        const res = await api.get('/notifications')
        const list = res.data?.data || res.data || []
        this.notifications = Array.isArray(list)
          ? list.sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
          : []
      } catch (e) {
        console.warn('Notifications not loaded yet', e)
      }
    },

    openNotification(note) {
      if (!note.is_read) {
        api
          .post(`/notifications/${note.id}/read`)
          .then(() => (note.is_read = true))
          .catch((e) => console.error(e))
      }

      if (note.link) {
        this.$router.push(note.link)
      }
    },

    async loadReviews(page = 1) {
      try {
        const me = await api.get('/me')
        const res = await api.get(`/reviews/${me.data.id}`, {
          params: { page, per_page: 3 }
        })
        this.reviews = res.data.data || []
        this.reviewsTotalPages = res.data.meta?.last_page || 1
      } catch (e) {
        console.error('Failed to load reviews', e)
      }
    },
  },

  watch: {

    $route(to) {
      if (to.name === 'ClientProfile') {
        this.loadClientProjects()
      }
    },

    currentPage() {
      this.loadClientProjects()
    },

    reviewsPage(page) {
      this.loadReviews(page)
    },
  },
}
</script>

<style scoped>
.profile-layout {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b4b8a;
  --primary-light: #ede9fe;
  --danger: #ef4444;
  --success: #22c55e;
  --star: #f59e0b;

  display: flex;
  min-height: 100vh;
  background: var(--bg-page);
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .profile-layout {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --primary-light: rgba(129, 140, 248, 0.1);
  }
}

.client-content {
  flex: 1;
  max-width: 1000px;
  padding: 30px 20px;
  margin: 0 auto;
}
.about-section {
  margin: 30px 0;
  padding: 24px;
  background: var(--bg-card);
  border-radius: 20px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.about-text {
  color: var(--text-main);
  font-size: 15px;
  line-height: 1.7;
  margin: 0;
  white-space: pre-line;
}
.top-bar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 20px;
}

.inbox-icon {
  position: relative;
  font-size: 24px;
  cursor: pointer;
  padding: 8px;
  background: var(--bg-card);
  border-radius: 12px;
  border: 1px solid var(--border);
  transition: transform 0.2s;
}

.inbox-icon:hover {
  transform: scale(1.05);
}

.unread-dot {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 10px;
  height: 10px;
  background: var(--success);
  border-radius: 50%;
  border: 2px solid var(--bg-card);
}

h1 {
  font-size: 14px;
  letter-spacing: 2px;
  color: var(--text-sub);
  margin-bottom: 20px;
  font-weight: 800;
}

h2 {
  font-size: 20px;
  margin-bottom: 20px;
  font-weight: 700;
}

.intern {
  margin: 40px 0;
  padding: 24px;
  background: var(--primary-light);
  border-radius: 20px;
  border: 1px solid var(--border);
}

.intern-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.intern-header h3 {
  margin: 0;
  font-size: 18px;
  color: var(--text-main);
}

.primary-btn {
  padding: 12px 24px;
  border-radius: 12px;
  background: var(--primary);
  color: white;
  font-weight: 600;
  text-decoration: none;
  transition: opacity 0.2s;
  border: none;
  cursor: pointer;
}

.primary-btn:hover {
  opacity: 0.9;
}

.projects-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-bottom: 30px;
}

.reviews-section {
  margin-top: 50px;
  padding-bottom: 50px;
}

.reviews-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.review-card {
  background: var(--bg-card);
  border-radius: 20px;
  padding: 24px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.review-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 15px;
}

.reviewer-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.reviewer-avatar {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  object-fit: cover;
  background: var(--primary-light);
}

.reviewer-name {
  display: block;
  font-weight: 700;
  font-size: 15px;
}

.review-date {
  font-size: 12px;
  color: var(--text-sub);
}

.review-stars {
  color: var(--star);
  font-size: 16px;
  letter-spacing: 2px;
}

.review-text {
  color: var(--text-main);
  font-size: 14px;
  line-height: 1.6;
  margin: 0;
}

.empty {
  text-align: center;
  padding: 40px;
  color: var(--text-sub);
  background: var(--bg-card);
  border-radius: 20px;
  border: 2px dashed var(--border);
}

@media (max-width: 768px) {
  .profile-layout {
    flex-direction: column;
  }

  .client-content {
    padding: 80px 16px 20px;
  }

  .top-bar {
    position: absolute;
    top: 20px;
    right: 20px;
  }

  .intern-header {
    flex-direction: column;
    text-align: center;
  }

  .primary-btn {
    width: 100%;
    text-align: center;
  }

  .review-header {
    flex-direction: column;
    gap: 12px;
    align-items: flex-start;
  }
}
</style>

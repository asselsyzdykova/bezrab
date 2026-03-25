<template>
  <div class="profile-layout">
    <ClientSidebar />

    <div class="proposals-page">
      <div class="header-row">
        <h1>Project proposals</h1>
        <button class="secondary" @click="goBack">Back</button>
      </div>
      <p class="subtitle">Applications from freelancers</p>

      <div v-if="loading" class="empty">Loading...</div>

      <template v-else>
        <template v-if="proposals.length">
          <div class="proposals-list">
            <div class="proposal-card" v-for="item in proposals" :key="item.id">
              <div class="left">
                <div class="avatar">
                  <img v-if="item.freelancer?.avatar_url" :src="item.freelancer.avatar_url" alt="" />
                  <span v-else>{{ initials(item.freelancer?.name) }}</span>
                </div>
                <div>
                  <h3>{{ item.freelancer?.name || 'Freelancer' }}</h3>
                  <p class="time">{{ formatDate(item.created_at) }}</p>
                </div>
              </div>

              <div class="body">
                <p>{{ item.message }}</p>
              </div>

              <div class="meta">
                <div>
                  <span class="label">Budget</span>
                  <div class="value">{{ item.budget }} €</div>
                </div>
                <div>
                  <span class="label">Status</span>
                  <div class="value status">{{ item.status }}</div>
                </div>
              </div>

              <div class="actions">
                <button class="primary" @click="openDetails(item.id)">View details</button>
              </div>
            </div>
          </div>
          <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />
        </template>

        <p v-else class="empty">No proposals yet</p>
      </template>
    </div>
  </div>
</template>

<script>
import api from '@/services/axios'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'
import AppPagination from '@/components/UI/AppPagination.vue';

export default {
  name: 'ProjectProposals',
  components: { ClientSidebar,
    AppPagination
  },
  data() {
    return {
      proposals: [],
      loading: true,
      currentPage: 1,
      totalPages: 1,
      pageSize: 6,
    }
  },
  mounted() {
    this.loadProposals()
  },
  methods: {
    async loadProposals() {
      this.loading = true
      try {
        const res = await api.get(`/client/projects/${this.$route.params.id}/proposals`, {
          params: { page: this.currentPage, per_page: this.pageSize },
        })
        this.proposals = res.data?.data || []
        this.totalPages = res.data?.meta?.last_page || 1
      } catch (e) {
        console.error('Failed to load proposals', e)
        this.proposals = []
        this.totalPages = 1
      } finally {
        this.loading = false
      }
    },
    openDetails(id) {
      this.$router.push({ name: 'ApplicationDetails', params: { id } })
    },
    goBack() {
      this.$router.back()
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
      this.loadProposals()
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
  --primary-hover: #4a2ed4;
  --secondary: #e2e8f0;
  --secondary-text: #475569;
  --status-bg: rgba(245, 158, 11, 0.1);
  --status-text: #d97706;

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
    --secondary: #334155;
    --secondary-text: #f1f5f9;
  }
}

.proposals-page {
  flex: 1;
  padding: 40px 20px;
  max-width: 1000px;
  margin: 0 auto;
}

.header-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

h1 {
  font-size: 28px;
  font-weight: 800;
}

.subtitle {
  color: var(--text-sub);
  margin-bottom: 32px;
  font-size: 15px;
}

.proposals-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
  margin-bottom: 40px;
}

.proposal-card {
  background: var(--bg-card);
  border-radius: 24px;
  padding: 24px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 20px;
}

.left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.avatar {
  width: 56px;
  height: 56px;
  border-radius: 16px;
  background: var(--primary);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 18px;
  overflow: hidden;
  flex-shrink: 0;
}

.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

h3 {
  font-size: 18px;
  font-weight: 700;
  margin: 0;
}

.time {
  font-size: 13px;
  color: var(--text-sub);
}

.body {
  grid-column: 1 / -1;
  color: var(--text-main);
  line-height: 1.6;
  font-size: 15px;
  background: var(--bg-page);
  padding: 16px;
  border-radius: 16px;
}

.meta {
  display: flex;
  gap: 32px;
  align-items: center;
}

.label {
  display: block;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--text-sub);
  margin-bottom: 4px;
  font-weight: 700;
}

.value {
  font-weight: 700;
  font-size: 16px;
}

.status {
  display: inline-block;
  padding: 4px 12px;
  background: var(--status-bg);
  color: var(--status-text);
  border-radius: 8px;
  font-size: 13px;
  text-transform: capitalize;
}

.actions {
  display: flex;
  align-items: center;
}

.primary {
  background: var(--primary);
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.primary:hover {
  opacity: 0.9;
  transform: translateY(-1px);
}

.secondary {
  background: var(--secondary);
  color: var(--secondary-text);
  border: none;
  padding: 8px 16px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
}

.empty {
  color: var(--text-sub);
  text-align: center;
  padding: 60px;
  background: var(--bg-card);
  border-radius: 24px;
  border: 2px dashed var(--border);
}

@media (max-width: 640px) {
  .proposal-card {
    grid-template-columns: 1fr;
  }

  .meta {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }

  .actions {
    justify-content: stretch;
  }

  .primary {
    width: 100%;
  }
}
</style>

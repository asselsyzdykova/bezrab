<template>
  <div class="application-page">
    <div class="page-header">
      <div>
        <h1>Project Application</h1>
        <p class="subtitle">Review freelancer proposal and take action.</p>
      </div>
      <button class="secondary" @click="$router.back()">Back</button>
    </div>

    <div v-if="application" class="card">
      <div class="card-head">
        <div>
          <p class="label">Freelancer</p>
          <h2>{{ application.freelancer.name }}</h2>
        </div>
        <span class="status" :class="statusClass">{{ application.status }}</span>
      </div>

      <div class="info-grid">
        <div>
          <p class="label">Project</p>
          <p class="value">{{ application.project.title }}</p>
        </div>
        <div>
          <p class="label">Proposal</p>
          <p class="value">{{ application.proposal_text }}</p>
        </div>
      </div>

      <div class="actions">
        <button class="ghost" @click="goToFreelancerProfile">View Freelancer</button>
        <button class="outline" @click="setUnderReview">Mark as Under Review</button>
        <button class="primary" @click="acceptApplication">Accept</button>
        <button class="danger" @click="rejectApplication">Reject</button>
      </div>

      <div class="pagination" v-if="totalPages > 1">
        <button :disabled="currentPage === 1" @click="goToPage(currentPage - 1)">Prev</button>
        <button :disabled="currentPage === totalPages" @click="goToPage(currentPage + 1)">
          Next
        </button>
      </div>
    </div>

    <div v-else class="loading">Loading application...</div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'

const route = useRoute()
const router = useRouter()
const application = ref(null)
const notifications = useNotificationStore()
const currentPage = ref(1)
const totalPages = ref(1)
const projectId = ref(null)
const pageSize = 1

const statusClass = computed(() => {
  const status = String(application.value?.status || '').toLowerCase()
  if (status.includes('accepted')) return 'accepted'
  if (status.includes('rejected')) return 'rejected'
  if (status.includes('review')) return 'review'
  if (status.includes('viewed')) return 'viewed'
  return 'pending'
})

const loadApplication = async (id = route.params.id) => {
  try {
    const res = await api.get(`/client/applications/${id}`)
    application.value = res.data
    projectId.value = res.data?.project?.id || null
    totalPages.value = res.data?.project_proposals_total || 1
    currentPage.value = res.data?.project_proposal_position || 1
  } catch (e) {
    console.error('Failed to load application', e)
  }
}

const goToPage = async (page) => {
  if (!projectId.value) return
  if (page < 1 || page > totalPages.value) return

  try {
    const res = await api.get(`/client/projects/${projectId.value}/proposals`, {
      params: { page, per_page: pageSize },
    })
    const nextItem = res.data?.data?.[0]
    if (!nextItem?.id) return
    await loadApplication(nextItem.id)
    router.replace({ name: 'ApplicationDetails', params: { id: nextItem.id } })
  } catch (e) {
    console.error('Failed to paginate applications', e)
  }
}

const goToFreelancerProfile = async () => {
  if (application.value && application.value.freelancer.id) {
    try {
      await api.post(`/client/applications/${route.params.id}/view`)
      application.value.status = 'Viewed'
    } catch (e) {
      console.error('Failed to mark as viewed', e)
    }
    router.push(`/public-profile/${application.value.freelancer.id}`)
  }
}

const setUnderReview = async () => {
  try {
    await api.post(`/client/applications/${route.params.id}/review`)
    notifications.success('Application marked as under review')
    application.value.status = 'Under Review'
  } catch (e) {
    console.error(e)
    notifications.error('Failed to mark as under review')
  }
}

const acceptApplication = async () => {
  try {
    await api.post(`/client/applications/${route.params.id}/accept`)
    notifications.success('Application accepted')
    application.value.status = 'Accepted'
  } catch (e) {
    console.error(e)
    notifications.error('Failed to accept application')
  }
}

const rejectApplication = async () => {
  try {
    await api.post(`/client/applications/${route.params.id}/reject`)
    notifications.success('Application rejected')
    application.value.status = 'Rejected'
  } catch (e) {
    console.error(e)
    notifications.error('Failed to reject application')
  }
}

onMounted(loadApplication)
</script>

<style scoped>
.application-page {
  --bg-page: #ffffff;
  --bg-card: #f7f6ff;
  --text-main: #18181b;
  --text-sub: #71717a;
  --border-color: #d6d3e5;
  --shadow: rgba(91, 75, 138, 0.12);
  --btn-ghost: #ffffff;
  --status-pending-bg: #e5e7eb;
  --status-pending-text: #374151;

  max-width: 900px;
  margin: 0 auto;
  padding: 24px 16px 100px;
  background-color: var(--bg-page);
  color: var(--text-main);
  min-height: 100vh;
}

@media (prefers-color-scheme: dark) {
  .application-page {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border-color: #334155;
    --shadow: rgba(0, 0, 0, 0.3);
    --btn-ghost: #0f172a;
    --status-pending-bg: #334155;
    --status-pending-text: #e2e8f0;
  }
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
}

h1 { font-size: 24px; font-weight: 700; margin: 0; }
.subtitle { color: var(--text-sub); margin-top: 4px; font-size: 14px; }

.card {
  background: var(--bg-card);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 12px 30px var(--shadow);
  border: 1px solid var(--border-color);
}

.card-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.label {
  font-size: 11px;
  color: var(--text-sub);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-weight: 700;
  margin-bottom: 4px;
}

.value { color: var(--text-main); line-height: 1.6; }

.info-grid {
  display: grid;
  gap: 20px;
  margin-bottom: 30px;
}

.status {
  padding: 6px 14px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 700;
}

.status.accepted { background: #dcfce7; color: #166534; }
.status.rejected { background: #fee2e2; color: #991b1b; }
.status.review { background: #fef3c7; color: #92400e; }
.status.viewed { background: #e0f2fe; color: #075985; }
.status.pending { background: var(--status-pending-bg); color: var(--status-pending-text); }

.actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

button {
  padding: 12px 16px;
  border-radius: 12px;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  border: none;
  transition: 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.primary { background: #5b4b8a; color: #fff; grid-column: span 2; }
.danger { background: #ef4444; color: #fff; }
.outline { border: 2px solid #b7a7ea; background: transparent; color: #b7a7ea; }
.ghost { background: var(--btn-ghost); border: 1px solid var(--border-color); color: var(--text-main); }
.secondary { background: var(--btn-ghost); border: 1px solid var(--border-color); color: var(--text-main); height: fit-content; }

.pagination {
  margin-top: 30px;
  display: flex;
  justify-content: center;
  gap: 10px;
}

.pagination button {
  background: var(--btn-ghost);
  border: 1px solid var(--border-color);
  color: var(--text-main);
  padding: 8px 20px;
}

@media (max-width: 640px) {
  .page-header { flex-direction: column; }
  .page-header button { width: 100%; order: 2; margin-top: 16px; }
  .actions { grid-template-columns: 1fr; }
  .primary, .danger, .outline, .ghost { grid-column: span 1; }
  .card { padding: 20px; }
}

@media (min-width: 641px) and (max-width: 1024px) {
  .actions { grid-template-columns: repeat(2, 1fr); }
}

.loading { color: var(--text-sub); text-align: center; padding: 40px; }
</style>

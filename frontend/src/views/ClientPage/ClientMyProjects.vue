<template>
  <div class="page-layout">
    <ClientSidebar />

    <div class="content">
      <h1>My Projects & Payments</h1>

      <div v-if="loading" class="loading">
        <div class="spinner"></div>
        <span>Loading projects...</span>
      </div>

      <div v-else class="projects-list">
        <div v-for="project in projects" :key="project.id" class="project-card">
          <div class="project-header">
            <div class="project-meta">
              <h3>{{ project.name || project.title }}</h3>
              <p class="freelancer">
                Freelancer:
                <strong>{{ project.freelancer?.name || 'Not assigned' }}</strong>
              </p>
            </div>
            <div class="project-header-actions">
              <span class="status-badge" :class="project.status">{{ project.status }}</span>
              <button v-if="project.status !== 'completed' && project.status !== 'rejected'" class="btn btn-danger"
                @click="rejectProject(project.id)">
                Cancel Project
              </button>
            </div>
          </div>

          <p class="description">{{ project.description }}</p>

          <div class="milestones-section">
            <h4>Payment Milestones</h4>
            <div v-for="m in project.milestones" :key="m.id" class="milestone-item">
              <div class="m-info">
                <span class="m-title">{{ m.title }}</span>
                <span class="m-price">{{ m.price }} €</span>
              </div>
              <div class="m-actions">
                <button v-if="m.payment_status === 'paid' && m.status === 'in_progress'" class="btn btn-primary"
                  @click="confirmMilestone(m.id)">
                  Confirm
                </button>

                <button v-if="!m.payment_status || m.payment_status === 'pending' || m.payment_status === 'unpaid'"
                  class="btn btn-pay" :disabled="payingId === m.id" @click="payMilestone(m.id)">
                  <span v-if="payingId === m.id" class="btn-spinner"></span>
                  {{ payingId === m.id ? 'Processing...' : 'Pay Now' }}
                </button>

                <span v-else-if="m.payment_status === 'paid' && m.status === 'pending'"
                  class="status-tag status-paid">Paid ✓</span>
                <span v-if="m.status === 'completed'" class="status-tag status-completed">Completed ✓</span>
                <span v-if="m.status === 'rejected'" class="status-tag status-rejected">Rejected ✕</span>
              </div>
            </div>
          </div>
        </div>

        <div v-if="projects.length === 0" class="empty-state">
          <div class="empty-icon">📋</div>
          <p>No projects found.</p>
        </div>
      </div>

      <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />
    </div>

    <Transition name="fade">
      <div v-if="showReviewModal" class="modal-overlay" @click.self="showReviewModal = false">
        <div class="modal-cont">
          <div class="modal-top">
            <h2>Rate the Freelancer</h2>
            <p class="modal-sub">How was your experience working together?</p>
          </div>

          <div class="stars-select">
            <span v-for="n in 5" :key="n" class="star" :class="{ active: n <= (hoverRating || reviewRating) }"
              @click="reviewRating = n" @mouseover="hoverRating = n" @mouseleave="hoverRating = 0">★</span>
          </div>

          <textarea v-model="reviewComment" placeholder="Share your experience..." class="review-input"></textarea>

          <div class="modal-actions">
            <button class="btn btn-ghost" @click="showReviewModal = false">Skip for now</button>
            <button class="btn btn-primary" :disabled="reviewRating === 0" @click="submitReview">
              Submit Review
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import api from '@/services/axios'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'
import { useNotificationStore } from '@/stores/notificationStore'
import AppPagination from '@/components/UI/AppPagination.vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const notifications = useNotificationStore()
const projects = ref([])
const loading = ref(true)
const payingId = ref(null)
const currentPage = ref(1)
const totalPages = ref(1)
const showReviewModal = ref(false)
const reviewRating = ref(0)
const reviewComment = ref('')
const reviewTargetId = ref(null)
const reviewProjectId = ref(null)
const hoverRating = ref(0)

const loadProjects = async () => {
  loading.value = true
  try {
    const res = await api.get('/client/projects/milestone', {
      params: { page: currentPage.value }
    })
    projects.value = res.data.data
    totalPages.value = res.data.meta?.last_page || 1
  } catch {
    notifications.error('Failed to load projects')
  } finally {
    loading.value = false
  }
}

const payMilestone = async (milestoneId) => {
  payingId.value = milestoneId
  try {
    const response = await api.post(`/milestones/${milestoneId}/pay`, {}, { responseType: 'blob' })
    const blob = new Blob([response.data], { type: 'application/pdf' })
    const url = window.URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.target = '_blank'
    link.setAttribute('download', `Invoice-Milestone-${milestoneId}.pdf`)
    document.body.appendChild(link)
    link.click()
    setTimeout(() => {
      document.body.removeChild(link)
      window.URL.revokeObjectURL(url)
    }, 100)
  } catch (err) {
    console.error('Full error:', err)
    notifications.error('Could not generate invoice.')
  } finally {
    payingId.value = null
  }
}

const confirmMilestone = async (milestoneId) => {
  try {
    const res = await api.post(`/milestones/${milestoneId}/confirm`)
    notifications.success('Milestone confirmed!')
    if (res.data.project_completed) {
      reviewTargetId.value = res.data.freelancer_id
      reviewProjectId.value = res.data.freelancer_project_id
      showReviewModal.value = true
    }
    loadProjects()
  } catch {
    notifications.error('Could not confirm milestone.')
  }
}

const submitReview = async () => {
  try {
    await api.post('/reviews', {
      reviewed_id: reviewTargetId.value,
      freelancer_project_id: reviewProjectId.value,
      rating: reviewRating.value,
      comment: reviewComment.value
    })
    notifications.success('Review submitted!')
  } catch {
    notifications.error('Could not submit review.')
  } finally {
    showReviewModal.value = false
    reviewRating.value = 0
    reviewComment.value = ''
  }
}

const rejectProject = async (projectId) => {
  try {
    await api.post(`/freelancer-projects/${projectId}/reject`)
    notifications.success('Project cancelled.')
    loadProjects()
  } catch {
    notifications.error('Could not cancel project.')
  }
}

watch(currentPage, () => {
  loadProjects()
  window.scrollTo({ top: 0, behavior: 'smooth' })
})

onMounted(() => {
  if (route.query.payment === 'success') {
    notifications.success('Payment successful! Your project status is being updated.')
    loadProjects()
  }
  loadProjects()
})
</script>

<style scoped>
.page-layout {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --bg-milestone: #fcfaff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;

  --primary: #5b3df5;
  --primary-hover: #4a2ed4;
  --primary-light: #ede9fe;

  --danger: #ef4444;
  --danger-hover: #dc2626;

  --success: #22c55e;
  --star-off: #cbd5e1;
  --star-on: #f59e0b;

  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 20px;

  display: flex;
  min-height: 100vh;
  background: var(--bg-page);
  color: var(--text-main);
  font-family: inherit;
}

@media (prefers-color-scheme: dark) {
  .page-layout {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --bg-milestone: #0f172a;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --primary-hover: #6366f1;
    --primary-light: #1e1b4b;
    --star-off: #334155;
  }
}

.content {
  flex: 1;
  padding: 40px;
  max-width: 1200px;
  margin: 0 auto;
}

h1 {
  font-size: 26px;
  font-weight: 800;
  margin-bottom: 24px;
}

.loading {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--text-sub);
  padding: 40px 0;
}

.spinner {
  width: 20px;
  height: 20px;
  border: 2px solid var(--border);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.project-card {
  background: var(--bg-card);
  border-radius: var(--radius-lg);
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
  border: 1px solid var(--border);
}

.project-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  border-bottom: 1px solid var(--border);
  padding-bottom: 16px;
  margin-bottom: 16px;
}

.project-meta h3 {
  font-size: 17px;
  font-weight: 700;
  margin: 0 0 4px;
}

.project-header-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
}

.freelancer {
  font-size: 13px;
  color: var(--text-sub);
  margin: 0;
}

.description {
  font-size: 14px;
  color: var(--text-sub);
  line-height: 1.6;
  margin: 0;
}

.milestones-section {
  background: var(--bg-milestone);
  border-radius: var(--radius-md);
  padding: 20px;
  margin-top: 20px;
  border: 1px solid var(--border);
}

.milestones-section h4 {
  font-size: 13px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--text-sub);
  margin: 0 0 12px;
}

.milestone-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 0;
  border-bottom: 1px solid var(--border);
}

.milestone-item:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.m-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.m-title {
  font-weight: 600;
  font-size: 14px;
}

.m-price {
  color: var(--primary);
  font-weight: 700;
  font-size: 15px;
}

.m-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: var(--radius-sm);
  font-size: 13px;
  font-weight: 600;
  line-height: 1;
  white-space: nowrap;
  border: none;
  cursor: pointer;
  transition: background 0.18s, opacity 0.18s, transform 0.12s;
  text-decoration: none;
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

.btn-pay {
  background: var(--primary);
  color: #fff;
  padding: 9px 18px;
  font-size: 14px;
}

.btn-pay:hover:not(:disabled) {
  background: var(--primary-hover);
}

.btn-danger {
  background: var(--danger);
  color: #fff;
  font-size: 12px;
  padding: 7px 13px;
}

.btn-danger:hover:not(:disabled) {
  background: var(--danger-hover);
}

/* Ghost — modal skip */
.btn-ghost {
  background: transparent;
  color: var(--text-sub);
  border: 1px solid var(--border);
}

.btn-ghost:hover {
  background: var(--bg-milestone);
}

.btn-spinner {
  width: 12px;
  height: 12px;
  border: 2px solid rgba(255, 255, 255, 0.4);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
  flex-shrink: 0;
}

.status-badge {
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.status-badge.pending {
  background: #fff3cd;
  color: #92400e;
}

.status-badge.active {
  background: #d1fae5;
  color: #065f46;
}

.status-badge.completed {
  background: #e0e7ff;
  color: #3730a3;
}

.status-badge.rejected {
  background: #fee2e2;
  color: #991b1b;
}

.status-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 13px;
  font-weight: 600;
  padding: 5px 10px;
  border-radius: var(--radius-sm);
}

.status-paid {
  background: #d1fae5;
  color: #065f46;
}

.status-completed {
  background: var(--border);
  color: var(--text-sub);
}

.status-rejected {
  background: #fee2e2;
  color: #991b1b;
}

.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: var(--text-sub);
}

.empty-icon {
  font-size: 40px;
  margin-bottom: 12px;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.55);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.modal-cont {
  background: var(--bg-card);
  padding: 32px;
  border-radius: 24px;
  width: 90%;
  max-width: 420px;
  display: flex;
  flex-direction: column;
  gap: 20px;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.2);
}

.modal-top h2 {
  font-size: 20px;
  font-weight: 800;
  margin: 0 0 4px;
}

.modal-sub {
  font-size: 14px;
  color: var(--text-sub);
  margin: 0;
}

.stars-select {
  display: flex;
  justify-content: center;
  gap: 8px;
  font-size: 42px;
}

.star {
  color: var(--star-off);
  cursor: pointer;
  transition: color 0.15s, transform 0.15s;
}

.star:hover,
.star.active {
  color: var(--star-on);
  transform: scale(1.15);
}

.review-input {
  background: var(--bg-page);
  border: 1px solid var(--border);
  color: var(--text-main);
  border-radius: var(--radius-md);
  padding: 12px 14px;
  height: 110px;
  resize: none;
  font-size: 14px;
  font-family: inherit;
  transition: border-color 0.2s;
  width: 100%;
  box-sizing: border-box;
}

.review-input:focus {
  outline: none;
  border-color: var(--primary);
}

.modal-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

@media (max-width: 768px) {
  .page-layout {
    flex-direction: column;
  }

  .content {
    padding: 20px 16px;
  }

  .project-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .project-header-actions {
    width: 100%;
    justify-content: space-between;
  }

  .milestone-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }

  .m-actions {
    width: 100%;
    justify-content: flex-end;
  }
}

@media (max-width: 480px) {

  .btn-pay,
  .btn-primary,
  .btn-danger {
    width: 100%;
    justify-content: center;
  }

  .project-header-actions {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }

  .modal-actions {
    flex-direction: column;
  }

  .modal-actions .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

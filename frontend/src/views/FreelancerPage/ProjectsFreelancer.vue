<template>
  <div class="page-layout">
    <SidebarMenu />

    <div class="content">
      <h1>Projects</h1>

      <div class="projects-card">

        <div class="project-item" v-for="project in projects" :key="project.id">

          <div class="project-header">
            <h3>{{ project.name }}</h3>

            <span class="status" :class="project.status">
              {{ project.status }}
            </span>
          </div>

          <p class="client">
            <strong>Client:</strong>
            {{ project.client?.name || 'Unknown' }}
          </p>
          <p class="description">
            <span v-if="project.milestones?.length">
              Current: {{ project.milestones[0].title }}
              <span class="status" :class="project.milestones[0].status">
                {{ project.milestones[0].status }}
              </span>
            </span>
            <span v-else>All milestones completed</span>
          </p>
          <div class="progress">
            <div class="progress-fill" :style="{ width: getProgress(project) + '%' }"></div>
          </div>

          <p class="deadline">
            <strong>Deadline:</strong>
            {{ project.deadline || 'Not set' }}
          </p>

        </div>

      </div>
    </div>
    <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />

    <Transition name="fade">
      <div v-if="showReviewModal" class="modal-overlay" @click.self="showReviewModal = false">
        <div class="modal-cont">
          <div class="modal-top">
            <h2>Rate the Client</h2>
            <p class="modal-sub">How was your experience working together?</p>
          </div>

          <div class="stars-select">
            <span v-for="n in 5" :key="n" @click="reviewRating = n" @mouseover="hoverRating = n"
              @mouseleave="hoverRating = 0" :class="['star', { active: n <= (hoverRating || reviewRating) }]">★</span>
          </div>
          <p class="rating-label">{{ ratingLabel }}</p>

          <textarea v-model="reviewComment" placeholder="Share your experience with this client..."
            class="review-input"></textarea>

          <div class="modal-actions">
            <button class="btn-skip" @click="showReviewModal = false">Skip for now</button>
            <button class="btn-submit" :disabled="reviewRating === 0" @click="submitReview">Submit Review</button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>
<script setup>
import SidebarMenu from '@/components/FreelancerPageMenu/SidebarMenu.vue'
import AppPagination from '@/components/UI/AppPagination.vue'
import { ref, onMounted, watch, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'

const notifications = useNotificationStore()

const showReviewModal = ref(false)
const reviewRating = ref(0)
const hoverRating = ref(0)
const reviewComment = ref('')
const pendingReview = ref(null)
const route = useRoute()
const router = useRouter()

const projects = ref([])
const pageSize = 5
const totalPages = ref(1)
const currentPage = ref(Number(route.query.page) || 1)

const ratingLabel = computed(() => {
  const r = hoverRating.value || reviewRating.value
  const labels = { 1: 'Poor', 2: 'Fair', 3: 'Good', 4: 'Very Good', 5: 'Excellent' }
  return labels[r] || 'Select a rating'
})

const loadProjects = async () => {
  try {

    const res = await api.get('/freelancer/projects', {
      params: {
        page: currentPage.value,
        per_page: pageSize
      }
    })

    projects.value = res.data?.data || []
    totalPages.value = res.data?.meta?.last_page || 1
    const needsReview = projects.value.find(
      p => p.status === 'completed' && !p.reviewed
    )
    if (needsReview) {
      pendingReview.value = {
        reviewed_id: needsReview.client_id,
        freelancer_project_id: needsReview.id
      }
      showReviewModal.value = true
    }
  } catch (err) {

    console.error('Failed to load projects', err)
    projects.value = []
    totalPages.value = 1

  }
}

const submitReview = async () => {
  try {
    await api.post('/reviews', {
      reviewed_id: pendingReview.value.reviewed_id,
      freelancer_project_id: pendingReview.value.freelancer_project_id,
      rating: reviewRating.value,
      comment: reviewComment.value
    })
    notifications.success('Review submitted!')
    loadProjects()
  } catch {
    notifications.error('Could not submit review.')
  } finally {
    showReviewModal.value = false
    reviewRating.value = 0
    reviewComment.value = ''
  }
}
onMounted(loadProjects)

watch(currentPage, (newPage) => {

  router.push({
    query: { ...route.query, page: newPage }
  })

})

watch(
  () => route.query.page,
  (newPage) => {

    currentPage.value = Number(newPage) || 1
    loadProjects()

  }
)

const getProgress = (project) => {
  if (!project.total_milestones) return 0
  return Math.round((project.completed_milestones / project.total_milestones) * 100)
}
</script>
<style scoped>
.page-layout {
  display: flex;
  min-height: 100vh;
  background: #f7f6ff;
}

.btn-submit {
  background: #5b3df5;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
}

.content {
  flex: 1;
  padding: 40px;
}

h1 {
  font-size: 32px;
  margin-bottom: 24px;
}

.projects-card {
  background: #e9e3ff;
  border-radius: 30px;
  padding: 40px;
  max-height: 600px;
  overflow-y: auto;
}

.project-item {
  background: white;
  border-radius: 18px;
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
}

.project-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.status {
  padding: 4px 12px;
  border-radius: 12px;
  font-size: 12px;
  text-transform: capitalize;
}

.status.in-progress {
  background: #fff3cd;
  color: #856404;
}

.status.completed {
  background: #d4edda;
  color: #155724;
}

.client,
.deadline {
  font-size: 14px;
  margin-bottom: 6px;
}

.description {
  font-size: 14px;
  margin: 12px 0;
}

.progress {
  height: 10px;
  background: #ddd;
  border-radius: 10px;
  overflow: hidden;
  margin-bottom: 10px;
}

.progress-fill {
  height: 100%;
  background: #2cff00;
  transition: 0.3s;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  backdrop-filter: blur(4px);
}

.modal-cont {
  background: white;
  padding: 36px;
  border-radius: 24px;
  width: 440px;
  display: flex;
  flex-direction: column;
  gap: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
}

.modal-top h2 {
  font-size: 22px;
  margin: 0 0 6px;
  color: #1a1a2e;
}

.modal-sub {
  color: #888;
  font-size: 14px;
  margin: 0;
}

.stars-select {
  display: flex;
  gap: 8px;
  justify-content: center;
}

.star {
  font-size: 40px;
  color: #ddd;
  cursor: pointer;
  transition: color 0.15s, transform 0.15s;
  user-select: none;
}

.star:hover,
.star.active {
  color: #f59e0b;
  transform: scale(1.15);
}

.rating-label {
  text-align: center;
  font-size: 14px;
  color: #888;
  margin: -10px 0 0;
  min-height: 20px;
}

.review-input {
  border: 1.5px solid #eee;
  border-radius: 12px;
  padding: 12px;
  resize: none;
  height: 110px;
  font-family: inherit;
  font-size: 14px;
  transition: border-color 0.2s;
}

.review-input:focus {
  outline: none;
  border-color: #5b3df5;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}

.btn-skip {
  background: #f3f4f6;
  border: none;
  padding: 10px 18px;
  border-radius: 10px;
  cursor: pointer;
  color: #555;
  font-size: 14px;
  transition: background 0.2s;
}

.btn-skip:hover {
  background: #e5e7eb;
}

.btn-submit {
  background: #5b3df5;
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 10px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: background 0.2s, opacity 0.2s;
}

.btn-submit:hover {
  background: #4a2ed4;
}

.btn-submit:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s;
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
    padding: 20px;
  }

  .projects-card {
    padding: 20px;
    border-radius: 20px;
  }

  .modal-cont {
    width: 90%;
    padding: 24px;
  }
}

@media (max-width: 600px) {
  h1 {
    font-size: 24px;
  }

  .project-item {
    padding: 16px;
  }

  .project-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 6px;
  }

  .star {
    font-size: 32px;
  }
}

@media (prefers-color-scheme: dark) {
  .page-layout {
    background: #13111f;
  }

  .content h1 {
    color: #f0eeff;
  }

  .projects-card {
    background: #2a2540;
  }

  .project-item {
    background: #1e1b2e;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.3);
  }

  .project-header h3 {
    color: #f0eeff;
  }

  .client,
  .deadline,
  .description {
    color: #c5bfde;
  }

  .progress {
    background: #2a2540;
  }

  .status.in-progress {
    background: #2a2010;
    color: #fcd34d;
  }

  .status.completed {
    background: #0f2318;
    color: #6ee7b7;
  }

  .modal-cont {
    background: #1e1b2e;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
  }

  .modal-top h2 {
    color: #f0eeff;
  }

  .modal-sub {
    color: #7a74a0;
  }

  .rating-label {
    color: #7a74a0;
  }

  .review-input {
    background: #2a2540;
    border-color: #3a3260;
    color: #d4cef0;
  }

  .review-input:focus {
    border-color: #7b65c0;
  }

  .review-input::placeholder {
    color: #7a74a0;
  }

  .btn-skip {
    background: #2a2540;
    color: #c5bfde;
  }

  .btn-skip:hover {
    background: #3a3260;
  }

  .btn-submit {
    background: #7b65c0;
  }

  .btn-submit:hover {
    background: #9478d8;
  }
}
  </style>

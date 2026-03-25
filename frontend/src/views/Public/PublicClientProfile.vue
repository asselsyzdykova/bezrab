<template>
  <div class="public-layout">
    <div class="public-content">

      <div v-if="loading" class="loading">Loading...</div>

      <template v-else-if="client">
        <div class="profile-header">
          <img :src="client.avatar_url || '/default-avatar.png'" class="avatar" />
          <div class="profile-info">
            <h1>{{ client.user?.name }}</h1>
            <p class="joined">Member since {{ formatDate(userCreatedAt) }}</p>
            <div class="rating-row">
              <span class="stars">{{ renderStars(averageRating) }}</span>
              <span class="rating-num">{{ averageRating.toFixed(1) }}</span>
              <span class="rating-count">({{ reviews.length }} reviews)</span>
            </div>
          </div>
        </div>

        <div class="stats-row">
          <div class="stat-card">
            <span class="stat-num">{{ stats.posted }}</span>
            <span class="stat-label">Projects Posted</span>
          </div>
          <div class="stat-card">
            <span class="stat-num">{{ stats.active }}</span>
            <span class="stat-label">Active</span>
          </div>
          <div class="stat-card">
            <span class="stat-num">{{ stats.completed }}</span>
            <span class="stat-label">Completed</span>
          </div>
        </div>

        <section class="about-section" v-if="client.about">
          <h2>About</h2>
          <p class="about-text">{{ client.about }}</p>
        </section>

        <section class="internships" v-if="internships.length">
          <h2>Internships</h2>
          <div class="projects-list">
            <div v-for="intern in internships" :key="intern.id" class="project-card">
              <h3>{{ intern.title }}</h3>
              <p class="description">{{ intern.description }}</p>
            </div>
          </div>
        </section>
        <section class="reviews">
          <h2>Reviews</h2>
          <div v-if="reviews.length" class="reviews-list">
            <div v-for="review in reviews" :key="review.id" class="review-card">
              <div class="review-header">
                <div class="reviewer-info">
                  <img :src="review.avatar || '/default-avatar.png'" class="reviewer-avatar" />
                  <div>
                    <span class="reviewer-name">{{ review.name }}</span>
                    <span class="review-date">{{ formatDate(review.created_at) }}</span>
                  </div>
                </div>
                <span class="review-stars">{{ renderStars(review.rating) }}</span>
              </div>
              <p class="review-text">{{ review.comment }}</p>
            </div>
            <AppPagination v-model="reviewsPage" :totalPages="reviewsTotalPages" mode="simple" />
          </div>
          <p v-else class="empty">No reviews yet</p>
        </section>
      </template>

      <p v-else class="empty">Client not found.</p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/axios'
import AppPagination from '@/components/UI/AppPagination.vue'

const route = useRoute()
const client = ref(null)
const internships = ref([])
const stats = ref({ posted: 0, active: 0, completed: 0 })
const userCreatedAt = ref(null)
const loading = ref(true)
const reviews = ref([])
const reviewsPage = ref(1)
const reviewsTotalPages = ref(1)

const loadReviews = async (page = 1) => {
  try {
    const res = await api.get(`/reviews/${route.params.id}`, {
      params: { page, per_page: 3 }
    })
    reviews.value = res.data.data || []
    reviewsTotalPages.value = res.data.meta?.last_page || 1
  } catch {
    reviews.value = []
  }
}
const averageRating = computed(() => {
  if (!reviews.value.length) return 0
  const sum = reviews.value.reduce((acc, r) => acc + r.rating, 0)
  return sum / reviews.value.length
})

const renderStars = (rating) => {
  const full = Math.floor(rating)
  const half = rating % 1 >= 0.5 ? 1 : 0
  const empty = 5 - full - half
  return '★'.repeat(full) + (half ? '½' : '') + '☆'.repeat(empty)
}
const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'long' })
}

const loadProfile = async () => {
  try {
    const profileRes = await api.get(`/public/clients/${route.params.id}`)
    client.value = profileRes.data.client
    userCreatedAt.value = profileRes.data.user_created_at
    internships.value = profileRes.data.internships || []
    if (profileRes.data.stats) stats.value = profileRes.data.stats
  } catch {
    client.value = null
  }
}


onMounted(async () => {
  await Promise.all([loadProfile(), loadReviews()])
  loading.value = false
})

watch(reviewsPage, (page) => loadReviews(page))

</script>

<style scoped>
.public-layout {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b3df5;
  --star-color: #f59e0b;
  --tag-bg: #ede9fe;

  min-height: 100vh;
  background: var(--bg-page);
  color: var(--text-main);
  padding: 60px 20px;
}

@media (prefers-color-scheme: dark) {
  .public-layout {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --tag-bg: rgba(129, 140, 248, 0.15);
  }
}

.public-content {
  max-width: 900px;
  margin: 0 auto;
}

.about-section {
  background: var(--bg-card);
  border-radius: 20px;
  padding: 24px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  margin-bottom: 40px;
}

.about-text {
  color: var(--text-main);
  font-size: 15px;
  line-height: 1.7;
  margin: 0;
  white-space: pre-line;
}

.profile-header {
  display: flex;
  align-items: center;
  gap: 32px;
  background: var(--bg-card);
  border-radius: 24px;
  padding: 40px;
  margin-bottom: 32px;
  border: 1px solid var(--border);
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
}

.avatar {
  width: 100px;
  height: 100px;
  border-radius: 32px;
  object-fit: cover;
  border: 4px solid var(--bg-page);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.profile-info h1 {
  margin: 0 0 8px;
  font-size: 32px;
  font-weight: 800;
}

.joined {
  color: var(--text-sub);
  font-size: 14px;
  margin-bottom: 12px;
  display: block;
}

.rating-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.stars {
  color: var(--star-color);
  font-size: 20px;
  letter-spacing: 2px;
}

.rating-num {
  font-weight: 800;
  font-size: 18px;
}

.rating-count {
  color: var(--text-sub);
  font-size: 14px;
}

.stats-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-bottom: 40px;
}

.stat-card {
  background: var(--bg-card);
  border-radius: 20px;
  padding: 24px;
  text-align: center;
  border: 1px solid var(--border);
  transition: transform 0.2s;
}

.stat-card:hover {
  transform: translateY(-4px);
}

.stat-num {
  display: block;
  font-size: 32px;
  font-weight: 800;
  color: var(--primary);
  margin-bottom: 4px;
}

.stat-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-sub);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

h2 {
  font-size: 22px;
  font-weight: 700;
  margin-bottom: 20px;
  padding-left: 4px;
}

.projects-list,
.reviews-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.project-card,
.review-card {
  background: var(--bg-card);
  border-radius: 20px;
  padding: 24px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.project-card h3 {
  font-size: 18px;
  margin-bottom: 10px;
  color: var(--primary);
}

.description {
  color: var(--text-main);
  font-size: 15px;
  line-height: 1.6;
}

.review-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.reviewer-avatar {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  object-fit: cover;
}

.reviewer-name {
  font-size: 15px;
  font-weight: 700;
}

.review-date {
  font-size: 12px;
  color: var(--text-sub);
}

.review-stars {
  color: var(--star-color);
  font-size: 16px;
}

.review-text {
  color: var(--text-main);
  font-size: 15px;
  line-height: 1.6;
  background: var(--bg-page);
  padding: 16px;
  border-radius: 16px;
  margin-top: 12px;
}

.empty,
.loading {
  text-align: center;
  padding: 60px;
  color: var(--text-sub);
  font-weight: 500;
}

@media (max-width: 768px) {
  .profile-header {
    flex-direction: column;
    text-align: center;
    padding: 30px;
  }

  .stats-row {
    grid-template-columns: 1fr;
    gap: 12px;
  }
}
</style>

<template>
  <div class="public-card">

    <div class="public-left">

      <img v-if="freelancer.avatar_url" :src="freelancer.avatar_url" class="avatar-img" />


      <h2>{{ freelancer.name }}</h2>

      <p class="role">{{ freelancer.role }}</p>

      <p class="rating">
        ⭐ {{ freelancer.rating }} ({{ freelancer.reviews ?? 0 }})
      </p>

      <p class="location">
        📍 {{ freelancer.location }}
      </p>

      <div class="skills" v-if="freelancer.skills?.length">
        <span v-for="skill in freelancer.skills" :key="skill">
          {{ skill }}
        </span>
      </div>

    </div>

    <div class="public-right">

      <h1>About</h1>

      <p v-if="freelancer.about">
        {{ freelancer.about }}
      </p>

      <div v-if="freelancer.certificate_urls?.length" class="certificates">

        <h3>Certificates</h3>

        <div class="cert-grid">

          <div class="cert-card" v-for="(cert, index) in freelancer.certificate_urls" :key="cert">

            <button v-if="isImage(cert)" class="cert-image-button" @click="$emit('open-certificate', cert)">
              <img :src="cert" />
            </button>

            <a v-else :href="cert" target="_blank">
              {{ certificateLabel(cert, index) }}
            </a>

          </div>

        </div>

      </div>

      <div v-if="freelancer.portfolio_links?.length" class="portfolio">
        <h3>Portfolio</h3>
        <div class="portfolio-links">
          <a v-for="link in freelancer.portfolio_links" :key="link" :href="link" target="_blank" class="portfolio-link">
            🔗 {{ link }}
          </a>
        </div>
      </div>
      <div class="actions">

        <button @click="$emit('message')">
          Message
        </button>

        <button @click="$emit('back')">
          Back to list
        </button>

      </div>

    </div>
    <div class="reviews-section">
      <h2>Reviews</h2>
      <div v-if="props.reviews?.length" class="reviews-list">
        <div v-for="review in paginatedReviews" :key="review.id" class="review-card">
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
        <AppPagination v-model="reviewsPage" :totalPages="totalReviewPages" mode="simple" />
      </div>
      <p v-else class="empty">No reviews yet</p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import AppPagination from '@/components/UI/AppPagination.vue'

const props = defineProps({
  freelancer: Object,
  reviews: Array,
  meta: Object,
  page: Number
})
const emit = defineEmits(['update:page', 'open-certificate', 'message', 'back'])
const totalReviewPages = computed(() => props.meta?.last_page || 1)

const paginatedReviews = computed(() => props.reviews || [])
const reviewsPage = computed({
  get: () => props.page,
  set: (val) => emit('update:page', val)
})

const isImage = (url) => /\.(png|jpe?g|gif|webp)$/i.test(String(url))

const certificateLabel = (url, index) => {
  const name = String(url).split('/').pop()
  return name || `Certificate ${index + 1}`
}
const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'long' })
}

const renderStars = (rating) => {
  const full = Math.floor(rating)
  const half = rating % 1 >= 0.5 ? 1 : 0
  const empty = 5 - full - half
  return '★'.repeat(full) + (half ? '½' : '') + '☆'.repeat(empty)
}
</script>

<style scoped>
.public-card {
  display: flex;
  gap: 32px;
  background: #fff;
  padding: 28px;
  border-radius: 16px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, .06);
  flex-wrap: wrap;
}

.public-left {
  width: 320px;
  text-align: center;
}

.portfolio {
  margin-top: 20px;
}

.portfolio h3 {
  margin-bottom: 12px;
  font-size: 16px;
  font-weight: 600;
}

.portfolio-links {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.portfolio-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: #f3efff;
  border-radius: 12px;
  color: #5b3df5;
  text-decoration: none;
  font-size: 14px;
  word-break: break-all;
  transition: background 0.2s;
}

.portfolio-link:hover {
  background: #ede9fe;
}

@media (prefers-color-scheme: dark) {
  .portfolio-link {
    background: #2a2540;
    color: #a48fd8;
  }

  .portfolio-link:hover {
    background: #3a3260;
  }
}

.avatar-img {
  width: 160px;
  height: 160px;
  border-radius: 50%;
  object-fit: cover;
  margin-bottom: 12px;
}

.skills span {
  display: inline-block;
  background: #f3efff;
  padding: 6px 10px;
  border-radius: 10px;
  margin: 4px;
}

.public-right {
  flex: 1;
}

.cert-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-top: 12px;
}

.cert-card {
  height: 120px;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 6px 18px rgba(0, 0, 0, .08);
}

.cert-card img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cert-image-button {
  width: 100%;
  height: 100%;
  border: none;
  padding: 0;
  background: none;
  cursor: pointer;
}

.actions {
  margin-top: 20px;
  display: flex;
  gap: 12px;
}

.actions button {
  padding: 10px 16px;
  border-radius: 10px;
  border: none;
  background: #5b3df5;
  color: white;
  cursor: pointer;
}

.reviews-section {
  width: 100%;
  margin-top: 32px;
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
}

.reviews-section h2 {
  margin-bottom: 16px;
  font-size: 20px;
}

.reviews-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.review-card {
  background: #fcfaff;
  border-radius: 12px;
  padding: 16px;
}

.review-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 10px;
}

.reviewer-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.reviewer-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  object-fit: cover;
  background: #ede9fe;
}

.reviewer-name {
  display: block;
  font-weight: 600;
  font-size: 14px;
}

.review-date {
  display: block;
  font-size: 12px;
  color: #888;
}

.review-stars {
  color: #f59e0b;
  font-size: 18px;
  letter-spacing: 2px;
}

.review-text {
  color: #555;
  font-size: 14px;
  line-height: 1.5;
  margin: 0;
}

.empty {
  color: #888;
}

@media (max-width: 768px) {
  .public-card {
    flex-direction: column;
    gap: 20px;
    padding: 20px;
  }

  .public-left {
    width: 100%;
  }
}

@media (prefers-color-scheme: dark) {
  .public-card {
    background: #1e1b2e;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
  }

  .public-left h2,
  .public-left .role,
  .public-left .rating,
  .public-left .location {
    color: #d4cef0;
  }

  .skills span {
    background: #2a2540;
    color: #c5bfde;
  }

  .public-right h1,
  .public-right h3,
  .public-right p {
    color: #d4cef0;
  }

  .cert-card {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
  }

  .actions button {
    background: #7b65c0;
  }

  .actions button:hover {
    background: #9478d8;
  }

  .reviews-section {
    background: #1e1b2e;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
  }

  .reviews-section h2 {
    color: #f0eeff;
  }

  .review-card {
    background: #252038;
  }

  .reviewer-name {
    color: #e0daf5;
  }

  .review-date {
    color: #7a74a0;
  }

  .review-text {
    color: #b0aac8;
  }

  .reviewer-avatar {
    background: #3a3260;
  }

  .empty {
    color: #7a74a0;
  }
}
</style>

<template>
  <div class="public-profile-layout">

    <FreelancerProfileCard v-if="freelancer" :freelancer="freelancer" :reviews="reviews" :meta="reviewsMeta"
      v-model:page="currentReviewsPage" @update:page="handlePageChange" @open-certificate="selectedCertificate = $event"
      @message="showMessageModal = true" @back="router.push('/freelancers')" />

    <CertificateModal v-if="selectedCertificate" :image="selectedCertificate" @close="selectedCertificate = null" />

    <MessageModal v-if="showMessageModal" :freelancer="freelancer" @close="showMessageModal = false" />

    <div v-if="isLoading" class="loading">
      Loading freelancer...
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/axios'
import FreelancerProfileCard from '@/components/FreelancerPageMenu/FreelancerProfileCard.vue'
import CertificateModal from '@/components/FreelancerPageMenu/CertificateModal.vue'
import MessageModal from '@/components/FreelancerPageMenu/MessageModal.vue'
const route = useRoute()
const router = useRouter()

const freelancer = ref(null)
const isLoading = ref(true)
const reviews = ref([])
const reviewsMeta = ref({})
const selectedCertificate = ref(null)
const showMessageModal = ref(false)
const currentReviewsPage = ref(1)

const fetchReviews = async (id, page = 1) => {
  try {
    const res = await api.get(`/reviews/${id}?page=${page}`)
    reviews.value = res.data.data
    reviewsMeta.value = res.data.meta
  } catch (e) {
    console.error("failed reviews:", e)
  }
}
const fetchFreelancer = async (id) => {
  try {
    isLoading.value = true
    const [freelancerRes] = await Promise.all([
      api.get(`/freelancers/${id}`),
      fetchReviews(id, 1)])
    if (freelancerRes.data) {
      freelancer.value = freelancerRes.data
    } else {
      router.push('/freelancers')
    }
  } catch (e) {
    console.error(e)
    router.push('/freelancers')
  } finally {
    isLoading.value = false
  }
}
const handlePageChange = (newPage) => {
  currentReviewsPage.value = newPage
  fetchReviews(route.params.id, newPage)
}
onMounted(() => {
  const id = route.params.id
  if (id) {
    fetchFreelancer(id)
  }
})
</script>

<style scoped>
.public-profile-layout {
  --bg-page: #f7f6ff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --primary: #5b3df5;
  --loader-color: #5b3df5;

  max-width: 1100px;
  margin: 0 auto;
  padding: 40px 20px;
  min-height: 100vh;
  transition: background-color 0.3s ease;
}

@media (prefers-color-scheme: dark) {
  .public-profile-layout {
    --bg-page: #0f172a;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --primary: #818cf8;
    --loader-color: #818cf8;
  }
}

.loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  margin-top: 100px;
  font-size: 18px;
  font-weight: 600;
  color: var(--text-sub);
  gap: 16px;
}

.loading::before {
  content: "";
  width: 40px;
  height: 40px;
  border: 4px solid var(--text-sub);
  border-top-color: var(--loader-color);
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 768px) {
  .public-profile-layout {
    padding: 20px 16px;
    margin: 0 auto;
  }

  .loading {
    margin-top: 60px;
    font-size: 16px;
  }
}

:deep(.modal-overlay) {
  backdrop-filter: blur(8px);
  background: rgba(15, 23, 42, 0.8);
}
</style>

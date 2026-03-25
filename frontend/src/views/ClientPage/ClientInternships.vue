<template>
  <div class="profile-layout">
    <ClientSidebar />

    <div class="intern-page">
      <h1>Your Internships and proposals</h1>
      <div v-if="loading" class="empty">Loading...</div>
      <div v-else>
        <div v-if="internships.length === 0" class="empty">
          No internships yet
        </div>
        <div v-else class="internships-list">
          <InternshipsCard v-for="intern in internships" :key="intern.id" :intern="intern" @deleted="handleDeleted" />
          <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import api from '@/services/axios'
import ClientSidebar from '@/components/ClientPageMenu/SidebarMenu.vue'
import InternshipsCard from '@/components/Intern/InternshipsCard.vue'
import AppPagination from '@/components/UI/AppPagination.vue'
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

const totalPages = ref(1)
const perPage = ref(9)

const internships = ref([])
const loading = ref(false)

const currentPage = ref(Number(route.query.page) || 1)

const loadInternships = async () => {
  loading.value = true
  try {
    const response = await api.get('/internships/my', {
      params: {
        page: currentPage.value,
        per_page: perPage.value
      }
    })

    internships.value = response.data.data
    totalPages.value = response.data.meta.last_page
  } catch (e) {
    console.error('Failed to load internships', e)
    internships.value = []
  } finally {
    loading.value = false
  }
}

const handleDeleted = (id) => {
  internships.value = internships.value.filter(item => item.id !== id)
}

loadInternships()

watch(currentPage, (newPage) => {
  router.push({
    query: { ...route.query, page: newPage }
  })
  loadInternships()
})

watch(
  () => route.query.page,
  (newPage) => {
    currentPage.value = Number(newPage) || 1
    loadInternships()
  }
)
</script>

<style scoped>
.profile-layout {
  --bg-page: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;

  display: flex;
  min-height: 100vh;
  background: var(--bg-page);
}

@media (prefers-color-scheme: dark) {
  .profile-layout {
    --bg-page: #0f172a;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
  }
}

.intern-page {
  flex: 1;
  max-width: 1000px;
  padding: 30px 20px 80px;
  margin: 0 auto;
  color: var(--text-main);
}

h1 {
  font-size: 24px;
  font-weight: 700;
  margin-bottom: 30px;
}

.internships-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.empty {
  color: var(--text-sub);
  text-align: center;
  margin-top: 80px;
  font-size: 16px;
}

@media (max-width: 1024px) {
  .intern-page {
    width: 90%;
  }
}

@media (max-width: 768px) {
  .profile-layout {
    flex-direction: column;
  }

  .intern-page {
    width: 100%;
    padding: 20px 16px;
  }

  h1 {
    font-size: 20px;
    margin-bottom: 20px;
    text-align: center;
  }

  .internships-list {
    gap: 16px;
  }
}
</style>

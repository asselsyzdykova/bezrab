<template>
  <div class="profile-layout">
    <SidebarMenu />
    <div class="page">
      <h1>Internship Proposals</h1>

      <div v-if="loading" class="empty">Loading...</div>

      <div v-else>
        <div v-if="proposals.length === 0" class="empty">
          No proposals yet
        </div>

        <div v-else class="proposal-list">
          <div class="proposal-card" v-for="proposal in proposals" :key="proposal.id">
            <h3>{{ proposal.name }}</h3>
            <p>{{ proposal.university }}</p>
            <div class="delete-btn">
              <button class="button">Delete</button>
            </div>
          </div>
        </div>
      </div>
      <AppPagination v-model="currentPage" :totalPages="totalPages" mode="simple" />
    </div>
  </div>
</template>

<script setup>
import api from '@/services/axios'
import { ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import SidebarMenu from '@/components/ClientPageMenu/SidebarMenu.vue'

const route = useRoute()
const router = useRouter()

const internshipId = route.params.id

const proposals = ref([])
const loading = ref(false)

const perPage = ref(9)
const totalPages = ref(1)

const currentPage = ref(Number(route.query.page) || 1)

const loadProposals = async () => {
  loading.value = true
  try {
    const response = await api.get(`/internships/${internshipId}/applications`, {
      params: {
        page: currentPage.value,
        per_page: perPage.value
      }
    })
    const resData = response.data
    proposals.value = resData.data || []
    totalPages.value = resData.last_page || 1
  } catch (e) {
    console.error('Failed to load proposals', e)
    proposals.value = []
  } finally {
    loading.value = false
  }
}
watch(currentPage, (newPage) => {
  router.push({
    query: { ...route.query, page: newPage }
  })
  loadProposals()
})
onMounted(loadProposals)
</script>

<style scoped>
.profile-layout {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b3df5;
  --danger: #ef4444;
  --danger-hover: #dc2626;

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
  }
}

.page {
  flex: 1;
  max-width: 900px;
  margin: 0 auto;
  padding: 40px 20px;
}

h1 {
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 30px;
}

.proposal-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
  margin-bottom: 40px;
}

.proposal-card {
  background: var(--bg-card);
  padding: 24px;
  border-radius: 20px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.proposal-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 20px -5px rgba(0, 0, 0, 0.1);
}

.proposal-card h3 {
  font-size: 18px;
  font-weight: 700;
  margin-bottom: 8px;
  color: var(--text-main);
}

.proposal-card p {
  font-size: 14px;
  color: var(--text-sub);
  margin-bottom: 20px;
  line-height: 1.4;
}

.delete-btn {
  display: flex;
  justify-content: flex-end;
  border-top: 1px solid var(--border);
  padding-top: 16px;
}

.button {
  padding: 8px 16px;
  border-radius: 10px;
  background: transparent;
  color: var(--danger);
  font-weight: 600;
  font-size: 13px;
  cursor: pointer;
  border: 1px solid var(--danger);
  transition: all 0.2s ease;
}

.button:hover {
  background: var(--danger);
  color: white;
  box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
}

.empty {
  text-align: center;
  padding: 60px;
  background: var(--bg-card);
  border-radius: 24px;
  border: 2px dashed var(--border);
  color: var(--text-sub);
  font-weight: 500;
}

@media (max-width: 768px) {
  .profile-layout {
    flex-direction: column;
  }

  .page {
    width: 100%;
    padding: 20px 16px;
  }

  .proposal-list {
    grid-template-columns: 1fr;
  }
}
</style>

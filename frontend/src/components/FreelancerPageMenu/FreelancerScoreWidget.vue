<template>
  <div class="score-widget">
    <h3>Your Search Ranking</h3>
    <div class="total-score">
      <span class="score-num">{{ score.total }}</span>
      <span class="score-max">/ 100</span>
    </div>

    <div class="criteria">
      <div v-for="item in criteria" :key="item.key" class="criterion">
        <div class="criterion-header">
          <span class="criterion-label">{{ item.label }}</span>
          <span class="criterion-value">{{ score[item.key] }} / {{ item.max }}</span>
        </div>
        <div class="bar-bg">
          <div class="bar-fill" :style="{ width: (score[item.key] / item.max * 100) + '%', background: item.color }">
          </div>
        </div>
        <p class="criterion-tip" v-if="score[item.key] < item.max">{{ item.tip }}</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/services/axios'

const score = ref({
  rating: 0,
  completed_projects: 0,
  profile_completeness: 0,
  activity: 0,
  is_pro: 0,
  total: 0
})

const criteria = [
  {
    key: 'rating', label: '⭐ Rating', max: 30, color: '#f59e0b',
    tip: 'Complete more projects to get reviews'
  },
  {
    key: 'completed_projects', label: '✅ Completed projects', max: 20, color: '#22c55e',
    tip: 'Take on more projects to increase this score'
  },
  {
    key: 'profile_completeness', label: '👤 Profile completeness', max: 20, color: '#6366f1',
    tip: 'Add avatar, bio, skills and portfolio'
  },
  {
    key: 'activity', label: '🕐 Activity', max: 15, color: '#3b82f6',
    tip: 'Log in regularly to stay active'
  },
  {
    key: 'is_pro', label: '💎 Pro status', max: 15, color: '#a855f7',
    tip: 'Upgrade to Pro to boost your visibility'
  },
]

onMounted(async () => {
  const res = await api.get('/freelancer/score')
  score.value = res.data
})
</script>

<style scoped>
.score-widget {
  background: var(--bg-card, #fff);
  border-radius: 20px;
  padding: 24px;
  border: 1px solid var(--border, #e2e8f0);
}

h3 {
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 16px;
}

.total-score {
  text-align: center;
  margin-bottom: 24px;
}

.score-num {
  font-size: 48px;
  font-weight: 800;
  color: #5b4b8a;
}

.score-max {
  font-size: 20px;
  color: #94a3b8;
}

.criteria {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.criterion-header {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 600;
  margin-bottom: 6px;
}

.bar-bg {
  height: 8px;
  background: #f1f5f9;
  border-radius: 999px;
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.6s ease;
}

.criterion-tip {
  font-size: 12px;
  color: #94a3b8;
  margin: 4px 0 0;
}

@media (prefers-color-scheme: dark) {
  .bar-bg {
    background: #334155;
  }

  .score-num {
    color: #a78bfa;
  }

  .score-widget {
    background: #1e293b;
    border-color: #334155;
  }

  h3 {
    color: #f1f5f9;
  }

  .criterion-header {
    color: #f1f5f9;
  }

  .criterion-value {
    color: #94a3b8;
  }

  .score-max {
    color: #64748b;
  }

  .criterion-tip {
    color: #64748b;
  }
}
</style>

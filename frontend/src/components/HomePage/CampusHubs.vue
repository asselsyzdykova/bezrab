<template>
  <section class="campus">
    <div class="campus-card">
      <div class="campus-left">
        <div class="campus-left-header">
          <h2>Campus hubs</h2>
          <button v-if="isManager" class="add-btn" @click="openModal()">+ Add</button>
        </div>
        <p>Pick a city to see what students are building right now.</p>
        <div class="city-tabs">
          <button v-for="hub in hubs" :key="hub.id" :class="['city', { active: activeId === hub.id }]"
            @click="activeId = hub.id" type="button">
            {{ hub.city }}
          </button>
        </div>
      </div>

      <div class="campus-right" v-if="activeHub">
        <div class="city-card">
          <img v-if="activeHub.image_url" :src="activeHub.image_url" class="city-img" />
          <div class="city-card-text">
            <h3>{{ activeHub.city }}</h3>
            <p>{{ activeHub.tagline }}</p>
            <ul>
              <li v-for="point in activeHub.points" :key="point">{{ point }}</li>
            </ul>
            <div v-if="isManager" class="card-actions">
              <button class="edit-btn" @click="openModal(activeHub)">Edit</button>
              <button class="del-btn" @click="deleteHub(activeHub.id)">Delete</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <h3>{{ editing ? 'Edit Hub' : 'New Hub' }}</h3>

        <label>City</label>
        <input v-model="form.city" type="text" placeholder="Bratislava" />

        <label>Tagline</label>
        <input v-model="form.tagline" type="text" placeholder="Short description" />

        <label>Points (one per line)</label>
        <textarea v-model="pointsText" rows="4" placeholder="Product design&#10;Frontend gigs" />

        <label>Photo</label>
        <input type="file" accept="image/*" @change="onFile" />
        <img v-if="previewUrl" :src="previewUrl" class="preview" />

        <div class="modal-actions">
          <button class="primary" @click="save">Save</button>
          <button class="secondary" @click="closeModal">Cancel</button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import api from '@/services/axios'
import { useUserStore } from '@/stores/userStore'
import { useNotificationStore } from '@/stores/notificationStore'

const notifications = useNotificationStore()
const props = defineProps({
  managerModalOpen: { type: Boolean, default: false }
})
const emit = defineEmits(['close'])

watch(() => props.managerModalOpen, (val) => {
  if (val) openModal()
})
const userStore = useUserStore()
const isManager = computed(() =>
  ['manager', 'admin'].includes(userStore.user?.role)
)

const hubs = ref([])
const activeId = ref(null)
const activeHub = computed(() => hubs.value.find(h => h.id === activeId.value))

const showModal = ref(false)
const editing = ref(null)
const form = ref({ city: '', tagline: '' })
const pointsText = ref('')
const previewUrl = ref(null)
let imageFile = null

const loadHubs = async () => {
  const res = await api.get('/campus-hubs')
  hubs.value = res.data
  if (hubs.value.length) activeId.value = hubs.value[0].id
}

onMounted(loadHubs)

const openModal = (hub = null) => {
  editing.value = hub
  form.value = { city: hub?.city || '', tagline: hub?.tagline || '' }
  pointsText.value = (hub?.points || []).join('\n')
  previewUrl.value = hub?.image_url || null
  imageFile = null
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  emit('close')
}

const onFile = (e) => {
  imageFile = e.target.files[0]
  if (imageFile) previewUrl.value = URL.createObjectURL(imageFile)
}

const save = async () => {
  const fd = new FormData()
  fd.append('city', form.value.city)
  fd.append('tagline', form.value.tagline)
  const points = pointsText.value.split('\n').map(s => s.trim()).filter(Boolean)
  points.forEach((p, i) => fd.append(`points[${i}]`, p))

  if (imageFile instanceof File) {
    fd.append('image', imageFile)
  }

  try {
    if (editing.value) {
      await api.post(`/campus-hubs/${editing.value.id}`, fd)
    } else {
      await api.post('/campus-hubs', fd)
    }
    closeModal()
    await loadHubs()
  } catch (err) {
    console.error("failed:", err.response?.data)
    notifications.error(err.response?.data?.message || "load failed")
  }
}
const deleteHub = async (id) => {
  if (!confirm('Delete this hub?')) return
  await api.delete(`/campus-hubs/${id}`)
  await loadHubs()
}
</script>

<style scoped>
.campus-left-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.add-btn {
  padding: 6px 14px;
  border-radius: 10px;
  background: #5D3A9B;
  color: white;
  border: none;
  font-weight: 600;
  cursor: pointer;
  font-size: 13px;
}

.card-actions {
  display: flex;
  gap: 8px;
  margin-top: 14px;
}

.edit-btn {
  padding: 6px 14px;
  border-radius: 8px;
  background: #ede9fe;
  color: #5D3A9B;
  border: none;
  font-weight: 600;
  cursor: pointer;
  font-size: 13px;
}

.del-btn {
  padding: 6px 14px;
  border-radius: 8px;
  background: #fee2e2;
  color: #dc2626;
  border: none;
  font-weight: 600;
  cursor: pointer;
  font-size: 13px;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 100;
}

.modal {
  background: white;
  border-radius: 20px;
  padding: 32px;
  width: 100%;
  max-width: 480px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 90vh;
  overflow-y: auto;
}

.modal h3 {
  font-size: 20px;
  font-weight: 700;
  margin-bottom: 4px;
}

.modal label {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
}

.modal input[type="text"],
.modal textarea {
  width: 100%;
  padding: 10px 14px;
  border-radius: 10px;
  border: 1px solid #e5e7eb;
  font-size: 14px;
  font-family: inherit;
}

.preview {
  width: 100%;
  height: 140px;
  object-fit: cover;
  border-radius: 10px;
}

.modal-actions {
  display: flex;
  gap: 12px;
  margin-top: 8px;
}

.primary {
  flex: 1;
  padding: 12px;
  background: #5D3A9B;
  color: white;
  border: none;
  border-radius: 12px;
  font-weight: 700;
  cursor: pointer;
}

.secondary {
  flex: 1;
  padding: 12px;
  background: #f1f5f9;
  color: #475569;
  border: none;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
}

.campus-card {
  position: relative;
  overflow: hidden;
  border-radius: 24px;
  padding: 28px;
  display: grid;
  gap: 24px;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  border: 1px solid rgba(124, 93, 250, 0.2);
}

.campus-card::before {
  content: '';
  position: absolute;
  width: 1500px;
  height: 600px;
  background: radial-gradient(circle, rgba(124, 93, 250, 0.35) 0%, transparent 70%);
  border-radius: 50%;
  top: -100px;
  right: -100px;
  pointer-events: none;
  z-index: 0;
}

.city-card {
  position: relative;
  border-radius: 18px;
  overflow: hidden;
  height: 400px;
  border: 1px solid rgba(124, 93, 250, 0.18);
}

.city-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 18px;
}

.city-card-text {
  position: relative;
  z-index: 2;
  padding: 24px;
  background: linear-gradient(to top, rgba(0, 0, 0, 0.75) 0%, rgba(0, 0, 0, 0.3) 60%, transparent 100%);
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
}

.city-card-text h3 {
  color: white;
  font-size: 22px;
  font-weight: 700;
  margin-bottom: 4px;
}

.city-card-text p {
  color: rgba(255, 255, 255, 0.85);
  font-size: 14px;
  margin-bottom: 8px;
}

.city-card-text ul {
  padding-left: 18px;
  color: rgba(255, 255, 255, 0.75);
  font-size: 13px;
  margin: 0;
}

.city-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 12px;
}

.city {
  padding: 8px 16px;
  border-radius: 10px;
  background: rgba(124, 93, 250, 0.08);
  border: 1px solid rgba(124, 93, 250, 0.2);
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  color: #5D3A9B;
  transition: all 0.2s ease;
}

.city:hover {
  background: rgba(124, 93, 250, 0.15);
}

.city.active {
  color: #5D3A9B;
  border-color: #5D3A9B;
}

.campus-left,
.campus-right {
  position: relative;
  z-index: 1;
}

@media (prefers-color-scheme: dark) {
  .modal {
    background: #1e293b;
  }

  .modal label {
    color: #cbd5e1;
  }

  .modal input[type="text"],
  .modal textarea {
    background: #0f172a;
    border-color: #334155;
    color: #f1f5f9;
  }

  .edit-btn {
    background: rgba(164, 143, 216, 0.15);
    color: #c4b5fd;
  }

  .del-btn {
    background: rgba(239, 68, 68, 0.15);
    color: #fca5a5;
  }

  .secondary {
    background: #334155;
    color: #f1f5f9;
  }

  .city {
    border-color: rgba(124, 93, 250, 0.25);
    color: #c4b5fd;
  }


  .city.active {
    color: white;
    border-color: #7b65c0;
  }
}

@media (max-width: 768px) {
  .city-img {
    width: 100%;
    height: 180px;
  }

  .campus-card {
    grid-template-columns: 1fr;
    padding: 20px;
  }

  .campus-card::before {
    width: 400px;
    height: 400px;
    top: -50px;
    right: -50px;
  }

  .city-card {
    height: 360px;
  }

  .city-tabs {
    gap: 8px;
  }

  .city {
    padding: 6px 12px;
    font-size: 12px;
  }

  .city-card-text h3 {
    font-size: 18px;
  }

  .city-card-text {
  position: relative;
  z-index: 2;
  padding: 24px;
  background: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.5) 60%, transparent 100%);
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  box-sizing: border-box;
  overflow: hidden;
}

.city-card-text ul {
  padding-left: 18px;
  color: rgba(255, 255, 255, 0.75);
  font-size: 13px;
  margin: 0;
  max-height: 120px;
  overflow-y: auto;
}
}
</style>

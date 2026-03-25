<template>
  <div class="edit-profile-page">
    <div class="card">
      <h1>Edit Client Profile</h1>

      <form @submit.prevent="saveProfile">
        <div class="avatar-block">
          <img v-if="previewAvatar || form.avatar_url" :src="previewAvatar || form.avatar_url" class="avatar" />
          <input type="file" @change="onAvatarChange" />
        </div>

        <div class="field">
          <label>Name</label>
          <input v-model="form.name" type="text" required />
        </div>

        <div class="field">
          <label>Company</label>
          <input v-model="form.company" type="text" />
        </div>

        <div class="field">
          <label>Location</label>
          <div class="city-selector">
            <input v-model="citySearch" type="text" placeholder="Search city..." @focus="showCitiesList = true"
              @input="filterCities" />
            <div v-if="showCitiesList" class="cities-dropdown">
              <div v-for="city in filteredCities" :key="city" class="city-option" @click="selectCity(city)">
                {{ city }}
              </div>
              <div v-if="filteredCities.length === 0" class="no-results">No cities found</div>
            </div>
          </div>
          <div v-if="form.location" class="selected-city">Selected: {{ form.location }}</div>
        </div>

        <div class="field">
          <label>About</label>
          <textarea v-model="form.about" rows="4"></textarea>
        </div>

        <div class="actions">
          <button type="submit" class="primary">Save changes</button>
          <button type="button" class="secondary" @click="cancel">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import api from '../../services/axios'
import { useRouter } from 'vue-router'
import { useNotificationStore } from '@/stores/notificationStore'

const router = useRouter()
const notifications = useNotificationStore()
const cities = ref([])
const citySearch = ref('')
const showCitiesList = ref(false)
const filteredCities = computed(() => {
  if (!citySearch.value) return cities.value.slice(0, 10)
  return cities.value
    .filter((city) => city.toLowerCase().includes(citySearch.value.toLowerCase()))
    .slice(0, 20)
})

const form = ref({
  name: '',
  company: '',
  location: '',
  about: '',
  avatar_url: null,
})
const previewAvatar = ref(null)
let avatarFile = null

onMounted(async () => {
  try {
    const [profileResponse, citiesResponse] = await Promise.all([
      api.get('/client/profile'),
      api.get('/cities'),
    ])

    if (Array.isArray(citiesResponse.data)) {
      cities.value = citiesResponse.data
    }

    if (profileResponse.data) {
      form.value = {
        ...form.value,
        ...profileResponse.data,
        name: profileResponse.data.user?.name || profileResponse.data.name || '',
      }
      previewAvatar.value = profileResponse.data.avatar_url || null
      citySearch.value = profileResponse.data.location || ''
    }
  } catch (e) {
    console.error('Failed to load client profile', e)
  }
})

const selectCity = (city) => {
  form.value.location = city
  citySearch.value = city
  showCitiesList.value = false
}

const filterCities = () => {
  showCitiesList.value = true
}

const onAvatarChange = (e) => {
  const file = e.target.files[0]
  if (!file) return

  avatarFile = file
  previewAvatar.value = URL.createObjectURL(file)
}

const saveProfile = async () => {
  if (avatarFile && avatarFile.size > 2 * 1024 * 1024) {
    notifications.error('Avatar is too large. Max size is 2 MB.')
    return
  }
  try {
    const formData = new FormData()
    formData.append('name', form.value.name)
    formData.append('company', form.value.company || '')
    formData.append('location', form.value.location || '')
    formData.append('about', form.value.about || '')

    if (avatarFile) formData.append('avatar', avatarFile)

    const res = await api.post('/client/profile', formData)

    if (res.data.avatar_url) previewAvatar.value = res.data.avatar_url

    notifications.success('Profile saved successfully!')
    router.push('/client-profile')
  } catch (e) {
    console.error('Failed to save client profile', e.response?.data || e)
    notifications.error('Failed to save profile. Check all fields.')
  }
}

const cancel = () => {
  router.push('/client-profile')
}
</script>

<style scoped>
.edit-profile-page {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b4b8a;
  --primary-hover: #4a2ed4;
  --input-bg: #ffffff;
  --secondary: #e2e8f0;
  --secondary-text: #475569;
  --dropdown-hover: #f3efff;

  display: flex;
  justify-content: center;
  padding: 60px 20px;
  min-height: 100vh;
  background: var(--bg-page);
  color: var(--text-main);
}

@media (prefers-color-scheme: dark) {
  .edit-profile-page {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --input-bg: #0f172a;
    --secondary: #334155;
    --secondary-text: #f1f5f9;
    --dropdown-hover: rgba(129, 140, 248, 0.1);
  }
}

.card {
  width: 100%;
  max-width: 520px;
  background: var(--bg-card);
  padding: 40px;
  border-radius: 24px;
  border: 1px solid var(--border);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05);
  height: fit-content;
}

h1 {
  margin-bottom: 30px;
  text-align: center;
  font-size: 24px;
  font-weight: 800;
}

.avatar-block {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-bottom: 30px;
}

.avatar {
  width: 140px;
  height: 140px;
  border-radius: 50%;
  object-fit: cover;
  margin-bottom: 15px;
  border: 4px solid var(--bg-page);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.avatar-block input[type="file"] {
  font-size: 13px;
  color: var(--text-sub);
  width: auto;
  padding: 0;
  border: none;
  background: transparent;
}

.field {
  margin-bottom: 20px;
}

label {
  display: block;
  font-weight: 600;
  margin-bottom: 8px;
  font-size: 14px;
}

input,
textarea {
  width: 100%;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--border);
  background: var(--input-bg);
  color: var(--text-main);
  font-family: inherit;
  font-size: 15px;
  transition: all 0.2s ease;
}

input:focus,
textarea:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
}

textarea {
  resize: vertical;
}

.city-selector {
  position: relative;
}

.cities-dropdown {
  position: absolute;
  top: calc(100% + 5px);
  left: 0;
  right: 0;
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: 12px;
  max-height: 220px;
  overflow-y: auto;
  z-index: 50;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.city-option {
  padding: 12px 16px;
  cursor: pointer;
  border-bottom: 1px solid var(--border);
  transition: background-color 0.2s;
  font-size: 14px;
}

.city-option:last-child {
  border-bottom: none;
}

.city-option:hover {
  background-color: var(--dropdown-hover);
}

.no-results {
  padding: 16px;
  text-align: center;
  color: var(--text-sub);
  font-size: 14px;
}

.selected-city {
  margin-top: 10px;
  font-size: 13px;
  color: var(--primary);
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 4px;
}

.actions {
  display: flex;
  gap: 16px;
  margin-top: 35px;
}

.primary {
  flex: 2;
  background: var(--primary);
  color: white;
  border: none;
  padding: 14px;
  border-radius: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.2s ease;
}

.primary:hover {
  opacity: 0.9;
  transform: translateY(-1px);
}

.secondary {
  flex: 1;
  background: var(--secondary);
  color: var(--secondary-text);
  border: none;
  padding: 14px;
  border-radius: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
}

.secondary:hover {
  opacity: 0.8;
}

@media (max-width: 640px) {
  .card {
    padding: 25px;
  }

  .actions {
    flex-direction: column;
  }

  .primary,
  .secondary {
    width: 100%;
  }
}
</style>

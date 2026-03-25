<template>
  <div class="create-project">
    <h1>{{ isEdit ? 'Edit Project' : 'Create New Project' }}</h1>
    <p class="subtitle">{{ isEdit ? 'Update your project details' : 'Publish your project and find the right freelancer'
      }}</p>

    <form class="card" @submit.prevent="submitProject">
      <div class="field">
        <label>Project title</label>
        <input v-model="project.title" type="text" required />
      </div>

      <div class="field">
        <label>Description</label>
        <textarea v-model="project.description" rows="4" required></textarea>
      </div>

      <div class="field">
        <label>Budget</label>
        <input v-model="project.budget" type="text" placeholder="€500 – €1000" required />
      </div>

      <div class="field">
        <select v-model="project.category" required>
          <option disabled value="">Select category</option>
          <option v-for="category in categories" :key="category">
            {{ category }}
          </option>
        </select>
      </div>

      <div class="field" v-if="project.category === 'Other'">
        <label>Specify category</label>
        <input v-model="project.otherCategory" type="text" placeholder="Type category" />
      </div>

      <div class="field">
        <label>Skills / Tags</label>
        <input v-model="tagInput" @keydown.enter.prevent="addTag" placeholder="Press Enter to add tag" />
        <div class="tags">
          <span class="tag" v-for="(tag, index) in project.tags" :key="index">
            {{ tag }}
            <button type="button" @click="removeTag(index)">×</button>
          </span>
        </div>
      </div>

      <div class="actions">
        <button type="submit" class="primary">{{ isEdit ? 'Update Project' : 'Publish Project' }}</button>
        <RouterLink :to="{ name: 'ClientProfile' }" exact-active-class="active" class="secondary">Cancel</RouterLink>
      </div>
    </form>
  </div>
</template>

<script>
import api from '@/services/axios'
import { useNotificationStore } from '@/stores/notificationStore'
import { categories } from '@/constants/categories'

export default {
  name: 'CreateProject',

  data() {
    return {
      project: {
        title: '',
        description: '',
        budget: '',
        category: '',
        otherCategory: '',
        tags: [],
      },
      tagInput: '',
      notifications: useNotificationStore(),
      categories,
      isEdit: false,
      editId: null,
    }
  },

  mounted() {
    const editId = this.$route.query.editId
    if (editId) {
      this.editId = editId
      this.isEdit = true
      this.loadProject(editId)
    }
  },
  methods: {
    addTag() {
      if (!this.tagInput.trim()) return
      this.project.tags.push(this.tagInput.trim())
      this.tagInput = ''
    },

    removeTag(index) {
      this.project.tags.splice(index, 1)
    },

    async loadProject(id) {
      try {
        const res = await api.get(`/client/projects/${id}`)
        const p = res.data

        this.project.title = p.title || ''
        this.project.description = p.description || ''
        this.project.budget = p.budget || ''
        this.project.category = categories.includes(p.category) ? p.category : 'Other'
        this.project.otherCategory = categories.includes(p.category) ? '' : p.category
        this.project.tags = Array.isArray(p.tags) ? p.tags : []
      } catch (e) {
        console.error('Failed to load project for edit', e)
        this.notifications.error('Failed to load project data')
      }
    },

    async submitProject() {
      try {
        if (this.project.category === 'Other' && !this.project.otherCategory.trim()) {
          this.notifications.error('Please specify the category.')
          return
        }

        const payload = {
          title: this.project.title,
          description: this.project.description,
          budget: this.project.budget,
          category: this.project.category === 'Other' ? this.project.otherCategory.trim() : this.project.category,
          tags: this.project.tags,
        }

        if (this.isEdit && this.editId) {
          await api.patch(`/client/projects/${this.editId}`, payload)
          this.notifications.success('Project updated successfully!')
        } else {
          await api.post('/client/projects', payload)
          this.notifications.success('Project created successfully!')
        }

        window.dispatchEvent(new Event('projectCreated'))
        this.$router.push({ name: 'ClientProfile' })
      } catch (error) {
        console.error(error.response?.data || error)
        this.notifications.error(this.isEdit ? 'Failed to update project.' : 'Failed to create project.')
      }
    },
  },
}
</script>

<style scoped>
.create-project {
  --bg-page: #f7f6ff;
  --bg-card: #ffffff;
  --text-main: #1e293b;
  --text-sub: #64748b;
  --border: #e2e8f0;
  --primary: #5b3df5;
  --primary-hover: #4a2ed4;
  --input-bg: #ffffff;
  --tag-bg: #ede9fe;
  --tag-text: #5b3df5;
  --secondary: #e2e8f0;
  --secondary-text: #475569;

  max-width: 800px;
  margin: 0 auto;
  padding: 40px 24px;
  color: var(--text-main);
  min-height: 100vh;
}

@media (prefers-color-scheme: dark) {
  .create-project {
    --bg-page: #0f172a;
    --bg-card: #1e293b;
    --text-main: #f1f5f9;
    --text-sub: #94a3b8;
    --border: #334155;
    --primary: #818cf8;
    --input-bg: #0f172a;
    --tag-bg: rgba(129, 140, 248, 0.15);
    --tag-text: #818cf8;
    --secondary: #334155;
    --secondary-text: #f1f5f9;
  }
}

h1 {
  font-size: 28px;
  font-weight: 800;
  margin-bottom: 8px;
}

.subtitle {
  color: var(--text-sub);
  margin-bottom: 32px;
}

.card {
  background: var(--bg-card);
  border-radius: 24px;
  padding: 32px;
  border: 1px solid var(--border);
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
}

.field {
  margin-bottom: 24px;
}

label {
  display: block;
  font-weight: 600;
  margin-bottom: 8px;
  font-size: 14px;
}

input,
textarea,
select {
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
textarea:focus,
select:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.2);
}

textarea {
  resize: vertical;
}

.tags {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 12px;
}

.tag {
  background: var(--tag-bg);
  color: var(--tag-text);
  padding: 6px 12px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
  border: 1px solid transparent;
  transition: transform 0.1s;
}

.tag button {
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 18px;
  color: inherit;
  display: flex;
  align-items: center;
  padding: 0;
  line-height: 1;
}

.tag button:hover {
  opacity: 0.7;
}

.actions {
  display: flex;
  gap: 16px;
  margin-top: 40px;
}

.primary {
  flex: 2;
  background: var(--primary);
  color: white;
  border: none;
  padding: 14px;
  border-radius: 14px;
  font-weight: 700;
  font-size: 16px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.primary:hover {
  background: var(--primary-hover);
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
  text-decoration: none;
  text-align: center;
  transition: opacity 0.2s;
}

@media (max-width: 640px) {
  .card {
    padding: 20px;
  }

  .actions {
    flex-direction: column;
  }

  .primary, .secondary {
    width: 100%;
  }
}
</style>

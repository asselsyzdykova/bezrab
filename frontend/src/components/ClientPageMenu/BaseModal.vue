<template>
  <div class="modal-backdrop" @click.self="$emit('close')">
    <div class="modal-card" :class="type">
      <h3>{{ title }}</h3>

      <div class="modal-body">
        <slot></slot>
      </div>

      <div class="modal-actions">
        <slot name="actions"></slot>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    required: true
  },
  type: {
    type: String,
    default: ''
  }
})

defineEmits(['close'])
</script>

<style scoped>
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal-card {
  background: #fff;
  padding: 24px;
  border-radius: 16px;
  width: 100%;
  max-width: 420px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.modal-card.success h3 {
  color: #16a34a;
}

.modal-card.error h3 {
  color: #ef4444;
}

h3 {
  margin-bottom: 8px;
}

.modal-body {
  color: #666;
  margin-bottom: 20px;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}

@media (max-width: 768px) {
  .modal-card {
    width: 90%;
    margin: 0 10px;
  }
}

@media (prefers-color-scheme: dark) {
  .modal-backdrop {
    background: rgba(10, 10, 20, 0.7);
  }

  .modal-card {
    background: rgba(30, 27, 46, 0.8);
    color: #f0eeff;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(123, 101, 192, 0.18);
  }

  h3 {
    color: #f0eeff;
  }

  .modal-body {
    color: #a1a1aa;
  }

  .modal-actions {
    color: #c5bfde;
  }

  .modal-card.success h3 {
    color: #22c55e;
  }

  .modal-card.error h3 {
    color: #f87171;
  }
}
</style>

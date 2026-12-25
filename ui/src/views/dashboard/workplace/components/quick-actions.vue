<template>
  <a-card :title="$t('dashboard.shortcuts')">
    <div class="actions">
      <button
        v-for="[name, icon] in actions"
        :key="name"
        type="button"
        @click="$emit('open', name)"
      >
        <component :is="'icon-' + icon" />{{ $t('dashboard.' + name) }}
      </button>
    </div>
  </a-card>
</template>

<script setup lang="ts">
  defineEmits<{ (event: 'open', key: string): void }>();
  const actions = [
    ['add', 'plus-circle'],
    ['manage', 'apps'],
    ['install', 'cloud-download'],
    ['plugins', 'code-sandbox'],
    ['accounts', 'user-group'],
    ['settings', 'settings'],
  ];
</script>

<style scoped lang="less">
  .actions {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px;
  }

  button {
    display: flex;
    gap: 10px;
    align-items: center;
    justify-content: center;
    padding: 12px 4px;
    color: var(--color-text-1);
    font: inherit;
    background: var(--color-fill-1);
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.2s;
  }

  button:hover,
  button:focus-visible {
    color: rgb(var(--primary-6));
    background: var(--color-primary-light-1);
  }

  .arco-icon {
    color: rgb(var(--primary-6));
    font-size: 20px;
  }
  @media (max-width: 1000px) {
    .actions {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
  }
  @media (max-width: 640px) {
    button {
      flex-direction: column;
      gap: 6px;
      font-size: 12px;
    }
  }
</style>

<template>
  <h2 class="section-title">
    {{ title }}
    <a-popover
      :trigger="['hover', 'focus']"
      :content-style="{
        width: 'min(420px, calc(100vw - 24px))',
        borderRadius: '8px',
        padding: '16px 20px',
      }"
    >
      <button type="button" class="help" :aria-label="title + '说明'">
        <icon-exclamation-circle />
      </button>
      <template #content>
        <ul class="notes">
          <li v-for="(description, label) in notes" :key="label">
            <strong>{{ label }}</strong>
            <p>{{ description }}</p>
          </li>
        </ul>
      </template>
    </a-popover>
  </h2>
</template>

<script setup lang="ts">
  defineProps<{ title: string; notes: Record<string, string> }>();
</script>

<style scoped>
  .section-title {
    display: flex;
    align-items: center;
  }
  .help {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    padding: 0;
    border: none;
    background: transparent;
    color: var(--color-text-3);
    font-size: 16px;
    cursor: help;
  }
  .help:hover,
  .help:focus-visible {
    color: rgb(var(--primary-6));
  }
  .notes {
    margin: 0;
    padding: 0 0 0 16px;
    max-height: 55vh;
    overflow: auto;
    list-style: disc;
    line-height: 1.65;
  }
  .notes li + li {
    margin-top: 10px;
  }
  .notes strong {
    font-weight: 600;
    color: var(--color-text-1);
  }
  .notes p {
    margin: 2px 0 0;
    white-space: pre-line;
    overflow-wrap: anywhere;
  }
</style>

<template>
  <a-card :title="$t('dashboard.moduleStatus')">
    <template #extra
      ><a-link @click="$emit('open')"
        >{{ $t('dashboard.all') }}<icon-right /></a-link
    ></template>
    <div v-for="item in visible" :key="item.id" class="module">
      <span class="symbol" :class="item.id"
        ><component :is="'icon-' + (icons[item.id] || 'apps')"
      /></span>
      <span class="name">{{ item.name }}</span>
      <span class="version">v{{ item.version }}</span>
      <a-tag :color="colors[item.status]" size="small">{{
        $t('dashboard.' + item.status)
      }}</a-tag>
    </div>
    <a-empty v-if="!visible.length" />
  </a-card>
</template>

<script setup lang="ts">
  import { computed } from 'vue';
  import type { DashboardData } from '@/api/dashboard';

  const props = defineProps<{ items: DashboardData['modules'] }>();
  defineEmits<{ (event: 'open'): void }>();
  const icons: Record<string, string> = {
    demo: 'experiment',
    mall: 'gift',
    live: 'live-broadcast',
    media: 'image',
    stats: 'bar-chart',
  };
  const colors = {
    running: 'green',
    error: 'red',
    starting: 'blue',
    stopped: 'gray',
    unknown: 'orange',
  };
  const visible = computed(() =>
    [...props.items]
      .sort(
        (a, b) => Number(b.status === 'error') - Number(a.status === 'error')
      )
      .slice(0, 5)
  );
</script>

<style scoped lang="less">
  .module {
    display: flex;
    gap: 10px;
    align-items: center;
    height: 46px;
  }

  .module + .module {
    border-top: 1px solid var(--color-border-1);
  }

  .symbol {
    display: grid;
    width: 30px;
    height: 30px;
    color: rgb(var(--arcoblue-6));
    font-size: 18px;
    background: color-mix(in srgb, currentcolor 10%, transparent);
    border-radius: 8px;
    place-items: center;
  }

  .mall {
    color: rgb(var(--orange-6));
  }

  .live {
    color: rgb(var(--purple-6));
  }

  .media {
    color: rgb(var(--green-6));
  }

  .stats {
    color: rgb(var(--cyan-6));
  }

  .name {
    flex: 1;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  .version {
    width: 23%;
    color: var(--color-text-3);
    font-size: 13px;
  }
</style>

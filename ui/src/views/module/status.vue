<template>
  <a-badge :status="color" :text="label" />
</template>

<script setup lang="ts">
  import { computed } from 'vue';
  import type { Module } from '@/api/module';

  const props = defineProps<{ item: Module }>();
  const states: Record<string, string> = {
    working: '执行中',
    uninstalled: '未安装',
    failed: '待清理',
    running: '运行中',
    stopped: '已停止',
    unhealthy: '异常',
    missing: '容器缺失',
    unknown: '未知',
  };
  const state = computed(() => {
    if (props.item.active_task_id) return 'working';
    if (props.item.install_status !== 'installed')
      return props.item.install_status;
    return props.item.runtime_status || 'unknown';
  });
  const label = computed(() => states[state.value] || '未知');
  const color = computed(() => {
    if (state.value === 'running') return 'success';
    if (state.value === 'working') return 'processing';
    if (['stopped', 'uninstalled'].includes(state.value)) return 'normal';
    return 'danger';
  });
</script>

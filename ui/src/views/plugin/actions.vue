<template>
  <div class="runtime-actions">
    <a-button
      v-if="item.active_task_id"
      type="primary"
      size="small"
      @click="emit('action', 'history')"
      >查看进度</a-button
    >
    <template v-else>
      <small
        v-if="item.runtime_status"
        :class="{ running: item.runtime_status === 'running' }"
        >{{ states[item.runtime_status] || '未知' }}</small
      >
      <a-button
        v-if="item.install_status === 'uninstalled'"
        size="small"
        type="primary"
        @click="emit('action', 'install')"
        >安装</a-button
      >
      <a-button
        v-if="item.install_status === 'installed'"
        size="small"
        type="primary"
        @click="emit('action', 'configure')"
        >设置</a-button
      >
      <a-dropdown v-if="options.length" trigger="click">
        <a-button size="small" aria-label="更多操作"><icon-more /></a-button>
        <template #content
          ><a-doption
            v-for="action in options"
            :key="action"
            @click="emit('action', action)"
            >{{ actionLabels[action] }}</a-doption
          ></template
        >
      </a-dropdown>
    </template>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue';
  import { actionLabels } from '@/api/plugin';
  import type { Plugin, Action } from '@/api/plugin';

  const props = defineProps<{ item: Plugin }>();
  const emit = defineEmits<{ (e: 'action', action: Action): void }>();
  const states: Record<string, string> = {
    running: '运行中',
    stopped: '已停止',
    unhealthy: '异常',
    missing: '容器缺失',
    unknown: '未知',
  };
  const options = computed(() => {
    const list: Action[] = [];
    if (props.item.install_status === 'installed') {
      if (props.item.runtime_status !== 'running') list.push('start');
      if (props.item.runtime_status !== 'stopped') list.push('stop');
      list.push('restart', 'status', 'logs');
    }
    if (props.item.last_task_id) list.push('history');
    if (props.item.install_status !== 'uninstalled') list.push('uninstall');
    return list;
  });
</script>

<style scoped>
  .runtime-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--color-text-3);
  }
  .running {
    color: rgb(var(--green-6));
  }
</style>

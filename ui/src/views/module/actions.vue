<template>
  <div class="operations">
    <div class="row">
      <div><strong>运行状态</strong><module-status :item="item" /></div>
      <a-button v-if="item.active_task_id" @click="emit('progress')"
        >查看进度</a-button
      >
      <a-button
        v-else-if="installed"
        :disabled="busy"
        @click="emit('action', 'status')"
        ><template #icon><icon-refresh /></template>刷新状态</a-button
      >
    </div>
    <div v-if="uninstalled" class="row">
      <div
        ><strong>安装模块</strong><p>核对环境变量后创建并启动模块容器。</p></div
      >
      <a-button type="primary" :disabled="locked" @click="emit('install')"
        >安装</a-button
      >
    </div>
    <template v-if="installed">
      <div v-for="entry in controls" :key="entry.action" class="row">
        <div
          ><strong>{{ actionLabels[entry.action] }}模块</strong
          ><p>{{ entry.hint }}</p></div
        >
        <a-button
          :disabled="locked || entry.disabled"
          @click="request(entry.action)"
          >{{ actionLabels[entry.action] }}</a-button
        >
      </div>
    </template>
  </div>
  <h3>危险操作</h3>
  <div class="row danger">
    <div
      ><strong>{{ dangerTitle }}</strong
      ><p>{{ dangerHint }}</p></div
    >
    <a-button
      status="danger"
      type="outline"
      :disabled="locked"
      @click="request(uninstalled ? 'delete' : 'uninstall')"
      >{{ uninstalled ? '删除模块包' : '卸载' }}</a-button
    >
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue';
  import { Modal } from '@arco-design/web-vue';
  import { actionLabels } from '@/api/module';
  import type { Module, Action } from '@/api/module';
  import ModuleStatus from './status.vue';

  const props = defineProps<{ item: Module; busy: boolean }>();
  const emit = defineEmits<{
    (event: 'action', action: Action): void;
    (event: 'delete'): void;
    (event: 'install'): void;
    (event: 'progress'): void;
  }>();
  const locked = computed(() => props.busy || !!props.item.active_task_id);
  const installed = computed(() => props.item.install_status === 'installed');
  const uninstalled = computed(
    () => props.item.install_status === 'uninstalled'
  );
  const controls = computed(
    () =>
      [
        {
          action: 'start',
          hint: '启动已停止的模块，恢复页面访问。',
          disabled: props.item.runtime_status === 'running',
        },
        {
          action: 'stop',
          hint: '暂停模块服务，保留容器和配置。',
          disabled: props.item.runtime_status === 'stopped',
        },
        {
          action: 'restart',
          hint: '重新启动模块，服务会短暂中断。',
          disabled: false,
        },
      ] as const
  );
  const dangerTitle = computed(() => {
    if (uninstalled.value) return '删除本地模块包';
    return installed.value ? '卸载模块' : '清理安装失败的模块';
  });
  const dangerHint = computed(() =>
    uninstalled.value
      ? '删除本地安装包和任务记录。此操作无法撤销。'
      : '删除容器和运行配置，保留本地模块包和命名数据卷。'
  );
  function request(
    action: 'start' | 'stop' | 'restart' | 'uninstall' | 'delete'
  ) {
    if (action === 'start') {
      emit('action', action);
      return;
    }
    const danger = action === 'delete' || action === 'uninstall';
    const label = action === 'delete' ? '删除模块包' : actionLabels[action];
    const interruption =
      action === 'stop' ? '停止后模块将无法访问。' : '重启期间服务会短暂中断。';
    Modal.confirm({
      title: `确认${label}「${props.item.title}」？`,
      content: danger ? dangerHint.value : interruption,
      okText: label,
      okButtonProps: { status: danger ? 'danger' : 'normal' },
      onOk: () => {
        if (action === 'delete') emit('delete');
        else emit('action', action);
      },
    });
  }
</script>

<style scoped>
  .operations,
  .danger {
    border: 1px solid var(--color-border-2);
    border-radius: 8px;
  }
  .row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 20px;
    color: var(--color-text-1);
  }
  .row + .row {
    border-top: 1px solid var(--color-border-2);
  }
  .row strong {
    font-weight: 500;
    font-size: 15px;
  }
  .row p {
    margin: 6px 0 0;
    color: var(--color-text-3);
    line-height: 1.6;
    font-size: 13px;
  }
  .row .arco-btn {
    min-width: 88px;
    flex-shrink: 0;
  }
  .row .arco-badge {
    margin-left: 16px;
  }
  h3 {
    font-size: 15px;
    margin: 30px 0 12px;
    color: rgb(var(--danger-6));
  }
  .danger {
    border-color: rgb(var(--danger-2));
    background: var(--color-danger-light-1);
  }
  @media (max-width: 540px) {
    .row {
      padding: 14px;
      flex-wrap: wrap;
    }
  }
</style>

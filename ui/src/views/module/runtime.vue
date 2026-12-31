<template>
  <a-drawer
    v-model:visible="visible"
    title="模块操作"
    width="min(900px,100vw)"
    :footer="false"
    :mask-closable="false"
    :closable="!busy"
    :esc-to-close="!busy"
    @close="emit('close')"
  >
    <a-spin v-if="!item" class="loading" />
    <template v-else>
      <header>
        <img v-if="item.logo" :src="item.logo" alt="" /><icon-common v-else />
        <div
          ><strong>{{ item.title }}</strong
          ><small>{{ item.name }} · v{{ item.version }}</small></div
        >
        <module-status :item="item" />
      </header>
      <a-alert v-if="failed" type="warning"
        >状态更新失败，请重新获取。
        <template #action
          ><a-button size="small" @click="reload()">重试</a-button></template
        >
      </a-alert>
      <a-tabs v-model:active-key="tab" lazy-load :animation="false">
        <a-tab-pane key="manage" title="运行管理">
          <module-actions
            :item="item"
            :busy="busy || failed"
            @install="tab = 'environment'"
            @delete="remove"
            @action="run"
            @progress="tab = 'history'"
          />
        </a-tab-pane>
        <a-tab-pane key="environment" title="环境变量">
          <a-empty
            v-if="item.install_status === 'failed'"
            description="请先在运行管理中清理安装失败的模块"
          />
          <module-environment
            v-else
            :key="revision"
            :item="item"
            :install="item.install_status === 'uninstalled'"
            :disabled="locked"
            :busy="busy"
            @cancel="tab = 'manage'"
            @submit="save"
          />
        </a-tab-pane>
        <a-tab-pane key="logs" title="运行日志">
          <task-log
            runtime
            :task="logs"
            :disabled="locked || !installed"
            :empty="
              installed
                ? '点击「获取日志」读取容器最近的输出'
                : '安装模块后可查看运行日志'
            "
            @refresh="run('logs')"
            @cancel="cancel"
          />
        </a-tab-pane>
        <a-tab-pane key="history" title="任务日志">
          <task-log
            :task="task"
            :empty="item.last_task_id ? '正在读取任务日志…' : '暂无任务记录'"
            @cancel="cancel"
          />
        </a-tab-pane>
      </a-tabs>
    </template>
  </a-drawer>
</template>

<script setup lang="ts">
  import { ref, computed, onBeforeUnmount } from 'vue';
  import { Message, Modal } from '@arco-design/web-vue';
  import {
    getModule,
    deleteModule,
    startTask,
    pollTask,
    cancelTask,
  } from '@/api/module';
  import type { Action, ModuleDetail, ModuleTask } from '@/api/module';
  import ModuleStatus from './status.vue';
  import ModuleActions from './actions.vue';
  import ModuleEnvironment from './environment.vue';
  import TaskLog from './task-log.vue';

  const props = defineProps<{ id: number }>();
  const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'removed'): void;
    (e: 'refresh'): void;
  }>();
  const visible = ref(true);
  const busy = ref(false);
  const failed = ref(false);
  const tab = ref('manage');
  const item = ref<ModuleDetail>();
  const revision = ref(0);
  const task = ref<ModuleTask>();
  const logs = ref<ModuleTask>();
  const installed = computed(() => item.value?.install_status === 'installed');
  const locked = computed(
    () => busy.value || failed.value || !!item.value?.active_task_id
  );
  let timer: number | undefined;
  let generation = 0;
  let disposed = false;

  async function fetchDetail(turn: number, reset = false) {
    const { data } = await getModule(props.id);
    if (turn !== generation) return;
    failed.value = false;
    item.value = data;
    if (reset) revision.value += 1;
    if (data.install_status !== 'installed') logs.value = undefined;
  }

  async function poll(id: number, turn: number, offset = 0) {
    try {
      const { data } = await pollTask(id, offset);
      if (turn !== generation) return;
      if (offset && task.value?.id === id) data.log = task.value.log + data.log;
      task.value = data;
      if (data.action === 'logs') logs.value = data;
      if (['queued', 'running', 'cancelling'].includes(data.status)) {
        timer = window.setTimeout(() => poll(id, turn, data.offset), 1000);
      } else if (item.value?.active_task_id === id) {
        emit('refresh');
        const reset =
          data.status === 'succeeded' &&
          ['install', 'configure', 'uninstall'].includes(data.action);
        await fetchDetail(turn, reset);
      }
    } catch {
      if (turn === generation) failed.value = true;
    }
  }

  async function reload(initial = false) {
    generation += 1;
    const turn = generation;
    window.clearTimeout(timer);
    try {
      await fetchDetail(turn, failed.value);
      if (turn !== generation || !item.value) return;
      const { active_task_id: active, last_task_id: last } = item.value;
      if (initial && active) tab.value = 'history';
      const id = active || last;
      if (id) poll(id, turn);
    } catch {
      if (turn !== generation) return;
      if (!item.value) emit('close');
      else failed.value = true;
    }
  }
  async function run(action: Action, settings?: Record<string, unknown>) {
    if (!item.value || locked.value || disposed) return;
    busy.value = true;
    try {
      const { data } = await startTask(props.id, action, settings);
      if (disposed) return;
      generation += 1;
      window.clearTimeout(timer);
      item.value.active_task_id = data.id;
      item.value.last_task_id = data.id;
      task.value = { ...data, log: '', offset: 0 };
      if (action === 'logs') logs.value = task.value;
      tab.value = action === 'logs' ? 'logs' : 'history';
      emit('refresh');
      poll(data.id, generation);
    } catch {
      await reload();
    } finally {
      busy.value = false;
    }
  }
  function save(values: Record<string, unknown>) {
    run(installed.value ? 'configure' : 'install', values);
  }
  async function remove() {
    if (locked.value || disposed) return;
    busy.value = true;
    try {
      await deleteModule(props.id);
      Message.success('模块包已删除');
      emit('removed');
    } finally {
      busy.value = false;
    }
  }
  function cancel(id: number) {
    Modal.confirm({
      title: '确认中止当前任务？',
      content: '已完成的操作可能无法撤销。',
      okText: '中止执行',
      okButtonProps: { status: 'danger' },
      onOk: async () => {
        if (item.value?.active_task_id !== id || disposed) return;
        await cancelTask(id);
      },
    });
  }
  onBeforeUnmount(() => {
    disposed = true;
    generation += 1;
    window.clearTimeout(timer);
  });
  reload(true);
</script>

<style scoped>
  .loading {
    display: block;
    margin: 64px auto;
    text-align: center;
  }
  header {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 6px 0 22px;
    color: var(--color-text-1);
  }
  header img,
  header > .arco-icon {
    width: 48px;
    height: 48px;
    object-fit: contain;
    border-radius: 10px;
    flex-shrink: 0;
  }
  header div {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  header strong {
    font-size: 18px;
  }
  header small {
    display: block;
    margin-top: 6px;
    color: var(--color-text-3);
    font-size: 13px;
  }
  header .arco-badge {
    margin-left: auto;
    flex-shrink: 0;
  }
  .arco-tabs
    :deep(.arco-tabs-content-item:not(.arco-tabs-content-item-active)) {
    visibility: hidden;
  }
  .arco-tabs :deep(.arco-tabs-pane) {
    padding: 6px 0 16px;
  }
  .arco-tabs :deep(.arco-tabs-tab:first-child) {
    margin-left: 0;
  }
  @media (max-width: 540px) {
    .arco-tabs :deep(.arco-tabs-tab) {
      margin: 0 7px;
      font-size: 13px;
    }
  }
</style>

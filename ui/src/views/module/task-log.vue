<template>
  <div>
    <div class="tools">
      <strong v-if="task"
        >{{ actionLabels[task.action] }} · {{ labels[task.status] }}</strong
      >
      <span v-else>{{ runtime ? '最近 150 行容器输出' : '最近一次任务' }}</span>
      <a-button
        v-if="runtime"
        type="primary"
        size="small"
        :disabled="disabled"
        @click="emit('refresh')"
      >
        <template #icon><icon-refresh /></template
        >{{ task ? '刷新' : '获取日志' }}
      </a-button>
      <a-button
        v-if="task && ['queued', 'running'].includes(task.status)"
        size="small"
        status="danger"
        @click="emit('cancel', task.id)"
        >中止执行</a-button
      >
      <a-button size="small" :disabled="!task?.log" @click="copy"
        >复制全部日志</a-button
      >
      <a-button size="small" :disabled="!task" @click="wide = true"
        >放大</a-button
      >
    </div>
    <a-empty v-if="!task" :description="empty" />
    <template v-else>
      <pre ref="terminal" class="terminal">{{ content }}</pre>
      <small v-if="pending"
        >关闭设置不会中止任务，重新打开可继续查看进度。</small
      >
      <a-modal
        v-model:visible="wide"
        :title="actionLabels[task.action] + ' · ' + labels[task.status]"
        width="min(1120px,94vw)"
        :footer="false"
      >
        <pre ref="expanded" class="terminal wide">{{ content }}</pre>
      </a-modal>
    </template>
  </div>
</template>

<script setup lang="ts">
  import { ref, computed, watch } from 'vue';
  import { Message } from '@arco-design/web-vue';
  import { actionLabels } from '@/api/module';
  import type { ModuleTask } from '@/api/module';

  const props = defineProps<{
    task?: ModuleTask;
    runtime?: boolean;
    disabled?: boolean;
    empty: string;
  }>();
  const emit = defineEmits<{
    (event: 'refresh'): void;
    (event: 'cancel', id: number): void;
  }>();
  const labels = {
    queued: '等待执行',
    running: '执行中',
    cancelling: '正在中止',
    cancelled: '已中止',
    succeeded: '执行成功',
    failed: '执行失败',
  };
  const pending = computed(
    () =>
      props.task &&
      ['queued', 'running', 'cancelling'].includes(props.task.status)
  );
  const content = computed(
    () =>
      props.task?.log ||
      (pending.value ? '正在等待模块队列处理…' : '暂无日志输出')
  );
  const terminal = ref<HTMLElement>();
  const expanded = ref<HTMLElement>();
  const wide = ref(false);
  watch(
    [content, expanded],
    () => {
      [terminal.value, expanded.value].forEach((el) => {
        if (el) el.scrollTop = el.scrollHeight;
      });
    },
    { flush: 'post' }
  );
  async function copy() {
    if (!props.task?.log) return;
    try {
      await navigator.clipboard.writeText(props.task.log);
      Message.success('日志已复制');
    } catch {
      Message.warning('浏览器不支持自动复制，请手动选择日志复制');
    }
  }
</script>

<style scoped>
  .tools {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    color: var(--color-text-1);
  }
  .tools > :first-child {
    margin-right: auto;
  }
  .arco-empty {
    padding: 64px 0;
  }
  small {
    color: var(--color-text-3);
  }
  .terminal {
    padding: 18px;
    background: #101725;
    color: #dae6f4;
    font: 13px/1.7 Consolas, monospace;
    height: 48vh;
    white-space: pre-wrap;
    overflow: auto;
    overflow-wrap: anywhere;
    border-radius: 8px;
  }
  .wide {
    height: 70vh;
  }
  @media (max-width: 560px) {
    .tools > :first-child {
      flex-basis: 100%;
    }
  }
</style>

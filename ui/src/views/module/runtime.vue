<template>
  <a-drawer
    v-model:visible="editing"
    width="min(760px,100vw)"
    :title="actionLabels[operation] + ' · ' + currentModule?.title"
    :footer="true"
    :mask-closable="false"
    :closable="!busy"
    :esc-to-close="!busy"
  >
    <a-alert
      >仅安装可信来源的模块。提交后将在服务器创建或更新容器，模块可以读取下方配置。</a-alert
    >
    <a-form
      v-if="currentModule"
      :model="values"
      layout="vertical"
      class="settings"
    >
      <a-form-item
        v-for="field in currentModule.form"
        :key="field.name"
        :field="field.name"
        :class="{ full: field.span === 24 }"
        :required="field.required && !field.saved"
      >
        <template #label
          >{{ field.label }} <small>{{ field.name }}</small>
          <a-tooltip v-if="field.description" :content="field.description"
            ><icon-question-circle /></a-tooltip
        ></template>
        <a-input-password
          v-if="field.type === 'password'"
          v-model="values[field.name]"
          :placeholder="field.saved ? '留空保留已有密码' : field.placeholder"
          autocomplete="new-password"
        />
        <a-textarea
          v-else-if="field.type === 'textarea'"
          v-model="values[field.name]"
          :placeholder="field.placeholder"
          :auto-size="{ minRows: 2, maxRows: 8 }"
        />
        <a-input-number
          v-else-if="field.type === 'number'"
          v-model="values[field.name]"
          :placeholder="field.placeholder"
        />
        <a-select
          v-else-if="field.type === 'select'"
          v-model="values[field.name]"
          :options="field.values"
          :multiple="field.multiple"
          :placeholder="field.placeholder"
          allow-clear
        />
        <a-color-picker
          v-else-if="field.type === 'color'"
          v-model="values[field.name]"
          format="hex"
          show-text
          disabled-alpha
        />
        <a-date-picker
          v-else-if="field.type === 'datetime'"
          v-model="values[field.name]"
          show-time
          value-format="YYYY-MM-DD HH:mm:ss"
          style="width: 100%"
        />
        <a-switch
          v-else-if="field.type === 'switch'"
          v-model="values[field.name]"
        />
        <a-radio-group
          v-else-if="field.type === 'radio'"
          v-model="values[field.name]"
          :options="field.values"
        />
        <a-checkbox-group
          v-else-if="field.type === 'checkbox'"
          v-model="values[field.name]"
          :options="field.values"
        />
        <a-input
          v-else
          v-model="values[field.name]"
          :placeholder="field.placeholder"
        />
      </a-form-item>
    </a-form>
    <template #footer
      ><a-space
        ><a-button :disabled="busy" @click="editing = false">取消</a-button
        ><a-button type="primary" :loading="busy" @click="submit">{{
          operation === 'install' ? '安装' : '保存并重新部署'
        }}</a-button></a-space
      ></template
    >
  </a-drawer>
  <a-modal
    v-model:visible="visible"
    :width="wide ? '100vw' : 'min(1120px,94vw)'"
    :footer="false"
    :mask-closable="false"
    :title="title + ' · ' + (task ? actionLabels[task.action] : '任务日志')"
  >
    <div class="tools">
      <span>{{ task ? labels[task.status] : '正在读取日志…' }}</span>
      <a-button size="small" @click="wide = !wide">{{
        wide ? '还原' : '放大'
      }}</a-button>
      <a-button size="small" :disabled="!log" @click="copy"
        >复制全部日志</a-button
      >
      <a-button
        v-if="task && ['queued', 'running'].includes(task.status)"
        size="small"
        status="danger"
        @click="cancel"
        >中止执行</a-button
      >
    </div>
    <pre ref="terminal" class="terminal" :class="{ wide }">{{
      log || '正在等待模块队列处理…'
    }}</pre>
    <small>关闭窗口不会中止任务，可从模块卡片重新打开。</small>
  </a-modal>
</template>

<script setup lang="ts">
  import { ref, nextTick, onBeforeUnmount } from 'vue';
  import { Message, Modal } from '@arco-design/web-vue';
  import {
    actionLabels,
    getModule,
    startTask,
    pollTask,
    cancelTask,
  } from '@/api/module';
  import type { Action, Module, ModuleDetail, ModuleTask } from '@/api/module';

  const emit = defineEmits<{ (e: 'refresh'): void }>();
  const labels = {
    queued: '等待执行',
    running: '执行中',
    cancelling: '正在中止',
    cancelled: '已中止',
    succeeded: '执行成功',
    failed: '执行失败',
  };
  const currentModule = ref<ModuleDetail>();
  const values = ref<Record<string, any>>({});
  const operation = ref<Action>('install');
  const task = ref<ModuleTask>();
  const title = ref('');
  const busy = ref(false);
  const editing = ref(false);
  const visible = ref(false);
  const wide = ref(false);
  const terminal = ref<HTMLElement>();
  const log = ref('');
  const timers = new Map<number, number>();
  let active = 0;
  let disposed = false;

  const generations = new Map<number, number>();
  async function poll(id: number, generation: number, offset = 0) {
    try {
      const { data } = await pollTask(id, offset);
      if (disposed || generation !== generations.get(id)) return;
      if (active === id) {
        task.value = data;
        log.value += data.log;
        await nextTick();
        if (terminal.value)
          terminal.value.scrollTop = terminal.value.scrollHeight;
      }
      if (['queued', 'running', 'cancelling'].includes(data.status)) {
        timers.set(
          id,
          window.setTimeout(() => poll(id, generation, data.offset), 1000)
        );
      } else {
        timers.delete(id);
        emit('refresh');
      }
    } catch {
      timers.delete(id);
      if (active === id) visible.value = false;
      emit('refresh');
    }
  }
  function show(item: Module, id: number) {
    active = id;
    title.value = item.title;
    wide.value = false;
    task.value = undefined;
    log.value = '';
    visible.value = true;
    window.clearTimeout(timers.get(id));
    const generation = (generations.get(id) ?? 0) + 1;
    generations.set(id, generation);
    poll(id, generation);
  }
  async function run(
    item: Module,
    action: Action,
    settings?: Record<string, unknown>
  ) {
    if (busy.value) return;
    busy.value = true;
    try {
      const { data } = await startTask(item.id, action, settings);
      editing.value = false;
      emit('refresh');
      show(item, data.id);
    } finally {
      busy.value = false;
    }
  }
  async function open(item: Module, action: Action) {
    if (action === 'history' && item.last_task_id) {
      show(item, item.last_task_id);
      return;
    }
    if (action === 'install' || action === 'configure') {
      const { data } = await getModule(item.id);
      operation.value = action;
      currentModule.value = data;
      values.value = Object.create(null);
      data.form.forEach((field) => {
        let { value } = field;
        if (field.multiple) value = Array.isArray(value) ? value : [];
        else if (field.type === 'number')
          value = value == null ? undefined : Number(value);
        else if (field.type === 'switch')
          value = [true, 'true', 1, '1'].includes(value as string);
        else if (value === null) value = undefined;
        values.value[field.name] = value;
      });
      editing.value = true;
      return;
    }
    if (action === 'uninstall' || action === 'stop') {
      Modal.confirm({
        title: `${actionLabels[action]} · ${item.title}`,
        content:
          action === 'uninstall'
            ? '将删除容器和运行配置，保留本地模块包和命名数据卷。确定卸载？'
            : '停止后模块将无法访问，确定继续？',
        onOk: () => run(item, action),
      });
      return;
    }
    run(item, action);
  }
  async function submit() {
    if (!currentModule.value) return;
    const missing = currentModule.value.form.find((field) => {
      const value = values.value[field.name];
      return (
        field.required &&
        !field.saved &&
        (value == null ||
          value === '' ||
          (Array.isArray(value) && !value.length))
      );
    });
    if (missing) {
      Message.warning(`请填写${missing.label}`);
      return;
    }
    await run(currentModule.value, operation.value, values.value);
  }
  async function cancel() {
    if (task.value) await cancelTask(task.value.id);
  }
  async function copy() {
    try {
      await navigator.clipboard.writeText(log.value);
      Message.success('日志已复制');
    } catch {
      Message.warning('浏览器不支持自动复制，请手动选择日志复制');
    }
  }
  onBeforeUnmount(() => {
    disposed = true;
    timers.forEach((timer) => window.clearTimeout(timer));
  });
  defineExpose({ open });
</script>

<style scoped>
  .settings {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 18px;
    margin-top: 22px;
  }
  .full {
    grid-column: 1/-1;
  }
  small {
    color: var(--color-text-3);
    margin: 0 6px;
    font-size: 11px;
  }
  .tools {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .tools span {
    margin-right: auto;
  }
  .terminal {
    padding: 16px;
    background: #10141c;
    color: #dae6f4;
    line-height: 1.6;
    height: 48vh;
    white-space: pre-wrap;
    overflow: auto;
    overflow-wrap: anywhere;
    border-radius: 4px;
  }
  .terminal.wide {
    height: 70vh;
  }
  @media (max-width: 620px) {
    .settings {
      grid-template-columns: 1fr;
    }
  }
</style>

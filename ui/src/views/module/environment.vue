<template>
  <div>
    <a-alert v-if="install"
      >请仅安装来源可信的模块。模块可以读取以下配置，提交后将在服务器创建容器。</a-alert
    >
    <a-alert v-else-if="item.form.length"
      >保存后将重新部署模块，服务可能短暂中断。</a-alert
    >
    <a-form
      v-if="item.form.length"
      :disabled="disabled"
      :model="values"
      layout="vertical"
      class="settings"
    >
      <a-form-item
        v-for="field in item.form"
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

    <a-empty v-else description="此模块无需配置环境变量" />
    <div v-if="install || item.form.length" class="submit">
      <!-- <a-button
        :disabled="disabled"
        @click="
          reset();
          emit('cancel');
        "
        >取消</a-button
      > -->
      <a-button
        type="primary"
        :loading="busy"
        :disabled="disabled"
        @click="submit"
        >{{ install ? '确认安装' : '保存并重新部署' }}</a-button
      >
    </div>
  </div>
</template>

<script setup lang="ts">
  import { ref } from 'vue';
  import { Message } from '@arco-design/web-vue';
  import type { ModuleDetail } from '@/api/module';

  const props = defineProps<{
    item: ModuleDetail;
    install: boolean;
    disabled: boolean;
    busy: boolean;
  }>();
  const emit = defineEmits<{
    (event: 'submit', settings: Record<string, unknown>): void;
    (event: 'cancel'): void;
  }>();
  const values = ref<Record<string, any>>({});
  function reset() {
    values.value = Object.create(null);
    props.item.form.forEach((field) => {
      let { value } = field;
      if (field.multiple) value = Array.isArray(value) ? value : [];
      else if (field.type === 'number')
        value = value == null ? undefined : Number(value);
      else if (field.type === 'switch')
        value = [true, 'true', 1, '1'].includes(value as string);
      else if (value === null) value = undefined;
      values.value[field.name] = value;
    });
  }
  reset();
  function submit() {
    const missing = props.item.form.find((field) => {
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

    emit('submit', values.value);
  }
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

  .submit {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 0 0;
    border-top: 1px solid var(--color-border-2);
  }
  .arco-empty {
    padding: 40px 0;
  }
  .settings :deep(.arco-form-item-label) {
    overflow-wrap: anywhere;
  }
  @media (max-width: 620px) {
    .settings {
      grid-template-columns: 1fr;
    }
  }
</style>

<template>
  <section>
    <a-form-item label="原始ID" field="wechat.original_id">
      <a-input
        :model-value="modelValue.original_id"
        :max-length="100"
        placeholder="gh_xxxxxxxxxxxx"
        @update:model-value="change('original_id', $event)"
      />
    </a-form-item>
    <a-spin v-if="!modelValue.host" :loading="!!pending">
      <a-button v-if="!pending" @click="generate()"
        >重新获取服务器配置</a-button
      >
    </a-spin>
    <template v-else>
      <a-form-item label="IP白名单">
        <div class="line">
          <a-input
            readonly
            :model-value="modelValue.server_ip"
            placeholder="服务器未提供 SERVER_ADDR"
          />
          <CopyButton :value="modelValue.server_ip" />
        </div>
        <template #extra>服务器本地地址，可能与公网出口 IP 不同。</template>
      </a-form-item>
      <MiniAppAddresses
        vendor="wechat"
        :official="official"
        :host="modelValue.host"
        :server-url="modelValue.server_url"
      />
      <a-form-item
        v-for="item in keys"
        :key="item.field"
        :label="item.label"
        :field="'wechat.' + item.field"
        :rules="rulesFor(item)"
      >
        <div class="line secret">
          <a-input
            :model-value="modelValue[item.field]"
            :readonly="!editing[item.field]"
            autocomplete="off"
            spellcheck="false"
            :title="editing[item.field] ? undefined : item.label"
            @update:model-value="change(item.field, $event)"
          />
          <div class="actions">
            <a-button
              type="text"
              size="small"
              @click="editing[item.field] = !editing[item.field]"
              >{{ editing[item.field] ? '完成' : '修改' }}</a-button
            >
            <a-popconfirm
              :content="'确认重新生成 ' + item.label + '？保存平台后生效。'"
              @ok="generate(item.field)"
            >
              <a-button
                type="text"
                size="small"
                :loading="pending === item.field"
                :disabled="!!pending"
                >重置</a-button
              >
            </a-popconfirm>
            <CopyButton :value="modelValue[item.field]" />
          </div>
        </div>
        <template v-if="editing[item.field]" #extra
          >请输入 {{ item.length }} 位数字或大小写字母。</template
        >
      </a-form-item>
    </template>
  </section>
</template>

<script setup lang="ts">
  import { ref, reactive, onMounted, onBeforeUnmount } from 'vue';
  import CopyButton from '@/components/copy-button/index.vue';
  import { getWechatDefaults } from '@/api/platform';
  import MiniAppAddresses from '../miniapp-addresses.vue';
  import { KeyName, keys, WechatForm } from './fields';

  const props = defineProps<{ modelValue: WechatForm; official: boolean }>();
  const emit = defineEmits<{
    (event: 'update:modelValue', value: WechatForm): void;
    (event: 'loading', value: boolean): void;
  }>();
  const editing = reactive({ token: false, encoding_aes_key: false });
  const pending = ref<KeyName | 'initial'>();
  let active = true;
  function change(field: KeyName | 'original_id', value: string) {
    emit('update:modelValue', { ...props.modelValue, [field]: value });
  }
  function rulesFor(item: (typeof keys)[number]) {
    if (props.modelValue[item.field] === props.modelValue.initial[item.field])
      return [];
    return [
      {
        required: true,
        match: new RegExp(`^[a-zA-Z0-9]{${item.length}}$`),
        message: `${item.label} 必须为 ${item.length} 位数字或大小写字母`,
      },
    ];
  }
  async function generate(field?: KeyName) {
    if (pending.value) return;
    pending.value = field || 'initial';
    emit('loading', true);
    try {
      const { data } = await getWechatDefaults(
        props.official ? 'official' : 'miniapp'
      );
      if (!active) return;
      if (field) {
        change(field, data[field]);
        editing[field] = false;
      } else {
        emit('update:modelValue', {
          ...props.modelValue,
          ...data,
          server_ip: data.server_ip || '',
          server_url: '',
        });
      }
    } catch {
      // The Axios interceptor reports errors without replacing the current values.
    } finally {
      pending.value = undefined;
      if (active) emit('loading', false);
    }
  }
  onMounted(() => {
    if (!props.modelValue.host) generate();
  });
  onBeforeUnmount(() => {
    active = false;
    emit('loading', false);
  });
</script>

<style scoped>
  .line,
  .actions {
    display: flex;
    align-items: center;
  }
  .line {
    width: 100%;
    min-width: 0;
    gap: 6px;
  }
  .line :deep(.arco-input-wrapper) {
    flex: 1;
    min-width: 0;
  }
  .secret :deep(input) {
    font-family: Consolas, monospace;
    font-size: 12px;
  }
  .actions {
    flex-shrink: 0;
  }
  .actions :deep(.arco-btn) {
    padding: 0 6px;
  }
  @media (max-width: 740px) {
    .secret {
      flex-wrap: wrap;
    }
    .secret :deep(.arco-input-wrapper) {
      flex-basis: 100%;
    }
    .actions {
      margin-left: auto;
    }
  }
</style>

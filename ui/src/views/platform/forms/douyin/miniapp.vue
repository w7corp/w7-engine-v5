<template>
  <section>
    <MiniAppAddresses
      vendor="douyin"
      :host="serverHost"
      :server-url="serverUrl"
    />
    <a-form-item label="Webhook AppSecret" field="douyin.webhook_app_secret">
      <a-input
        :model-value="modelValue"
        autocomplete="off"
        spellcheck="false"
        placeholder="请输入 Webhook AppSecret"
        :max-length="2048"
        @update:model-value="emit('update:modelValue', $event)"
      />
    </a-form-item>
  </section>
</template>

<script setup lang="ts">
  import MiniAppAddresses from '../miniapp-addresses.vue';

  defineProps<{
    modelValue: string;
    serverUrl: string;
    serverHost: string;
  }>();
  const emit = defineEmits<{
    (event: 'update:modelValue', value: string): void;
  }>();
</script>

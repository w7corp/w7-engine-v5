<template>
  <div>
    <a-form-item
      field="app_id"
      label="AppID"
      :rules="[{ required: false, message: '请输入 AppID' }]"
      ><a-input
        :model-value="appId"
        :max-length="191"
        placeholder="请输入 AppID"
        @update:model-value="emit('update:appId', $event.trim())"
    /></a-form-item>
    <a-form-item
      field="app_secret"
      label="AppSecret"
      :rules="[{ required: false, message: '请输入 AppSecret' }]"
      ><a-input
        :model-value="appSecret"
        autocomplete="off"
        spellcheck="false"
        :max-length="2048"
        :placeholder="editing ? '留空保留原密钥' : '请输入 AppSecret'"
        @update:model-value="emit('update:appSecret', $event)"
    /></a-form-item>
  </div>
</template>

<script setup lang="ts">
  defineProps<{
    appId: string;
    appSecret: string;
    editing: boolean;
  }>();
  const emit = defineEmits<{
    (event: 'update:appId', value: string): void;
    (event: 'update:appSecret', value: string): void;
  }>();
</script>

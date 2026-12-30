<template>
  <div>
    <a-form-item
      field="app_id"
      label="AppID"
      :rules="[{ required: true, message: '请输入 AppID' }]"
      ><a-input
        :model-value="appId"
        :max-length="191"
        placeholder="请输入 AppID"
        @update:model-value="emit('update:appId', $event.trim())"
      /><template v-if="kuaishou" #extra>小程序ID</template></a-form-item
    >
    <a-form-item
      field="app_secret"
      label="AppSecret"
      :rules="[{ required: !editing, message: '请输入 AppSecret' }]"
      ><a-input
        :model-value="appSecret"
        autocomplete="off"
        spellcheck="false"
        :max-length="2048"
        :placeholder="editing ? '留空保留原密钥' : '请输入 AppSecret'"
        @update:model-value="emit('update:appSecret', $event)"
      /><template v-if="kuaishou" #extra>小程序密钥</template></a-form-item
    >
  </div>
</template>

<script setup lang="ts">
  defineProps<{
    appId: string;
    appSecret: string;
    editing: boolean;
    kuaishou?: boolean;
  }>();
  const emit = defineEmits<{
    (event: 'update:appId', value: string): void;
    (event: 'update:appSecret', value: string): void;
  }>();
</script>

<template>
  <a-button type="text" size="small" :disabled="!value" @click="copy"
    >复制</a-button
  >
</template>

<script setup lang="ts">
  import { Message } from '@arco-design/web-vue';

  const props = defineProps<{ value: string }>();

  async function copy() {
    try {
      if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(props.value);
      } else {
        const field = document.createElement('textarea');
        field.value = props.value;
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        try {
          field.select();
          if (!document.execCommand('copy')) throw new Error();
        } finally {
          field.remove();
        }
      }
      Message.success('已复制');
    } catch {
      Message.error('复制失败，请手动复制');
    }
  }
</script>

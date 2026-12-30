<template>
  <a-button @click="open">
    <template #icon><icon-safe /></template>
    通信权限{{ allowed.length ? ' (' + allowed.length + ')' : '' }}
  </a-button>
  <a-modal
    v-model:visible="visible"
    title="通信权限"
    ok-text="应用并刷新"
    :ok-button-props="{ disabled: !changed }"
    @ok="apply"
  >
    <strong>{{ title }}</strong>
    <p
      >插件可读取主应用版本、语言和主题。以下权限仅对当前页面的 SDK
      连接有效。</p
    >
    <div class="permission">
      <div
        ><b>写入剪贴板</b
        ><p>允许插件覆盖剪贴板中的文本。不会读取已有内容。</p></div
      >
      <a-switch v-model="copy" aria-label="写入剪贴板" />
    </div>
    <div class="permission">
      <div><b>下载文件</b><p>允许插件通过管理端发起文件下载。</p></div>
      <a-switch v-model="download" aria-label="下载文件" />
    </div>
    <a-alert
      >更改权限将刷新插件，未保存的内容可能丢失。切换入口或离开页面后，授权自动清除。</a-alert
    >
  </a-modal>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue';
  import type { Capability } from '@dpanel-dev/plugin-sdk/bridge';

  const props = defineProps<{ title: string; allowed: Capability[] }>();
  const emit = defineEmits<{ (e: 'apply', grants: Capability[]): void }>();
  const visible = ref(false);
  const copy = ref(false);
  const download = ref(false);
  const changed = computed(
    () =>
      copy.value !== props.allowed.includes('clipboard.writeText') ||
      download.value !== props.allowed.includes('file.download')
  );
  function open() {
    copy.value = props.allowed.includes('clipboard.writeText');
    download.value = props.allowed.includes('file.download');
    visible.value = true;
  }
  function apply() {
    const grants: Capability[] = [];
    if (copy.value) grants.push('clipboard.writeText');
    if (download.value) grants.push('file.download');
    emit('apply', grants);
  }
</script>

<style scoped>
  .permission {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding: 16px 0;
    border-top: 1px solid var(--color-border-2);
  }
  p {
    font-size: 13px;
    line-height: 1.6;
    color: var(--color-text-3);
  }
  .permission p {
    margin: 4px 0 0;
  }
</style>

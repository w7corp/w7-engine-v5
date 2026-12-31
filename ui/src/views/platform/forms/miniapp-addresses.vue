<template>
  <section>
    <template v-if="!official">
      <SectionTitle
        :title="vendor === 'douyin' ? '域名管理' : '服务器域名'"
        :notes="domainNotes[vendor]"
      />
      <a-spin v-if="loading" />
      <a-button v-else-if="!hostname" @click="loadHost">重新获取域名</a-button>
      <template v-else>
        <a-form-item
          v-for="[label, prefix] in domains"
          :key="label"
          :label="label"
        >
          <div class="address">
            <a-input readonly :model-value="prefix + hostname" />
            <CopyButton :value="isKuaishou ? hostname : prefix + hostname" />
          </div>
        </a-form-item>
      </template>
    </template>
    <SectionTitle
      :title="callback.title"
      :notes="official ? officialCallback : callbackNotes[vendor]"
    />
    <a-form-item v-if="official" label="JS接口安全域名">
      <div class="address">
        <a-input readonly :model-value="hostname" />
        <CopyButton :value="hostname" />
      </div>
    </a-form-item>
    <a-form-item :label="callback.label">
      <div class="address">
        <a-input
          readonly
          :model-value="serverUrl"
          placeholder="保存平台后自动生成"
        />
        <CopyButton :value="serverUrl" />
      </div>
    </a-form-item>
  </section>
</template>

<script setup lang="ts">
  import { computed, ref, onMounted } from 'vue';
  import type { Vendor } from '@/api/dashboard';
  import { getDouyinDefaults, getKuaishouDefaults } from '@/api/platform';
  import CopyButton from '@/components/copy-button/index.vue';

  import SectionTitle from './section-title.vue';
  import {
    domains as domainNotes,
    callbacks as callbackNotes,
    officialCallback,
  } from './section-notes';

  const props = defineProps<{
    vendor: Vendor;
    official?: boolean;
    host: string;
    serverUrl: string;
  }>();
  const isKuaishou = computed(() => props.vendor === 'kuaishou');
  const callbacks = {
    wechat: { title: '消息推送', label: 'URL' },
    douyin: { title: 'Webhook', label: '网址 URL' },
    kuaishou: { title: '内容安全回调域名', label: '回调域名' },
  };
  const callback = computed(() => callbacks[props.vendor]);
  const loadedHost = ref('');
  const hostname = computed(() => props.host || loadedHost.value);
  const loading = ref(false);
  async function loadHost() {
    loading.value = true;
    try {
      const { data } = await (isKuaishou.value
        ? getKuaishouDefaults()
        : getDouyinDefaults());
      loadedHost.value = data.host;
    } catch {
      // Axios displays the error. The form offers a retry.
    } finally {
      loading.value = false;
    }
  }
  onMounted(() => {
    if (!hostname.value && props.vendor !== 'wechat') loadHost();
  });
  const common = [
    ['request合法域名', 'https://'],
    ['socket合法域名', 'wss://'],
    ['uploadFile合法域名', 'https://'],
    ['downloadFile合法域名', 'https://'],
  ];
  const withUdp = [...common, ['udp合法域名', 'udp://']];
  const domains = computed(() => {
    if (props.vendor === 'douyin') return common;
    if (isKuaishou.value) return withUdp;
    return [
      ...withUdp,
      ['tcp合法域名', 'tcp://'],
      ['DNS预解析域名', ''],
      ['预连接域名', 'https://'],
    ];
  });
</script>

<style scoped>
  .address {
    display: flex;
    width: 100%;
    min-width: 0;
    align-items: center;
    gap: 6px;
  }
  .address :deep(.arco-input-wrapper) {
    flex: 1;
    min-width: 0;
  }
</style>

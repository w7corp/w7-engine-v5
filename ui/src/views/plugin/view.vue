<template>
  <section class="plugin-view">
    <header>
      <a-button type="text" @click="back"><icon-left />插件管理</a-button>
      <strong>{{ plugin?.title }}</strong>
      <a-select
        v-if="page"
        :model-value="page.name"
        :style="{ width: '180px' }"
        @change="switchEntry"
      >
        <a-option
          v-for="option in plugin?.views"
          :key="option.name"
          :value="option.name"
          >{{ option.title }}</a-option
        >
      </a-select>
      <a-tag v-if="page">{{ page.type }}</a-tag>
      <plugin-permissions
        v-if="page && plugin && !confirmation && !loading && !error"
        :title="plugin.title + ' / ' + page.title"
        :allowed="allowed"
        @apply="applyPermissions"
      />
      <a-button :disabled="loading" @click="load"
        ><template #icon><icon-refresh /></template>刷新</a-button
      >
    </header>
    <div class="body">
      <div ref="container" class="surface"></div>
      <div v-if="loading" class="overlay"><a-spin tip="正在加载插件…" /></div>
      <div v-else-if="error" class="overlay"
        ><a-empty :description="error" /><a-button @click="load"
          >重试</a-button
        ></div
      >
      <div v-else-if="confirmation" class="overlay">
        <h3>信任「{{ plugin?.title }}」并打开页面？</h3>
        <p>Wujie 页面中的脚本可以访问管理端环境。请仅打开已核实来源的插件。</p>
        <a-space
          ><a-button @click="back">返回</a-button
          ><a-button type="primary" @click="confirm"
            >信任并打开</a-button
          ></a-space
        >
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
  import { ref, watch, onBeforeUnmount, onMounted } from 'vue';
  import { useRoute, useRouter } from 'vue-router';
  import { useI18n } from 'vue-i18n';
  import { createBridge } from '@dpanel-dev/plugin-sdk/bridge';
  import type { Capability } from '@dpanel-dev/plugin-sdk/bridge';
  import { useAppStore } from '@/store';
  import { getPlugin, openPage } from '@/api/plugin';
  import type { PluginDetail, PluginPage } from '@/api/plugin';
  import PluginPermissions from './permissions.vue';

  const router = useRouter();
  const route = useRoute();
  const app = useAppStore();
  const { locale } = useI18n();
  const plugin = ref<PluginDetail>();
  const page = ref<PluginPage>();
  const container = ref<HTMLElement>();
  const loading = ref(false);
  const error = ref('');
  const confirmation = ref(false);
  let bridge: ReturnType<typeof createBridge> | undefined;
  const allowed = ref<Capability[]>([]);
  let generation = 0;
  let trustedId = 0;
  function back() {
    router.push({ name: 'PluginList' });
  }
  function switchEntry(entry: unknown) {
    router.replace({
      name: 'PluginView',
      params: { id: route.params.id, entry: String(entry) },
    });
  }
  async function cleanup() {
    const previous = bridge;
    bridge = undefined;
    await previous?.destroy();
  }
  async function load() {
    generation += 1;
    const turn = generation;
    const id = Number(route.params.id);
    const name = String(route.params.entry);
    loading.value = true;
    error.value = '';
    confirmation.value = false;
    try {
      await cleanup();
      const { data } = await getPlugin(id);
      if (turn !== generation) return;
      plugin.value = data;
      const entry = data.views.find((item) => item.name === name);
      page.value = entry;
      if (!entry) throw new Error('页面入口不存在');
      if (entry.type === 'wujie' && trustedId !== id) {
        confirmation.value = true;
        return;
      }
      const response = await openPage(
        id,
        name,
        entry.type === 'wujie' && trustedId === id
      );
      const { url, type } = response.data;
      if (type !== entry.type || new URL(url).origin === window.location.origin)
        throw new Error('插件入口无效');
      const adapter =
        type === 'iframe'
          ? ({ type } as const)
          : ({ type, wujie: await import('wujie') } as const);
      if (turn !== generation || !container.value) return;
      const runtime = {
        version: '2.0',
        theme: app.theme,
        locale: locale.value,
      };
      bridge = createBridge({
        ...adapter,
        container: container.value,
        name: [data.name, name].join('-'),
        url,
        runtime,
        allow: allowed.value,
      });
      await bridge.mount();
    } catch (e) {
      if (turn !== generation) return;
      error.value =
        e instanceof Error ? e.message : '插件加载失败，请检查容器状态';
      await cleanup();
    } finally {
      if (turn === generation) loading.value = false;
    }
  }
  function applyPermissions(grants: Capability[]) {
    allowed.value = grants;
    load();
  }
  function confirm() {
    trustedId = Number(route.params.id);
    load();
  }
  onMounted(load);
  watch(
    () => [route.params.id, route.params.entry],
    () => {
      allowed.value = [];
      if (route.name === 'PluginView') load();
    }
  );
  watch(
    () => [app.theme, locale.value],
    () => bridge?.updateRuntime({ theme: app.theme, locale: locale.value })
  );
  onBeforeUnmount(() => {
    generation += 1;
    cleanup();
  });
</script>

<style scoped>
  .plugin-view {
    display: flex;
    flex-direction: column;
    padding: 16px 20px;
    min-height: 480px;
    height: calc(100vh - 118px);
    gap: 12px;
  }
  header {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    color: var(--color-text-1);
  }
  header .arco-btn:last-child {
    margin-left: auto;
  }
  .body {
    position: relative;
    flex: 1;
    min-height: 0;
    background: var(--color-bg-2);
    border-radius: 6px;
    overflow: hidden;
  }
  .surface {
    height: 100%;
    overflow: auto;
  }
  .overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    gap: 18px;
    padding: 20px;
    text-align: center;
    background: var(--color-bg-2);
    color: var(--color-text-2);
  }
</style>

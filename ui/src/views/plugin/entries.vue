<template>
  <div
    v-if="
      item.views.length && (expanded || item.install_status === 'installed')
    "
    class="entries"
  >
    <template v-if="available">
      <a-button
        v-for="page in item.views.slice(0, expanded ? undefined : 2)"
        :key="page.name"
        :title="page.title + ' · ' + page.type"
        @click="open(page.name)"
      >
        <template #icon><icon-play-arrow /></template>{{ page.title }}
      </a-button>
      <a-dropdown v-if="!expanded && item.views.length > 2" trigger="click">
        <a-button aria-label="更多页面"><icon-more /></a-button>
        <template #content
          ><a-doption
            v-for="page in item.views.slice(2)"
            :key="page.name"
            @click="open(page.name)"
            >{{ page.title }}</a-doption
          ></template
        >
      </a-dropdown>
    </template>
    <template v-else>
      <small
        v-if="
          item.runtime_status === 'running' &&
          !item.view_ready &&
          !item.active_task_id
        "
        >请在设置中保存并重新部署以启用页面代理</small
      >
      <a-tag v-for="page in expanded ? item.views : []" :key="page.name"
        >{{ page.title }} · {{ page.type }}</a-tag
      >
    </template>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue';
  import { useRouter } from 'vue-router';
  import type { Plugin } from '@/api/plugin';

  const props = defineProps<{ item: Plugin; expanded?: boolean }>();
  const router = useRouter();
  const available = computed(
    () =>
      props.item.install_status === 'installed' &&
      props.item.runtime_status === 'running' &&
      props.item.view_ready &&
      !props.item.active_task_id
  );
  function open(entry: string) {
    router.push({ name: 'PluginView', params: { id: props.item.id, entry } });
  }
</script>

<style scoped>
  .entries {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    color: var(--color-text-3);
  }
  .entries:empty {
    display: none;
  }
  .entries .arco-btn {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .entries .arco-btn[aria-label] {
    flex: 0 0 32px;
  }
</style>

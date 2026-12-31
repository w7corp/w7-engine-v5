<template>
  <section class="console">
    <header>
      <h1>{{ $t('dashboard.title') }}</h1>
      <a-tag size="small" color="arcoblue">{{ $t('dashboard.sample') }}</a-tag>
      <a-button :loading="loading" @click="load(true)">
        <template #icon><icon-refresh /></template>
        {{ $t('dashboard.refresh') }}
      </a-button>
    </header>
    <template v-if="data">
      <Overview :stats="data.overview" />
      <QuickActions @open="pending" />
      <div class="panels">
        <PlatformChart :items="data.platform_distribution" />
        <ModuleStatus :items="data.modules" @open="pending('modules')" />
        <RecentPlatform
          :items="data.recent_platforms"
          @open="pending('manage')"
        />
        <SystemInfo :info="data.system_info" />
      </div>
    </template>
    <a-skeleton v-else-if="loading" animation
      ><a-skeleton-line :rows="6"
    /></a-skeleton>
    <a-result v-else status="error" :title="$t('dashboard.failed')">
      <template #extra
        ><a-button @click="load(false)">{{
          $t('dashboard.retry')
        }}</a-button></template
      >
    </a-result>
  </section>
</template>

<script setup lang="ts">
  import { ref } from 'vue';
  import { useRouter } from 'vue-router';
  import { useI18n } from 'vue-i18n';
  import { Message } from '@arco-design/web-vue';
  import { queryDashboard, DashboardData } from '@/api/dashboard';
  import Overview from './components/overview.vue';
  import QuickActions from './components/quick-actions.vue';
  import PlatformChart from './components/platform-chart.vue';
  import ModuleStatus from './components/module-status.vue';
  import RecentPlatform from './components/recent-platform.vue';
  import SystemInfo from './components/system-info.vue';

  const { t } = useI18n();
  const router = useRouter();
  const data = ref<DashboardData>();
  const loading = ref(false);
  async function load(refresh: boolean) {
    if (loading.value) return;
    loading.value = true;
    try {
      data.value = await queryDashboard();
      if (refresh) Message.success(t('dashboard.refreshed'));
    } catch {
      // Axios shows the error. Retain the last successful dashboard on refresh.
    } finally {
      loading.value = false;
    }
  }
  function pending(key: string) {
    if (key === 'install' || key === 'modules') {
      router.push({
        name: 'ModuleList',
        state: { uploadModule: key === 'install' },
      });
      return;
    }
    if (key === 'add' || key === 'manage') {
      router.push({
        name: 'PlatformList',
        state: { addPlatform: key === 'add' },
      });
      return;
    }
    Message.info(t('dashboard.soon', { feature: t(`dashboard.${key}`) }));
  }
  load(false);
</script>

<style scoped lang="less">
  .console {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px;
    padding: 18px 20px 24px;
    color: var(--color-text-1);
    background: var(--color-fill-2);
    font-variant-numeric: tabular-nums;

    header {
      display: flex;
      gap: 12px;
      align-items: center;
    }

    h1 {
      margin: 0;
      font-weight: 600;
      font-size: 22px;
    }

    header .arco-btn {
      margin-left: auto;
      background: var(--color-bg-2);
      border: 1px solid var(--color-border-2);
      border-radius: 6px;
    }

    header .arco-btn:hover {
      color: rgb(var(--primary-6));
    }

    .panels {
      display: grid;
      grid-template-columns: minmax(0, 1.52fr) minmax(320px, 1fr);
      gap: 16px;
    }

    :deep(.arco-card) {
      min-width: 0;
      border: none;
      border-radius: 8px;
      box-shadow: 0 1px 3px #1d2a4c09;
    }

    :deep(.arco-card-header) {
      height: 56px;
      padding: 0 20px;
      border: 0;
    }

    :deep(.arco-card-header-title) {
      font-weight: 600;
      font-size: 16px;
    }

    :deep(.arco-card-body) {
      padding: 0 20px 16px;
    }

    :deep(.arco-link) {
      font-size: 13px;
    }
  }
  @media (max-width: 1120px) {
    .console .panels {
      grid-template-columns: minmax(0, 1fr);
    }
  }
  @media (max-width: 640px) {
    .console {
      gap: 12px;
      padding: 12px;

      header {
        gap: 6px;
      }

      h1 {
        font-size: 18px;
      }

      .panels {
        gap: 12px;
      }

      :deep(.arco-card-header) {
        padding: 0 12px;
      }

      :deep(.arco-card-body) {
        padding: 0 12px 12px;
      }
    }
  }
</style>

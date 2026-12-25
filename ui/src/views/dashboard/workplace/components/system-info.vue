<template>
  <a-card :title="$t('dashboard.system')">
    <dl>
      <div v-for="key in keys" :key="key">
        <dt>{{ labels[key] || $t('dashboard.' + key) }}</dt>
        <dd v-if="key === 'docker'">
          <a-badge
            :status="info.docker === 'normal' ? 'success' : 'warning'"
            :text="$t('dashboard.' + info.docker)"
          />
        </dd>
        <dd v-else>{{ info[key] }}</dd>
      </div>
    </dl>
  </a-card>
</template>

<script setup lang="ts">
  import type { DashboardData } from '@/api/dashboard';

  defineProps<{ info: DashboardData['system_info'] }>();
  const keys = [
    'version',
    'php',
    'laravel',
    'frankenphp',
    'mysql',
    'cache',
    'queue',
    'docker',
  ] as const;
  const labels: Record<string, string> = {
    php: 'PHP',
    laravel: 'Laravel',
    mysql: 'MySQL',
    frankenphp: 'FrankenPHP',
  };
</script>

<style scoped lang="less">
  dl {
    margin: 0;
    font-size: 13px;
  }

  dl div {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 31px;
  }

  dt {
    color: var(--color-text-3);
  }

  dd {
    margin: 0;
    font-weight: 500;
  }

  :deep(.arco-badge-status-text) {
    font-size: 13px;
  }
</style>

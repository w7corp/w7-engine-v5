<template>
  <div class="metrics">
    <a-card v-for="card in cards" :key="card.name">
      <div class="metric" :style="{ '--accent': card.color }">
        <span>{{ $t('dashboard.' + card.name) }}</span>
        <strong>{{ card.value }}</strong>
        <small>{{ card.detail }}</small>
        <div class="symbol"><component :is="'icon-' + card.icon" /></div>
      </div>
    </a-card>
  </div>
</template>

<script setup lang="ts">
  import { computed } from 'vue';
  import { useI18n } from 'vue-i18n';
  import type { DashboardData } from '@/api/dashboard';

  const props = defineProps<{ stats: DashboardData['overview'] }>();
  const { t } = useI18n();
  const cards = computed(() => {
    const s = props.stats;
    return [
      {
        name: 'platforms',
        icon: 'layers',
        color: 'var(--arcoblue-6)',
        value: s.platform_total,
        detail: t('dashboard.enabled', { n: s.platform_enabled }),
      },
      {
        name: 'installed',
        icon: 'code-sandbox',
        color: 'var(--purple-6)',
        value: s.plugin_total,
        detail: t('dashboard.active', { n: s.plugin_running }),
      },
      {
        name: 'users',
        icon: 'user-group',
        color: 'var(--green-6)',
        value: s.user_total,
        detail: t('dashboard.enabled', { n: s.user_enabled }),
      },
      {
        name: 'issues',
        icon: 'exclamation-circle',
        color: 'var(--orange-6)',
        value: s.platform_error + s.plugin_error,
        detail: t('dashboard.breakdown', {
          platform: s.platform_error,
          plugin: s.plugin_error,
        }),
      },
    ];
  });
</script>

<style scoped lang="less">
  .metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
  }

  .metric {
    position: relative;
    padding-top: 18px;
    color: var(--color-text-2);
  }

  strong {
    display: block;
    margin: 5px 0;
    color: var(--color-text-1);
    font-weight: 600;
    font-size: 32px;
    line-height: 40px;
  }

  small {
    color: var(--color-text-3);
    font-size: 13px;
  }

  .symbol {
    position: absolute;
    top: 24px;
    right: 2px;
    display: grid;
    width: 48px;
    height: 48px;
    color: rgb(var(--accent));
    font-size: 25px;
    background: color-mix(in srgb, currentcolor 10%, transparent);
    border-radius: 14px;
    place-items: center;
  }
  @media (max-width: 970px) {
    .metrics {
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }
  }
  @media (max-width: 640px) {
    .symbol {
      top: 39px;
      width: 32px;
      height: 32px;
      font-size: 19px;
      border-radius: 9px;
    }

    strong {
      font-size: 26px;
      line-height: 32px;
    }

    small {
      font-size: 12px;
    }

    .metric {
      padding-top: 14px;
    }
  }
</style>

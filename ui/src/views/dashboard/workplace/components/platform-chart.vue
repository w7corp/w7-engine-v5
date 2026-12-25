<template>
  <a-card :title="$t('dashboard.distribution')">
    <template #extra>
      <a-radio-group v-model="mode" type="button" size="small">
        <a-radio value="vendor">{{ $t('dashboard.vendor') }}</a-radio>
        <a-radio value="kind">{{ $t('dashboard.kind') }}</a-radio>
      </a-radio-group>
    </template>
    <div v-if="total" class="distribution">
      <div class="ring">
        <Chart :options="options" height="220px" />
        <div class="center"
          ><strong>{{ total }}</strong
          >{{ $t('dashboard.total') }}</div
        >
      </div>
      <ul :class="{ types: mode === 'kind' }">
        <li
          v-for="(item, i) in slices"
          :key="item.name"
          :style="{ '--slice': colors[i] }"
        >
          <div
            ><span>{{ item.name }}</span
            ><b>{{ item.value }}</b
            ><small>{{ percent(item.value) }}%</small></div
          >
          <div v-if="mode === 'vendor'" class="meter"
            ><i :style="{ width: percent(item.value) + '%' }"
          /></div>
        </li>
      </ul>
    </div>
    <a-empty v-else />
  </a-card>
</template>

<script setup lang="ts">
  import { computed, ref } from 'vue';
  import { useI18n } from 'vue-i18n';
  import type { DashboardData } from '@/api/dashboard';

  const props = defineProps<{
    items: DashboardData['platform_distribution'];
  }>();
  const { t } = useI18n();
  const mode = ref<'vendor' | 'kind'>('vendor');
  const colors = [
    '#3678ff',
    '#20c5a5',
    '#ffad42',
    '#9665ef',
    '#ee738c',
    '#46b6ee',
    '#83c64d',
    '#6874c5',
  ];
  const total = computed(() =>
    props.items.reduce((sum, row) => sum + row.count, 0)
  );
  function percent(value: number) {
    return total.value ? Number(((value / total.value) * 100).toFixed(1)) : 0;
  }
  const slices = computed(() => {
    if (mode.value === 'kind') {
      return props.items.map(({ vendor, kind, count }) => ({
        name: t('dashboard.typeName', {
          vendor: t(`dashboard.${vendor}`),
          kind: t(`dashboard.${kind}`),
        }),
        value: count,
      }));
    }
    const counts = new Map<string, number>();
    props.items.forEach(({ vendor, count }) => {
      counts.set(vendor, (counts.get(vendor) || 0) + count);
    });
    return Array.from(counts, ([key, value]) => ({
      name: t(`dashboard.${key}`),
      value,
    }));
  });
  const options = computed(() => ({
    color: colors,
    tooltip: {
      trigger: 'item',
      renderMode: 'richText',
      formatter: '{b}  {c}  ({d}%)',
      confine: true,
    },
    series: [
      {
        type: 'pie',
        radius: ['62%', '86%'],
        label: { show: false },
        data: slices.value,
        itemStyle: { borderRadius: 4 },
        padAngle: 2,
        emphasis: { scaleSize: 4 },
      },
    ],
  }));
</script>

<style scoped lang="less">
  .distribution {
    display: flex;
    gap: 6%;
    align-items: center;
    min-height: 230px;
  }

  .ring {
    position: relative;
    flex: 0 0 45%;
    min-width: 0;
  }

  .center {
    position: absolute;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: var(--color-text-3);
    font-size: 13px;
    pointer-events: none;
    inset: 0;
  }

  strong {
    margin-bottom: 4px;
    color: var(--color-text-1);
    font-size: 30px;
  }

  ul {
    display: grid;
    flex: 1;
    gap: 22px;
    margin: 0;
    padding: 0 2% 0 0;
    list-style: none;
  }

  .types {
    gap: 11px;
    font-size: 13px;

    span::before {
      display: inline-block;
      width: 8px;
      height: 8px;
      margin-right: 8px;
      background: var(--slice);
      border-radius: 50%;
      content: '';
    }
  }

  li > div {
    display: flex;
    align-items: center;
  }

  span {
    flex: 1;
    color: var(--color-text-2);
  }

  b {
    font-weight: 600;
  }

  small {
    min-width: 52px;
    color: var(--color-text-3);
    font-size: 13px;
    text-align: right;
  }

  .meter {
    margin-top: 9px;
    background: var(--color-fill-2);
    border-radius: 4px;
  }

  i {
    height: 6px;
    background: var(--slice);
    border-radius: 4px;
    transition: width 0.3s;
  }
  @media (max-width: 640px) {
    .distribution {
      display: block;
    }

    .ring {
      width: 100%;
    }

    ul {
      gap: 14px;
      padding: 0 8px 8px;
    }
  }
</style>

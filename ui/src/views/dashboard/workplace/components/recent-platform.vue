<template>
  <a-card :title="$t('dashboard.recent')">
    <template #extra
      ><a-link @click="$emit('open')"
        >{{ $t('dashboard.all') }}<icon-right /></a-link
    ></template>
    <a-table
      :data="items.slice(0, 5)"
      :pagination="false"
      :bordered="false"
      row-key="id"
      :scroll="{ x: 500 }"
    >
      <template #columns>
        <a-table-column :title="$t('dashboard.name')" data-index="name" />
        <a-table-column :title="$t('dashboard.type')">
          <template #cell="{ record }">
            {{
              $t('dashboard.typeName', {
                vendor: $t('dashboard.' + record.vendor),
                kind: $t('dashboard.' + record.kind),
              })
            }}
          </template>
        </a-table-column>
        <a-table-column :title="$t('dashboard.status')" :width="94">
          <template #cell="{ record }">
            <a-badge
              :status="badge(record.status)"
              :text="$t('dashboard.' + record.status)"
            />
          </template>
        </a-table-column>
        <a-table-column
          :title="$t('dashboard.date')"
          data-index="created_at"
          :width="125"
        />
      </template>
    </a-table>
  </a-card>
</template>

<script setup lang="ts">
  import type { DashboardData } from '@/api/dashboard';

  defineProps<{ items: DashboardData['recent_platforms'] }>();
  defineEmits<{ (event: 'open'): void }>();
  function badge(status: string) {
    if (status === 'normal') return 'success';
    if (status === 'error') return 'danger';
    return 'normal';
  }
</script>

<style scoped lang="less">
  :deep(.arco-table-cell) {
    padding: 11px 10px;
    font-size: 13px;
  }

  :deep(.arco-table-th) {
    background: var(--color-fill-1);
  }

  :deep(.arco-badge-status-text) {
    font-size: 13px;
  }
</style>

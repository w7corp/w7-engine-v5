<template>
  <section class="platform-page">
    <header
      ><h1>平台管理</h1
      ><a-button type="primary" :disabled="!options.length" @click="openForm()"
        ><template #icon><icon-plus /></template>新增平台</a-button
      ></header
    >
    <a-card :bordered="false">
      <a-tabs :active-key="tab" @change="changeVendor">
        <a-tab-pane key="all" title="全部平台" />
        <a-tab-pane
          v-for="vendor in vendors"
          :key="vendor"
          :title="$t('dashboard.' + vendor)"
        />
      </a-tabs>
      <div class="filters">
        <a-input-search
          v-model="keyword"
          allow-clear
          placeholder="搜索平台名称或 AppID"
          :max-length="191"
          @search="search"
          @press-enter="search"
          @clear="search"
        />
        <a-select
          v-model="kind"
          allow-clear
          placeholder="全部类型"
          @change="search"
        >
          <a-option v-for="item in kinds" :key="item" :value="item">{{
            $t('dashboard.' + item)
          }}</a-option>
        </a-select>
        <a-select
          v-model="status"
          allow-clear
          placeholder="全部状态"
          @change="search"
          ><a-option :value="1">已启用</a-option
          ><a-option :value="0">已禁用</a-option></a-select
        >
        <a-button @click="reset">重置</a-button>
        <a-button :loading="loading" @click="load"
          ><template #icon><icon-refresh /></template>刷新</a-button
        >
      </div>
      <a-table
        row-key="id"
        :data="rows"
        :loading="loading"
        :pagination="false"
        :scroll="{ x: 900 }"
        :bordered="false"
      >
        <template #columns>
          <a-table-column title="平台名称" :width="205">
            <template #cell="{ record }"
              ><div class="identity"
                ><a-avatar
                  :size="32"
                  shape="square"
                  :image-url="imageUrl(record.logo)"
                  >{{ record.name.slice(0, 1) }}</a-avatar
                ><span class="platform-name" :title="record.name">{{
                  record.name
                }}</span></div
              ></template
            >
          </a-table-column>
          <a-table-column title="平台类型" :width="155"
            ><template #cell="{ record }">{{
              typeName(record)
            }}</template></a-table-column
          >
          <a-table-column title="AppID" data-index="app_id" ellipsis tooltip />
          <a-table-column title="备注" data-index="remark" ellipsis tooltip />
          <a-table-column title="启用" :width="86"
            ><template #cell="{ record }"
              ><a-switch
                :model-value="record.status"
                :disabled="busy"
                @change="toggle(record)" /></template
          ></a-table-column>
          <a-table-column title="操作" :width="145" fixed="right"
            ><template #cell="{ record }">
              <a-space
                ><a-link @click="openForm(record)">编辑</a-link>
                <a-popconfirm
                  content="确认删除该平台及其凭证？删除后无法恢复。"
                  type="warning"
                  @ok="remove(record)"
                  ><a-link status="danger" :disabled="busy"
                    >删除</a-link
                  ></a-popconfirm
                ></a-space
              >
            </template></a-table-column
          >
        </template>
        <template #empty
          ><a-empty
            :description="failed ? '加载失败，请点击刷新' : '暂无匹配的平台'"
        /></template>
      </a-table>
      <a-pagination
        class="pages"
        :total="total"
        :current="page"
        :page-size="size"
        :page-size-options="[10, 20, 50, 100]"
        show-total
        show-page-size
        @change="changePage"
        @page-size-change="changeSize"
      />
    </a-card>
    <a-drawer
      v-model:visible="visible"
      :width="'min(760px, 100vw)'"
      :title="editing ? '编辑平台' : '新增平台'"
      :ok-loading="saving"
      :ok-button-props="{ disabled: blocked }"
      :mask-closable="false"
      :on-before-ok="save"
      unmount-on-close
      @close="form = blank()"
    >
      <a-form
        ref="editor"
        :model="form"
        class="platform-form"
        layout="horizontal"
        label-align="left"
        size="large"
        :label-col-props="{ flex: '140px' }"
        :wrapper-col-props="{ flex: '1' }"
      >
        <h2>基本信息</h2>
        <a-form-item
          field="vendor"
          label="选择平台"
          :rules="[{ required: true, message: '请选择平台' }]"
        >
          <a-radio-group
            v-model="form.vendor"
            type="button"
            class="vendor-picker"
            :disabled="!!editing"
            @change="resetSelection"
          >
            <a-radio v-for="vendor in vendors" :key="vendor" :value="vendor">
              {{ $t('dashboard.' + vendor) }}
            </a-radio>
          </a-radio-group>
        </a-form-item>
        <a-form-item
          field="selection"
          label="平台类型"
          :rules="[{ required: true, message: '请选择平台类型' }]"
        >
          <a-select
            v-model="form.selection"
            :disabled="!!editing || !form.vendor"
            :placeholder="form.vendor ? '请选择平台类型' : '请先选择平台'"
            :options="formTypes"
            @change="resetConfig"
          />
        </a-form-item>
        <a-form-item
          field="name"
          label="平台名称"
          :rules="[{ required: true, message: '请输入平台名称' }]"
          ><a-input
            v-model.trim="form.name"
            :max-length="100"
            placeholder="请输入平台名称"
        /></a-form-item>
        <Credentials
          v-if="form.selection && !hasDeveloperSection"
          v-model:app-id="form.app_id"
          v-model:app-secret="form.app_secret"
          :editing="!!editing"
        />
        <a-form-item field="logo" label="Logo">
          <ImageUpload v-model="form.logo" @uploading="uploading = $event" />
        </a-form-item>
        <a-form-item field="remark" label="备注"
          ><a-textarea
            v-model="form.remark"
            :auto-size="{ minRows: 2, maxRows: 4 }"
            :max-length="500"
            show-word-limit
        /></a-form-item>
        <a-form-item field="status" label="启用平台"
          ><a-switch v-model="form.status"
        /></a-form-item>
        <template v-if="form.vendor && hasDeveloperSection">
          <SectionTitle
            :title="isDouyin ? '密钥管理' : '开发者ID'"
            :notes="credentials[form.vendor]"
          />
          <Credentials
            v-model:app-id="form.app_id"
            v-model:app-secret="form.app_secret"
            :editing="!!editing"
          />
          <WechatFields
            v-if="isWechat"
            :key="form.selection"
            v-model="form.wechat"
            :official="isOfficial"
            @loading="wechatLoading = $event"
          />
          <DouyinMiniApp
            v-else-if="isDouyin"
            v-model="form.douyin.webhook_app_secret"
            :server-host="form.douyin.host"
            :server-url="form.douyin.server_url"
          />
          <KuaishouMiniApp
            v-else
            :server-host="form.kuaishouHost"
            :server-url="form.kuaishouUrl"
          />
        </template>
      </a-form>
    </a-drawer>
  </section>
</template>

<script setup lang="ts">
  import { computed, ref } from 'vue';
  import { Message } from '@arco-design/web-vue';
  import type { FormInstance } from '@arco-design/web-vue';
  import type { Vendor, PlatformKind } from '@/api/dashboard';
  import {
    Catalog,
    Platform,
    getTypes,
    getPlatform,
    getPlatforms,
    createPlatform,
    updatePlatform,
    deletePlatform,
  } from '@/api/platform';

  import { imageUrl } from '@/api/upload';
  import ImageUpload from '@/components/image-upload/index.vue';
  import SectionTitle from './forms/section-title.vue';
  import { credentials } from './forms/section-notes';
  import Credentials from './forms/credentials.vue';
  import DouyinMiniApp from './forms/douyin/miniapp.vue';
  import WechatFields from './forms/wechat/fields.vue';
  import { wechatForm, wechatPayload } from './forms/wechat/fields';
  import KuaishouMiniApp from './forms/kuaishou/miniapp.vue';

  const vendors: Vendor[] = ['wechat', 'douyin', 'kuaishou'];
  const tab = ref<Vendor | 'all'>('all');
  const catalog = ref<Catalog>();
  const options = computed(() =>
    vendors.flatMap((vendor) =>
      Object.entries(catalog.value?.[vendor] || {}).map(([type, label]) => ({
        vendor,
        type: type as PlatformKind,
        label,
        value: `${vendor}.${type}`,
      }))
    )
  );
  const kinds = computed(() =>
    Array.from(
      new Set(
        options.value
          .filter((o) => tab.value === 'all' || o.vendor === tab.value)
          .map((o) => o.type)
      )
    )
  );
  const typeName = (row: Platform) =>
    catalog.value?.[row.vendor]?.[row.type] || row.type;
  const keyword = ref('');
  const kind = ref<PlatformKind>();
  const status = ref<number>();
  const rows = ref<Platform[]>([]);
  const total = ref(0);
  const page = ref(1);
  const size = ref(20);
  const loading = ref(false);
  const failed = ref(false);
  const busy = ref(false);
  const visible = ref(false);
  const saving = ref(false);
  const uploading = ref(false);
  const wechatLoading = ref(false);
  const editing = ref<number>();
  const editor = ref<FormInstance>();
  const blankDouyin = () => ({
    host: '',
    server_url: '',
    webhook_app_secret: '',
  });
  const blank = () => ({
    douyin: blankDouyin(),
    vendor: tab.value === 'all' ? undefined : tab.value,
    selection: '',
    kuaishouHost: '',
    kuaishouUrl: '',
    wechat: wechatForm(),
    name: '',
    app_id: '',
    app_secret: '',
    logo: '',
    remark: '',
    status: true,
  });
  const form = ref(blank());
  const formTypes = computed(() =>
    options.value.filter((option) => option.vendor === form.value.vendor)
  );
  const isOfficial = computed(() => form.value.selection === 'wechat.official');
  const isWechat = computed(
    () => isOfficial.value || form.value.selection === 'wechat.miniapp'
  );
  const isDouyin = computed(() => form.value.selection === 'douyin.miniapp');
  const isKuaishou = computed(
    () => form.value.selection === 'kuaishou.miniapp'
  );
  const hasDeveloperSection = computed(
    () => isWechat.value || isDouyin.value || isKuaishou.value
  );
  const blocked = computed(
    () =>
      uploading.value ||
      (isWechat.value && (wechatLoading.value || !form.value.wechat.host))
  );
  function resetConfig() {
    form.value.douyin = blankDouyin();
    form.value.wechat = wechatForm();
    form.value.kuaishouHost = '';
    form.value.kuaishouUrl = '';
    form.value.app_secret = '';
    form.value.app_id = '';
  }
  function resetSelection() {
    form.value.selection = '';
    resetConfig();
    editor.value?.clearValidate('selection');
  }
  let formRequest = 0;
  async function openForm(row?: Platform) {
    formRequest += 1;
    const current = formRequest;
    if (row) {
      try {
        const { data } = await getPlatform(row.id);
        if (current !== formRequest) return;
        form.value = {
          vendor: data.vendor,
          selection: `${data.vendor}.${data.type}`,
          name: data.name,
          app_id: data.app_id,
          app_secret: data.config.app_secret,
          douyin:
            data.vendor === 'douyin' && data.type === 'miniapp'
              ? {
                  host: data.config.host || '',
                  server_url: data.config.server_url || '',
                  webhook_app_secret: data.config.webhook_app_secret || '',
                }
              : blankDouyin(),
          kuaishouUrl:
            data.vendor === 'kuaishou' ? data.config.server_url || '' : '',
          kuaishouHost:
            data.vendor === 'kuaishou' ? data.config.host || '' : '',
          wechat: wechatForm(
            data.vendor === 'wechat' ? data.config : undefined
          ),
          logo: data.logo || '',
          remark: data.remark || '',
          status: data.status,
        };
      } catch {
        return;
      }
    } else {
      form.value = blank();
    }
    editing.value = row?.id;
    visible.value = true;
  }
  let sequence = 0;
  async function load() {
    sequence += 1;
    const current = sequence;
    loading.value = true;
    try {
      if (!catalog.value) catalog.value = (await getTypes()).data;
      const { data } = await getPlatforms({
        vendor: tab.value === 'all' ? undefined : tab.value,
        type: kind.value,
        status: status.value,
        keyword: keyword.value.trim() || undefined,
        page: page.value,
        page_size: size.value,
      });
      if (current !== sequence) return;
      failed.value = false;
      rows.value = data.list;
      total.value = data.total;
    } catch {
      if (current === sequence) {
        failed.value = true;
        rows.value = [];
        total.value = 0;
      }
    } finally {
      if (current === sequence) loading.value = false;
    }
  }
  function changePage(value: number) {
    page.value = value;
    load();
  }
  function search() {
    changePage(1);
  }
  function changeSize(value: number) {
    size.value = value;
    search();
  }
  function reset() {
    keyword.value = '';
    kind.value = undefined;
    status.value = undefined;
    search();
  }
  function changeVendor(value: string | number) {
    tab.value = value as Vendor | 'all';
    reset();
  }
  async function save() {
    if (blocked.value || saving.value || (await editor.value?.validate()))
      return false;
    const {
      selection,
      wechat,
      douyin,
      app_secret: appSecret,
      name,
      app_id: appId,
      logo,
      remark,
      status: enabled,
    } = form.value;
    const selected = formTypes.value.find((o) => o.value === selection);
    if (!selected) return false;
    const fields = {
      name,
      app_id: appId,
      logo,
      remark,
      status: enabled,
      config: {
        app_secret: appSecret,
        ...(isWechat.value ? wechatPayload(wechat) : {}),
        ...(isDouyin.value
          ? { webhook_app_secret: douyin.webhook_app_secret.trim() || null }
          : {}),
      },
    };
    saving.value = true;
    try {
      if (editing.value) {
        await updatePlatform(editing.value, fields);
        load();
      } else {
        await createPlatform({
          ...fields,
          vendor: selected.vendor,
          type: selected.type,
        });
        if (tab.value !== 'all') tab.value = selected.vendor;
        reset();
      }
      Message.success('平台已保存');
      return true;
    } catch {
      return false;
    } finally {
      saving.value = false;
    }
  }
  async function mutate(action: () => Promise<unknown>, deleting = false) {
    if (busy.value) return;
    busy.value = true;
    try {
      await action();
      if (deleting && rows.value.length === 1 && page.value > 1)
        page.value -= 1;
      Message.success(deleting ? '平台已删除' : '状态已更新');
      await load();
    } catch {
      // API errors are shown by the Axios interceptor.
    } finally {
      busy.value = false;
    }
  }
  function toggle(row: Platform) {
    mutate(() => updatePlatform(row.id, { status: !row.status }));
  }
  function remove(row: Platform) {
    mutate(() => deletePlatform(row.id), true);
  }
  load();
  if (window.history.state?.addPlatform) {
    openForm();
    window.history.replaceState(
      { ...window.history.state, addPlatform: false },
      ''
    );
  }
</script>

<style scoped lang="less">
  .platform-page {
    padding: 18px 20px 24px;
  }
  header,
  .filters,
  .identity,
  .pages {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  header {
    justify-content: space-between;
    margin-bottom: 16px;
  }
  h1 {
    margin: 0;
    color: var(--color-text-1);
    font-size: 20px;
  }
  .filters {
    flex-wrap: wrap;
    margin: 6px 0 20px;
  }
  .filters :deep(.arco-input-wrapper) {
    width: 270px;
  }
  .filters :deep(.arco-select) {
    width: 145px;
  }
  .identity :deep(.arco-avatar) {
    flex-shrink: 0;
  }
  .platform-name {
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
    min-width: 0;
    margin: 0;
  }
  .pages {
    justify-content: flex-end;
    margin-top: 18px;
    overflow: auto;
  }
  .platform-form {
    display: block;
    padding: 4px 8px 12px;
  }
  .vendor-picker {
    display: flex;
    width: 100%;
  }
  .vendor-picker :deep(.arco-radio-button) {
    flex: 1;
    text-align: center;
  }
  .vendor-picker :deep(.arco-radio-disabled.arco-radio-checked) {
    color: var(--color-text-2);
  }
  .platform-form :deep(h2) {
    margin: 32px 0 20px;
    padding: 0 0 12px 8px;
    border-bottom: 1px solid var(--color-border-2);
    color: var(--color-text-1);
    font-size: 16px;
    font-weight: 500;
    line-height: 24px;
  }
  .platform-form > h2 {
    margin-top: 0;
  }
  .platform-form :deep(.arco-form-item) {
    margin-bottom: 20px;
  }
  .platform-form :deep(.arco-form-item-wrapper-col) {
    min-width: 0;
    max-width: 500px;
  }
  .platform-form :deep(.arco-form-item-label-col) {
    padding-right: 8px;
  }
  .platform-form :deep(.arco-form-item-label) {
    font-size: 14px;
  }
  @media (max-width: 540px) {
    .platform-form {
      padding: 0;
    }
    .platform-form :deep(.arco-form-item) {
      flex-direction: column;
    }
    .platform-form :deep(.arco-form-item > .arco-col) {
      flex: none !important;
      width: 100%;
      max-width: none;
    }
    .platform-form :deep(.arco-form-item-label-col) {
      padding: 0 0 6px;
    }
  }
</style>

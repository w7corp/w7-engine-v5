<template>
  <section class="modules">
    <h1>模块管理</h1>
    <a-card :bordered="false">
      <div class="toolbar">
        <a-input-search
          v-model="keyword"
          placeholder="搜索模块名称或标识"
          :max-length="191"
          allow-clear
          @search="search"
          @press-enter="search"
          @clear="search"
        />
        <a-select
          v-model="tag"
          placeholder="全部标签"
          allow-clear
          @change="search"
        >
          <a-option v-for="label in tags" :key="label" :value="label">{{
            label
          }}</a-option>
        </a-select>
        <a-button type="primary" @click="openUpload"
          ><template #icon><icon-upload /></template>本地上传</a-button
        >
      </div>
      <a-spin :loading="loading" class="list">
        <div v-if="items.length" class="grid">
          <article v-for="item in items" :key="item.id" class="package">
            <span class="status" :class="item.install_status">{{
              item.active_task_id ? '执行中' : statusText[item.install_status]
            }}</span>
            <button class="identity" type="button" @click="inspect(item.id)">
              <img v-if="item.logo" :src="item.logo" alt="" /><icon-common
                v-else
              />
              <span
                ><strong>{{ item.title }}</strong
                ><small>{{ item.name }}</small>
                <span class="description">{{
                  item.description || '暂无描述'
                }}</span></span
              >
            </button>
            <div class="tags"
              ><a-tag v-for="label in item.tags" :key="label" size="small">{{
                label
              }}</a-tag></div
            >
            <module-entries :item="item" />
            <div class="actions">
              <small>v{{ item.version }}</small>
              <module-actions :item="item" @action="operate(item, $event)" />
              <a-button size="small" @click="inspect(item.id)"
                >查看详情</a-button
              >
              <a-popconfirm
                v-if="
                  item.install_status === 'uninstalled' && !item.active_task_id
                "
                :content="'确定删除「' + item.title + '」的本地模块包？'"
                type="warning"
                @ok="remove(item.id)"
              >
                <a-button
                  status="danger"
                  size="small"
                  :loading="deleting === item.id"
                  :disabled="!!deleting"
                  >删除</a-button
                >
              </a-popconfirm>
            </div>
          </article>
        </div>
        <a-empty
          v-else-if="!loading"
          :description="
            filtered ? '没有匹配的模块' : '暂无模块，点击「本地上传」添加模块包'
          "
        />
      </a-spin>
      <a-pagination
        v-if="total"
        :current="page"
        :total="total"
        :page-size="pageSize"
        show-total
        @change="load"
      />
    </a-card>
    <a-drawer
      v-model:visible="uploadVisible"
      title="本地上传"
      width="min(720px, 100vw)"
      :closable="!uploading"
      :mask-closable="!uploading"
      :esc-to-close="!uploading"
    >
      <a-upload
        accept=".zip"
        draggable
        :disabled="uploading"
        :show-file-list="false"
        :on-before-upload="select"
      >
        <template #upload-button>
          <div class="drop"
            ><icon-archive />{{ file ? file.name : '点击选择模块包，或拖到此处'
            }}<small>{{
              file ? '点击重新选择' : '支持单个 ZIP 文件，最大 2 MB'
            }}</small></div
          >
        </template>
      </a-upload>
      <p class="hint"
        >请仅上传来源可信的模块。上传后模块将显示为“未安装”，不会自动启动容器。</p
      >
      <p class="hint"
        >ZIP 内需包含一个以模块标识命名的目录，目录下应有 manifest.yaml 和
        docker-compose.yaml。请在 manifest.yaml 的 module
        字段中填写模块信息。</p
      >
      <template #footer
        ><a-space>
          <a-button :disabled="uploading" @click="uploadVisible = false"
            >取消</a-button
          >
          <a-button
            type="primary"
            :disabled="!file"
            :loading="uploading"
            @click="submit"
            >确定</a-button
          >
        </a-space></template
      >
    </a-drawer>
    <a-drawer
      v-model:visible="detailVisible"
      title="模块详情"
      :width="wide ? '100vw' : 'min(960px, 100vw)'"
      :footer="false"
    >
      <template #title
        ><div class="detail-title"
          >模块详情<a-button
            type="text"
            :aria-label="wide ? '退出全屏' : '全屏'"
            @click="wide = !wide"
            ><icon-fullscreen-exit v-if="wide" /><icon-fullscreen
              v-else /></a-button></div
      ></template>
      <a-spin :loading="!detail" class="list">
        <template v-if="detail">
          <div class="identity summary">
            <img v-if="detail.logo" :src="detail.logo" alt="" /><icon-common
              v-else
            />
            <div
              ><strong>{{ detail.title }}</strong
              ><small>{{ detail.name }} · v{{ detail.version }}</small>
              <p>{{ detail.description }}</p>
              <div class="tags"
                ><a-tag v-for="label in detail.tags" :key="label">{{
                  label
                }}</a-tag></div
              >
            </div>
          </div>
          <module-actions :item="detail" @action="operate(detail, $event)" />
          <a-divider />
          <module-entries :item="detail" expanded />
          <div v-if="detail.form.length" class="variables">
            <table
              ><thead
                ><tr><th>变量名</th><th>默认值</th><th>说明</th></tr></thead
              >
              <tbody
                ><tr v-for="field in detail.form" :key="field.name">
                  <td>{{ field.name }}</td
                  ><td>{{ formatValue(field.default) }}</td
                  ><td>{{ field.description || field.label }}</td>
                </tr></tbody
              ></table
            >
          </div>
          <!-- The API strips raw HTML, external images and unsafe Markdown links. -->
          <div
            v-if="detail.readme"
            class="markdown"
            v-html="detail.readme"
          ></div>
          <a-empty v-else description="暂无模块说明" />
        </template>
      </a-spin>
    </a-drawer>
    <module-runtime ref="runtime" @refresh="load(page)" />
  </section>
</template>

<script setup lang="ts">
  import { ref, computed } from 'vue';
  import { Message } from '@arco-design/web-vue';
  import {
    getModules,
    getModule,
    uploadModule,
    deleteModule,
  } from '@/api/module';
  import type { Module, ModuleDetail, Action } from '@/api/module';

  import ModuleEntries from './entries.vue';
  import ModuleRuntime from './runtime.vue';
  import ModuleActions from './actions.vue';

  const runtime = ref<InstanceType<typeof ModuleRuntime>>();
  const statusText = {
    installed: '已安装',
    uninstalled: '未安装',
    failed: '待清理',
  };
  const detailVisible = ref(false);
  function operate(item: Module | undefined, action: Action) {
    if (!item) return;
    detailVisible.value = false;
    runtime.value?.open(item, action);
  }
  const items = ref<Module[]>([]);
  const tags = ref<string[]>([]);
  const keyword = ref('');
  const tag = ref<string>();
  const filtered = computed(() => Boolean(keyword.value || tag.value));
  const page = ref(1);
  const total = ref(0);
  const pageSize = 12;
  const loading = ref(false);
  const uploading = ref(false);
  const deleting = ref<number>();
  const uploadVisible = ref(false);
  const file = ref<File>();
  const wide = ref(false);
  const detail = ref<ModuleDetail>();
  let listRequest = 0;
  let detailRequest = 0;
  async function load(current = 1) {
    listRequest += 1;
    const request = listRequest;
    loading.value = true;
    try {
      const { data } = await getModules({
        page: current,
        page_size: pageSize,
        keyword: keyword.value.trim(),
        tag: tag.value,
      });
      if (request !== listRequest) return;
      items.value = data.list;
      tags.value = data.tags;
      total.value = data.total;
      page.value = current;
    } finally {
      if (request === listRequest) loading.value = false;
    }
  }
  function search() {
    load();
  }
  function openUpload() {
    file.value = undefined;
    uploadVisible.value = true;
  }
  function select(value: File) {
    file.value = undefined;
    if (!/\.zip$/i.test(value.name) || value.size > 2 * 1024 * 1024)
      Message.error('请选择不超过 2 MB 的 ZIP 模块包');
    else file.value = value;
    return false;
  }
  async function submit() {
    if (!file.value || uploading.value) return;
    uploading.value = true;
    try {
      await uploadModule(file.value);
      uploadVisible.value = false;
      Message.success('模块包已上传');
      keyword.value = '';
      tag.value = undefined;
      await load();
    } finally {
      uploading.value = false;
    }
  }
  async function inspect(id: number) {
    detailRequest += 1;
    const request = detailRequest;
    detail.value = undefined;
    wide.value = false;
    detailVisible.value = true;
    try {
      const { data } = await getModule(id);
      if (request === detailRequest) detail.value = data;
    } catch {
      if (request === detailRequest) detailVisible.value = false;
    }
  }
  async function remove(id: number) {
    if (deleting.value) return;
    deleting.value = id;
    try {
      await deleteModule(id);
      Message.success('模块包已删除');
      if (total.value === 1) tag.value = undefined;
      await load(
        items.value.length === 1 ? Math.max(1, page.value - 1) : page.value
      );
    } finally {
      deleting.value = undefined;
    }
  }
  function formatValue(value: unknown) {
    if (value === null || value === '') return '—';
    return typeof value === 'object' ? JSON.stringify(value) : String(value);
  }
  if (window.history.state?.uploadModule) {
    window.history.replaceState(
      { ...window.history.state, uploadModule: false },
      ''
    );
    openUpload();
  }
  load();
</script>

<style scoped lang="less">
  .modules {
    padding: 18px 20px 24px;
  }
  h1 {
    margin: 0 0 18px;
    color: var(--color-text-1);
    font-size: 20px;
  }
  .toolbar,
  .actions,
  .tags,
  .identity,
  .detail-title {
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .toolbar,
  .tags {
    flex-wrap: wrap;
  }
  .toolbar {
    margin-bottom: 18px;
  }
  .toolbar :deep(.arco-input-wrapper) {
    width: min(300px, 100%);
  }
  .toolbar :deep(.arco-select) {
    width: 160px;
  }
  .toolbar .arco-btn,
  .actions .arco-btn:first-of-type {
    margin-left: auto;
  }
  .list {
    display: block;
    width: 100%;
    min-height: 150px;
  }
  .grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(360px, 100%), 1fr));
    gap: 16px;
  }
  .package {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-height: 202px;
    padding: 22px 20px 16px;
    border: 1px solid var(--color-border-2);
    border-radius: 8px;
    transition: border-color 0.2s;
  }
  .package:hover {
    border-color: rgb(var(--primary-4));
  }
  .actions {
    flex-wrap: wrap;
  }
  .summary + .runtime-actions {
    margin-top: 16px;
  }
  .status.installed {
    background: rgb(var(--green-6));
  }
  .status.failed {
    background: rgb(var(--red-6));
  }
  .status {
    position: absolute;
    right: -1px;
    top: 8px;
    background: var(--color-neutral-6);
    color: white;
    padding: 3px 8px;
    border-radius: 4px 0 0 4px;
    font-size: 12px;
  }
  .identity {
    align-items: flex-start;
    gap: 16px;
    color: var(--color-text-1);
    overflow-wrap: anywhere;
  }
  button.identity {
    border: 0;
    padding: 0;
    background: none;
    text-align: left;
    cursor: pointer;
    font: inherit;
  }
  .identity img,
  .identity > .arco-icon {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    object-fit: contain;
    flex-shrink: 0;
  }
  .identity strong {
    display: block;
    color: rgb(var(--primary-6));
    padding-right: 56px;
    font-size: 16px;
    margin-bottom: 5px;
  }
  small,
  .hint {
    color: var(--color-text-3);
    font-size: 13px;
  }
  .description {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin-top: 8px;
    line-height: 22px;
    color: var(--color-text-2);
  }
  .package .tags {
    margin-top: auto;
  }
  .actions small {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .arco-pagination {
    justify-content: flex-end;
    margin-top: 24px;
    overflow: auto;
  }
  .drop {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 28px 12px;
    border: 1px dashed var(--color-border-3);
    border-radius: 6px;
    background: var(--color-fill-1);
    color: var(--color-text-1);
    overflow-wrap: anywhere;
  }
  .drop:hover {
    border-color: rgb(var(--primary-6));
  }
  .drop .arco-icon {
    font-size: 36px;
    color: rgb(var(--primary-6));
  }
  .hint {
    margin-top: 20px;
    line-height: 22px;
  }
  .detail-title {
    justify-content: space-between;
  }
  .summary img {
    width: 76px;
    height: 76px;
  }
  .variables {
    overflow: auto;
    margin: 22px 0;
  }
  table {
    width: 100%;
    min-width: 510px;
    border-collapse: collapse;
    table-layout: fixed;
    color: var(--color-text-1);
  }
  td,
  th {
    text-align: left;
    padding: 10px 12px;
    border-bottom: 1px solid var(--color-border-2);
    overflow-wrap: anywhere;
  }
  th {
    background: var(--color-fill-2);
  }
  .markdown {
    margin-top: 32px;
    line-height: 1.8;
    color: var(--color-text-1);
    overflow-wrap: anywhere;
  }
  .markdown :deep(h1),
  .markdown :deep(h2) {
    border-bottom: 1px solid var(--color-border-2);
    padding-bottom: 6px;
  }
  .markdown :deep(pre) {
    overflow: auto;
    background: var(--color-fill-1);
    padding: 12px;
  }
  .markdown :deep(code) {
    background: var(--color-fill-2);
    padding: 2px 4px;
    border-radius: 4px;
  }
</style>

<template>
  <div class="image-upload" :class="{ filled: modelValue }">
    <img v-if="modelValue" :src="imageUrl(modelValue)" alt="已上传图片" />
    <div v-if="busy" class="loading"><a-spin /></div>
    <div v-else class="controls">
      <button
        v-if="modelValue"
        type="button"
        title="预览"
        aria-label="预览"
        @click="preview = true"
        ><icon-eye
      /></button>
      <a-upload
        accept="image/jpeg,image/png,image/webp"
        :show-file-list="false"
        :on-before-upload="upload"
      >
        <template #upload-button>
          <button
            v-if="modelValue"
            type="button"
            title="重新上传"
            aria-label="重新上传"
            ><icon-upload
          /></button>
          <button v-else class="choose" type="button"
            ><icon-plus />上传图片</button
          >
        </template>
      </a-upload>
      <button
        v-if="modelValue"
        type="button"
        title="移除"
        aria-label="移除"
        @click="emit('update:modelValue', '')"
        ><icon-delete
      /></button>
    </div>
    <a-image-preview
      v-if="preview"
      v-model:visible="preview"
      :src="imageUrl(modelValue)"
    />
  </div>
</template>

<script setup lang="ts">
  import { ref, onBeforeUnmount } from 'vue';
  import { Message } from '@arco-design/web-vue';
  import { imageUrl, uploadImage } from '@/api/upload';

  defineProps<{ modelValue: string }>();
  const emit = defineEmits<{
    (event: 'update:modelValue', value: string): void;
    (event: 'uploading', value: boolean): void;
  }>();
  const preview = ref(false);
  const busy = ref(false);
  let active = true;
  onBeforeUnmount(() => {
    active = false;
    if (busy.value) emit('uploading', false);
  });

  async function upload(file: File) {
    if (busy.value) return false;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      Message.error('仅支持 JPG、PNG 和 WebP 图片');
      return false;
    }
    if (file.size > 2 * 1024 * 1024) {
      Message.error('图片大小不能超过 2MB');
      return false;
    }
    busy.value = true;
    emit('uploading', true);
    try {
      const { data } = await uploadImage(file);
      if (active) emit('update:modelValue', data.path);
    } catch {
      // Axios displays the error. Keep the previous image.
    } finally {
      busy.value = false;
      if (active) emit('uploading', false);
    }
    return false;
  }
</script>

<style scoped lang="less">
  .image-upload {
    position: relative;
    width: 104px;
    height: 104px;
    overflow: hidden;
    background: var(--color-fill-2);
    border-radius: 6px;
    img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }
    button {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 36px;
      color: inherit;
      font: inherit;
      font-size: 17px;
      background: transparent;
      border: none;
      cursor: pointer;
      &:hover {
        color: rgb(var(--primary-4));
      }
    }
    .choose {
      flex-direction: column;
      width: 104px;
      height: 104px;
      gap: 8px;
      color: var(--color-text-2);
      font-size: 13px;
      border: 1px dashed var(--color-border-3);
      border-radius: 6px;
      &:hover {
        border-color: rgb(var(--primary-6));
        color: rgb(var(--primary-6));
      }
      .arco-icon {
        font-size: 22px;
      }
    }
  }
  .controls,
  .loading {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .controls :deep(.arco-upload-wrapper) {
    width: auto;
  }
  .filled .controls {
    color: white;
    background: rgba(0, 0, 0, 0.55);
  }
  .loading {
    background: var(--color-fill-2);
  }
  @media (hover: hover) {
    .filled .controls {
      opacity: 0;
      transition: opacity 0.15s;
      &:hover,
      &:focus-within {
        opacity: 1;
      }
    }
  }
</style>

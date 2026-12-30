<template>
  <MiniAppAddresses
    vendor="kuaishou"
    :host="serverHost"
    :server-url="serverUrl"
  />
</template>

<script setup lang="ts">
  import MiniAppAddresses from '../miniapp-addresses.vue';

  defineProps<{ serverHost: string; serverUrl: string }>();
</script>

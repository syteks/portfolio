<script setup>
import { onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AdminLayout from '@components/admin/AdminLayout.vue';
import ResourceEditor from '@components/admin/ResourceEditor.vue';
import { useContentStore } from '@composables/admin/useContentStore';

const route = useRoute();
const { load } = useContentStore();

onMounted(() => load());
</script>

<template>
  <AdminLayout>
    <ResourceEditor :key="route.params.resource" :resource="route.params.resource" />
  </AdminLayout>
</template>

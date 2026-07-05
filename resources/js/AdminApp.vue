<script setup>
/**
 * Root of the admin single-page app. The router owns everything under /admin;
 * each route renders either the login screen or an editor wrapped in AdminLayout.
 * ConfirmDialog is mounted once here so any editor can trigger it via useConfirm().
 */
import ConfirmDialog from '@components/admin/ConfirmDialog.vue';
</script>

<template>
  <RouterView />
  <ConfirmDialog />
</template>

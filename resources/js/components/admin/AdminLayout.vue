<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { adminSchema } from '@/data/adminSchema';
import { useAuth } from '@composables/admin/useAuth';

/**
 * Shell for the authenticated admin: a persistent sidebar on desktop that
 * collapses into a slide-in drawer on mobile, plus the routed editor content.
 */
const { user, logout } = useAuth();
const router = useRouter();
const drawerOpen = ref(false);

// Stop the page scrolling behind the mobile drawer while it's open.
watch(drawerOpen, (open) => {
  document.body.style.overflow = open ? 'hidden' : '';
});
onBeforeUnmount(() => {
  document.body.style.overflow = '';
});

const links = [
  { to: { name: 'dashboard' }, label: 'Dashboard' },
  { to: { name: 'profile' }, label: 'Profile' },
  ...Object.entries(adminSchema).map(([slug, schema]) => ({
    to: { name: 'resource', params: { resource: slug } },
    label: schema.title,
  })),
  { to: { name: 'experiences' }, label: 'Experience' },
  { to: { name: 'history' }, label: 'History' },
];

const signOut = async () => {
  await logout();
  router.replace({ name: 'login' });
};
</script>

<template>
  <div class="min-h-dvh font-mono lg:grid lg:grid-cols-[240px_1fr]">
    <!-- Mobile top bar (sticky so the menu stays reachable in long forms) -->
    <header class="sticky top-0 z-30 flex items-center justify-between border-b border-white/10 bg-[#16161e]/95 px-4 py-3 backdrop-blur lg:hidden">
      <button type="button" class="-m-2 p-2 text-lg text-[#c0caf5]" aria-label="Open menu" @click="drawerOpen = true">☰</button>
      <span class="text-sm text-[#9ece6a]">portfolio admin</span>
      <button type="button" class="-m-2 p-2 text-xs text-[#565f89] hover:text-[#f7768e]" @click="signOut">logout</button>
    </header>

    <!-- Sidebar / drawer -->
    <aside
      class="fixed inset-y-0 left-0 z-40 flex w-64 transform flex-col border-r border-white/10 bg-[#16161e] p-4 transition-transform lg:static lg:z-auto lg:w-auto lg:translate-x-0"
      :class="drawerOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    >
      <div class="mb-6 hidden items-center justify-between lg:flex">
        <span class="text-sm text-[#9ece6a]">~/admin</span>
      </div>
      <nav class="space-y-1">
        <RouterLink
          v-for="link in links"
          :key="link.label"
          :to="link.to"
          class="block rounded-lg px-3 py-2 text-sm text-[#a9b1d6] transition-colors hover:bg-[#1f2335] hover:text-[#c0caf5]"
          active-class="bg-[#1f2335] text-[#7aa2f7]"
          @click="drawerOpen = false"
        >
          {{ link.label }}
        </RouterLink>
      </nav>
      <div class="mt-auto border-t border-white/10 pt-4">
        <p class="truncate px-1 pb-2 text-xs text-[#565f89]">{{ user?.email }}</p>
        <button
          type="button"
          class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-[#a9b1d6] transition-colors hover:bg-[#f7768e]/10 hover:text-[#f7768e]"
          @click="signOut"
        >
          <span aria-hidden="true">⏻</span> Sign out
        </button>
      </div>
    </aside>

    <!-- Backdrop for mobile drawer -->
    <div
      v-if="drawerOpen"
      class="fixed inset-0 z-30 bg-black/50 lg:hidden"
      @click="drawerOpen = false"
    />

    <main class="px-4 py-6 sm:px-6 lg:px-10">
      <div class="mx-auto max-w-3xl">
        <slot />
      </div>
    </main>
  </div>
</template>

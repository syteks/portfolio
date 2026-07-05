<script setup>
import { computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import AdminLayout from '@components/admin/AdminLayout.vue';
import { adminSchema } from '@/data/adminSchema';
import { useAuth } from '@composables/admin/useAuth';
import { useContentStore } from '@composables/admin/useContentStore';

const { user } = useAuth();
const { state, load } = useContentStore();

const cards = computed(() =>
  Object.entries(adminSchema).map(([slug, schema]) => ({
    to: { name: 'resource', params: { resource: slug } },
    title: schema.title,
    count: (state.resources[slug] ?? []).length,
  })),
);

onMounted(() => load());
</script>

<template>
  <AdminLayout>
    <section>
      <h1 class="font-mono text-xl font-bold text-[#c0caf5]">Dashboard</h1>
      <p class="mb-6 text-xs text-[#565f89]">Signed in as {{ user?.email }}</p>

      <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <RouterLink :to="{ name: 'profile' }" class="rounded-xl border border-white/[0.06] bg-[#1f2335]/40 p-4 transition-colors hover:border-[#7aa2f7]/40">
          <p class="font-mono text-sm text-[#c0caf5]">Profile</p>
          <p class="text-xs text-[#565f89]">identity &amp; hero</p>
        </RouterLink>
        <RouterLink
          v-for="card in cards"
          :key="card.title"
          :to="card.to"
          class="rounded-xl border border-white/[0.06] bg-[#1f2335]/40 p-4 transition-colors hover:border-[#7aa2f7]/40"
        >
          <p class="font-mono text-sm text-[#c0caf5]">{{ card.title }}</p>
          <p class="text-xs text-[#565f89]">{{ card.count }} item{{ card.count === 1 ? '' : 's' }}</p>
        </RouterLink>
        <RouterLink :to="{ name: 'experiences' }" class="rounded-xl border border-white/[0.06] bg-[#1f2335]/40 p-4 transition-colors hover:border-[#7aa2f7]/40">
          <p class="font-mono text-sm text-[#c0caf5]">Experience</p>
          <p class="text-xs text-[#565f89]">roles &amp; stacks</p>
        </RouterLink>
        <RouterLink :to="{ name: 'history' }" class="rounded-xl border border-white/[0.06] bg-[#1f2335]/40 p-4 transition-colors hover:border-[#7aa2f7]/40">
          <p class="font-mono text-sm text-[#c0caf5]">History</p>
          <p class="text-xs text-[#565f89]">versions &amp; restore</p>
        </RouterLink>
      </div>
    </section>
  </AdminLayout>
</template>

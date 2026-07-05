<script setup>
import { onMounted, ref } from 'vue';
import AdminLayout from '@components/admin/AdminLayout.vue';
import { useAdminApi } from '@composables/admin/useAdminApi';
import { useContentStore } from '@composables/admin/useContentStore';
import { useConfirm } from '@composables/admin/useConfirm';

const api = useAdminApi();
const { load } = useContentStore();
const { confirm } = useConfirm();

const versions = ref([]);
const busy = ref(false);
const status = ref(null);

const fetchVersions = async () => {
  versions.value = (await api.get('/versions')).data;
};

const restore = async (version) => {
  const confirmed = await confirm({
    title: `Restore version #${version.id}?`,
    message: 'The whole portfolio rolls back to this point. This itself is saved as a new version.',
    confirmLabel: 'Restore',
    tone: 'default',
  });
  if (!confirmed) return;
  busy.value = true;
  status.value = null;
  try {
    await api.post(`/versions/${version.id}/restore`);
    await load(true);
    await fetchVersions();
    status.value = { ok: true, text: `Restored version #${version.id}. Reload the public site to see the change.` };
  } catch (e) {
    status.value = { ok: false, text: e?.response?.data?.message ?? 'Restore failed. Please try again.' };
  } finally {
    busy.value = false;
  }
};

const formatDate = (iso) => (iso ? new Date(iso).toLocaleString() : '');

onMounted(fetchVersions);
</script>

<template>
  <AdminLayout>
    <section>
      <h1 class="mb-1 font-mono text-xl font-bold text-[#c0caf5]">History</h1>
      <p class="mb-4 text-xs text-[#565f89]">Each change saves a restore point of the content as it was just before it. Restoring a change undoes it — e.g. restoring “Deleted …” brings it back.</p>

      <p
        v-if="status"
        class="mb-4 rounded-lg border px-3 py-2 text-xs"
        :class="status.ok
          ? 'border-[#9ece6a]/40 bg-[#9ece6a]/10 text-[#9ece6a]'
          : 'border-[#f7768e]/40 bg-[#f7768e]/10 text-[#f7768e]'"
      >
        {{ status.text }}
      </p>

      <ul class="space-y-2">
        <li
          v-for="version in versions"
          :key="version.id"
          class="flex flex-col gap-2 rounded-xl border border-white/[0.06] bg-[#1f2335]/40 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between"
        >
          <div class="min-w-0">
            <p class="truncate font-mono text-sm text-[#c0caf5]">#{{ version.id }} · {{ version.note }}</p>
            <p class="text-xs text-[#565f89]">{{ version.causer || 'system' }} · {{ formatDate(version.created_at) }}</p>
          </div>
          <button
            type="button"
            :disabled="busy"
            class="shrink-0 rounded-md border border-white/10 px-2.5 py-1 text-xs text-[#a9b1d6] transition-colors hover:border-[#7aa2f7]/50 hover:text-[#7aa2f7] disabled:opacity-50"
            @click="restore(version)"
          >
            Restore
          </button>
        </li>
      </ul>
    </section>
  </AdminLayout>
</template>

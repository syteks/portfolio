import { reactive, ref } from 'vue';
import { useAdminApi } from '@composables/admin/useAdminApi';

/**
 * Shared, reactive cache of all editable content. Loaded once from the admin
 * bootstrap endpoint; individual editors mutate their slice after each save so
 * the UI stays in sync without a full reload.
 */
const state = reactive({ profile: null, resources: {} });
const loaded = ref(false);

export function useContentStore() {
  const api = useAdminApi();

  const load = async (force = false) => {
    if (loaded.value && !force) return;
    const { data } = await api.get('/content');
    state.profile = data.profile;
    state.resources = data.resources;
    loaded.value = true;
  };

  const setList = (slug, list) => {
    state.resources[slug] = list;
  };

  const setProfile = (profile) => {
    state.profile = profile;
  };

  return { state, loaded, load, setList, setProfile };
}

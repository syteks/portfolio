import { useAdminApi } from '@composables/admin/useAdminApi';
import { useContentStore } from '@composables/admin/useContentStore';

/**
 * CRUD operations for one list content resource. Every write goes through the
 * generic admin API and then refreshes the resource's slice of the store (the
 * server response already reflects the versioned, cache-busted state).
 */
export function useResource(slug) {
  const api = useAdminApi();
  const { setList } = useContentStore();

  const refresh = async () => {
    const { data } = await api.get(`/${slug}`);
    setList(slug, data);
    return data;
  };

  const create = async (payload) => {
    await api.post(`/${slug}`, payload);
    return refresh();
  };

  const update = async (id, payload) => {
    await api.put(`/${slug}/${id}`, payload);
    return refresh();
  };

  const remove = async (id) => {
    await api.delete(`/${slug}/${id}`);
    return refresh();
  };

  const reorder = async (ids) => {
    const { data } = await api.post(`/${slug}/reorder`, { ids });
    setList(slug, data);
    return data;
  };

  return { refresh, create, update, remove, reorder };
}

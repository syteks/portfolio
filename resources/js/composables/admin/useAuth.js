import { ref } from 'vue';
import { useAdminApi } from '@composables/admin/useAdminApi';

/**
 * Reactive session state for the admin. State is module-level so every caller
 * shares the same authenticated user and one-time bootstrap check.
 */
const user = ref(null);
const ready = ref(false);

export function useAuth() {
  const api = useAdminApi();

  const fetchUser = async () => {
    try {
      user.value = (await api.get('/user')).data;
    } catch {
      user.value = null;
    } finally {
      ready.value = true;
    }
    return user.value;
  };

  const login = async (credentials) => {
    const { data } = await window.axios.post('/admin/login', credentials);
    user.value = data;
    return data;
  };

  const logout = async () => {
    await window.axios.post('/admin/logout');
    user.value = null;
  };

  return { user, ready, fetchUser, login, logout };
}

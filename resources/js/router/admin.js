import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '@composables/admin/useAuth';

/**
 * Admin routes, mounted under the /admin base. Editor routes require an
 * authenticated session; the guard performs a single bootstrap check against
 * the API and redirects unauthenticated visitors to the login screen.
 */
const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/pages/admin/Login.vue'),
    meta: { public: true },
  },
  { path: '/', name: 'dashboard', component: () => import('@/pages/admin/Dashboard.vue') },
  { path: '/profile', name: 'profile', component: () => import('@/pages/admin/ProfileEditor.vue') },
  { path: '/experiences', name: 'experiences', component: () => import('@/pages/admin/ExperienceEditor.vue') },
  { path: '/history', name: 'history', component: () => import('@/pages/admin/History.vue') },
  { path: '/r/:resource', name: 'resource', component: () => import('@/pages/admin/ResourceEditorPage.vue') },
];

export const router = createRouter({
  history: createWebHistory('/admin'),
  routes,
});

router.beforeEach(async (to) => {
  const { user, ready, fetchUser } = useAuth();

  if (!ready.value) {
    await fetchUser();
  }

  const isAuthenticated = user.value !== null;

  if (to.meta.public) {
    return isAuthenticated && to.name === 'login' ? { name: 'dashboard' } : true;
  }

  return isAuthenticated ? true : { name: 'login', query: { redirect: to.fullPath } };
});

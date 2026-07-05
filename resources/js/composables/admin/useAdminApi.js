/**
 * Shared axios client for the session-protected admin API. Cookie + XSRF
 * handling is configured globally in resources/js/bootstrap.js.
 */
let client;

export function useAdminApi() {
  client ??= window.axios.create({ baseURL: '/api/admin' });
  return client;
}

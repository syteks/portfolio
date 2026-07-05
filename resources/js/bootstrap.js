import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// The admin dashboard authenticates with Laravel's session guard on the same
// origin, so cookies (session + XSRF-TOKEN) must travel with every request.
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

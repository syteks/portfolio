import './bootstrap';
import { createApp } from 'vue';
import AdminApp from './AdminApp.vue';
import { router } from '@/router/admin';

createApp(AdminApp).use(router).mount('#admin-app');

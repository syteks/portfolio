import './album.css';
import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import App from './App.vue';
import { base } from './api.js';
import { state } from './store.js';
import { vReveal } from './reveal.js';

const admin = () => import('./pages/admin/AdminLayout.vue');

const router = createRouter({
    history: createWebHistory(base + '/'),
    // A new page opens at its spot at once; the CSS smooth scrolling is only for jumps within a page.
    scrollBehavior(to, from, saved) {
        const behavior = to.path === from.path ? undefined : 'instant';
        if (saved) return { ...saved, behavior };
        return to.hash ? { el: to.hash, top: 12, behavior } : { top: 0, behavior };
    },
    routes: [
        { path: '/', component: () => import('./pages/Home.vue') },
        { path: '/album/:key([1-9][0-9]{0,2}|c_[a-f0-9]{12})', component: () => import('./pages/Album.vue'), props: r => ({ albumKey: r.params.key }) },
        { path: '/year/:n(\\d+)', redirect: to => `/album/${to.params.n}` },
        { path: '/juntos/daily', component: () => import('./pages/Daily.vue') },
        { path: '/juntos/coupons', component: () => import('./pages/Coupons.vue') },
        { path: '/juntos/bucket', component: () => import('./pages/Bucket.vue') },
        { path: '/juntos/quiz', component: () => import('./pages/Quiz.vue') },
        { path: '/juntos/board', component: () => import('./pages/Board.vue') },
        { path: '/juntos/calendar', component: () => import('./pages/Calendar.vue') },
        { path: '/juntos/help', component: () => import('./pages/Help.vue') },
        {
            path: '/admin',
            component: admin,
            children: [
                { path: '', redirect: '/admin/albums' },
                { path: 'albums', component: () => import('./pages/admin/Albums.vue') },
                { path: 'albums/:key([1-9][0-9]{0,2}|c_[a-f0-9]{12})', component: () => import('./pages/admin/AlbumEdit.vue'), props: r => ({ albumKey: r.params.key }) },
                { path: 'letters', component: () => import('./pages/admin/Letters.vue') },
                { path: 'questions', component: () => import('./pages/admin/Questions.vue') },
                { path: 'cards', component: () => import('./pages/admin/Cards.vue') },
                { path: 'cards/:year(20\\d{2})', component: () => import('./pages/admin/Cards.vue'), props: r => ({ year: Number(r.params.year) }) },
                { path: 'account', component: () => import('./pages/admin/Account.vue') },
                { path: 'settings', component: () => import('./pages/admin/Settings.vue'), meta: { owner: true } },
            ],
        },
        { path: '/:rest(.*)*', redirect: '/' },
    ],
});

router.beforeEach(to => (to.meta.owner && !state.isOwner ? '/admin/albums' : true));

createApp(App).use(router).directive('reveal', vReveal).mount('#album-app');

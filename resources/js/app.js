import './bootstrap';
import { createApp } from 'vue';
import App from './App.vue';
import { i18n } from '@/i18n';
import { getPortfolioContent } from '@/composables/useContent';
import { vReveal } from '@/composables/useScrollReveal';

// Merge the backend-managed prose over the static UI chrome so components keep
// resolving content through the existing vue-i18n keys.
const { messages } = getPortfolioContent();
i18n.global.mergeLocaleMessage('en', messages.en);
i18n.global.mergeLocaleMessage('fr', messages.fr);

// Reflect the initial locale on <html lang> for accessibility / SEO.
document.documentElement.lang = i18n.global.locale.value;

createApp(App)
  .use(i18n)
  .directive('reveal', vReveal)
  .mount('#app');

// SPA entry: Vue 3 + Pinia + Vue Router + vue-i18n.
import '../css/app.css';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import { i18n, applyLocale } from './i18n';

applyLocale(i18n.global.locale.value, { persist: false });

createApp(App).use(createPinia()).use(router).use(i18n).mount('#app');

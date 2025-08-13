import './bootstrap';
import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import App from './components/App.vue';
import Home from './components/Home.vue';
import ProductList from './components/Products/ProductList.vue';
import ProductForm from './components/Products/ProductForm.vue';
import OfflineForm from './components/Products/OfflineForm.vue';

import { syncQueuedRequests } from './syncService';
// Register the sync handler
window.addEventListener('online', syncQueuedRequests);
if (navigator.onLine) syncQueuedRequests();

// Define the routes
const routes = [
    { path: '/', component: Home },
    { path: '/products', component: ProductList },
    { path: '/products/create', component: ProductForm },
    { path: '/products/:id/edit', component: ProductForm },
    { path: '/products/offline', component: OfflineForm },
];
// Create the router instance
const router = createRouter({
    history: createWebHistory(),
    routes,
});

// Create and mount the Vue application
const app = createApp(App);
app.use(router);
app.mount('#app');

// Register Service Worker for offline access
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js').then(registration => {
      console.log('Service Worker registered with scope:', registration.scope);
    }).catch(error => {
      console.error('Service Worker registration failed:', error);
    });
  });
}

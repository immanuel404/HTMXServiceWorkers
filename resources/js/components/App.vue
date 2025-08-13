<template>
  <router-view />
</template>

<script setup>
import { onMounted, onBeforeUnmount } from 'vue';

// Handle offline notify
function notifyStatus(message, backgroundColor = '#dc3545', duration = null) {
  let box = document.getElementById('network-status-box');
  if (!box) {
    box = document.createElement('div');
    box.id = 'network-status-box';
    Object.assign(box.style, {
      position: 'fixed',
      bottom: '20px',
      right: '20px',
      backgroundColor,
      color: 'white',
      padding: '12px 20px',
      borderRadius: '6px',
      boxShadow: '0 2px 8px rgba(0,0,0,0.2)',
      zIndex: 1000,
      fontSize: '14px',
      transition: 'opacity 0.5s',
    });
    document.body.appendChild(box);
  }
  box.style.backgroundColor = backgroundColor;
  box.textContent = message;
  box.style.opacity = '1';

  if (duration) {
    setTimeout(() => {
      box.style.opacity = '0';
      setTimeout(() => box.remove(), 500); // fade-out delay
    }, duration);
  }
}

function handleOffline() {
  notifyStatus('You are currently offline. Some features may not be available.', '#dc3545');
}

function handleOnline() {
  notifyStatus('You are back online ✔️', '#28a745', 3000);
}

onMounted(() => {
  window.addEventListener('offline', handleOffline);
  window.addEventListener('online', handleOnline);
});

onBeforeUnmount(() => {
  window.removeEventListener('offline', handleOffline);
  window.removeEventListener('online', handleOnline);
});
</script>

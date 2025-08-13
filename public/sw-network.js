
// register service worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js').then(function (registration) {
            console.log('ServiceWorker registration successful:', registration.scope);
        }).catch(function (err) {
            console.log('ServiceWorker registration failed:', err);
        });
    });
}


// show notification if offline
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
            transition: 'opacity 0.5s'
        });
        document.body.appendChild(box);
    }
    box.style.backgroundColor = backgroundColor;
    box.textContent = message;
    box.style.opacity = '1';

    if (duration) {
        setTimeout(() => {
            box.style.opacity = '0';
            setTimeout(() => box.remove(), 500); // wait for fade-out
        }, duration);
    }
}

window.addEventListener('offline', () => {
    notifyStatus('You are currently offline. Some features may not be available.', '#dc3545');
});

window.addEventListener('online', () => {
    notifyStatus('You are back online ✔️', '#28a745', 3000);
});

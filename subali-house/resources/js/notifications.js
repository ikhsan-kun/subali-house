export function initWebPush() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        console.warn('Push notifications not supported');
        return;
    }

    navigator.serviceWorker.register('/sw.js')
        .then(registration => {
            console.log('Service Worker registered');
            return registration.pushManager.getSubscription();
        })
        .then(subscription => {
            if (subscription) {
                return subscription;
            }
            return subscribeToPush();
        })
        .catch(err => console.error('Service Worker error:', err));
}

async function subscribeToPush() {
    const registration = await navigator.serviceWorker.ready;
    
    // Get VAPID public key from your backend
    const response = await fetch('/vapid-public-key');
    const vapidPublicKey = await response.text();
    
    const subscription = await registration.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
    });

    // Send subscription to backend
    await fetch('/notifications/subscribe', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(subscription)
    });

    return subscription;
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding)
        .replace(/\-/g, '+')
        .replace(/_/g, '/');

    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);

    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

// Auto request notification permission
if (Notification.permission === 'default') {
    Notification.requestPermission().then(permission => {
        if (permission === 'granted') {
            initWebPush();
        }
    });
} else if (Notification.permission === 'granted') {
    initWebPush();
}

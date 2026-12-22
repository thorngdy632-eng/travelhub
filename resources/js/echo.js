import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

const key = import.meta.env.VITE_REVERB_APP_KEY;

// Only boot Echo when a Reverb key was baked in at build time. Without it,
// pages still work and chat falls back to normal HTTP requests.
if (key) {
    const scheme = import.meta.env.VITE_REVERB_SCHEME || 'https';
    const port = import.meta.env.VITE_REVERB_PORT || (scheme === 'https' ? 443 : 8080);

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

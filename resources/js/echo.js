import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

// Acesso por IP/dominio: se o host configurado for localhost, usa o host atual
// da pagina para o WebSocket funcionar tambem de outros dispositivos.
const reverbHost = import.meta.env.VITE_REVERB_HOST;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: ! reverbHost || reverbHost === 'localhost' ? window.location.hostname : reverbHost,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});

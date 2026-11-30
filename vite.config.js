import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        host: '0.0.0.0',
        port: 5180,
        // O padrao do Vite so aceita por CORS as origens localhost, 127.0.0.1
        // e [::1]. Acessando o app por 127.0.0.0 ou pelo IP da rede, o
        // browser bloqueia os modulos: o JS nao carrega e os icones (SVG do
        // JS) somem junto. Aqui entra loopback e rede privada.
        cors: {
            origin: [
                // loopback
                /^https?:\/\/(?:(?:[^:]+\.)?localhost|127\.\d{1,3}\.\d{1,3}\.\d{1,3}|\[::1\])(?::\d+)?$/,
                // rede privada
                /^https?:\/\/(?:10\.\d{1,3}\.\d{1,3}\.\d{1,3}|192\.168\.\d{1,3}\.\d{1,3}|172\.(?:1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3})(?::\d+)?$/,
            ],
        },
        // Sem host fixo no HMR: o cliente usa o host da URL do proprio script
        // (import.meta.url), que o Laravel reescreve para o host da requisicao.
        // Com 'localhost' hardcoded o live reload quebrava ao acessar por IP.
        watch: {
            ignored: ['**/storage/framework/views/**', '**/vendor/**'],
        },
    },
});
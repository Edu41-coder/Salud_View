import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Sin fuentes ni recursos remotos: todo se compila y se sirve localmente,
// para que el sistema funcione en centros de salud sin internet.
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Lector de QR con cámara: se carga solo cuando se usa.
                'modulos/Citas/resources/js/lector-qr.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

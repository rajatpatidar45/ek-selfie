import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    // server: {
    //     origin: 'http://adminlte',
    // },
    build: {
        assetsInlineLimit: 0,
        sourcemap: process.env.NODE_ENV === 'production' ? false : true,
    },
    plugins: [
        // add css and js file
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        // auto refresh blade files
        {
            name: 'blade',
            handleHotUpdate({ file, server }) {
                if (file.endsWith('.blade.php')) {
                    server.ws.send({
                        type: 'full-reload',
                        path: '*',
                    });
                }
            },
        }
    ],
});

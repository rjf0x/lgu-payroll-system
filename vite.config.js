import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

const fontVariants = (family) => [400, 500, 600, 700].map(weight => ({
    src: `resources/fonts/${family}-${weight}-normal.woff2`,
    weight,
}));

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                local('Lexend', {
                    variants: fontVariants('lexend'),
                    optimizedFallbacks: false,
                }),
                local('Source Sans 3', {
                    variants: fontVariants('source-sans-3'),
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

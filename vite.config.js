import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
export default defineConfig({plugins:[laravel({input:['resources/js/app.js','resources/js/landing.js'],refresh:true}),vue({template:{transformAssetUrls:{includeAbsolute:false}}})]});

import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

const proxy = {
    '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
    },
};

export default defineConfig({
    plugins: [react()],
    publicDir: false,
    server: {
        proxy,
        fs: {
            deny: [
                '.env', '.env.*', '*.{crt,pem,key,sqlite,sqlite3,db,log,dpapi}',
                '**/.git/**', '**/.vercel/**', '**/storage/**', '**/vendor/**',
                '**/supabase/.temp/**',
            ],
        },
    },
    preview: { proxy },
});

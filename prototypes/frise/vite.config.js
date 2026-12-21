// Projet Vite autonome des prototypes de frise (lot B). Indépendant de l'application Laravel.
import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

// Copie EXACTE de la CSP produite par app/Http/Middleware/SecurityHeaders.php
// (hors exception du serveur Vite de développement). À resynchroniser si elle change.
const CONTENT_SECURITY_POLICY = [
    "default-src 'self'",
    "img-src 'self' data:",
    "style-src 'self'",
    "script-src 'self'",
    "font-src 'self'",
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
    "frame-ancestors 'none'",
].join('; ');

const page = (nom) => fileURLToPath(new URL(`./${nom}.html`, import.meta.url));

export default defineConfig({
    plugins: [vue()],
    build: {
        rollupOptions: {
            input: { index: page('index'), vis: page('vis'), maison: page('maison') },
        },
    },
    // La CSP n'est posée qu'en preview (build) : en dev, Vite injecte des styles en ligne.
    preview: {
        port: 4173,
        strictPort: true,
        headers: {
            'Content-Security-Policy': CONTENT_SECURITY_POLICY,
            'X-Content-Type-Options': 'nosniff',
            'X-Frame-Options': 'DENY',
            'Referrer-Policy': 'same-origin',
        },
    },
});

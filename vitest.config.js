import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

/*
 * Tests JavaScript (ADR 0010) : outil de développement uniquement, rien
 * n'entre dans le build. Fuseau forcé à Paris pour vérifier que les calculs
 * de demi-journées ne dépendent pas des changements d'heure (C-6).
 */
process.env.TZ = 'Europe/Paris';

export default defineConfig({
    plugins: [vue()],
    test: {
        include: ['tests/js/**/*.test.js'],
        environment: 'node',
    },
});

import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

/**
 * Batas ukuran chunk JS setelah minify (kB). Build gagal bila terlampaui, juga di CI (tests.yml menjalankan
 * npm run build), agar bundle tidak membengkak diam-diam. Naikkan batasnya hanya dengan alasan yang jelas.
 * - app: dimuat di setiap halaman (React, Inertia); kode halaman masuk ke chunk halamannya sendiri.
 * - export-finding-report: @react-pdf/renderer, dimuat lewat import() hanya saat membuat PDF laporan temuan.
 * - monitoring-grid: ag-grid, hanya di halaman Cartrack; daftarkan modul ag-grid yang dipakai saja.
 */
const CHUNK_BUDGETS_KB = {
    app: 400,
    'export-finding-report': 1300,
    'monitoring-grid': 1050,
};
const DEFAULT_CHUNK_BUDGET_KB = 500;

/** @returns {import('vite').Plugin} */
function chunkBudget() {
    let ssr = false;

    return {
        name: 'chunk-budget',
        apply: 'build',
        configResolved(config) {
            ssr = Boolean(config.build.ssr);
        },
        generateBundle(_options, bundle) {
            if (ssr) return;

            const over = Object.values(bundle)
                .filter((file) => file.type === 'chunk')
                .map((chunk) => ({
                    file: chunk.fileName,
                    // kB = 1000 byte, sama dengan angka yang dicetak Vite
                    size: Buffer.byteLength(chunk.code) / 1000,
                    budget: CHUNK_BUDGETS_KB[chunk.name] ?? DEFAULT_CHUNK_BUDGET_KB,
                }))
                .filter(({ size, budget }) => size > budget);

            if (over.length > 0) {
                this.error(
                    'Ukuran chunk melewati batas (CHUNK_BUDGETS_KB di vite.config.js):\n' +
                        over.map(({ file, size, budget }) => `  ${file}: ${size.toFixed(0)} kB > ${budget} kB`).join('\n') +
                        '\nPindahkan library besar ke import() dinamis atau impor bagian yang dipakai saja.',
                );
            }
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            ssr: 'resources/js/ssr.jsx',
            refresh: true,
        }),
        react(),
        tailwindcss(),
        chunkBudget(),
    ],
    build: {
        // Peringatan bawaan Vite diganti chunkBudget() yang punya batas per chunk
        chunkSizeWarningLimit: Math.max(DEFAULT_CHUNK_BUDGET_KB, ...Object.values(CHUNK_BUDGETS_KB)),
    },
    esbuild: {
        jsx: 'automatic',
    },
});

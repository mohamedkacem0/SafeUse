import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import path from 'path'

export default defineConfig({
  root: path.resolve(__dirname, 'frontend'),
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    allowedHosts: ['safeuse.onrender.com', 'safeuse-lkde.onrender.com'],
    proxy: {
      '/api': {
        // API_URL=http://localhost:8000 npm run dev  -> usa un backend local
        target: process.env.API_URL || 'https://safeuse-lkde.onrender.com',
        changeOrigin: true,
        rewrite: (path) => path.replace(/^\/api\/(.+)/, '?route=api/$1'),
      },
    },
  },
  build: {
    outDir: path.resolve(__dirname, 'dist'),
    emptyOutDir: true,
    chunkSizeWarningLimit: 1500, 
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (id.includes('node_modules')) {
            if (id.includes('react')) return 'vendor-react'
            if (id.includes('lodash')) return 'vendor-lodash'
            if (id.includes('axios')) return 'vendor-axios'
            return 'vendor' 
          }
        },
      },
    },
  },
})

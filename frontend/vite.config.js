import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

// https://vite.dev/config/
// NOTE: css.postcss is set to {} to prevent Vite from picking up the root-level
// postcss.config.js (which belongs to the Laravel backend, not the React frontend).
// Tailwind CSS v4 is handled via @tailwindcss/vite plugin — PostCSS is not needed.
export default defineConfig({
  plugins: [
    react(),
    tailwindcss(),
  ],
  css: {
    postcss: {},
  },
})

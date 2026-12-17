import en from './locales/en.json'

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  modules: ['@nuxtjs/tailwindcss', '@pinia/nuxt'],
  hooks: {
    'vite:extendConfig'(config, { isClient }) {
      // Let Nuxt warm the client after Nitro writes the development manifest.
      if (isClient && config.server?.warmup) {
        config.server.warmup.clientFiles = []
      }
    },
  },
  components: [
    { path: '~/components', pathPrefix: false },
  ],
  app: {
    head: {
      title: `${en.brand.salonName} — Phnom Penh Beauty Salon`,
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1, viewport-fit=cover' },
        {
          name: 'description',
          content: `Book beauty salon appointments and track your queue status at ${en.brand.salonName} in Phnom Penh, Cambodia.`,
        },
      ],
      link: [
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Noto+Sans+Khmer:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
        },
      ],
    },
  },
  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://127.0.0.1:8000/api',
    },
  },
})

import type { Config } from 'tailwindcss'

export default {
  content: [
    './components/**/*.{vue,js,ts}',
    './layouts/**/*.vue',
    './pages/**/*.vue',
    './composables/**/*.{js,ts}',
    './plugins/**/*.{js,ts}',
    './app.vue',
  ],
  theme: {
    extend: {
      colors: {
        salon: {
          primary: '#292524',
          accent: '#D97757',
          'accent-hover': '#C26344',
          bg: '#FAF8F5',
          surface: '#FFFFFF',
          border: '#E7E2DA',
          muted: '#64748B',
          success: '#16A34A',
          warning: '#D97706',
          info: '#2563EB',
          serving: '#7C3AED',
          danger: '#DC2626',
        },
      },
      fontFamily: {
        sans: ['"Plus Jakarta Sans"', '"Noto Sans Khmer"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        card: '14px',
      },
      boxShadow: {
        xs: '0 1px 2px 0 rgb(41 37 36 / 0.06)',
      },
      backdropBlur: {
        xs: '2px',
      },
    },
  },
  plugins: [],
} satisfies Config

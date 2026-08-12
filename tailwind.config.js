/** @type {import('tailwindcss').Config} */
export default {
  darkMode: ['class', '[data-theme="dark"]'],
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './resources/**/*.vue',
  ],
  theme: {
    screens: {
      'sm': '640px',
      'md': '768px',
      'lg': '1024px',
      'xl': '1280px',
      '2xl': '1536px',
    },
    extend: {
      colors: {
        bg: {
          base: 'var(--bg-base)',
          surface: 'var(--bg-surface)',
          elevated: 'var(--bg-elevated)',
          sidebar: 'var(--bg-sidebar)',
        },
        brand: {
          gold: 'var(--brand-gold)',
          'gold-hover': 'var(--brand-gold-hover)',
          navy: 'var(--brand-navy)',
        },
        kpi: {
          blue: { DEFAULT: 'var(--kpi-blue)', bg: 'var(--kpi-blue-bg)' },
          orange: { DEFAULT: 'var(--kpi-orange)', bg: 'var(--kpi-orange-bg)' },
          green: { DEFAULT: 'var(--kpi-green)', bg: 'var(--kpi-green-bg)' },
          purple: { DEFAULT: 'var(--kpi-purple)', bg: 'var(--kpi-purple-bg)' },
          amber: { DEFAULT: 'var(--kpi-amber)', bg: 'var(--kpi-amber-bg)' },
          red: { DEFAULT: 'var(--kpi-red)', bg: 'var(--kpi-red-bg)' },
        },
        content: {
          primary: 'var(--text-primary)',
          secondary: 'var(--text-secondary)',
          tertiary: 'var(--text-tertiary)',
          muted: 'var(--text-muted)',
        },
        border: {
          subtle: 'var(--border-subtle)',
          medium: 'var(--border-medium)',
        }
      },
      borderRadius: {
        'xs': 'var(--radius-xs)',
        'sm': 'var(--radius-sm)',
        'md': 'var(--radius-md)',
        'lg': 'var(--radius-lg)',
        'xl': 'var(--radius-xl)',
        '2xl': 'var(--radius-2xl)',
        'pill': 'var(--radius-pill)',
      },
      boxShadow: {
        'card': 'var(--shadow-card)',
        'dropdown': 'var(--shadow-dropdown)',
        'fab': 'var(--shadow-fab)',
      },
      fontFamily: {
        sans: ['Poppins', 'sans-serif'],
      }
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
    require('@tailwindcss/typography'),
  ],
}
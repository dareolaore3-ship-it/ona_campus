import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    // Badge tones built at runtime as `badge-{{ $model->get…Color() }}`, so they never appear literally.
    safelist: ['badge-primary', 'badge-success', 'badge-danger', 'badge-warning', 'badge-info', 'badge-secondary', 'badge-accent'],

    theme: {
        extend: {
            colors: {
                // Ona Campus identity: midnight navy ink, clean white surfaces, a confident
                // royal blue for action and a restrained brass accent used only for markers.
                primary: { 50: '#EEF3FF', 100: '#DCE6FF', 200: '#B9CCFF', 300: '#8AA9FF', 400: '#5A82FA', 500: '#3461F0', 600: '#2149D8', 700: '#1B3BB3', 800: '#192F86', 900: '#172966', 950: '#0E1A42' },
                // Brass: academic, warm, never a fill for large areas. 700 passes AA on white.
                accent: { 50: '#FFF9EB', 100: '#FEF0C7', 200: '#FCE08A', 300: '#F8CB4F', 400: '#EDB62E', 500: '#C9951A', 600: '#9E7312', 700: '#7A570F' },
                ink: { DEFAULT: '#0B1630', soft: '#25314B', muted: '#566179' },
                navy: { 700: '#16244A', 800: '#101C3B', 900: '#0B1630', 950: '#070F22' },
                paper: { DEFAULT: '#F5F7FB', deep: '#E9EEF6' },
                line: '#DFE5EE',
                'primary-soft': '#EEF3FF',
                'primary-hover': '#1B3BB3',
                secondary: { 50: '#F8FAFC', 100: '#F1F5F9', 200: '#E2E8F0', 400: '#94A3B8', 500: '#64748B', 600: '#475569', 700: '#334155', 800: '#1E293B', 900: '#0F172A' },
                success: { 50: '#ECFDF3', 100: '#D1FADF', 500: '#12B76A', 600: '#039855', 700: '#027A48' },
                danger: { 50: '#FEF3F2', 100: '#FEE4E2', 500: '#F04438', 600: '#D92D20', 700: '#B42318' },
                warning: { 50: '#FFFAEB', 100: '#FEF0C7', 500: '#F79009', 600: '#DC6803', 700: '#B54708' },
                info: { 50: '#EFF8FF', 100: '#D1E9FF', 500: '#2E90FA', 600: '#1570EF', 700: '#175CD3' },
                surface: '#FFFFFF',
                'surface-muted': '#F5F7FB',
                border: '#DFE5EE',
                'text-primary': '#0B1630',
                'text-secondary': '#25314B',
                'text-muted': '#566179',
            },
            fontFamily: {
                // Self-hosted variable fonts (SIL Open Font Licence) bundled by Vite from
                // @fontsource-variable packages: no third-party font CDN.
                sans: ['"Onest Variable"', 'ui-sans-serif', 'system-ui', '-apple-system', '"Segoe UI"', 'Roboto', 'Arial', 'sans-serif'],
                display: ['"Bricolage Grotesque Variable"', '"Onest Variable"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
        },
        boxShadow: {
            sm: '0 1px 2px rgba(11, 22, 48, 0.06)',
            DEFAULT: '0 1px 3px rgba(11, 22, 48, 0.08), 0 1px 2px rgba(11, 22, 48, 0.04)',
            md: '0 6px 16px -6px rgba(11, 22, 48, 0.14)',
            lg: '0 16px 32px -12px rgba(11, 22, 48, 0.18)',
            xl: '0 28px 56px -20px rgba(11, 22, 48, 0.28)',
            none: 'none',
            subtle: '0 1px 2px rgba(11, 22, 48, 0.05)',
            elevated: '0 16px 32px -12px rgba(11, 22, 48, 0.18)',
        },
    },

    plugins: [forms],
};

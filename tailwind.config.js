import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                // Ona Campus brand: deep "evergreen" primary with a sparing amber accent.
                primary: { 50: '#ECF7F4', 100: '#D3EEE7', 200: '#A7DCCF', 300: '#6FC3AE', 400: '#3AA58C', 500: '#1E8A72', 600: '#157160', 700: '#0F5C4F', 800: '#0C4A40', 900: '#093A33', 950: '#052520' },
                // Clay accent, drawn from terracotta and adire dye work; used sparingly for emphasis.
                accent: { 50: '#FBF1EC', 100: '#F6DED2', 200: '#EDBDA6', 300: '#E39C7C', 400: '#D9774F', 500: '#C4572E', 600: '#A8461F', 700: '#87381A' },
                ink: { DEFAULT: '#14201C', soft: '#2A3833', muted: '#5B6862' },
                paper: { DEFAULT: '#F6F4EE', deep: '#ECE8DE' },
                line: '#E3DED3',
                'primary-soft': '#ECF7F4',
                'primary-hover': '#0C4A40',
                secondary: { 50: '#F8FAFC', 100: '#F1F5F9', 200: '#E2E8F0', 400: '#94A3B8', 500: '#64748B', 600: '#475569', 700: '#334155', 800: '#1E293B', 900: '#0F172A' },
                success: { 50: '#F0FDF4', 100: '#DCFCE7', 500: '#22C55E', 600: '#16A34A', 700: '#15803D' },
                danger: { 50: '#FEF2F2', 100: '#FEE2E2', 500: '#EF4444', 600: '#DC2626', 700: '#B91C1C' },
                warning: { 50: '#FFFBEB', 100: '#FEF3C7', 500: '#F59E0B', 600: '#D97706', 700: '#B45309' },
                info: { 50: '#F0F9FF', 100: '#E0F2FE', 500: '#0EA5E9', 600: '#0284C7', 700: '#0369A1' },
                surface: '#FFFFFF',
                'surface-muted': '#F8FAFC',
                border: '#E2E8F0',
                'text-primary': '#0F172A',
                'text-secondary': '#475569',
                'text-muted': '#94A3B8',
            },
            fontFamily: {
                                // Self-hosted variable fonts (SIL Open Font Licence), bundled by Vite: no third-party font CDN.
                sans: ['"Instrument Sans Variable"', 'ui-sans-serif', 'system-ui', '-apple-system', '"Segoe UI"', 'Roboto', 'Arial', 'sans-serif'],
                display: ['"Fraunces Variable"', 'Georgia', 'Cambria', '"Times New Roman"', 'serif'],
            },
        },
        boxShadow: {
            sm: '0 1px 3px rgba(15, 23, 42, 0.10), 0 1px 2px rgba(15, 23, 42, 0.06)',
            lg: '0 10px 20px rgba(15, 23, 42, 0.10), 0 3px 6px rgba(15, 23, 42, 0.06)',
            xl: '0 20px 35px rgba(15, 23, 42, 0.12)',
            subtle: '0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04)',
            elevated: '0 12px 28px rgba(15, 23, 42, 0.10)',
        },
    },

    plugins: [forms],
};

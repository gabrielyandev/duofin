import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    future: {
        hoverOnlyWhenSupported: true,
    },

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Manrope', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                canvas: {
                    DEFAULT: '#F3F6FA',
                    subtle: '#EBF0F7',
                    card: '#FFFFFF',
                },
                cobalt: {
                    50: '#EFF6FF',
                    100: '#DBEAFE',
                    200: '#BFDBFE',
                    300: '#93C5FD',
                    400: '#60A5FA',
                    500: '#3B82F6',
                    600: '#2563EB',
                    700: '#1D4ED8',
                    800: '#1E40AF',
                    900: '#1E3A8A',
                },
                mint: {
                    50: '#ECFDF5',
                    100: '#D1FAE5',
                    200: '#A7F3D0',
                    500: '#10B981',
                    600: '#059669',
                    700: '#047857',
                },
                coral: {
                    50: '#FFF1F2',
                    100: '#FFE4E6',
                    200: '#FECDD3',
                    500: '#F43F5E',
                    600: '#E11D48',
                    700: '#BE123C',
                },
                amberfin: {
                    50: '#FFFBEB',
                    100: '#FEF3C7',
                    200: '#FDE68A',
                    500: '#F59E0B',
                    600: '#D97706',
                    700: '#B45309',
                },
                partner: {
                    a: '#2563EB',
                    b: '#0D9488',
                },
            },
            boxShadow: {
                'card': '0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -10px rgba(15, 23, 42, 0.07)',
                'card-hover': '0 4px 12px rgba(15, 23, 42, 0.05), 0 16px 32px -12px rgba(15, 23, 42, 0.11)',
                'popover': '0 12px 32px -6px rgba(15, 23, 42, 0.16), 0 2px 6px rgba(15, 23, 42, 0.06)',
                'modal': '0 24px 60px -12px rgba(15, 23, 42, 0.28), 0 4px 16px -4px rgba(15, 23, 42, 0.10)',
            },
        },
    },

    plugins: [forms],
};

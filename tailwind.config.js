import defaultTheme from 'tailwindcss/defaultTheme';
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
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                obsidian: {
                    DEFAULT: '#060606',
                    50: '#1D201D',
                    100: '#171917',
                    200: '#111211',
                    300: '#0B0C0B',
                    400: '#060606',
                },
                electric: {
                    DEFAULT: '#9EFF4D',
                    soft: '#B8FF78',
                    deep: '#6FE022',
                },
            },
            boxShadow: {
                'lime-sm': '0 0 18px rgba(158, 255, 77, 0.32)',
                'lime-md': '0 0 36px rgba(158, 255, 77, 0.34)',
                'lime-lg': '0 0 52px rgba(158, 255, 77, 0.45)',
            },
        },
    },

    plugins: [forms],
};

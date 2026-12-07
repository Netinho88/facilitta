const defaultTheme = require('tailwindcss/defaultTheme');

/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Nunito', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    DEFAULT: '#D92D20',
                    50: '#FEF2F2',
                    100: '#FEE2E2',
                    200: '#FECACA',
                    300: '#FCA5A5',
                    400: '#F87171',
                    500: '#EF4444',
                    600: '#D92D20',
                    700: '#B42318',
                    800: '#991B1B',
                    900: '#7F1D1D',
                },
                primary: {
                    DEFAULT: '#D92D20',
                    hover: '#B42318',
                    soft: '#FDECEC',
                },
                background: '#F7F7F8',
                surface: '#FFFFFF',
                border: '#E5E7EB',
                text: '#1F2937',
                muted: '#6B7280',
                success: '#15803D',
                warning: '#B45309',
                danger: '#B42318',
            },
        },
    },

    plugins: [require('@tailwindcss/forms')],
};

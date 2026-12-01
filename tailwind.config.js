import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const brandNavyScale = {
    50: '#EFF6FC',
    100: '#DCEAF7',
    200: '#B8D3EC',
    300: '#8DB5DC',
    400: '#5D91C4',
    500: '#3274A8',
    600: '#0B3B78',
    700: '#0B2C59',
    800: '#09244A',
    900: '#071B39',
    950: '#030B18',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                public: ['"DM Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    navy: '#0B3B78',
                    blue: '#004A99',
                    gold: '#FACC15',
                },
                indigo: brandNavyScale,
                purple: brandNavyScale,
                violet: brandNavyScale,
                blue: brandNavyScale,
                sky: brandNavyScale,
            },
        },
    },

    plugins: [forms],
};

import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"IBM Plex Sans"', 'Vazirmatn', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                brand: {
                    50: '#eef7f3', 100: '#d5ebe1', 200: '#aed8c6', 300: '#7dbea5', 400: '#4c9f83',
                    500: '#2c8268', 600: '#1d6a54', 700: '#185545', 800: '#154438', 900: '#0f332a', 950: '#08201a',
                },
                gold: {
                    50: '#fdf9ec', 100: '#f9efcb', 200: '#f2dd93', 300: '#eac75a', 400: '#e3b234',
                    500: '#cf9620', 600: '#a97317', 700: '#845516', 800: '#6c4418',
                },
                gray: {
                    50: '#f6f8f7', 100: '#eef1f0', 200: '#dfe5e2', 300: '#c5ceca', 400: '#93a09b',
                    500: '#5f6c67', 600: '#4c5853', 700: '#3a4541', 800: '#252e2b', 900: '#151c1a',
                },
            },
        },
    },

    plugins: [forms],
};

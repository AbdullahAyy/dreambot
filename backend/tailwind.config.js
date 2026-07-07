import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Nunito', ...defaultTheme.fontFamily.sans],
                heading: ['Syne', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Marka (accent) rengi her iki temada da sabit — sadece yüzey/metin
                // tokenleri (bkz. resources/css/app.css :root / .dark) tema ile değişir.
                brand: {
                    50: '#f4f2ff',
                    100: '#ebe6ff',
                    200: '#d9d0ff',
                    300: '#bfadff',
                    400: '#9b7dff',
                    500: '#7c5cfc',
                    600: '#6a45f5',
                    700: '#5935d1',
                    800: '#4729a8',
                    900: '#362080',
                },
            },
        },
    },

    plugins: [forms],
};

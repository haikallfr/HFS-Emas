import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            colors: {
                coal: {
                    900: '#111724',
                    950: '#080b12',
                },
                sand: {
                    50: '#f6f2e8',
                    100: '#e6dcc6',
                    200: '#c3b69b',
                },
            },
        },
    },

    plugins: [forms],
};

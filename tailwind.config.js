import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        // Mapping class warna MK / badge ditulis di enum PHP
        './app/Enums/**/*.php',
        './app/View/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Warna utama aplikasi
                primary: {
                    50: '#EEF2FF',
                    100: '#E0E7FF',
                    200: '#C7D2FE',
                    500: '#6366F1',
                    600: '#4F46E5',
                    700: '#4338CA',
                },
                // KHUSUS konten hasil AI
                ai: {
                    50: '#F0FDFA',
                    100: '#CCFBF1',
                    600: '#0D9488',
                    700: '#0F766E',
                },
                accent: {
                    100: '#FEF3C7',
                    500: '#F59E0B',
                },
                success: '#16A34A',
                warning: '#D97706',
                danger: '#DC2626',
                info: '#2563EB',
            },
            boxShadow: {
                soft: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)',
            },
        },
    },

    plugins: [forms],
};

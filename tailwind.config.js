import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const crust = { 50: '#F7E7DD', 100: '#F2D6C5', 200: '#EBBBA0', 300: '#E59B72', 400: '#F08A57', 500: '#D6612E', 600: '#C2491B', 700: '#9F3913', 800: '#7D2E11', 900: '#612511', 950: '#3B1608' };
const rust = { 50: '#F6E5E1', 100: '#EFD2CB', 200: '#E4B5AA', 300: '#D89180', 400: '#E27560', 500: '#BC4D3A', 600: '#A13A2A', 700: '#822E22', 800: '#68241C', 900: '#521E18', 950: '#300F0B' };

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
                sans: ['Albert Sans', ...defaultTheme.fontFamily.sans],
                display: ['Bricolage Grotesque', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: { xl: '0.5rem', '2xl': '0.625rem', '3xl': '0.75rem' },
            boxShadow: {
                sm: '0 1px 0 rgba(27,22,18,.04)',
                DEFAULT: '0 1px 2px rgba(27,22,18,.06)',
                md: '0 2px 8px -2px rgba(27,22,18,.08)',
                lg: '0 6px 18px -6px rgba(27,22,18,.12)',
                xl: '0 10px 28px -10px rgba(27,22,18,.16)',
                '2xl': '0 14px 36px -12px rgba(27,22,18,.2)',
            },
            colors: {
                gray: { 50: '#E7E0D5', 100: '#DDD5C8', 200: '#CEC4B4', 300: '#BBAE9B', 400: '#8C8174', 500: '#645B51', 600: '#4B443D', 700: '#36302A', 800: '#2A2521', 900: '#1B1612', 950: '#14110F' },
                indigo: crust,
                purple: rust,
                violet: rust,
                blue: crust,
                brand: crust,
            },
        },
    },

    plugins: [forms],
};

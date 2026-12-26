/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/**/*.blade.php', './resources/**/*.js'],
    theme: {
        extend: {
            colors: {
                slatebrand: '#1E293B',
                saffron: '#D97706',
            },
        },
    },
    plugins: [],
};

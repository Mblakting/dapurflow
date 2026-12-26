/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/**/*.blade.php', './resources/**/*.js', './config/**/*.php'],
    safelist: [
        'bg-amber-100', 'text-amber-800',
        'bg-sky-100', 'text-sky-800',
        'bg-violet-100', 'text-violet-800',
        'bg-emerald-100', 'text-emerald-800',
        'bg-red-100', 'text-red-800',
        'bg-slate-100', 'text-slate-800',
    ],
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

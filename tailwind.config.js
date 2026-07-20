import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: [
                    'Inter Variable',
                    'SF Pro Display',
                    '-apple-system',
                    'BlinkMacSystemFont',
                    '"Segoe UI"',
                    'Roboto',
                    '"Helvetica Neue"',
                    'Arial',
                    'sans-serif',
                    ...defaultTheme.fontFamily.sans,
                ],
                mono: [
                    'Berkeley Mono',
                    'ui-monospace',
                    'SF Mono',
                    'Menlo',
                    'monospace',
                    ...defaultTheme.fontFamily.mono,
                ],
            },
            colors: {
                // Primary brand color (Brand Indigo)
                brand: {
                    DEFAULT: '#5E6AD2',
                    hover:   '#828FFF',
                },
                // Accent interactive
                accent: '#7170FF',
                // Backgrounds – surface depth layers
                'app-bg':   '#08090A',
                'panel-bg': '#0F1011',
                'surface':  '#191A1B',
                'surface-elevated': '#28282C',
                // Text hierarchy
                'text-primary':   '#F7F8F8',
                'text-secondary': '#D0D6E0',
                'text-tertiary':  '#8A8F98',
                'text-muted':     '#62666D',
                // Borders
                'border-subtle':   'rgba(255,255,255,0.05)',
                'border-standard': 'rgba(255,255,255,0.08)',
                // Status / accent colors
                danger: {
                    DEFAULT: '#DE350B',
                    hover:   '#BF2600',
                },
                warning: '#FF991F',
                success: {
                    DEFAULT: '#10B981',
                    alt:     '#27A644',
                },
            },
            borderRadius: {
                sm:  '6px',
                md:  '8px',
                xl:  '12px',
                pill: '9999px',
            },
            fontWeight: {
                ui:          '510',
                'semi-bold': '590',
            },
        },
    },

    plugins: [forms],
};

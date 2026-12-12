import js from '@eslint/js';
import globals from 'globals';

export default [
    {
        ignores: ['vendor/**', 'node_modules/**', 'public/build/**', 'storage/**', 'bootstrap/cache/**'],
    },
    js.configs.recommended,
    {
        files: ['public/js/**/*.js', 'resources/js/**/*.js'],
        languageOptions: {
            ecmaVersion: 2022,
            sourceType: 'script',
            globals: {
                ...globals.browser,
                bootstrap: 'readonly',
                QRCode: 'readonly',
                Html5Qrcode: 'readonly',
                Swal: 'readonly',
                Chart: 'readonly',
                axios: 'readonly',
            },
        },
        rules: {
            complexity: ['warn', 10],
            'max-lines-per-function': ['warn', { max: 60, skipBlankLines: true, skipComments: true }],
            'no-console': 'warn',
            eqeqeq: 'warn',
        },
    },
    {
        files: ['resources/js/**/*.js', 'vite.config.js', 'eslint.config.js'],
        languageOptions: { sourceType: 'module', globals: { ...globals.node, ...globals.browser } },
    },
];

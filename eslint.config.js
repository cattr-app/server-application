const globals = require('globals');
const pluginVue = require('eslint-plugin-vue');

module.exports = [
    {
        ignores: ['resources/frontend/generated/**'],
    },
    ...pluginVue.configs['flat/vue2-essential'],
    {
        files: ['**/*.js', '**/*.vue'],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: {
                ...globals.node,
                ...globals.browser,
            },
        },
        rules: {
            'no-undef': 'error',
            'no-debugger': process.env.NODE_ENV === 'production' ? 'error' : 'off',
        },
    },
    {
        files: ['**/*.vue'],
        rules: {
            'no-unassigned-vars': 'error',
            'vue/multi-word-component-names': 'off',
            'vue/attributes-order': [
                'error',
                {
                    order: [
                        'DEFINITION',
                        'LIST_RENDERING',
                        'CONDITIONALS',
                        'RENDER_MODIFIERS',
                        'GLOBAL',
                        'UNIQUE',
                        'TWO_WAY_BINDING',
                        'OTHER_DIRECTIVES',
                        'OTHER_ATTR',
                        'EVENTS',
                        'CONTENT',
                    ],
                },
            ],
        },
    },
];

/* eslint-disable @stylistic/quote-props */
import eslintReact from '@eslint-react/eslint-plugin';
import js from '@eslint/js';
import stylistic from '@stylistic/eslint-plugin';
import {defineConfig} from 'eslint/config';
import reactHooks from 'eslint-plugin-react-hooks';
import globals from 'globals';
import ts from 'typescript-eslint';

const esGlobal = globals.es2024;

export default defineConfig([
    {
        ignores: [
            '.mariadb/**',
            '.wordpress/**',
            'assets/**',
            'CurtainCall/**',
            'dev/**',
            'docker/**',
            'languages/**',
            'node_modules/**',
            'public/**',
            'stubs/**',
            'tests/php/**',
            'vendor/**',
            'views/**',
        ],
    },
    js.configs.recommended,
    ...ts.configs.recommended,
    {
        files: ['**/*.{ts,tsx,mts,cts,js,jsx,mjs,cjs}'],
        languageOptions: {
            parser: ts.parser,
            parserOptions: {
                ecmaFeatures: {
                    jsx: true,
                },
                projectService: true,
                tsconfigRootDir: import.meta.dirname,
            },
            globals: {
                ...esGlobal,
                ...globals.browser,
            },
            sourceType: 'module',
        },
        plugins: {
            '@stylistic': stylistic,
        },
        rules: {
            '@stylistic/arrow-parens': ['error', 'as-needed', {
                requireForBlockBody: true,
            }],
            '@stylistic/arrow-spacing': ['error', {
                before: true,
                after: true,
            }],
            '@stylistic/block-spacing': ['error', 'never'],
            '@stylistic/brace-style': ['error', '1tbs', {
                allowSingleLine: false,
            }],
            '@stylistic/comma-dangle': ['error', {
                arrays: 'always-multiline',
                enums: 'always-multiline',
                exports: 'always-multiline',
                functions: 'only-multiline',
                imports: 'always-multiline',
                objects: 'always-multiline',
                tuples: 'always-multiline',
            }],
            '@stylistic/comma-spacing': ['error', {
                before: false,
                after: true,
            }],
            '@stylistic/comma-style': ['error', 'last'],
            '@stylistic/computed-property-spacing': ['error', 'never'],
            '@stylistic/dot-location': ['error', 'property'],
            '@stylistic/eol-last': ['error', 'always'],
            '@stylistic/function-call-spacing': ['error', 'never'],
            '@stylistic/generator-star-spacing': ['error', {
                before: true,
                after: false,
            }],
            '@stylistic/indent': ['warn', 4, {
                SwitchCase: 1,
            }],
            '@stylistic/jsx-quotes': ['error', 'prefer-double'],
            '@stylistic/key-spacing': ['error', {
                beforeColon: false,
                afterColon: true,
            }],
            '@stylistic/keyword-spacing': ['error', {
                before: true,
                after: true,
            }],
            '@stylistic/linebreak-style': ['error', 'unix'],
            '@stylistic/lines-between-class-members': ['error', {
                enforce: [
                    {blankLine: 'always', prev: 'field', next: 'method'},
                    {blankLine: 'always', prev: 'method', next: 'method'},
                ],
            }],
            '@stylistic/list-style': ['error', {
                singleLine: {
                    spacing: 'never',
                },
                overrides: {
                    '{}': {
                        singleLine: {
                            spacing: 'never',
                        },
                    },
                    'ArrayPattern': {
                        singleLine: {
                            maxItems: 3,
                        },
                    },
                },
            }],
            '@stylistic/max-len': ['error', 120, {
                ignorePattern: '^import',
                ignoreUrls: true,
            }],
            '@stylistic/max-statements-per-line': ['error', {
                max: 1,
            }],
            '@stylistic/member-delimiter-style': ['error', {
                'multiline': {
                    'delimiter': 'semi',
                    'requireLast': true,
                },
                'singleline': {
                    'delimiter': 'semi',
                    'requireLast': false,
                },
                'multilineDetection': 'brackets',
            }],
            '@stylistic/multiline-ternary': ['error', 'always-multiline'],
            '@stylistic/new-parens': ['error', 'always'],
            '@stylistic/no-extra-semi': 'error',
            '@stylistic/no-floating-decimal': 'error',
            '@stylistic/no-mixed-spaces-and-tabs': 'error',
            '@stylistic/no-multi-spaces': 'error',
            '@stylistic/no-multiple-empty-lines': ['error', {
                max: 2,
                maxEOF: 1,
                maxBOF: 0,
            }],
            '@stylistic/no-trailing-spaces': 'error',
            '@stylistic/no-whitespace-before-property': 'error',
            '@stylistic/one-var-declaration-per-line': ['error', 'always'],
            '@stylistic/operator-linebreak': ['error', 'after', {
                overrides: {
                    '?': 'before',
                    ':': 'before',
                },
            }],
            '@stylistic/padded-blocks': ['error', 'never'],
            '@stylistic/quote-props': ['error', 'as-needed'],
            '@stylistic/quotes': ['error', 'single', {
                avoidEscape: true,
                allowTemplateLiterals: 'never',
            }],
            '@stylistic/rest-spread-spacing': ['error', 'never'],
            '@stylistic/semi': ['error', 'always'],
            '@stylistic/semi-spacing': ['error', {
                before: false,
                after: true,
            }],
            '@stylistic/space-before-blocks': ['error', 'always'],
            '@stylistic/space-before-function-paren': ['error', {
                anonymous: 'never',
                named: 'never',
                asyncArrow: 'always',
            }],
            '@stylistic/space-in-parens': ['error', 'never'],
            '@stylistic/space-infix-ops': ['error', {
                int32Hint: true,
            }],
            '@stylistic/space-unary-ops': ['error', {
                words: true,
                nonwords: false,
            }],
            '@stylistic/switch-colon-spacing': ['error', {
                before: false,
                after: true,
            }],
            '@stylistic/template-curly-spacing': ['error', 'never'],
            '@stylistic/template-tag-spacing': ['error', 'never'],
            '@stylistic/wrap-iife': ['error', 'inside'],
            '@stylistic/yield-star-spacing': ['error', {
                before: true,
                after: false,
            }],
            '@stylistic/type-annotation-spacing': ['error', {
                before: true,
                after: true,
                overrides: {
                    colon: {
                        before: false,
                        after: true,
                    },
                },
            }],
            '@stylistic/jsx-closing-bracket-location': ['error', 'line-aligned'],
            '@stylistic/jsx-closing-tag-location': 'error',
            '@stylistic/jsx-curly-brace-presence': ['error', 'never'],
            '@stylistic/jsx-curly-newline': ['error', 'consistent'],
            '@stylistic/jsx-curly-spacing': ['error', 'never'],
            '@stylistic/jsx-equals-spacing': ['error', 'never'],
            '@stylistic/jsx-first-prop-new-line': ['error', 'multiline'],
            '@stylistic/jsx-function-call-newline': ['error', 'multiline'],
            '@stylistic/jsx-indent-props': ['error', 4],
            '@stylistic/jsx-max-props-per-line': ['error', {
                maximum: {
                    single: 2,
                    multi: 1,
                },
            }],
            '@stylistic/jsx-pascal-case': ['error', {
                allowAllCaps: true,
            }],
            '@stylistic/jsx-self-closing-comp': ['error', {
                component: true,
                html: true,
            }],
            '@stylistic/jsx-tag-spacing': ['error', {
                closingSlash: 'never',
                beforeSelfClosing: 'always',
                afterOpening: 'never',
                beforeClosing: 'never',
            }],
            '@stylistic/jsx-wrap-multilines': ['error', {
                declaration: 'parens-new-line',
            }],
            '@typescript-eslint/consistent-type-definitions': 'off',
            '@typescript-eslint/no-explicit-any': 'off',
            '@typescript-eslint/no-inferrable-types': 'off',
            'curly': ['error', 'all'],
            'eqeqeq': ['error', 'always'],
            'no-console': ['warn', {
                allow: [
                    'warn',
                    'error',
                ],
            }],
        },
    },
    {
        files: [
            'resources/js/**/*.{ts,tsx}',
            'tests/js/**/*.{ts,tsx}',
        ],
        extends: [
            eslintReact.configs['recommended-typescript'],
            reactHooks.configs.flat.recommended,
        ],
    },
    {
        files: [
            'resources/js/**/*.tsx',
            'tests/js/**/*.tsx',
        ],
        rules: {
            '@stylistic/multiline-ternary': 'off',
        },
    },
    {
        files: ['tests/js/**/*.{ts,tsx}'],
        languageOptions: {
            globals: {
                ...esGlobal,
                ...globals.browser,
                ...globals.jest,
            },
        },
    },
    {
        files: ['*.d.ts', '**/*.d.ts'],
        rules: {
            '@typescript-eslint/consistent-type-definitions': 'off',
            '@typescript-eslint/no-unused-vars': 'off',
            '@typescript-eslint/no-empty-object-type': 'off',
        },
    },
    {
        files: [
            '*.config.{js,ts,mjs,cjs,mts,cts}',
            'scripts/**/*.ts',
        ],
        languageOptions: {
            globals: {
                ...esGlobal,
                ...globals.node,
            },
        },
        rules: {
            '@typescript-eslint/consistent-type-definitions': 'off',
            '@typescript-eslint/no-require-imports': 'off',
            '@typescript-eslint/no-var-requires': 'off',
        },
    },
]);

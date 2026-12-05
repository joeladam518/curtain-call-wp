import type {Config} from 'jest';

const config: Config = {
    testEnvironment: 'jsdom',
    testMatch: ['<rootDir>/tests/js/**/*.test.{ts,tsx}'],
    setupFilesAfterEnv: ['<rootDir>/tests/js/setup.ts'],
    moduleNameMapper: {
        '^@js/(.*)$': '<rootDir>/resources/js/$1',
        '\\.(css|scss|less)$': '<rootDir>/tests/js/__mocks__/styleMock.ts',
    },
    transform: {
        '^.+\\.(t|j)sx?$': [
            '@swc/jest',
            {
                jsc: {
                    parser: {
                        syntax: 'typescript',
                        tsx: true,
                    },
                    transform: {
                        react: {
                            runtime: 'automatic',
                        },
                    },
                },
            },
        ],
    },
    transformIgnorePatterns: [
        'node_modules/(?!(@wordpress|date-fns|@maskito)/)',
    ],
    clearMocks: true,
    watchman: false,
};

export default config;

---
trigger: glob
description: "TypeScript, React (@wordpress/element), ESLint stylistic rules, and Node 26 TypeScript build/config script conventions."
globs: "**/resources/js/**/*.ts, **/resources/js/**/*.tsx, **/eslint.config.js, **/eslint.config.ts, **/webpack.config.ts, **/rollup.config.ts, **/tsconfig*.json, **/package.json"
paths:
  - "resources/js/**/*.ts"
  - "resources/js/**/*.tsx"
  - "eslint.config.js"
  - "eslint.config.ts"
  - "webpack.config.ts"
  - "rollup.config.ts"
  - "tsconfig*.json"
  - "package.json"
---

# TypeScript & React rules

## Language & typing

- Prefer **TypeScript over JavaScript** everywhere, including build scripts and tooling configs (run natively on Node 26+).
- Avoid `any` and type casting (`as Foo`) wherever possible; prefer explicit interfaces/types, type guards, and narrowed union types.
- Keep `tsconfig.web.json` (browser/editor code) and `tsconfig.node.json` (Node build/config scripts) cleanly separated. Run `npm run typecheck` before finishing JS/TS work.

## Formatting & linting

- **4 spaces** indentation — never tabs.
- Single quotes for JS/TS strings, double quotes for JSX attributes, semicolons always, 120-character max line length, `1tbs` braces (`curly: all`), trailing commas on multiline structures, no spaces inside `{...}` or `[...]`.
- Follow the repo's ESLint config (`@stylistic/eslint-plugin`, `typescript-eslint`, React + React Hooks — modeled on `joelhakerdotcom`). Run `npm run lint` to verify.
- Do not leave `console.log` calls in committed code (`console.warn` / `console.error` are allowed when appropriate).

## WordPress React & packages

- Use `@wordpress/*` packages (`@wordpress/element`, `@wordpress/components`, `@wordpress/data`, `@wordpress/api-fetch`, `@wordpress/i18n`, `@wordpress/plugins`, `@wordpress/editor`) so WordPress externalizes them cleanly instead of bundling duplicate copies of React.
- Wrap user-visible strings with `__('...', 'curtain-call-wp')` from `@wordpress/i18n`.
- Never edit compiled files under `plugin/assets/` directly — edit source files under `resources/` and rebuild (`npm run dev` or `npm run build`).

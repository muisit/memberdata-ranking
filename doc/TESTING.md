# Testing

This document describes how to run the test suites of this project. The test
suites are maintained for the Team Tester (MEMTest); keep them green.

## Front-end (Vue/TypeScript)

The front-end uses [Vitest](https://vitest.dev). Test files live in `vue/tests/`
and use the `*.spec.ts` naming convention. They are run inside a `node:24`
Docker container so no local Node version is required:

```bash
cd vue
docker run --rm -v "$PWD:/app" -w /app node:24 \
    sh -c "npm ci --no-audit --no-fund --frozen-lockfile && npm run test:unit -- --run"
```

Notes:

- `npm ci` uses `--frozen-lockfile`: update dependencies via `npm` in the
  container and commit the updated `package-lock.json` explicitly.
- Tests use the jsdom environment (see `vitest.config.ts`). The current tests
  cover `vue/src/lib/` helpers only.

## Back-end (PHP)

This repository has no composer setup yet, so there is **no PHP test suite**.
WordPress-coupled classes would require a WordPress test harness before they
can be tested. If a composer/PHPUnit setup is added later, follow the setup
documented in the `memberdata` repository (`doc/TESTING.md`).

## Conventions

- Only test application code, features and business rules. Do not write tests
  for deployment scripts, migrations, factories or other infrastructure.
- Stay away from mocks, reflection, prototype adjustments and private-method
  testing wherever possible.
- Keep the suites small and happy-flow oriented: this is a basic suite, not a
  coverage exercise.
- Add brief comments in test files explaining what is tested and suggestions
  for further extension, directed at the Team Tester.

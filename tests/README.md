# Tests

## PHP

From the repository root:

```bash
composer install
composer test
```

PHPUnit 10 uses the `tests` SQLite in-memory connection from
[`Database.php`](../app/Config/Database.php) and application migrations. Do not
point that connection at real data. Provider contract tests inject an HTTP client;
they never need real credentials or paid inference.

Run focused cases with:

```bash
vendor/bin/phpunit --no-coverage tests/unit/ChatServiceTest.php tests/unit/LLMProvidersTest.php
```

Optional coverage requires Xdebug or PCOV; normal tests do not:

```bash
XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-text
```

## Browser and HTTP journeys

Install Node.js 22+ and the browser tooling:

```bash
npm ci
npx playwright install chromium
composer test:all
```

`npm run test:browser` runs only the browser suite. The Playwright web server
wrapper creates its own temporary database and session directory, applies
migrations, and seeds a synthetic administrator. It does not read or modify the
application database. A dedicated loopback port is used; an occupied port fails
the run instead of reusing an unrelated server.

Browser tests run serially because the guest quota is per IP. Each test has a
fresh browser context. Synthetic data is discarded when the wrapper stops.
Failure screenshots/traces are written to `test-results/`; do not commit them.

Covered journeys include:

- Invalid and valid authentication, logout, and persisted guest-history transfer.
- Guest quota rejection, missing CSRF tokens, provider errors, history, and export.
- Conversation ownership and New Chat separation.
- Sanitized Markdown rendering using hostile test markup, without live models.
- Initial administrator password change, authorization, and persisted settings.

These are application tests, not model benchmarks. Real OpenRouter/Hugging Face
credentials, a running Ollama daemon, browser model execution/downloads, Apple
Metal, alternate databases, and non-Chromium browsers require separate verification.

CI runs the PHP suite across 8.2-8.5 and browser tests with Chromium. Inspect the
workflow result for the release commit rather than assuming all platforms passed
because a local run passed.

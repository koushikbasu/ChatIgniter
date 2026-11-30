import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/browser',
    testMatch: '**/*.spec.mjs',
    fullyParallel: false,
    workers: 1,
    forbidOnly: Boolean(process.env.CI),
    retries: 0,
    timeout: 45000,
    expect: { timeout: 10000 },
    use: {
        baseURL: 'http://127.0.0.1:8082',
        browserName: 'chromium',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    webServer: {
        command: 'node tests/browser/server.mjs',
        url: 'http://127.0.0.1:8082',
        reuseExistingServer: false,
        timeout: 60000,
    },
});

import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: true,
    reporter: [['list']],
    use: {
        baseURL: 'http://localhost:8000',
        channel: 'chrome',
        viewport: { width: 360, height: 800 },
    },
    webServer: {
        command: 'php artisan serve --host=localhost --port=8000',
        url: 'http://localhost:8000/up',
        reuseExistingServer: true,
        timeout: 120_000,
    },
});

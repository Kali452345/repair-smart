import { defineConfig, devices } from '@playwright/test';

const port = 8011;
const url = `http://127.0.0.1:${port}`;
const database = process.env.DB_TEST_DATABASE ?? 'repair_smart_test';

const serverEnv = Object.fromEntries(
    Object.entries(process.env).filter(([, value]) => value !== undefined),
) as Record<string, string>;

export default defineConfig({
    testDir: 'tests/e2e',
    testMatch: ['**/mobile-webkit.spec.ts', '**/mobile-adaptation.spec.ts', '**/guided-intake.spec.ts', '**/technician-handoff.spec.ts'],
    fullyParallel: false,
    workers: 1,
    timeout: 180_000,
    expect: { timeout: 20_000 },
    reporter: [['list']],
    use: {
        baseURL: url,
        viewport: { width: 390, height: 844 },
    },
    projects: [
        {
            name: 'webkit',
            use: {
                ...devices['iPhone 13'],
                browserName: 'webkit',
            },
        },
    ],
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${port}`,
        url: `${url}/up`,
        env: {
            ...serverEnv,
            APP_ENV: 'local',
            APP_URL: url,
            DB_DATABASE: database,
            LOGIN_RATE_LIMIT: '1000',
            COUNTER_RATE_LIMIT_SESSION: '10000',
            COUNTER_RATE_LIMIT_BOOTSTRAP: '10000',
            COUNTER_RATE_LIMIT_CHANGES: '10000',
            COUNTER_RATE_LIMIT_REPAIR: '10000',
            COUNTER_RATE_LIMIT_TRACKING_LINK: '10000',
            COUNTER_RATE_LIMIT_LOOKUP: '10000',
            COUNTER_RATE_LIMIT_CONFIG: '10000',
            COUNTER_RATE_LIMIT_COMMANDS: '10000',
        },
        reuseExistingServer: false,
        timeout: 180_000,
    },
});

import { defineConfig } from '@playwright/test';

const e2ePort = 8010;
const e2eUrl = `http://127.0.0.1:${e2ePort}`;
const e2eDatabase = process.env.DB_TEST_DATABASE ?? 'repair_smart_test';

const serverEnv = Object.fromEntries(
    Object.entries(process.env).filter(([, value]) => value !== undefined),
) as Record<string, string>;

export default defineConfig({
    testDir: 'tests/e2e',
    testIgnore: '**/mobile-webkit.spec.ts',
    fullyParallel: false,
    workers: 1,
    timeout: 120_000,
    expect: { timeout: 15_000 },
    reporter: [['list']],
    use: {
        baseURL: e2eUrl,
        channel: 'chrome',
        viewport: { width: 360, height: 800 },
        permissions: ['clipboard-read', 'clipboard-write'],
    },
    webServer: {
        command: `php artisan serve --host=127.0.0.1 --port=${e2ePort}`,
        url: `${e2eUrl}/up`,
        env: {
            ...serverEnv,
            APP_ENV: 'local',
            APP_URL: e2eUrl,
            DB_DATABASE: e2eDatabase,
            SMS_DELIVERY_ENABLED: 'false',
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

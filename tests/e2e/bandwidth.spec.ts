import { createHash } from 'node:crypto';
import { mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { expect, test, type Page, type Request } from '@playwright/test';

test.skip(!process.env.COUNTER_BANDWIDTH, 'Set COUNTER_BANDWIDTH=1 to run the bandwidth measurement.');

interface E2eFixtures {
    password: string;
    shop: string;
    alpha_main: string;
    owner: string;
}

interface ReleaseDescriptorLike {
    release: string;
    shell_url: string;
    api_version: string;
    assets: Array<{ url: string; bytes: number; sha256: string; type: string }>;
    total_bytes: number;
}

interface SizeEntry {
    url: string;
    path: string;
    method: string;
    resourceType: string;
    status: number | null;
    fromServiceWorker: boolean;
    requestBodySize: number;
    requestRawBodyBytes: number;
    requestGzipBodyBytes: number;
    responseBodySize: number;
    requestHeadersSize: number;
    responseHeadersSize: number;
    rawBodyBytes: number;
    gzipBodyBytes: number;
    contentEncoding: string | null;
}

const fixtures = JSON.parse(
    readFileSync('storage/framework/testing/e2e-fixtures.json', 'utf8'),
) as E2eFixtures;

function startCapture(page: Page): () => Promise<SizeEntry[]> {
    const pending: Array<Promise<SizeEntry>> = [];
    const onFinished = (request: Request): void => {
        pending.push((async () => {
            const response = await request.response().catch(() => null);
            const sizes = await request.sizes().catch(() => ({
                requestBodySize: 0,
                requestHeadersSize: 0,
                responseBodySize: 0,
                responseHeadersSize: 0,
            }));
            const requestBody = request.postDataBuffer();
            let body: Uint8Array = new Uint8Array();

            if (response) {
                try {
                    body = await response.body();
                } catch {
                    body = Buffer.alloc(0);
                }
            }

            const url = new URL(request.url());

            return {
                url: request.url(),
                path: url.pathname,
                method: request.method(),
                resourceType: request.resourceType(),
                status: response?.status() ?? null,
                fromServiceWorker: response?.fromServiceWorker() ?? false,
                requestBodySize: sizes.requestBodySize,
                requestRawBodyBytes: requestBody?.byteLength ?? 0,
                requestGzipBodyBytes: requestBody && requestBody.byteLength > 0
                    ? gzipSync(requestBody, { level: 9 }).byteLength
                    : 0,
                responseBodySize: sizes.responseBodySize,
                requestHeadersSize: sizes.requestHeadersSize,
                responseHeadersSize: sizes.responseHeadersSize,
                rawBodyBytes: body.byteLength,
                gzipBodyBytes: body.byteLength > 0 ? gzipSync(body, { level: 9 }).byteLength : 0,
                contentEncoding: response?.headers()['content-encoding'] ?? null,
            };
        })());
    };

    const owner = page.context();
    owner.on('requestfinished', onFinished);

    return async () => {
        owner.off('requestfinished', onFinished);

        return Promise.all(pending);
    };
}

function uniqueByUrl(entries: SizeEntry[]): SizeEntry[] {
    const seen = new Set<string>();

    return entries.filter((entry) => {
        const key = `${entry.method} ${entry.url}`;

        if (seen.has(key)) {
            return false;
        }

        seen.add(key);

        return true;
    });
}

function sum(
    entries: SizeEntry[],
    key: 'rawBodyBytes'
        | 'gzipBodyBytes'
        | 'requestRawBodyBytes'
        | 'requestGzipBodyBytes'
        | 'requestHeadersSize'
        | 'responseHeadersSize',
): number {
    return entries.reduce((total, entry) => total + entry[key], 0);
}

/** Service-worker/cache hits are reported by Playwright as negative sizes. */
function networkBody(entries: SizeEntry[]): number {
    return entries.reduce((total, entry) => total + Math.max(0, entry.responseBodySize), 0);
}

function isCounterAsset(entry: SizeEntry): boolean {
    return entry.path.startsWith('/build/assets/')
        && (entry.path.endsWith('.js') || entry.path.endsWith('.css'));
}

function successfulUpdateDescriptor(): { descriptor: ReleaseDescriptorLike; newAssetUrl: string } {
    const current = JSON.parse(readFileSync('public/build/counter-release.json', 'utf8')) as ReleaseDescriptorLike;
    const publicCss = readdirSync('public/build/assets').find((file) => file.startsWith('public-') && file.endsWith('.css'));

    if (! publicCss) {
        throw new Error('The build is missing a public CSS asset.');
    }

    const contents = readFileSync(`public/build/assets/${publicCss}`);

    return {
        newAssetUrl: `/build/assets/${publicCss}`,
        descriptor: {
            ...current,
            release: `sha256-${createHash('sha256').update('bandwidth-update').digest('hex')}`,
            assets: [
                ...current.assets,
                {
                    url: `/build/assets/${publicCss}`,
                    bytes: contents.byteLength,
                    sha256: createHash('sha256').update(contents).digest('hex'),
                    type: 'style',
                },
            ],
            total_bytes: current.total_bytes + contents.byteLength,
        },
    };
}

async function triggerReleaseCheck(page: Page): Promise<void> {
    await page.evaluate(() => {
        const key = 'repair-smart.counter.release-check';
        const state = JSON.parse(localStorage.getItem(key) ?? '{}');
        state.checkedAt = 0;
        delete state.promptedRelease;
        delete state.dismissedRelease;
        localStorage.setItem(key, JSON.stringify(state));
    });
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
}

async function signIn(page: Page, email: string): Promise<void> {
    await page.goto('/login');
    await page.fill('#email', email);
    await page.fill('#password', fixtures.password);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL('**/account');
}

async function waitForCounter(page: Page): Promise<void> {
    await page.waitForSelector('#counter-root[data-state="ready"]');
}

async function selectAlphaMain(page: Page): Promise<void> {
    await page.selectOption('[data-counter-branch]', { label: 'Alpha Main' });
    await page.waitForFunction(() => {
        const ready = document.querySelector('#counter-root')?.getAttribute('data-state') === 'ready';
        const scope = document.querySelector('[data-counter-scope]')?.textContent ?? '';

        return ready && scope.includes('Alpha Main');
    });
}

test('measure the counter bandwidth budget', async ({ browser, page, context }) => {
    test.setTimeout(180_000);

    const release = JSON.parse(readFileSync('public/build/counter-release.json', 'utf8')) as ReleaseDescriptorLike;
    const report: Record<string, unknown> = {
        measuredAt: new Date().toISOString(),
        buildRelease: release.release,
        buildAssets: release.assets,
        buildTotalBytes: release.total_bytes,
    };

    // Cold first setup: fresh context, no HTTP cache or service worker.
    const coldContext = await browser.newContext({ viewport: { width: 360, height: 800 } });
    const coldPage = await coldContext.newPage();
    const stopCold = startCapture(coldPage);
    await coldPage.goto('/counter');
    await coldPage.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(coldPage.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });
    const coldEntries = await stopCold();
    const coldUnique = uniqueByUrl(coldEntries);
    const coldCore = coldUnique.filter((entry) => entry.path === '/counter' || isCounterAsset(entry));
    const coldShell = coldUnique.filter((entry) => entry.path === '/counter');
    const coldAssets = coldUnique.filter(isCounterAsset);
    const coldMeta = coldUnique.filter((entry) => entry.path === '/counter/sw.js'
        || entry.path === '/build/counter-release.json'
        || entry.path === '/counter/manifest.webmanifest');
    const coldSession = coldUnique.filter((entry) => entry.path.startsWith('/api/counter/v1/'));

    report.cold = {
        coreRaw: sum(coldCore, 'rawBodyBytes'),
        coreGzip: sum(coldCore, 'gzipBodyBytes'),
        coreNetworkBody: networkBody(coldCore),
        shellRaw: sum(coldShell, 'rawBodyBytes'),
        shellGzip: sum(coldShell, 'gzipBodyBytes'),
        assetsRaw: sum(coldAssets, 'rawBodyBytes'),
        assetsGzip: sum(coldAssets, 'gzipBodyBytes'),
        metaRaw: sum(coldMeta, 'rawBodyBytes'),
        metaGzip: sum(coldMeta, 'gzipBodyBytes'),
        sessionRaw: sum(coldSession, 'rawBodyBytes'),
        sessionGzip: sum(coldSession, 'gzipBodyBytes'),
        coreUrls: coldCore.map((entry) => entry.path).sort(),
        requestHeaders: sum(coldEntries, 'requestHeadersSize'),
        responseHeaders: sum(coldEntries, 'responseHeadersSize'),
        contentEncodings: [...new Set(coldEntries.map((entry) => entry.contentEncoding).filter(Boolean))],
    };

    // Warm start with the service worker cache intact.
    const stopWarm = startCapture(coldPage);
    await coldPage.reload();
    await coldPage.waitForSelector('#counter-root[data-state="unauthenticated"]');
    await expect(coldPage.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });
    const warmEntries = await stopWarm();
    const warmStatic = warmEntries.filter((entry) => entry.path === '/counter' || isCounterAsset(entry));

    report.warm = {
        staticNetworkBody: networkBody(warmStatic),
        staticEntries: warmStatic.map((entry) => ({
            path: entry.path,
            fromServiceWorker: entry.fromServiceWorker,
            networkBody: Math.max(0, entry.responseBodySize),
            rawBody: entry.rawBodyBytes,
        })),
        allNetworkBody: networkBody(warmEntries),
    };

    await coldContext.close();

    // Signed-in counter phases use the standard E2E page.
    await signIn(page, fixtures.owner);
    const stopBootstrap = startCapture(page);
    await page.goto('/counter');
    await waitForCounter(page);
    await selectAlphaMain(page);
    await expect(page.locator('[data-storage-status]')).toContainText('Device storage ready');
    await expect(page.locator('[data-offline-status]')).toContainText('Offline ready', { timeout: 30_000 });
    const bootstrapEntries = await stopBootstrap();
    const bootstrap = uniqueByUrl(bootstrapEntries).filter((entry) => entry.path.endsWith('/bootstrap'));

    report.bootstrap = {
        raw: sum(bootstrap, 'rawBodyBytes'),
        gzip: sum(bootstrap, 'gzipBodyBytes'),
        networkBody: networkBody(bootstrap),
        status: bootstrap.map((entry) => entry.status),
    };

    // One intake command.
    const stopIntake = startCapture(page);
    await page.locator('[data-counter-new-intake]').click();
    await expect(page.locator('[data-intake-form]')).toBeVisible();
    await page.fill('[name="customer_name"]', 'Bandwidth Customer');
    await page.fill('[name="customer_phone"]', '');
    await page.fill('[name="device_type"]', 'phone');
    await page.fill('[name="device_brand"]', 'Example');
    await page.fill('[name="device_model"]', 'Bandwidth Demo');
    await page.fill('[name="complaint"]', 'Will not charge');
    await page.locator('[data-intake-submit]').click();
    await expect(page.locator('[data-detail-notice]')).toContainText(/Repair RS-\d+ saved/);
    await expect(page.locator('[data-detail-get-link]')).toBeVisible();
    const intakeEntries = await stopIntake();
    const intakeCommand = uniqueByUrl(intakeEntries).filter((entry) => entry.method === 'POST'
        && entry.path.endsWith('/commands'));
    const intakeFollowUp = uniqueByUrl(intakeEntries).filter((entry) => entry.method === 'GET'
        && entry.path.startsWith('/api/counter/v1/'));

    report.intake = {
        commandRequestRaw: sum(intakeCommand, 'requestRawBodyBytes'),
        commandRequestGzip: sum(intakeCommand, 'requestGzipBodyBytes'),
        commandResponseRaw: sum(intakeCommand, 'rawBodyBytes'),
        commandResponseGzip: sum(intakeCommand, 'gzipBodyBytes'),
        commandStatus: intakeCommand.map((entry) => entry.status),
        followUpRaw: sum(intakeFollowUp, 'rawBodyBytes'),
        followUpGzip: sum(intakeFollowUp, 'gzipBodyBytes'),
    };

    // One status update command.
    const stopStatus = startCapture(page);
    await page.locator('[data-counter-transition="diagnosing"]').click();
    await expect(page.locator('[data-detail-notice]')).toContainText('is now Under Diagnosis');
    const statusEntries = await stopStatus();
    const statusCommand = uniqueByUrl(statusEntries).filter((entry) => entry.method === 'POST'
        && entry.path.endsWith('/commands'));

    report.status = {
        commandRequestRaw: sum(statusCommand, 'requestRawBodyBytes'),
        commandResponseRaw: sum(statusCommand, 'rawBodyBytes'),
        commandRequestGzip: sum(statusCommand, 'requestGzipBodyBytes'),
        commandResponseGzip: sum(statusCommand, 'gzipBodyBytes'),
        commandStatus: statusCommand.map((entry) => entry.status),
    };

    // Guest tracking page, first load and refresh.
    await page.locator('[data-detail-get-link]').click();
    await expect(page.locator('[data-detail-share-feedback]')).toContainText('Tracking link copied');
    const trackingUrl = await page.evaluate(() => navigator.clipboard.readText());
    const guestContext = await browser.newContext({ viewport: { width: 360, height: 800 } });
    const guestPage = await guestContext.newPage();
    const stopGuest = startCapture(guestPage);
    await guestPage.goto(trackingUrl);
    await expect(guestPage.locator('[data-public-repair-status]')).toHaveText('Under Diagnosis');
    const guestEntries = await stopGuest();
    const guestDocument = uniqueByUrl(guestEntries).filter((entry) => entry.path === new URL(trackingUrl).pathname);
    const guestAssets = uniqueByUrl(guestEntries).filter((entry) => entry.path.startsWith('/build/assets/'));
    const guestLogo = uniqueByUrl(guestEntries).filter((entry) => entry.path.includes('/logo/'));

    const stopGuestRefresh = startCapture(guestPage);
    await guestPage.reload();
    await expect(guestPage.locator('[data-public-repair-status]')).toHaveText('Under Diagnosis');
    const guestRefreshEntries = await stopGuestRefresh();
    const guestRefreshDocument = uniqueByUrl(guestRefreshEntries)
        .filter((entry) => entry.path === new URL(trackingUrl).pathname);

    const guestRefreshAssets = uniqueByUrl(guestRefreshEntries).filter((entry) => entry.path.startsWith('/build/assets/'));

    report.guest = {
        documentRaw: sum(guestDocument, 'rawBodyBytes'),
        documentGzip: sum(guestDocument, 'gzipBodyBytes'),
        documentStatus: guestDocument.map((entry) => entry.status),
        assetRaw: sum(guestAssets, 'rawBodyBytes'),
        assetGzip: sum(guestAssets, 'gzipBodyBytes'),
        assetNetworkBody: networkBody(guestAssets),
        logoRaw: sum(guestLogo, 'rawBodyBytes'),
        logoGzip: sum(guestLogo, 'gzipBodyBytes'),
        refreshDocumentRaw: sum(guestRefreshDocument, 'rawBodyBytes'),
        refreshDocumentGzip: sum(guestRefreshDocument, 'gzipBodyBytes'),
        refreshDocumentNetworkBody: networkBody(guestRefreshDocument),
        refreshAssetNetworkBody: networkBody(guestRefreshAssets),
        refreshAssetEntries: guestRefreshAssets.map((entry) => ({
            path: entry.path,
            networkBody: Math.max(0, entry.responseBodySize),
        })),
    };

    await guestContext.close();

    // Conditional release check.
    await page.evaluate(() => {
        const key = 'repair-smart.counter.release-check';
        const state = JSON.parse(localStorage.getItem(key) ?? '{}');
        state.checkedAt = 0;
        localStorage.setItem(key, JSON.stringify(state));
    });
    const releaseResponse = page.waitForResponse((response) => response.url().includes('/counter/release.json'));
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
    const conditional = await releaseResponse;
    const conditionalBody = await conditional.body().catch(() => Buffer.alloc(0));

    report.conditionalRelease = {
        status: conditional.status(),
        bodyBytes: conditionalBody.byteLength,
        etag: conditional.headers()['etag'] ?? null,
        contentLength: conditional.headers()['content-length'] ?? null,
    };

    // Accepted update: stage only the new asset plus the new shell.
    const { descriptor, newAssetUrl } = successfulUpdateDescriptor();
    const currentAssetUrls = release.assets.map((asset) => asset.url);

    await context.route('**/counter/release.json', (route) => route.fulfill({
        status: 200,
        headers: { 'Content-Type': 'application/json', ETag: '"bandwidth-update"' },
        body: JSON.stringify(descriptor),
    }));

    await triggerReleaseCheck(page);
    await expect(page.locator('[data-counter-update]')).toBeVisible({ timeout: 20_000 });

    const stopUpdate = startCapture(page);
    const load = page.waitForEvent('load', { timeout: 60_000 });
    await page.click('[data-update-accept]');
    await load;
    await waitForCounter(page);
    const updateEntries = await stopUpdate();
    const updateUnique = uniqueByUrl(updateEntries);
    const updateNewAsset = updateUnique.filter((entry) => entry.path === newAssetUrl);
    const updateExistingAssets = updateUnique.filter((entry) => currentAssetUrls.includes(entry.path)
        && Math.max(0, entry.responseBodySize) > 0
        && !entry.fromServiceWorker);
    const updateShell = updateUnique.filter((entry) => entry.path === '/counter' && !entry.fromServiceWorker);

    const stagedShell = await page.evaluate(async (release) => {
        const cacheName = `repair-smart-counter-shell-${release.replace(/[^A-Za-z0-9_-]/g, '')}`;
        const cache = await caches.open(cacheName);
        const response = await cache.match('/counter');
        const html = response ? await response.text() : null;

        return { cached: Boolean(response), html };
    }, descriptor.release);
    const stagedShellHtml = stagedShell.html ?? '';
    const stagedShellGzip = stagedShellHtml.length > 0
        ? gzipSync(Buffer.from(stagedShellHtml), { level: 9 }).byteLength
        : 0;

    report.update = {
        newRelease: descriptor.release,
        newAssetUrl,
        newAssetRaw: sum(updateNewAsset, 'rawBodyBytes'),
        newAssetGzip: sum(updateNewAsset, 'gzipBodyBytes'),
        newAssetNetworkBody: networkBody(updateNewAsset),
        shellRaw: stagedShellHtml.length,
        shellGzip: stagedShellGzip,
        allShellEntries: updateUnique
            .filter((entry) => entry.path === '/counter')
            .map((entry) => ({
                method: entry.method,
                fromServiceWorker: entry.fromServiceWorker,
                networkBody: Math.max(0, entry.responseBodySize),
                rawBody: entry.rawBodyBytes,
            })),
        stagedShell: {
            cached: stagedShell.cached,
            bytes: stagedShellHtml.length,
            gzipBytes: stagedShellGzip,
        },
        existingAssetsRefetched: updateExistingAssets.map((entry) => entry.path),
        existingAssetsReused: currentAssetUrls.filter((url) => !updateUnique.some(
            (entry) => entry.path === url && Math.max(0, entry.responseBodySize) > 0,
        )),
    };

    await context.unroute('**/counter/release.json');

    mkdirSync('test-results', { recursive: true });
    writeFileSync('test-results/bandwidth.json', `${JSON.stringify(report, null, 2)}\n`);
    console.log(`BANDWIDTH_REPORT=${JSON.stringify(report)}`);

    const intakeTotal = (report.intake as Record<string, number>).commandRequestGzip
        + (report.intake as Record<string, number>).commandResponseGzip;
    const statusTotal = (report.status as Record<string, number>).commandRequestGzip
        + (report.status as Record<string, number>).commandResponseGzip;

    expect((report.cold as Record<string, number>).coreGzip).toBeLessThanOrEqual(200 * 1024);
    expect((report.warm as Record<string, number>).staticNetworkBody).toBe(0);
    expect(intakeTotal).toBeLessThanOrEqual(10 * 1024);
    expect(statusTotal).toBeLessThanOrEqual(10 * 1024);
    expect((report.guest as Record<string, number>).documentGzip).toBeLessThanOrEqual(10 * 1024);
    expect(report.conditionalRelease).toMatchObject({ status: 304, bodyBytes: 0 });
    expect((report.update as Record<string, string[]>).existingAssetsRefetched).toEqual([]);
    expect((report.update as Record<string, number>).newAssetNetworkBody).toBeGreaterThan(0);
});

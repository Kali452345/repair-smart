import { describe, expect, it } from 'vitest';
import { shouldWarnAboutStorage } from '../../resources/counter/offline';

describe('counter offline readiness', () => {
    it('warns when offline storage is nearly full', () => {
        expect(shouldWarnAboutStorage(null)).toBe(false);
        expect(shouldWarnAboutStorage({ usage: 1_000_000, quota: 10_000_000 })).toBe(false);
        expect(shouldWarnAboutStorage({ usage: 6_000_000, quota: 10_000_000 })).toBe(true);
        expect(shouldWarnAboutStorage({ usage: 95, quota: 100 })).toBe(true);
        expect(shouldWarnAboutStorage({ usage: undefined, quota: 100 })).toBe(false);
        expect(shouldWarnAboutStorage({ usage: 1, quota: undefined })).toBe(false);
    });
});

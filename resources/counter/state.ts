import type { ActiveScope, ShopChoice } from './types';

export interface StoredScope {
    shopSlug: string;
    branchId: string;
}

export interface ScopeStorage {
    load(userId: number): StoredScope | null;
    save(userId: number, scope: StoredScope): void;
    clear(userId: number): void;
}

export class BrowserScopeStorage implements ScopeStorage {
    private key(userId: number): string {
        return `repair-smart.counter.scope.${userId}`;
    }

    load(userId: number): StoredScope | null {
        try {
            const raw = sessionStorage.getItem(this.key(userId));

            if (!raw) {
                return null;
            }

            const parsed = JSON.parse(raw) as Partial<StoredScope>;

            if (typeof parsed.shopSlug !== 'string' || typeof parsed.branchId !== 'string') {
                return null;
            }

            return { shopSlug: parsed.shopSlug, branchId: parsed.branchId };
        } catch {
            return null;
        }
    }

    save(userId: number, scope: StoredScope): void {
        try {
            sessionStorage.setItem(this.key(userId), JSON.stringify(scope));
        } catch {
            // Private-mode storage can fail; the in-memory scope still works.
        }
    }

    clear(userId: number): void {
        try {
            sessionStorage.removeItem(this.key(userId));
        } catch {
            // Ignore storage failures.
        }
    }
}

export function firstScope(shops: ShopChoice[]): ActiveScope | null {
    const shop = shops[0];

    if (!shop) {
        return null;
    }

    const branch = shop.branches[0];

    return branch ? { shop, branch } : null;
}

export function resolveStoredScope(shops: ShopChoice[], stored: StoredScope | null): ActiveScope | null {
    if (!stored) {
        return firstScope(shops);
    }

    const shop = shops.find((candidate) => candidate.slug === stored.shopSlug);

    if (!shop) {
        return firstScope(shops);
    }

    const branch = shop.branches.find((candidate) => candidate.id === stored.branchId);

    return branch ? { shop, branch } : firstScope(shops);
}

export function scopeFor(shop: ShopChoice, branchId: string): ActiveScope | null {
    const branch = shop.branches.find((candidate) => candidate.id === branchId);

    return branch ? { shop, branch } : null;
}

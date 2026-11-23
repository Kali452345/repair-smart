import type { IntakeDraftPayload, StoredCommand } from './storage';

export interface SessionUser {
    id: number;
    name: string;
    is_platform_admin: boolean;
}

export interface BranchChoice {
    id: string;
    name: string;
}

export interface ShopChoice {
    id: string;
    slug: string;
    name: string;
    role: 'owner' | 'front_desk' | 'technician';
    branches: BranchChoice[];
}

export interface CounterSession {
    user: SessionUser;
    csrf_token: string;
    shops: ShopChoice[];
}

export interface RepairStatusChoice {
    key: string;
    staff_label: string;
    public_label: string;
    sort_order: number;
}

export interface RepairSummary {
    repair_id: string;
    reference: string;
    device_summary: string;
    status: string;
    version: number;
    updated_at: string;
    pending?: boolean;
    local_reference?: string | null;
}

export interface CounterBootstrap {
    shop: { id: string; slug: string; name: string };
    branch: { id: string; name: string };
    settings_revision: number;
    cursor: string;
    recent: RepairSummary[];
    statuses: RepairStatusChoice[];
    server_time: string;
    lease_expires_at: string;
}

export interface CommandReceipt {
    op_id: string;
    repair_id: string;
    version: number;
    reference: string;
    accepted_at: string;
}


export interface CounterCatalogImage {
    url: string;
    alt_text: string;
    attribution: string | null;
    license: string | null;
}

export interface CounterCatalogEntry {
    id: string;
    slug: string;
    device_type: string;
    make: string;
    model: string;
    variant: string | null;
    aliases?: string[];
    key_specs: Record<string, unknown>;
    image: CounterCatalogImage | null;
}

export interface CounterCatalogResponse {
    data: CounterCatalogEntry[];
    meta: {
        count: number;
        limit: number;
        offset?: number;
        total?: number;
        has_more?: boolean;
    };
}

export interface IntakeCommandPayload {
    op_id: string;
    type: 'intake';
    repair_id: string;
    expected_version: null;
    data: {
        customer: { id: string } | { name: string; phone: string | null };
        device: { id: string } | { type: string; brand: string; model: string; model_code?: string; lock_state: string; catalog_device_id?: string };
        complaint: string;
        condition_note: string | null;
        sms_opt_in: boolean;
    };
}

export interface RepairStatusEventView {
    label: string;
    version: number;
    at: string;
}

export interface RepairDetail {
    id: string;
    reference: string;
    branch_id: string;
    version: number;
    status_key: string;
    status_label: string;
    device_summary: string;
    device: {
        type: string | null;
        make: string | null;
        model: string | null;
        model_code?: string | null;
        lock_state: string | null;
    };
    customer: {
        name: string | null;
        phone: string | null;
    } | null;
    complaint: string | null;
    condition_note: string | null;
    sms_opt_in: boolean | null;
    allowed_transitions: string[];
    latest_event: RepairStatusEventView | null;
    history?: RepairStatusEventView[];
    unlock?: { kind: string; expires_at: string } | null;
    updated_at: string | null;
}

export interface CounterRepairDetail {
    settings_revision: number;
    repair: RepairDetail;
}

export interface StatusCommandPayload {
    op_id: string;
    type: 'set_status';
    repair_id: string;
    expected_version: number;
    data: {
        status: string;
    };
}

export type CounterCommandPayload = IntakeCommandPayload | StatusCommandPayload;

export interface CounterChange {
    seq: string;
    kind: 'upsert' | 'removal';
    repair_id: string;
    repair_version: number;
    repair: RepairSummary | null;
}

export interface CounterChangesPage {
    changes: CounterChange[];
    next_cursor: string;
    has_more: boolean;
    settings_revision: number;
    lease_expires_at: string;
}

export interface TrackingLinkResponse {
    repair_id: string;
    url: string;
}

export interface RepairConflict {
    current_version: number;
    current_status: string;
    attempted_version: number;
}

export interface ActiveScope {
    shop: ShopChoice;
    branch: BranchChoice;
}

export type CounterStatus = 'loading' | 'unauthenticated' | 'no_membership' | 'ready' | 'error';

export type QueueView = 'active' | 'collected' | 'all';

export interface CounterState {
    status: CounterStatus;
    user: SessionUser | null;
    csrfToken: string | null;
    shops: ShopChoice[];
    scope: ActiveScope | null;
    bootstrap: CounterBootstrap | null;
    error: string | null;
    queueSearch: string;
    queueStatus: string;
    queueView: QueueView;
    notice: string | null;
    screen: 'queue' | 'intake' | 'detail' | 'visit' | 'technician';
    intakeSubmitting: boolean;
    detail: RepairDetail | null;
    detailLoading: boolean;
    detailSubmitting: boolean;
    detailError: string | null;
    conflict: RepairConflict | null;
    pendingStatus: string | null;
    shareUrl: string | null;
    shareLoading: boolean;
    shareFeedback: string | null;
    canShare: boolean;
    storageStatus: 'initializing' | 'ready' | 'error';
    storageMessage: string | null;
    draftStatus: 'idle' | 'saving' | 'saved' | 'error';
    offline: boolean;
    lease: 'valid' | 'expired' | 'clock_rollback' | 'missing';
    lastSyncedAt: string | null;
    issues: StoredCommand[];
    intakePrefill: IntakeDraftPayload | null;
    catalog: CounterCatalogEntry[];
    catalogStatus: 'idle' | 'loading' | 'ready' | 'error';
    catalogError: string | null;
    catalogRemoteQuery: string;
    catalogRemoteType: 'phone' | 'laptop' | null;
    catalogOffset: number;
    catalogTotal: number | null;
    catalogHasMore: boolean;
    intakeCatalogQuery: string;
    intakeCatalogId: string | null;
    intakeCatalogEntry: CounterCatalogEntry | null;
    authPaused: boolean;
    syncPaused: boolean;
}

export function createInitialState(): CounterState {
    return {
        status: 'loading',
        user: null,
        csrfToken: null,
        shops: [],
        scope: null,
        bootstrap: null,
        error: null,
        queueSearch: '',
        queueStatus: 'all',
        queueView: 'active',
        notice: null,
        screen: 'queue',
        intakeSubmitting: false,
        detail: null,
        detailLoading: false,
        detailSubmitting: false,
        detailError: null,
        conflict: null,
        pendingStatus: null,
        shareUrl: null,
        shareLoading: false,
        shareFeedback: null,
        canShare: false,
        storageStatus: 'initializing',
        storageMessage: null,
        draftStatus: 'idle',
        offline: false,
        lease: 'missing',
        lastSyncedAt: null,
        issues: [],
        intakePrefill: null,
        catalog: [],
        catalogStatus: 'idle',
        catalogError: null,
        catalogRemoteQuery: '',
        catalogRemoteType: null,
        catalogOffset: 0,
        catalogTotal: null,
        catalogHasMore: false,
        intakeCatalogQuery: '',
        intakeCatalogId: null,
        intakeCatalogEntry: null,
        authPaused: false,
        syncPaused: false,
    };
}

import { describe, expect, it } from 'vitest';
import {
    blockingCommand,
    commandCanSend,
    predictedExpectedVersion,
    readyCommands,
    unresolvedCommand,
} from '../../resources/counter/commands';
import type { StoredCommand } from '../../resources/counter/storage';

let sequence = 0;

function command(overrides: Partial<StoredCommand> = {}): StoredCommand {
    const opId = overrides.opId ?? `op-${++sequence}`;
    const repairId = overrides.repairId ?? 'repair-1';
    const expectedVersion = overrides.expectedVersion ?? 1;

    return {
        key: `scope|${opId}`,
        scopeKey: 'scope',
        opId,
        repairId,
        type: 'set_status',
        payload: {
            op_id: opId,
            type: 'set_status',
            repair_id: repairId,
            expected_version: expectedVersion,
            data: { status: 'diagnosing' },
        },
        state: 'pending',
        baseVersion: 1,
        dependsOn: null,
        expectedVersion,
        attempts: 0,
        nextAttemptAt: null,
        claimFence: null,
                error: null,
        createdAt: '2026-11-11T00:00:00.000Z',
        ...overrides,
    };
}

function intake(state: StoredCommand['state'] = 'pending'): StoredCommand {
    return command({
        opId: 'op-intake',
        type: 'intake',
        payload: {
            op_id: 'op-intake',
            type: 'intake',
            repair_id: 'repair-new',
            expected_version: null,
            data: {
                customer: { name: 'New Customer', phone: null },
                device: { type: 'phone', brand: 'Example', model: 'Demo', lock_state: 'unknown' },
                complaint: 'No power',
                condition_note: null,
                sms_opt_in: false,
            },
        },
        state,
        baseVersion: 0,
        expectedVersion: null,
        repairId: 'repair-new',
    });
}

describe('durable counter command ordering', () => {
    it('does not make a status ready before its intake predecessor is accepted', () => {
        const intakeCommand = intake('pending');
        const status = command({
            repairId: 'repair-new',
            dependsOn: 'op-intake',
            baseVersion: 0,
            expectedVersion: 1,
            createdAt: '2026-11-11T00:00:01.000Z',
        });

        expect(commandCanSend(status, [intakeCommand, status])).toBe(false);
        expect(readyCommands([status, intakeCommand])).toEqual([intakeCommand]);
        expect(blockingCommand([intakeCommand, status], 'repair-new')?.opId).toBe(status.opId);
        expect(blockingCommand([intakeCommand], 'repair-new')?.opId).toBe('op-intake');
    });

    it('unlocks a status after its intake and chains a second status behind it', () => {
        const intakeCommand = intake('accepted');
        const first = command({
            opId: 'op-first',
            repairId: 'repair-new',
            dependsOn: null,
            baseVersion: 0,
            expectedVersion: 1,
            createdAt: '2026-11-11T00:00:01.000Z',
        });
        const second = command({
            opId: 'op-second',
            repairId: 'repair-new',
            dependsOn: 'op-first',
            baseVersion: 0,
            expectedVersion: 2,
            createdAt: '2026-11-11T00:00:02.000Z',
        });

        expect(readyCommands([second, first, intakeCommand])).toEqual([first]);

        first.state = 'accepted';

        expect(readyCommands([second, first, intakeCommand])).toEqual([second]);
        expect(blockingCommand([second, first, intakeCommand], 'repair-new')?.opId).toBe('op-second');
    });

    it('keeps unrelated repairs ready while a predecessor is blocked', () => {
        const blockedIntake = intake('pending');
        const dependent = command({
            repairId: 'repair-new',
            dependsOn: 'op-intake',
            createdAt: '2026-11-11T00:00:01.000Z',
        });
        const unrelated = command({
            opId: 'op-unrelated',
            repairId: 'repair-other',
            createdAt: '2026-11-11T00:00:02.000Z',
        });

        expect(readyCommands([dependent, blockedIntake, unrelated])).toEqual([blockedIntake, unrelated]);
    });

    it('predicts versions from the accepted base plus pending status commands', () => {
        const first = command({ opId: 'op-first', repairId: 'repair-1', expectedVersion: 3 });
        const second = command({ opId: 'op-second', repairId: 'repair-1', dependsOn: 'op-first', expectedVersion: 4 });
        const accepted = command({ opId: 'op-accepted', repairId: 'repair-1', state: 'accepted', expectedVersion: 2 });
        const other = command({ opId: 'op-other', repairId: 'repair-2', expectedVersion: 9 });

        expect(predictedExpectedVersion([first, second, accepted, other], 'repair-1', 2)).toBe(4);
        expect(predictedExpectedVersion([accepted], 'repair-1', 3)).toBe(3);
    });

    it('flags conflict and rejected commands as unresolved', () => {
        const conflict = command({ opId: 'op-conflict', state: 'conflict' });
        const rejected = command({ opId: 'op-rejected', repairId: 'repair-2', state: 'rejected' });

        expect(unresolvedCommand([conflict], 'repair-1')?.opId).toBe('op-conflict');
        expect(unresolvedCommand([rejected], 'repair-2')?.opId).toBe('op-rejected');
        expect(unresolvedCommand([rejected], 'repair-1')).toBeNull();
    });
});

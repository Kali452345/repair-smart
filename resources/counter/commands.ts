import type { StoredCommand } from './storage';

const BLOCKING_STATES: StoredCommand['state'][] = ['pending', 'syncing'];

export function commandCanSend(command: StoredCommand, commands: StoredCommand[]): boolean {
    if (!command.dependsOn) {
        return true;
    }

    return commands.some((candidate) => candidate.opId === command.dependsOn && candidate.state === 'accepted');
}

export function blockingCommand(commands: StoredCommand[], repairId: string): StoredCommand | null {
    return commands
        .filter((command) => command.repairId === repairId && BLOCKING_STATES.includes(command.state))
        .sort((left, right) => left.createdAt.localeCompare(right.createdAt) || left.opId.localeCompare(right.opId))
        .at(-1) ?? null;
}

export function pendingStatusCount(commands: StoredCommand[], repairId: string): number {
    return commands.filter((command) =>
        command.repairId === repairId
        && command.type === 'set_status'
        && BLOCKING_STATES.includes(command.state),
    ).length;
}

export function predictedExpectedVersion(commands: StoredCommand[], repairId: string, baseVersion: number): number {
    return baseVersion + pendingStatusCount(commands, repairId);
}

export function unresolvedCommand(commands: StoredCommand[], repairId: string): StoredCommand | null {
    return commands.find((command) =>
        command.repairId === repairId && (command.state === 'conflict' || command.state === 'rejected'),
    ) ?? null;
}

export function readyCommands(commands: StoredCommand[]): StoredCommand[] {
    return commands
        .filter((command) => command.state === 'pending' && commandCanSend(command, commands))
        .sort((left, right) => left.createdAt.localeCompare(right.createdAt) || left.opId.localeCompare(right.opId));
}

export function renderShell(): string {
    return `
        <div data-counter-view="shell" class="mx-auto w-full max-w-md px-5 py-10">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-stone-500">Repair Smart</p>
            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-stone-900">Repair Smart Counter</h1>
            <p class="mt-4 text-sm leading-6 text-stone-600">
                Loading the counter shell. If this message stays visible, refresh the page.
            </p>
            <p class="mt-6 inline-flex items-center gap-2 rounded-md border border-stone-300 bg-white px-3 py-2 text-sm text-stone-700">
                <span class="size-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                Starting
            </p>
        </div>
    `;
}

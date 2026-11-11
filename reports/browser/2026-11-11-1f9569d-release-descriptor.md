# F10-02 Counter Release Descriptor Verification

- Date: 2026-11-11
- Implementation commit: `1f9569d` (F10-01 checkpoint); F10-02 commit follows
- Environment: Ubuntu 26.04.1 LTS, Node 24.22.2, Vite 8.3.7, compiled production build
- Owner: Repair Smart engineering
- Scenario: generate a deterministic counter release descriptor from the compiled Vite manifest, reject missing/disallowed assets, and include every core shell dependency.

## Build integration

`npm run build` now runs:

```text
vite build && node scripts/generate-counter-release.mjs
```

Output: `public/build/counter-release.json` (generated, gitignored with the rest of `public/build/`).

Current descriptor:

```json
{
  "release": "sha256-e98936c631e6e3a101ff74e4692bc650e72261471e09a2a07d18062febc3c1b6",
  "shell_url": "/counter",
  "api_version": "v1",
  "assets": [
    {
      "url": "/build/assets/counter-D2RiOgVo.css",
      "bytes": 25526,
      "sha256": "76ee68473f967fed2929c19656e24ede955d1459817d0f5175808a2299496c46",
      "type": "style"
    },
    {
      "url": "/build/assets/main-BEOdWKZd.js",
      "bytes": 95727,
      "sha256": "76652a0dadf1598edf6d4081bbca7caded6a3e814577f891931cf497d9038c08",
      "type": "script"
    }
  ],
  "total_bytes": 121253
}
```

## Collection and validation

- Roots: `resources/counter/main.ts` and `resources/counter/counter.css`.
- Recursively includes static imports, dynamic imports, entry CSS, and emitted `assets`.
- Supported asset types: script, style, image, font.
- Asset URLs are always `/build/assets/...`; absolute/external paths and path traversal are rejected by the filename pattern.
- Manifest keys must be under `resources/counter/` or a Vite shared `_...` chunk.
- Filament/admin filenames are rejected even inside an otherwise allowed shared chunk.
- Missing manifest entries, missing files, and invalid JSON fail the build.
- The release ID is a SHA-256 over canonical shell/API/asset metadata. There is no timestamp, so identical builds produce the same release ID.
- The descriptor contains no customer, staff, tenant, token, or credential data.

## Results

| Check | Result |
|---|---|
| Build generation | Descriptor written after `vite build` |
| Core assets | Counter JS/CSS included with encoded byte sizes and SHA-256 |
| Recursive imports | Static, dynamic, and emitted asset entries included |
| Public/admin exclusion | Public and Filament manifest entries not included |
| Missing file | Build fails with a clear error |
| Disallowed import | Non-counter import rejected |
| Filament/admin asset | Rejected even under a shared chunk key |
| API/shell guard | Unsupported API version or shell URL rejected |
| Determinism | Two builds produced the same release ID |
| Changed hashes | Test fixture with changed filenames/content produced a different release and asset list |
| No timestamp/data | Descriptor has no generated_at/private fields |

## Tests

| Suite | Result |
|---|---|
| `npm run test:unit` | 94 tests passed (10 release-descriptor tests) |
| `composer test` | 303 tests, 2289 assertions passed |
| `composer lint` | Passed |
| `npm run test:e2e` | 4 Playwright tests passed; rebuild produced the same release ID |
| `npm run build` | Passed; 2 counter assets, 121253 bytes |

## Evidence

- Logs: `/home/ubuntu/.cache/opencode/f10-02-tests.log`, `f10-02-lint.log`, `f10-02-build.log`, `f10-02-e2e.log`
- Generator: `scripts/generate-counter-release.mjs`
- Tests: `tests/js/release-descriptor.test.ts`
- Build script: `package.json`
- Generated descriptor: `public/build/counter-release.json` (not committed)

## Open issues

- F10-03 registers the service worker/cache; it consumes this descriptor.
- F10-05 exposes `/counter/release.json` with conditional discovery/cooldown.
- CSS `url()` references are not parsed directly; Vite-emitted assets are supported when listed in the manifest.
- The descriptor is generated per build and intentionally not committed; deployment must publish it with the matching shell/assets.
- Manual Android/iOS install checks remain from F10-01.
- The Phase 09 real SMS gate remains open under F09-08.
- GitHub Actions remains deferred under ADR-014.

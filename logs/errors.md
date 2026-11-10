# Error Log

Record significant errors and fixes here.

## Template

### Date

YYYY-MM-DD

### Area

Affected subsystem.

### Symptoms

What failed.

### Environment

- OS:
- Runtime:
- Framework:
- Relevant versions:

### Error

```text
Paste relevant error text here.
```

### Root Cause

Explain the actual cause.

### Failed Attempts

1. Attempt - why it failed.

### Working Fix

What changed.

### Verification

How the fix was tested.

### Related Files

- `path/to/file`

### Status

OPEN

## 2026-11-10 - `/tmp` quota blocked downloads and Composer temp files

### Date

2026-11-10

### Area

Local development environment and temporary storage.

### Symptoms

`curl` failed with exit 23 while downloading the Sury keyring. `wget` failed with file I/O error 3. Writing even a small file under `/tmp/opencode` returned `Disk quota exceeded`. Composer reported that the PHP temp directory `/tmp` did not exist or was not writable.

### Environment

- OS: Ubuntu 26.04.1 LTS
- Runtime: PHP 8.4.27, Composer 2.11.2
- Framework: Not scaffolded yet
- Relevant versions: `/tmp` is a 953 MB tmpfs; `/tmp/opencode` already used about 618 MB from session data

### Error

```text
curl: (23) Failure writing output to destination
wget: file I/O error
/bin/bash: line 1: echo: write error: Disk quota exceeded
PHP temp directory (/tmp) does not exist or is not writable to Composer
```

### Root Cause

The `/tmp` tmpfs quota was already exhausted by existing session data. `df` still reported free space, but per-user writes to `/tmp` failed with `Disk quota exceeded`. The package installation itself was not the failure.

### Failed Attempts

1. Writing downloads under `/tmp` - still hit the quota.
2. Writing under `/tmp/opencode` - still hit the quota because the directory is on the same tmpfs.
3. Piping `curl` output to `wc` - worked, confirming the network download was valid and the failure was local file writing.

### Working Fix

- Download temporary artifacts to `/home/ubuntu/.cache/opencode` instead of `/tmp`.
- Set PHP `sys_temp_dir` and `upload_tmp_dir` to `/home/ubuntu/.cache/php-tmp` in `/etc/php/8.4/cli/conf.d/99-repair-smart-temp.ini`.
- Use `TMPDIR=/home/ubuntu/.cache/opencode/tmp` and `npm_config_cache=/home/ubuntu/.cache/npm` for npm commands.
- Install `unzip` so Composer has a working extraction fallback.

### Verification

- PHP `tempnam()` and file writes in the configured temp directory succeed.
- `composer diagnose` exits 0.
- Composer and npm dependency resolution checks exit 0.
- PHP, Composer, Node/npm, and PostgreSQL installations completed successfully.

### Related Files

- `/etc/php/8.4/cli/conf.d/99-repair-smart-temp.ini`
- `docs/local-development.md`
- `logs/progress.md`

### Status

RESOLVED

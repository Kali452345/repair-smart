# Device Catalog and Repair Knowledge Base

Status: **foundation implemented; data collection and UI pending owner-supplied photos/permissions**

Last updated: **2026-11-11**

Companion [Technical design](technical-design.md), [Launch boundaries](launch-boundaries.md), [Decision ADR-090](decisions.md#adr-090---optional-curated-device-catalog-and-private-repair-knowledge-base), and [Phase 17 plan](phased-implementation-plan.md#post-launch-phase-17-device-catalog-and-repair-knowledge-base)

## Scope

The owner approved a post-launch feature set:

1. **Intake device picker** — search a curated catalog by brand/model, select a device, and prefill the existing type/make/model fields. Free text remains available.
2. **Repair knowledge base** — device-specific repair notes, common faults, board photos, and part numbers for technicians.

This does **not** change the launch repair tracker. It is an optional reference layer; existing device rows keep their own text snapshot and never depend on a catalog entry. Parts inventory, pricing, ordering, barcode/IMEI capture, and customer-facing commerce remain out of scope.

## What exists today

| Data | Status |
|---|---|
| Customer device text | `devices.device_type`, `make`, `model` (40 chars each), `lock_state` |
| Product/phone/laptop catalog | **None** before F17-01 |
| Specs | **None** as structured data |
| Images | **None** for devices |
| Board photos/schematics | **None** |
| Parts/part numbers/compatibility | **None** |
| Repair knowledge base | **None** |

F17-01 added the global catalog tables and an optional `devices.catalog_device_id`. F17-02 adds platform-admin catalog/image curation, sanitized WebP derivatives, private originals/board media, license/attribution metadata, takedown, and a platform-admin preview route. No public catalog API, counter picker, or production data exists yet.

## Implemented so far

- **F17-01:** global `device_catalog_entries`/`catalog_images`, nullable `devices.catalog_device_id`, models, and text-snapshot compatibility test.
- **F17-03:** the draft-only importer and authenticated catalog endpoint are implemented; see the sections below.
- **F17-04:** the optional counter picker is implemented. It loads at most 50 published entries, caches them in an additive IndexedDB v3 `catalog` store for 24 hours, filters locally, prefills type/make/model, and keeps free-text fallback. Manual edits clear the optional link. Old drafts and queued v1 commands remain compatible.
- **F17-02:** `CatalogImageProcessor` validates JPEG/PNG/WebP up to 5 MiB/3,000 px, strips metadata by re-encoding, stores a private original plus 640/128 WebP derivatives, and keeps board images on the private disk. Product images are public after review; board images and originals are private.
- Platform admin resources: `/platform/device-catalog` and `/platform/catalog-images`. Publish requires a source and at least one active image; retire keeps the entry; delete nulls device links and removes image files.
- Image preview is limited to platform admins with `private, no-store`; takedown deletes files and keeps the metadata row for audit.
- No third-party images/data are seeded in production. The preview/demo environment uses a synthetic placeholder only.

## Data-source rules

The following is a sourcing-risk summary, not legal advice. Terms were reviewed on 2026-11-11; re-check before ingesting anything.

| Source | Suitable? | Rule |
|---|---|---|
| **Own shop photos** | Yes — preferred | Photograph devices/boards yourself; record photographer, date, device, board revision, and permission. |
| **Manufacturer press/newsroom images** | Not without written permission | Common terms are personal/non-commercial or media-publishing only, with no modification. Do not publish them in the commercial app until the manufacturer grants written reuse. |
| **Wikimedia Commons** | Yes, per file | Check the individual file license (CC BY, CC BY-SA, public domain); store attribution and license URL next to the image. CC BY-SA derivatives must remain BY-SA. |
| **GSMArena / PhoneArena** | No bulk reuse | Product data/images are publisher content; current terms/robots prohibit building a database or bulk extraction. Facts may be independently transcribed from a physical device or OEM spec page, not copied wholesale. |
| **iFixit** | Only with a commercial plan | Free content is non-commercial; the paid API is display-only, requires attribution, and limits caching (currently 24 hours). Do not permanently store or build a derivative dataset. |
| **Parts distributors** | Written permission required | Product photos and catalog data are usually not licensed for resale. Ask for written permission; record it. |
| **Boardview/schematics** | No public license | Treat publicly circulating files as leaked/NDA material. Do not ingest or redistribute. Use your own board photos and technician notes. |
| **Kaggle/Hugging Face datasets** | Treat as unverified | Dataset tags are not a chain of title; many are scraped. Do not use without a documented license review. |

**Hard rule:** never ingest customer data, device passcodes, personal data, or copyrighted schematics into the catalog or KB. Private technician content stays private.

## Data model (F17-01)

- `device_catalog_entries` — global, no `shop_id`; `slug`, `device_type`, `make`, `model`, `variant`, `aliases`, `key_specs`, `status` (`draft|published|retired`), `source`, `verified_at`.
- `catalog_images` — product/board/other image metadata; `disk`, `path`, `mime_type`, dimensions, bytes, SHA-256, alt text, `attribution`, `license`, `source_url`, `taken_down_at`.
- `devices.catalog_device_id` — nullable FK; the device keeps its copied type/make/model snapshot. Deleting a catalog entry nulls the link; the device is not deleted.

Global catalog rows are not shop-scoped and intentionally have no RLS. They contain no customer data. Writes are currently restricted by panel policy/process, not by a separate database role; this residual risk is recorded in ADR-090.

## Image handling

- Store originals privately; publish only sanitized derivatives (WebP, stripped metadata).
- Product images may be public after license review. Board photos default to **private** and are served only to authorized staff with `private, no-store`.
- Record `attribution`, `license`, and `source_url` for every non-shop-owned image.
- Takedown hides the image, deletes derivatives/original, and keeps a metadata tombstone plus audit event.
- Do not put image blobs in IndexedDB or the PWA precache.

## Import bundle (F17-03)

`php artisan catalog:import <path>` accepts a directory containing `catalog.json`, a JSON file, or a CSV file. It always creates or updates **draft** entries; publishing remains a platform-admin action. It never fetches remote files.

JSON shape:

```json
{
  "version": 1,
  "entries": [
    {
      "slug": "example-phone-128",
      "device_type": "phone",
      "make": "Example",
      "model": "Demo Phone",
      "variant": "128 GB",
      "aliases": ["Demo"],
      "key_specs": {"display": "6.1 in", "battery": "4000 mAh"},
      "source": "Owner-verified physical device",
      "verified_at": "2026-11-11",
      "images": [
        {
          "file": "images/demo-phone.png",
          "kind": "product",
          "alt_text": "Demo Phone front view",
          "attribution": "Shop photo",
          "license": "shop-owned",
          "source_url": null
        }
      ]
    }
  ]
}
```

- Image paths must be relative to the bundle and cannot contain `..`; remote URLs are rejected.
- `--dry-run` validates without writing; `--update-drafts` updates existing draft slugs. Existing published/retired entries are skipped.
- CSV supports the entry columns plus one optional `image_file`, `image_kind`, `image_alt`, `image_attribution`, `image_license`, and `image_source_url`.
- Imported rows are draft-only; a published entry requires a source and at least one active image in the panel.

## Counter catalog endpoint (F17-03)

`GET /api/counter/v1/catalog?q=&type=&limit=` is available to authenticated staff with at least one enabled shop/branch scope. It returns only published entries, with a bounded limit (default 20, maximum 50), and a first active product image URL. Board images are never returned.

- `q` matches make/model/variant/aliases.
- `type` is `phone`, `tablet`, `laptop`, `desktop`, or `other`.
- The response contains no customer/repair data and is not part of bootstrap, changes, public tracking, or the PWA precache.
- Product images are served from `/catalog-images/{id}` with immutable caching; board images remain platform-admin previews only.

## Counter picker (F17-04)

- On opening intake, the counter loads `GET /api/counter/v1/catalog?limit=50` and caches the text/spec/image metadata in IndexedDB v3. It does not cache image blobs.
- Search is local over make/model/variant/spec text; selecting an entry prefills the type, brand, and model fields and stores the optional `catalog_device_id`.
- Manual edits to those fields clear the link but keep the typed text. The free-text form works with no catalog, offline with no cache, or when the catalog request fails.
- The intake command includes `catalog_device_id` **only** when an entry is selected. The frozen v1 command shape/digest is unchanged when it is absent.
- The picker shows a small product image when available; board images are never exposed.
- `IndexedDB` moves to version 3 with an additive `catalog` store; v2 stores and queued commands are preserved.

Verification: `reports/browser/2026-11-11-f17-04-catalog-picker.md`.

## Curation and seeding

- Import from a versioned local JSON/CSV bundle; **never fetch remote image URLs** during import (SSRF risk).
- Imported rows start as `draft`. Publishing is an explicit platform-admin action.
- Retire entries instead of deleting them; old device snapshots remain valid.
- Start with the 20–50 phone/laptop models the pilot shop actually sees. Do not attempt “all phones/laptops.”
- The owner supplies photos or written permission; otherwise use clearly marked placeholders in demo data only.

## Phased plan (Phase 17, post-launch)

| Task | Deliverable |
|---|---|
| **F17-01** | Catalog tables, optional device FK, models, compatibility test — **complete** |
| **F17-02** | Media processor, platform catalog/image curation, license/attribution/takedown — **complete** |
| **F17-03** | Versioned import command, draft validation, read-only catalog endpoint — **complete** |
| **F17-04** | Counter picker + additive IndexedDB v3 catalog cache; free-text fallback — **complete** |
| **F17-05** | Global repair KB (articles, faults, part numbers, private board media) |
| **F17-06** | Shop-private KB (conditional; separate RLS tables) |
| **F17-07** | Starter device/photo dataset and licensing sign-off |
| **F17-08** | Regression, bandwidth, accessibility, and offline gate |

## Compatibility rules

- Free-text intake stays authoritative; catalog selection is optional.
- Do not add `catalog_device_id => null` to old command payloads: command digests must remain stable for queued v1 work. Add the field only when a device is selected, with a frozen-replay regression test.
- Do not put catalog specs/KB content in the bootstrap, public tracking, or service-worker precache.
- Keep board photos private; keep product images immutable/content-hashed.

## Open owner decisions

- Which exact 20–50 devices to start with (the shop’s real intake list).
- Who takes/approves photos and owns the license record.
- Whether the KB is global (all shops) or shop-private; F17-05 assumes global read-only with private media.
- Whether to buy an iFixit commercial plan or rely on technician-authored notes.
- Whether parts inventory should ever become a separate product; it is not in this scope.

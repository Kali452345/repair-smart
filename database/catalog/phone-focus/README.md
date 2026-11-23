# Phone-focused identification catalog

Checked on **2026-11-16**. The bundle contains **1,103 entries**, including **1,092 phones in the requested brands**:

| Phone make | Model entries |
| --- | ---: |
| Samsung | 449 |
| Infinix | 173 |
| TECNO | 248 |
| itel | 167 |
| Apple iPhone | 55 |

The original eight laptops and three Google phones remain. Counts describe source-derived model entries, not stock, popularity, unique physical SKUs, or every phone ever manufactured.

Category review excluded an Infinix SMART TV and Galaxy Note Pro tablet and removed tablet codes mixed into Galaxy Ace Duos/W identifier groups. Legitimate Samsung TV-tuner phones remain. The two initially preview-published non-phone entries were retired without changing any repair snapshots. A family-name match alone is insufficient evidence of form factor; the converter also excludes known Samsung tablet code prefixes.

New rows contain identification facts: marketing model names, hardware model-code aliases, source links and review dates. Existing starter screen/processor facts are retained; nine existing phones gain additional source-linked model codes. Display, RAM, battery, parts compatibility, regional availability and photos are not inferred from a name/code. No product photos, prose reviews, manuals or schematics are included.

## Sources and reproducibility

- [Google Play supported devices](https://support.google.com/googleplay/answer/1727131?hl=en) links the [public Android registry](https://storage.googleapis.com/play_public/supported_devices.html) and its CSV download. The checked CSV had 54,523 rows. Only Samsung/Infinix/TECNO/itel records with recognizable phone-family names are included. Blank/unclassified names, obvious TV/tablet/laptop/watch entries and overlong intake names are excluded. Classification from family names is an inference; report and retire any misclassification discovered in pilot use. This source omits non-Google-Play devices, feature phones and possibly recent releases; it does not prove complete historical coverage.
- [Apple identification](https://support.apple.com/en-us/108044) provides the checked iPhone families/generations and model codes. All 55 iPhone model headings in the checked page are represented, including five from the original starter.
- Exact input SHA-256 values, review date, excluded-row count and resulting make counts are recorded in the bundle's `provenance`. Inputs remain temporary local files; no full raw registry/page copies are committed.
- The original starter retains its separate [OEM provenance](../starter/README.md).
- A supplemental review on **2026-11-17** adds the official [Carlcare Camon 17 identifiers](https://service.carlcare.com/carlcare_h5/ke-repair-2025/build/): **CG6 / CG6j**. `model-code-curation.json` records the narrow correction, source and date; its SHA-256 is in the bundle provenance. **CJ6 is not a verified Camon 17 alias.** The converter applies supplemental records only when their review date is no later than `--verified-on`.

Rebuild offline from locally saved source files:

```sh
python3 scripts/catalog/build-phone-bundle.py \
  --android-csv /tmp/repair-smart-supported-devices.csv \
  --iphone-html /tmp/repair-smart-iphone-models.html \
  --verified-on 2026-11-16 \
  --output database/catalog/phone-focus/catalog.json
python3 tests/scripts/test_phone_bundle.py
php artisan catalog:import database/catalog/phone-focus --dry-run
php artisan catalog:import database/catalog/phone-focus
```

The command above reproduces the original November 16 source snapshot. Use `--verified-on 2026-11-17` to include the reviewed supplemental model codes with a new review date; the checked-in bundle retains the original dates on unchanged entries and November 17 on the corrected Camon 17 row.

The converter uses Python's standard library, bounded input reads, explicit CSV columns and guarded Apple headings. It makes no HTTP requests or database writes. It normalizes case/spacing and Plus/+ spelling, keeps LTE/5G, Pro/Plus, year and SE generations distinct, and aborts on conflicting slugs or a changed input shape. All model snapshots fit the existing 40-character intake field; aliases remain bounded. All model codes are searchable in key facts even when an alias list is capped.

The normal importer **only creates drafts** and skips published/retired slugs. Publication is a separate reviewed action. Published metadata enrichment requires an explicit review rather than an automatic importer overwrite. In this session only the isolated owner preview received publication/enrichment. There is no automatic production seed, network scraper, scheduled sync or source account.

## Staff use and boundaries

Use the Samsung, Infinix, TECNO, itel, iPhone and Laptops shortcuts, or enter a model/code and choose **Search all models** (Enter also searches). Previous/Next models browse bounded pages of 50. Search can reach the entire published catalog; initial default results distribute makes without claiming popularity.

The Device step also has a direct **Find a phone or laptop** search. Results show manufacturer codes, and the separate optional Model code field saves the inspected device's variant. An exact code search fills that verified code; a family with several codes requires an explicit choice rather than guessing a regional variant. Old repair snapshots are preserved.

Only the latest page is saved for local offline search. The selected model and intake text stay intact while searching other pages. Free-text intake remains available when a model is missing. No bulk data/images are added to the counter bootstrap, command payloads or PWA precache. See ADR-097 and docs/catalog-sources.md for acquisition limits and future full-spec feed options.

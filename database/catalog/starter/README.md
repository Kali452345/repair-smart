# Phone and laptop starter catalog

`catalog.json` contains 20 manually curated model families: 12 phones and 8 laptops. Facts were checked against the manufacturer pages linked in each entry on 2026-11-16. This is a representative starting set, not a claim about pilot-shop popularity or a complete device database.

Use the existing importer:

```sh
php artisan catalog:import database/catalog/starter --dry-run
php artisan catalog:import database/catalog/starter
```

Both commands use the configured database. The importer creates drafts, never publishes, never downloads remote content, and skips published/retired slugs. Review drafts at `/platform/device-catalog`, then publish the checked records. No automatic seeding into production is configured.

The bundle records short normalized identification facts, source links, aliases and verification dates. It contains no reviews, copied descriptions, third-party photos, downloaded manuals, schematics or board files. The generic device icons are application artwork, not product photographs. Photos can be added independently through the existing licensed-media workflow.

Do not treat a family as a fixed configuration. Laptop CPU, RAM, SSD and panels vary, and phones vary by region/storage/radio model. Galaxy A14/A15 LTE are separate from their 5G variants; Latitude 5420 is separate from E5420 and 5420 Rugged; M1/M2 MacBooks are separate from Intel models. Check the actual device before selecting parts or making repair decisions. Published entry edits do not rewrite historical device snapshots.

Source selection: Apple Support technical specifications; Samsung specification/product sheets; Google Pixel hardware specifications; HP support/service guides; Dell setup/specification guides; Lenovo PSREF. Each JSON source URL identifies the exact supporting page. No blanket permission to reproduce manufacturer images is implied.

For large-scale acquisition, see [catalog sources](../../../docs/catalog-sources.md). An Icecat integration has not been connected or verified with an account. This starter does not depend on Icecat or scraping a publisher's catalog.

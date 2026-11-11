<?php

namespace App\Console\Commands;

use App\Catalog\CatalogBundleImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportDeviceCatalog extends Command
{
    protected $signature = 'catalog:import
        {path : JSON bundle, CSV file, or directory containing catalog.json}
        {--dry-run : Validate and report without writing records or images}
        {--update-drafts : Update existing draft entries by slug}';

    protected $description = 'Import curated device catalog entries from a local, versioned bundle as drafts';

    public function handle(CatalogBundleImporter $importer): int
    {
        try {
            $result = $importer->import(
                path: (string) $this->argument('path'),
                dryRun: (bool) $this->option('dry-run'),
                updateDrafts: (bool) $this->option('update-drafts'),
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%s: %d created, %d updated, %d skipped, %d images stored, %d errors.',
            $result['dry_run'] ? 'Dry run' : 'Import complete',
            $result['created'],
            $result['updated'],
            $result['skipped'],
            $result['images'],
            count($result['errors']),
        ));

        foreach ($result['errors'] as $error) {
            $this->warn($error);
        }

        return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}

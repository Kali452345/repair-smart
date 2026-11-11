<?php

namespace App\Catalog;

use App\Models\CatalogImage;
use App\Models\DeviceCatalogEntry;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Import a local, versioned catalog bundle as draft entries. The importer never
 * fetches remote files and never publishes entries automatically.
 */
final class CatalogBundleImporter
{
    private const TYPES = ['phone', 'tablet', 'laptop', 'desktop', 'other'];

    private const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return array{dry_run: bool, created: int, updated: int, skipped: int, images: int, errors: array<int, string>}
     */
    public function import(string $path, bool $dryRun = false, bool $updateDrafts = false): array
    {
        [$entries, $root] = $this->readBundle($path);

        $result = [
            'dry_run' => $dryRun,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'images' => 0,
            'errors' => [],
        ];
        $seenSlugs = [];

        foreach ($entries as $index => $rawEntry) {
            $label = is_array($rawEntry) && is_string($rawEntry['slug'] ?? null)
                ? $rawEntry['slug']
                : '#'.($index + 1);

            try {
                $validated = $this->validateEntry($rawEntry, $root);

                if (isset($seenSlugs[$validated['slug']])) {
                    throw new RuntimeException("duplicate slug in bundle: {$validated['slug']}");
                }

                $seenSlugs[$validated['slug']] = true;

                if ($dryRun) {
                    $existing = DeviceCatalogEntry::query()->where('slug', $validated['slug'])->first();

                    if (! $existing) {
                        $result['created']++;
                    } elseif ($updateDrafts && $existing->status === DeviceCatalogEntry::STATUS_DRAFT) {
                        $result['updated']++;
                    } else {
                        $result['skipped']++;
                    }

                    continue;
                }

                $counts = DB::transaction(function () use ($validated, $updateDrafts): array {
                    $existing = DeviceCatalogEntry::query()
                        ->where('slug', $validated['slug'])
                        ->lockForUpdate()
                        ->first();
                    $created = 0;
                    $updated = 0;
                    $skipped = 0;

                    if ($existing) {
                        if (! $updateDrafts || $existing->status !== DeviceCatalogEntry::STATUS_DRAFT) {
                            return ['created' => 0, 'updated' => 0, 'skipped' => 1, 'images' => 0];
                        }

                        $existing->update($validated['entry']);
                        $entry = $existing;
                        $updated = 1;
                    } else {
                        $entry = DeviceCatalogEntry::create($validated['entry'] + [
                            'status' => DeviceCatalogEntry::STATUS_DRAFT,
                        ]);
                        $created = 1;
                    }

                    $images = 0;

                    foreach ($validated['images'] as $image) {
                        if ($this->storeImage($entry, $image)) {
                            $images++;
                        }
                    }

                    return ['created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'images' => $images];
                });

                $result['created'] += $counts['created'];
                $result['updated'] += $counts['updated'];
                $result['skipped'] += $counts['skipped'];
                $result['images'] += $counts['images'];
            } catch (Throwable $exception) {
                $result['errors'][] = "{$label}: {$exception->getMessage()}";
            }
        }

        return $result;
    }

    /**
     * @return array{0: array<int, mixed>, 1: string}
     */
    private function readBundle(string $path): array
    {
        $path = realpath($path);

        if ($path === false) {
            throw new RuntimeException('The bundle path does not exist.');
        }

        if (is_dir($path)) {
            $path = $path.'/catalog.json';
        }

        if (! is_file($path)) {
            throw new RuntimeException('The bundle must be a JSON file, a CSV file, or a directory containing catalog.json.');
        }

        $root = realpath(dirname($path));

        if ($root === false) {
            throw new RuntimeException('The bundle directory could not be resolved.');
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'csv') {
            return [$this->readCsv($path), $root];
        }

        if ($extension !== 'json') {
            throw new RuntimeException('Only JSON and CSV catalog bundles are supported.');
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException('The bundle could not be read.');
        }

        try {
            $bundle = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new RuntimeException('The bundle is not valid JSON: '.$exception->getMessage());
        }

        if (! is_array($bundle) || ($bundle['version'] ?? null) !== 1 || ! is_array($bundle['entries'] ?? null)) {
            throw new RuntimeException('The bundle must contain version 1 and an entries array.');
        }

        if (! array_is_list($bundle['entries'])) {
            throw new RuntimeException('The bundle entries must be a list.');
        }

        return [$bundle['entries'], $root];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The CSV bundle could not be opened.');
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '\\');

            if (! is_array($header)) {
                throw new RuntimeException('The CSV bundle needs a header row.');
            }

            $header = array_map(fn (mixed $value): string => trim((string) $value), $header);
            $required = ['slug', 'device_type', 'make', 'model', 'source'];

            foreach ($required as $column) {
                if (! in_array($column, $header, true)) {
                    throw new RuntimeException("The CSV bundle is missing the [{$column}] column.");
                }
            }

            $entries = [];

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if ($row === [null] || $row === []) {
                    continue;
                }

                $row = array_pad($row, count($header), null);
                $data = array_combine($header, array_slice($row, 0, count($header)));

                if (! is_array($data)) {
                    continue;
                }

                $aliases = trim((string) ($data['aliases'] ?? ''));
                $specs = trim((string) ($data['key_specs'] ?? ''));
                $imageFile = trim((string) ($data['image_file'] ?? ''));
                $entry = [
                    'slug' => $data['slug'] ?? null,
                    'device_type' => $data['device_type'] ?? null,
                    'make' => $data['make'] ?? null,
                    'model' => $data['model'] ?? null,
                    'variant' => $data['variant'] ?? null,
                    'aliases' => $aliases === '' ? [] : preg_split('/\s*\|\s*/', $aliases),
                    'key_specs' => $specs === '' ? [] : json_decode($specs, true),
                    'source' => $data['source'] ?? null,
                    'verified_at' => $data['verified_at'] ?? null,
                    'images' => $imageFile === '' ? [] : [[
                        'file' => $imageFile,
                        'kind' => $data['image_kind'] ?? 'product',
                        'alt_text' => $data['image_alt'] ?? null,
                        'attribution' => $data['image_attribution'] ?? null,
                        'license' => $data['image_license'] ?? null,
                        'source_url' => $data['image_source_url'] ?? null,
                    ]],
                ];

                $entries[] = $entry;
            }
        } finally {
            fclose($handle);
        }

        return $entries;
    }

    /**
     * @return array{slug: string, entry: array<string, mixed>, images: array<int, array<string, mixed>>}
     */
    private function validateEntry(mixed $rawEntry, string $root): array
    {
        if (! is_array($rawEntry)) {
            throw new RuntimeException('Each entry must be an object.');
        }

        $slug = trim((string) ($rawEntry['slug'] ?? ''));

        if (! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) || strlen($slug) > 120) {
            throw new RuntimeException('slug must be lowercase words separated by hyphens and at most 120 characters.');
        }

        $deviceType = (string) ($rawEntry['device_type'] ?? '');

        if (! in_array($deviceType, self::TYPES, true)) {
            throw new RuntimeException('device_type must be phone, tablet, laptop, desktop, or other.');
        }

        $make = trim((string) ($rawEntry['make'] ?? ''));
        $model = trim((string) ($rawEntry['model'] ?? ''));

        if ($make === '' || mb_strlen($make) > 40) {
            throw new RuntimeException('make is required and limited to 40 characters.');
        }

        if ($model === '' || mb_strlen($model) > 80) {
            throw new RuntimeException('model is required and limited to 80 characters.');
        }

        $variant = isset($rawEntry['variant']) && $rawEntry['variant'] !== ''
            ? trim((string) $rawEntry['variant'])
            : null;

        if ($variant !== null && mb_strlen($variant) > 80) {
            throw new RuntimeException('variant is limited to 80 characters.');
        }

        $aliases = $rawEntry['aliases'] ?? [];

        if (! is_array($aliases) || ! array_is_list($aliases) || count($aliases) > 20) {
            throw new RuntimeException('aliases must be a list of at most 20 strings.');
        }

        $aliases = array_values(array_unique(array_filter(array_map(
            fn (mixed $alias): string => trim((string) $alias),
            $aliases,
        ), fn (string $alias): bool => $alias !== '')));

        foreach ($aliases as $alias) {
            if (mb_strlen($alias) > 80) {
                throw new RuntimeException('Each alias is limited to 80 characters.');
            }
        }

        $keySpecs = $rawEntry['key_specs'] ?? [];

        if (! is_array($keySpecs) || ($keySpecs !== [] && array_is_list($keySpecs))) {
            throw new RuntimeException('key_specs must be an object of spec names to short values.');
        }

        foreach ($keySpecs as $key => $value) {
            if (! is_string($key) || mb_strlen($key) > 60 || is_array($value) || is_object($value)) {
                throw new RuntimeException('Each key_specs entry needs a short key and a scalar value.');
            }
        }

        if (strlen((string) json_encode($keySpecs, JSON_THROW_ON_ERROR)) > 4000) {
            throw new RuntimeException('key_specs is too large.');
        }

        $source = trim((string) ($rawEntry['source'] ?? ''));

        if ($source === '' || mb_strlen($source) > 500) {
            throw new RuntimeException('source is required and limited to 500 characters.');
        }

        $verifiedAt = null;

        if (isset($rawEntry['verified_at']) && $rawEntry['verified_at'] !== '') {
            try {
                $verifiedAt = CarbonImmutable::parse((string) $rawEntry['verified_at']);
            } catch (Throwable) {
                throw new RuntimeException('verified_at must be a valid date.');
            }
        }

        $images = $rawEntry['images'] ?? [];

        if (! is_array($images) || ! array_is_list($images) || count($images) > 10) {
            throw new RuntimeException('images must be a list of at most 10 images.');
        }

        $validatedImages = array_map(fn (mixed $image): array => $this->validateImage($image, $root), $images);

        return [
            'slug' => $slug,
            'entry' => [
                'slug' => $slug,
                'device_type' => $deviceType,
                'make' => $make,
                'model' => $model,
                'variant' => $variant,
                'aliases' => $aliases,
                'key_specs' => $keySpecs,
                'source' => $source,
                'verified_at' => $verifiedAt,
            ],
            'images' => $validatedImages,
        ];
    }

    /**
     * @return array{path: string, kind: string, alt_text: string, attribution: ?string, license: string, source_url: ?string}
     */
    private function validateImage(mixed $image, string $root): array
    {
        if (! is_array($image) || ! is_string($image['file'] ?? null)) {
            throw new RuntimeException('Each image needs a relative file path.');
        }

        $file = trim($image['file']);

        if ($file === '' || str_starts_with($file, '/') || str_contains($file, '..')) {
            throw new RuntimeException('Image paths must be relative and must not contain "..".');
        }

        $absolute = realpath($root.'/'.$file);

        if ($absolute === false || ! str_starts_with($absolute, $root.DIRECTORY_SEPARATOR) || ! is_file($absolute)) {
            throw new RuntimeException("Image file not found inside the bundle: {$file}");
        }

        $info = @getimagesize($absolute);

        if ($info === false || ! in_array($info['mime'], self::IMAGE_TYPES, true)) {
            throw new RuntimeException("Image must be JPEG, PNG, or WebP: {$file}");
        }

        if (filesize($absolute) > 5 * 1024 * 1024 || $info[0] > 3000 || $info[1] > 3000) {
            throw new RuntimeException("Image exceeds the 5 MiB/3,000 px limit: {$file}");
        }

        $kind = (string) ($image['kind'] ?? CatalogImage::KIND_PRODUCT);

        if (! in_array($kind, [CatalogImage::KIND_PRODUCT, CatalogImage::KIND_BOARD, CatalogImage::KIND_OTHER], true)) {
            throw new RuntimeException("Image kind is invalid: {$file}");
        }

        $altText = trim((string) ($image['alt_text'] ?? ''));
        $license = trim((string) ($image['license'] ?? ''));
        $attribution = isset($image['attribution']) ? trim((string) $image['attribution']) : null;
        $sourceUrl = isset($image['source_url']) ? trim((string) $image['source_url']) : null;

        if ($altText === '' || mb_strlen($altText) > 200) {
            throw new RuntimeException("Image alt_text is required and limited to 200 characters: {$file}");
        }

        if ($license === '' || mb_strlen($license) > 80) {
            throw new RuntimeException("Image license is required and limited to 80 characters: {$file}");
        }

        if ($attribution !== null && mb_strlen($attribution) > 300) {
            throw new RuntimeException("Image attribution is limited to 300 characters: {$file}");
        }

        if ($sourceUrl !== null && $sourceUrl !== '') {
            $scheme = strtolower((string) parse_url($sourceUrl, PHP_URL_SCHEME));

            if (filter_var($sourceUrl, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
                throw new RuntimeException("Image source_url must be HTTP or HTTPS: {$file}");
            }
        }

        return [
            'path' => $absolute,
            'kind' => $kind,
            'alt_text' => $altText,
            'attribution' => $attribution !== '' ? $attribution : null,
            'license' => $license,
            'source_url' => $sourceUrl !== '' ? $sourceUrl : null,
        ];
    }

    /**
     * @param  array{path: string, kind: string, alt_text: string, attribution: ?string, license: string, source_url: ?string}  $image
     */
    private function storeImage(DeviceCatalogEntry $entry, array $image): bool
    {
        $sha256 = hash_file('sha256', $image['path']);

        if ($sha256 === false) {
            throw new RuntimeException('The image could not be hashed.');
        }

        if (CatalogImage::query()
            ->where('catalog_entry_id', $entry->id)
            ->where('sha256', $sha256)
            ->exists()) {
            return false;
        }

        $info = getimagesize($image['path']);

        if ($info === false) {
            throw new RuntimeException('The image could not be read.');
        }

        $upload = new UploadedFile(
            $image['path'],
            basename($image['path']),
            $info['mime'],
            null,
            true,
        );

        app(CatalogImageProcessor::class)->store(
            file: $upload,
            entry: $entry,
            kind: $image['kind'],
            altText: $image['alt_text'],
            attribution: $image['attribution'],
            license: $image['license'],
            sourceUrl: $image['source_url'],
        );

        return true;
    }
}

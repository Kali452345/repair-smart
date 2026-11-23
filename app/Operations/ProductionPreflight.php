<?php

namespace App\Operations;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProductionPreflight
{
    public function __construct(private readonly DatabaseSafety $database) {}

    public function checks(): array
    {
        $origin = parse_url((string) config('app.url'));
        $key = (string) config('app.key');
        $key = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        $bms = (array) config('services.bms.sms', []);
        $hubtel = (array) config('services.hubtel.sms', []);
        $bmsSender = trim((string) ($bms['sender_id'] ?? ''));
        $bmsReady = filled($bms['api_key'] ?? null)
            && ($bmsSender === '' || (preg_match('/^[A-Za-z0-9 _.-]{1,11}$/D', $bmsSender) === 1 && preg_match('/[A-Za-z0-9]/', $bmsSender) === 1))
            && ($bms['base_url'] ?? null) === 'https://api.mnotify.com'
            && (int) ($bms['timeout'] ?? 0) > 0 && (int) ($bms['timeout'] ?? 0) < 30
            && (int) ($bms['connect_timeout'] ?? 0) > 0 && (int) ($bms['connect_timeout'] ?? 0) <= (int) ($bms['timeout'] ?? 0);
        $hubtelReady = filled($hubtel['client_id'] ?? null) && filled($hubtel['client_secret'] ?? null)
            && preg_match('/^[A-Za-z0-9]{1,11}$/D', (string) ($hubtel['sender_id'] ?? '')) === 1
            && ($hubtel['base_url'] ?? null) === 'https://sms.hubtel.com'
            && (int) ($hubtel['timeout'] ?? 0) > 0 && (int) ($hubtel['timeout'] ?? 0) < 30
            && (int) ($hubtel['connect_timeout'] ?? 0) > 0 && (int) ($hubtel['connect_timeout'] ?? 0) <= (int) ($hubtel['timeout'] ?? 0);
        $mail = (string) config('mail.default');
        $checks = [
            Check::result('environment', app()->environment('production'), 'Set APP_ENV=production on the official host.'),
            Check::result('debug_disabled', config('app.debug') === false, 'Set APP_DEBUG=false and rebuild configuration cache.'),
            Check::result('https_origin', is_array($origin) && ($origin['scheme'] ?? null) === 'https'
                && filled($origin['host'] ?? null) && ! isset($origin['user']) && ! isset($origin['pass'])
                && ! isset($origin['query']) && ! isset($origin['fragment'])
                && in_array($origin['path'] ?? '', ['', '/'], true), 'Set APP_URL to the approved HTTPS origin without credentials, paths, or query strings.'),
            Check::result('encryption_key', is_string($key) && Encrypter::supported($key, (string) config('app.cipher')),
                'Install a valid protected APP_KEY and escrow it separately from data backups.'),
            Check::result('secure_session', config('session.secure') === true && config('session.http_only') === true
                && in_array(config('session.same_site'), ['lax', 'strict'], true), 'Use secure, HTTP-only sessions with SameSite lax or strict.'),
            Check::result('persistent_services', config('session.driver') === 'database' && config('cache.default') === 'database'
                && config('queue.default') === 'database', 'Use the documented shared database session/cache/queue configuration for this release.'),
            Check::result('queue_retry_window', (int) config('queue.connections.database.retry_after') > 60,
                'Keep database queue retry_after above the documented 60-second worker timeout.'),
            Check::result('sms_delivery', config('services.sms_delivery_enabled') === true && ($bmsReady || $hubtelReady),
                'Configure the approved BMS Africa or Hubtel endpoint/credentials/sender and enable delivery; keep HTTP timeouts within the 30-second SMS job timeout.'),
            Check::result('transactional_mail', in_array($mail, ['smtp', 'ses', 'postmark', 'resend', 'sendmail'], true)
                && ! in_array(config("mail.mailers.{$mail}.transport"), ['log', 'array', null], true),
                'Configure real transactional mail; log/array/fallback delivery is not an official password-reset channel.'),
            Check::result('runtime_secrets', blank(config('database.connections.pgsql_migration.password'))
                && blank(config('database.connections.pgsql_migration.url')),
                'Remove migration credentials from the runtime; provide them only to the isolated migration job.'),
            Check::result('compiled_assets', is_file(public_path('build/manifest.json')) && is_file(public_path('build/counter-release.json'))
                && ! is_file(public_path('hot')), 'Build release assets and remove the Vite hot-file before publication.'),
            Check::result('configuration_cached', app()->configurationIsCached(), 'Compile production config after installing runtime secrets.'),
        ];

        try {
            $pending = array_diff(array_map(fn ($file) => pathinfo($file, PATHINFO_FILENAME), glob(database_path('migrations/*.php')) ?: []),
                DB::table('migrations')->pluck('migration')->all());
            $checks[] = Check::result('migrations_current', $pending === [], 'Apply pending migrations using the separate migrator.', ['pending' => count($pending)]);
        } catch (Throwable) {
            $checks[] = Check::result('migrations_current', false, 'Check connectivity and migration history privately.');
        }

        return [...$checks, ...$this->database->checks()];
    }
}

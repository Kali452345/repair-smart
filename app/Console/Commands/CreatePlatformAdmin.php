<?php

namespace App\Console\Commands;

use App\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreatePlatformAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'platform:create-admin
                            {email : The platform administrator email address}
                            {--name= : The display name}
                            {--generate-password : Generate a random password and show it once}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the first platform administrator without a seeded password';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $name = trim((string) ($this->option('name') ?: Str::headline(Str::before($email, '@'))));

        $validator = Validator::make(
            ['email' => $email, 'name' => $name],
            [
                'email' => ['required', 'email:rfc', 'max:255'],
                'name' => ['required', 'string', 'max:255'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (User::query()->where('is_platform_admin', true)->exists()) {
            $this->error('A platform administrator already exists.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with that email address already exists.');

            return self::FAILURE;
        }

        $generated = (bool) $this->option('generate-password');

        if ($generated) {
            $password = Str::password(32);
        } else {
            $password = (string) $this->secret('Password');
            $confirmation = (string) $this->secret('Confirm password');

            if ($password === '' || ! hash_equals($password, $confirmation)) {
                $this->error('The password confirmation does not match.');

                return self::FAILURE;
            }

            if (strlen($password) < 12) {
                $this->error('The password must be at least 12 characters.');

                return self::FAILURE;
            }
        }

        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = Hash::make($password);
        $user->email_verified_at = now();
        $user->is_platform_admin = true;
        $user->enabled = true;

        DB::transaction(function () use ($user): void {
            $user->save();

            app(AuditLogger::class)->record(
                action: 'platform.admin.created',
                targetType: 'user',
                targetId: (string) $user->id,
                changedFields: ['name', 'email', 'is_platform_admin', 'enabled'],
                summary: 'Created the first platform administrator.',
            );
        });

        $this->info("Platform administrator created: {$email}");

        if ($generated) {
            $this->warn("Generated password (shown once): {$password}");
            $this->warn('Store it securely now; it cannot be shown again.');
        }

        return self::SUCCESS;
    }
}

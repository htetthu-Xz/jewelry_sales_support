<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create a shop administrator interactively';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command interactively to enter the password securely.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Full name'));
        $email = mb_strtolower(trim((string) $this->ask('Email address')));
        $validator = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        // Never fall back to echoing a password on an unsupported terminal.
        $password = $this->secret('Password (at least 8 characters)', false);
        if (! is_string($password) || mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Use at least 8 characters and no more than 72 bytes.');

            return self::FAILURE;
        }

        $confirmation = $this->secret('Confirm password', false);
        if (! is_string($confirmation) || ! hash_equals($password, $confirmation)) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password): void {
                $admin = new User(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
                $admin->forceFill([
                    'is_admin' => true,
                    'internal_role' => 'admin',
                    'is_active' => true,
                    'must_change_password' => false,
                    'auth_version' => 0,
                ])->save();

                // The audit schema requires an actor; identify this as CLI provisioning,
                // not an action by an authenticated web account.
                DB::table('internal_account_events')->insert([
                    'user_id' => $admin->id,
                    'actor_id' => $admin->id,
                    'action' => 'created_cli',
                    'details' => json_encode(['role' => 'admin', 'source' => 'artisan'], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('An account with this email already exists. No account was changed.');

            return self::FAILURE;
        }

        $this->info('Admin account created. Sign in at /admin/login.');

        return self::SUCCESS;
    }
}

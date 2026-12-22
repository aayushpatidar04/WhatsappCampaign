<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\WhatsappAccount;
use Illuminate\Console\Command;

class CreateAdminFromEnv extends Command
{
    protected $signature = 'admin:create-from-env {--reset-password : Reset the admin password to AUTH_PASSWORD}';

    protected $description = 'Create/update the super admin from AUTH_USERNAME and AUTH_PASSWORD and assign unowned accounts';

    public function handle(): int
    {
        $email = config('app.auth_username');
        $password = config('app.auth_password');

        if (empty($email) || empty($password)) {
            $this->error('AUTH_USERNAME and AUTH_PASSWORD must be set in .env');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $user = User::create([
                'name' => strstr($email, '@', true) ?: 'Admin',
                'email' => $email,
                'password' => $password,
                'role' => 'super_admin',
            ]);
            $this->info("Created super admin: {$user->email} (ID {$user->id})");
        } else {
            $user->update(['role' => 'super_admin']);

            if ($this->option('reset-password')) {
                $user->update(['password' => $password]);
                $this->info("Reset password for super admin: {$user->email}");
            }

            $this->info("Super admin ready: {$user->email} (ID {$user->id})");
        }

        $assigned = WhatsappAccount::whereNull('user_id')->update(['user_id' => $user->id]);

        if ($assigned > 0) {
            $this->info("Assigned {$assigned} previously unowned WhatsApp account(s) to this user.");
        }

        return self::SUCCESS;
    }
}
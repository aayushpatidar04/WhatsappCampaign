<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateUser extends Command
{
    protected $signature = 'user:create {name} {email} {password} {--admin : Create as super admin}';

    protected $description = 'Create a new user';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (User::where('email', $email)->exists()) {
            $this->error("A user with email {$email} already exists.");
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $this->argument('name'),
            'email' => $email,
            'password' => $this->argument('password'),
            'role' => $this->option('admin') ? 'super_admin' : 'user',
        ]);

        $this->info("User created: {$user->email} (ID {$user->id}) with role {$user->role}.");

        return self::SUCCESS;
    }
}
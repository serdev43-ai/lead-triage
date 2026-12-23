<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetupCommand extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Prepare the installation: migrations and the panel user (safe to repeat)';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        // Only creates the user: a password changed later must survive a restart.
        User::firstOrCreate(
            ['email' => config('leads.admin.email')],
            ['name' => 'Manager', 'password' => Hash::make(config('leads.admin.password'))],
        );

        return self::SUCCESS;
    }
}

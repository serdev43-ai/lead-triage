<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetupCommand extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Prepare the installation: migrations, the panel user and demo data (safe to repeat)';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);

        // Only creates the user: a password changed later must survive a restart.
        User::firstOrCreate(
            ['email' => config('leads.admin.email')],
            ['name' => 'Manager', 'password' => Hash::make(config('leads.admin.password'))],
        );

        if (config('leads.demo_mode') && Lead::doesntExist()) {
            $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        }

        return self::SUCCESS;
    }
}

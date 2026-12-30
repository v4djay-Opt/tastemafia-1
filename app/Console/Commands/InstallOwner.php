<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class InstallOwner extends Command
{
    protected $signature = 'tm:install-owner {--email=} {--name=}';

    protected $description = 'Create the first owner account (interactive, secure)';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Owner email');
        $name = $this->option('name') ?: $this->ask('Owner name', 'Owner');
        $password = $this->secret('Password (min 8 chars, hidden)');
        if (strlen($password) < 8) {
            $this->error('Password too short');

            return 1;
        }
        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => Hash::make($password), 'role' => 'owner', 'is_active' => true]);
        foreach (['catalogue.edit', 'offers.manage', 'cms.manage', 'staff.manage', 'reports.all', 'refunds.approve'] as $k) {
            Permission::firstOrCreate(['key' => $k], ['label' => ucwords(str_replace(['.', '_'], ' ', $k))]);
        }
        $this->info("Owner {$email} ready. Sign in at /admin");

        return 0;
    }
}

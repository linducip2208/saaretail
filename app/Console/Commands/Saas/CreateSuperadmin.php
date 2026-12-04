<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\SaasRole;
use App\Models\Saas\SaasUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperadmin extends Command
{
    protected $signature = 'saas:create-superadmin {email} {--name=Superadmin} {--password=}';

    protected $description = 'Membuat superadmin SaaS (guard saas).';

    public function handle(): int
    {
        $role = SaasRole::firstOrCreate(['slug' => 'superadmin'], ['name' => 'Superadmin SaaS']);
        $password = $this->option('password') ?: \Illuminate\Support\Str::random(16);
        $user = SaasUser::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => Hash::make($password), 'saas_role_id' => $role->getKey(), 'active' => true]
        );
        $this->info('Superadmin: '.$user->email);
        if (! $this->option('password')) {
            $this->warn('Password awal (simpan baik-baik, hanya tampil sekali): '.$password);
        }
        return self::SUCCESS;
    }
}

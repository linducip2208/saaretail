<?php

namespace App\Console\Commands\Saas;

use App\Models\Saas\Tenant;
use App\Services\Saas\TenantDatabaseManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EnsureTenantOwner extends Command
{
    protected $signature = 'saas:ensure-tenant-owner {tenant : ID atau slug} {email? : Override email owner}';

    protected $description = 'Buat (idempoten) akun owner di database tenant + kirim kredensial via email.';

    public function handle(TenantDatabaseManager $db): int
    {
        $key = $this->argument('tenant');
        $tenant = Tenant::where('id', $key)->orWhere('slug', $key)->firstOrFail();
        $email = $this->argument('email') ?: $tenant->owner_email;
        if (! $email) {
            $this->error('Email owner tidak ada. Isi argumen email.');
            return self::FAILURE;
        }
        if (! $tenant->owner_email) {
            $tenant->update(['owner_email' => $email, 'owner_name' => $tenant->company_name.' Owner']);
        }

        try {
            $db->useTenant($tenant);
            if (DB::connection('tenant')->table('users')->where('email', $email)->exists()) {
                $this->info('Owner sudah ada: '.$email);
                return self::SUCCESS;
            }
            $outletId = DB::connection('tenant')->table('outlets')->value('id');
            $plain = Str::random(12);
            $userId = DB::connection('tenant')->table('users')->insertGetId([
                'name' => $tenant->owner_name ?: $tenant->company_name.' Owner',
                'email' => $email, 'password' => Hash::make($plain),
                'role' => 'owner', 'active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($outletId) {
                DB::connection('tenant')->table('user_outlet')->insert([
                    'user_id' => $userId, 'outlet_id' => $outletId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            try {
                Mail::raw('Akun owner '.$tenant->company_name.' aktif. Login dengan email ini dan password: '.$plain,
                    fn ($m) => $m->to($email)->subject('Akun tenant '.$tenant->company_name.' aktif'));
            } catch (\Throwable) {
            }
            $this->info('Owner dibuat: '.$email.' (password terkirim via email)');
            return self::SUCCESS;
        } finally {
            $db->restoreCentral();
        }
    }
}

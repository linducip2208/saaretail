<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRecipientsTest extends TestCase
{
    use RefreshDatabase;

    public function test_notify_targets_mencakup_pivot_dan_owner_string(): void
    {
        $perm = Permission::create(['name' => 'Lihat Finance', 'slug' => 'view-finance', 'group' => 'finance']);
        $role = Role::create(['name' => 'Keuangan', 'slug' => 'keuangan', 'description' => 'test']);
        $role->permissions()->attach($perm->id);

        // User dengan hak via pivot saja (role string 'kasir' tanpa star).
        $pivot = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $pivot->roles()->attach($role->id);

        // Owner string lawas selalu masuk walau tanpa pivot.
        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);

        // Kasir polos tanpa hak apa pun + user nonaktif ber-hak.
        $plain = User::factory()->create(['role' => 'kasir', 'active' => true]);
        $inactive = User::factory()->create(['role' => 'kasir', 'active' => false]);
        $inactive->roles()->attach($role->id);

        $ids = User::notifyTargets(['*', 'view-finance'])->pluck('id')->all();

        $this->assertContains($pivot->id, $ids);
        $this->assertContains($owner->id, $ids);
        $this->assertNotContains($plain->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
    }

    public function test_notify_targets_tanpa_perm_hanya_owner_dan_star(): void
    {
        $star = Permission::create(['name' => 'Super Admin', 'slug' => '*', 'group' => 'special']);
        $role = Role::create(['name' => 'Bos', 'slug' => 'bos', 'description' => 'test']);
        $role->permissions()->attach($star->id);
        $starUser = User::factory()->create(['role' => 'manager', 'active' => true]);
        $starUser->roles()->attach($role->id);

        $owner = User::factory()->create(['role' => 'owner', 'active' => true]);
        $plain = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $ids = User::notifyTargets()->pluck('id')->all();

        $this->assertContains($starUser->id, $ids);
        $this->assertContains($owner->id, $ids);
        $this->assertNotContains($plain->id, $ids);
    }

    public function test_operational_alert_menulis_payload_generik(): void
    {
        $user = User::factory()->create(['role' => 'kasir', 'active' => true]);

        $user->notify(new \App\Notifications\OperationalAlert('Stok Rendah', '5 produk menipis', 'warning'));

        $row = \Illuminate\Support\Facades\DB::table('notifications')->first();
        $this->assertNotNull($row);
        $this->assertSame(\App\Notifications\OperationalAlert::class, $row->type);
        $data = json_decode((string) $row->data, true);
        // Kunci generik yang dibaca halaman /app/notifications.
        $this->assertSame('Stok Rendah', $data['title']);
        $this->assertSame('5 produk menipis', $data['body']);
        $this->assertSame('warning', $data['level']);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kelola pengguna & hak akses role dari UI Tillora (/app/team/*).
 */
class TeamAppTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create([
            'name' => 'Owner', 'email' => 'owner@team.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    private function kasir(): User
    {
        return User::create([
            'name' => 'Kasir', 'email' => 'kasir@team.test',
            'password' => 'password', 'role' => 'kasir', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan_login(): void
    {
        $this->get('/app/team/users')->assertRedirect('/login');
        $this->get('/app/team/roles')->assertRedirect('/login');
    }

    public function test_kasir_ditolak(): void
    {
        $this->actingAs($this->kasir());

        $this->get('/app/team/users')->assertForbidden();
        $this->get('/app/team/roles')->assertForbidden();
    }

    public function test_crud_pengguna(): void
    {
        $this->actingAs($this->owner());
        $outlet = Outlet::create(['name' => 'Pusat', 'code' => 'PST', 'active' => true]);
        Role::firstOrCreate(['slug' => 'kasir'], ['name' => 'Kasir']);
        Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);

        $this->post('/app/team/users', [
            'name' => 'Kasir Baru', 'email' => 'baru@team.test',
            'password' => 'password123', 'role' => 'kasir',
            'outlet_ids' => [$outlet->id],
        ])->assertRedirect();

        $user = User::where('email', 'baru@team.test')->firstOrFail();
        $this->assertTrue($user->roles()->where('slug', 'kasir')->exists());
        $this->assertTrue($user->outlets()->where('outlets.id', $outlet->id)->exists());

        $this->put("/app/team/users/{$user->id}", [
            'name' => 'Kasir Baru', 'email' => 'baru@team.test',
            'role' => 'admin', 'outlet_ids' => [],
        ])->assertRedirect(route('team.users'));
        $this->assertSame('admin', $user->fresh()->role);

        $this->post("/app/team/users/{$user->id}/toggle")->assertRedirect();
        $this->assertFalse((bool) $user->fresh()->active);

        $this->delete("/app/team/users/{$user->id}")->assertRedirect(route('team.users'));
        $this->assertSame(0, User::where('email', 'baru@team.test')->count());
    }

    public function test_tidak_bisa_nonaktif_hapus_diri_sendiri(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->post("/app/team/users/{$owner->id}/toggle")->assertStatus(422);
        $this->delete("/app/team/users/{$owner->id}")->assertStatus(422);
        $this->assertTrue((bool) $owner->fresh()->active);
    }

    public function test_matriks_hak_akses_role(): void
    {
        $this->actingAs($this->owner());

        $manager = Role::firstOrCreate(['slug' => 'manager'], ['name' => 'Manager']);
        $perm = Permission::firstOrCreate(
            ['slug' => 'view-website'],
            ['name' => 'Lihat Website', 'group' => 'website']
        );

        $this->get('/app/team/roles?role=manager')->assertOk()->assertSee('Hak akses role');

        $this->put("/app/team/roles/{$manager->id}", ['permissions' => [$perm->id]])
            ->assertRedirect();
        $this->assertTrue($manager->permissions()->where('slug', 'view-website')->exists());

        $this->put("/app/team/roles/{$manager->id}", ['permissions' => []])
            ->assertRedirect();
        $this->assertFalse($manager->permissions()->where('slug', 'view-website')->exists());
    }
}

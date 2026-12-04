<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Single UI Tillora: menu & halaman dibedakan per role.
 * Permission di-test dibuat mirip RolePermissionSeeder agar realistis.
 */
class RoleMenuTest extends TestCase
{
    use RefreshDatabase;

    private ?User $kasirUser = null;
    private ?User $ownerUser = null;

    private function permission(string $slug, string $group = 'test'): Permission
    {
        return Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => $group]);
    }

    private function role(string $slug, array $perms): Role
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
        $ids = collect($perms)->map(fn ($s) => $this->permission($s)->id)->all();
        $role->permissions()->sync($ids);

        return $role;
    }

    private function kasir(): User
    {
        if ($this->kasirUser) {
            return $this->kasirUser;
        }
        // Cerminan RolePermissionSeeder untuk kasir.
        $role = $this->role('kasir-test', ['pos-access', 'view-transaksi', 'view-inventori', 'view-operasional']);
        $user = User::create([
            'name' => 'Kasir', 'email' => 'kasir@role.test',
            'password' => 'password', 'role' => 'kasir-test', 'active' => true,
        ]);
        $user->assignRole($role);

        return $this->kasirUser = $user;
    }

    private function owner(): User
    {
        if ($this->ownerUser) {
            return $this->ownerUser;
        }

        return $this->ownerUser = User::create([
            'name' => 'Owner', 'email' => 'owner@role.test',
            'password' => 'password', 'role' => 'owner', 'active' => true,
        ]);
    }

    public function test_tamu_dialihkan_login(): void
    {
        $this->get('/app/website/brand')->assertRedirect('/login');
        $this->get('/app/team/users')->assertRedirect('/login');
        $this->get('/app/sales-list')->assertRedirect('/login');
    }

    public function test_kasir_ditolak_di_halaman_terbatas(): void
    {
        $this->actingAs($this->kasir());
        $this->get('/app/website/brand')->assertForbidden();
        $this->get('/app/team/users')->assertForbidden();
        $this->get('/app/website/license')->assertForbidden();
    }

    public function test_nav_membedakan_per_role(): void
    {
        $ownerHtml = $this->actingAs($this->owner())->get('/app')->content();
        foreach (['/app/pos', '/app/sales-list', '/app/website/brand', '/app/team/users', 'Master Data'] as $needle) {
            $this->assertStringContainsString($needle, $ownerHtml, "Owner harus melihat: $needle");
        }

        $kasirHtml = $this->actingAs($this->kasir())->get('/app')->content();
        $this->assertStringContainsString('/app/pos', $kasirHtml);
        $this->assertStringContainsString('/app/sales-list', $kasirHtml);
        $this->assertStringNotContainsString('/app/website/brand', $kasirHtml);
        $this->assertStringNotContainsString('/app/team/users', $kasirHtml);
        $this->assertStringNotContainsString('/app/reports-overview', $kasirHtml);
        $this->assertStringNotContainsString('Panel Admin', $kasirHtml);
    }

    public function test_halaman_dijaga_per_role(): void
    {
        $this->actingAs($this->kasir())->get('/app/sales-list')->assertOk();
        $this->actingAs($this->kasir())->get('/app/products-list')->assertOk();
        $this->actingAs($this->kasir())->get('/app/website/pages')->assertForbidden();
        $this->actingAs($this->kasir())->get('/app/team/users')->assertForbidden();
        $this->actingAs($this->kasir())->get('/app/reports-overview')->assertForbidden();

        $this->actingAs($this->owner())->get('/app/sales-list')->assertOk();
    }

    public function test_aksi_simpan_dijaga_per_role(): void
    {
        $this->actingAs($this->kasir())
            ->post('/app/store/product', ['name' => 'X', 'selling_price' => 1000])
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWithRole(string $slug): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $slug)->value('id'),
        ]);
    }

    public function test_admin_can_view_user_list(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk();
    }

    public function test_non_admin_is_forbidden(): void
    {
        $mahasiswa = $this->userWithRole('mahasiswa');

        $this->actingAs($mahasiswa)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_create_user_and_audit_is_logged(): void
    {
        $admin = $this->userWithRole('admin');
        $dosenRoleId = Role::where('slug', 'dosen')->value('id');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Dosen Baru',
                'email' => 'dosenbaru@sia.test',
                'role_id' => $dosenRoleId,
                'is_active' => true,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'dosenbaru@sia.test',
            'role_id' => $dosenRoleId,
        ]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created']);
    }

    public function test_admin_can_reset_password(): void
    {
        $admin = $this->userWithRole('admin');
        $target = $this->userWithRole('dosen');

        $this->actingAs($admin)
            ->put(route('admin.users.reset-password', $target), [
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])
            ->assertRedirect();

        $this->assertTrue(
            password_verify('newsecret123', $target->fresh()->password),
        );
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_inactive_user_is_logged_out(): void
    {
        $user = $this->userWithRole('admin');
        $user->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}

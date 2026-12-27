<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_only_admin_can_open_user_management(): void
    {
        $this->actingAs($this->user('staff1'))->get('/users')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/users')->assertOk();
    }

    public function test_admin_can_create_staff(): void
    {
        $this->actingAs($this->user('admin'))->post('/users', [
            'name' => 'New Staff', 'email' => 'new@demo.test', 'role' => 'staff',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('staff', $this->user('new')->role);
    }

    public function test_admin_cannot_delete_self_or_an_organizer(): void
    {
        $this->actingAs($this->user('admin'));

        foreach (['admin', 'staff1'] as $account) {
            $user = $this->user($account);
            $this->delete("/users/{$user->id}")->assertSessionHasErrors('user');
            $this->assertModelExists($user);
        }
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
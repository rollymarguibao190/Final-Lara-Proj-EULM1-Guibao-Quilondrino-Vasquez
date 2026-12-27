<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_organization_with_events_cannot_be_deleted(): void
    {
        $organization = Organization::where('name', 'Demo Organization 5')->firstOrFail();

        $this->actingAs($this->user('admin'))
            ->delete("/organizations/{$organization->id}")
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($organization);
    }

    public function test_only_admin_can_delete_an_empty_organization(): void
    {
        $organization = Organization::forceCreate([
            'name' => 'Empty', 'category' => 'Academic', 'organizer_id' => $this->user('staff11')->id,
        ]);

        $this->actingAs($this->user('staff11'))
            ->delete("/organizations/{$organization->id}")
            ->assertForbidden();

        $this->actingAs($this->user('admin'))
            ->delete("/organizations/{$organization->id}")
            ->assertRedirect('/organizations');

        $this->assertModelMissing($organization);
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
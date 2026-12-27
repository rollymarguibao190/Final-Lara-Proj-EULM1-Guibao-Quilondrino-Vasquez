<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_student_does_not_see_pending_events_on_organization_page(): void
    {
        $this->actingAs($this->user('student'))
            ->get('/organizations/'.$this->organization()->id)
            ->assertViewHas('events', fn ($events) => $events->count() === 1);
    }

    public function test_students_and_other_staff_cannot_edit(): void
    {
        foreach (['student', 'staff1'] as $account) {
            $this->actingAs($this->user($account))
                ->put('/organizations/'.$this->organization()->id, ['name' => 'Hacked', 'category' => 'Academic'])
                ->assertForbidden();
        }
    }

    public function test_owner_can_edit_but_cannot_change_organizer(): void
    {
        $organization = $this->organization();

        $this->actingAs($this->user('staff5'))
            ->put("/organizations/{$organization->id}", [
                'name' => 'Renamed', 'category' => 'Academic', 'organizer_id' => $this->user('staff11')->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $organization->refresh()->name);
        $this->assertEquals($this->user('staff5')->id, $organization->organizer_id);
    }

    private function organization(): Organization
    {
        return $this->user('staff5')->organization()->firstOrFail();
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
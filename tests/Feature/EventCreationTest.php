<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_staff_cannot_fake_organization_or_status(): void
    {
        $staff = $this->user('staff1');
        $other = $this->user('staff2')->organization;

        $this->actingAs($staff)
            ->post('/events', $this->data(['organization_id' => $other->id, 'status' => 'approved']))
            ->assertSessionHasNoErrors();

        $event = Event::where('title', 'New Event')->firstOrFail();

        $this->assertEquals($staff->organization->id, $event->organization_id);
        $this->assertSame('pending', $event->status);
    }

    public function test_students_and_admins_cannot_create_events(): void
    {
        foreach (['student', 'admin'] as $account) {
            $this->actingAs($this->user($account))
                ->post('/events', $this->data())
                ->assertForbidden();
        }

        $this->assertSame(20, Event::count());
    }

    public function test_end_must_be_after_start(): void
    {
        $data = $this->data(['end_at' => now()->addDays(29)->format('Y-m-d\TH:i')]);

        $this->actingAs($this->user('staff1'))
            ->post('/events', $data)
            ->assertSessionHasErrors('end_at');
    }

    public function test_same_event_cannot_be_submitted_twice(): void
    {
        $data = $this->data();

        $this->actingAs($this->user('staff1'))->post('/events', $data);
        $this->post('/events', $data)->assertSessionHasErrors('title');

        $this->assertSame(1, Event::where('title', 'New Event')->count());
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }

    private function data(array $changes = []): array
    {
        return array_merge([
            'title' => 'New Event',
            'description' => 'Test event',
            'category' => 'Academic',
            'venue' => 'Gym',
            'start_at' => now()->addDays(30)->format('Y-m-d\TH:i'),
            'end_at' => now()->addDays(31)->format('Y-m-d\TH:i'),
            'capacity' => 20,
        ], $changes);
    }
}
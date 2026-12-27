<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventSafetyTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        $this->event = Event::where('title', 'Demo Event 1')->firstOrFail();

        foreach (['student', 'staff2'] as $account) {
            Registration::create(['user_id' => $this->user($account)->id, 'event_id' => $this->event->id]);
        }
    }

    public function test_event_with_registrations_cannot_be_deleted(): void
    {
        $this->actingAs($this->user('admin'))
            ->delete("/events/{$this->event->id}")
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($this->event);
    }

    public function test_capacity_cannot_drop_below_registrations(): void
    {
        $data = $this->event->only(['title', 'description', 'category', 'venue']) + [
            'start_at' => $this->event->start_at->format('Y-m-d\TH:i'),
            'end_at' => $this->event->end_at->format('Y-m-d\TH:i'),
            'capacity' => 1,
        ];

        $this->actingAs($this->user('staff1'))
            ->put("/events/{$this->event->id}", $data)
            ->assertSessionHasErrors('capacity');
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
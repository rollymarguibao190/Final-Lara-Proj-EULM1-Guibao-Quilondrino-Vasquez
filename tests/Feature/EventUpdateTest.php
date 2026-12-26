<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_changing_an_approved_event_returns_it_to_pending(): void
    {
        $this->save('staff1', ['venue' => 'New Venue']);

        $this->assertSame('pending', $this->event()->status);
        $this->assertNull($this->event()->reviewed_by);
    }

    public function test_saving_without_changes_keeps_approval(): void
    {
        $this->save('staff1')->assertSessionHasNoErrors();

        $this->assertSame('approved', $this->event()->status);
    }

    public function test_other_staff_cannot_edit_the_event(): void
    {
        $this->save('staff2', ['venue' => 'Hacked'])->assertNotFound();

        $this->assertSame('Main Auditorium', $this->event()->venue);
    }

    public function test_started_events_cannot_be_edited(): void
    {
        $this->event()->forceFill(['start_at' => now()->subHour()])->save();

        $this->save('staff1')->assertForbidden();
    }

    private function event(): Event
    {
        return Event::where('title', 'Demo Event 1')->firstOrFail();
    }

    private function save(string $account, array $changes = [])
    {
        $event = $this->event();

        return $this->actingAs(User::where('email', "{$account}@demo.test")->firstOrFail())
            ->put("/events/{$event->id}", array_merge([
                'title' => $event->title,
                'description' => $event->description,
                'category' => $event->category,
                'venue' => $event->venue,
                'start_at' => $event->start_at->format('Y-m-d\TH:i'),
                'end_at' => $event->end_at->format('Y-m-d\TH:i'),
                'capacity' => $event->capacity,
            ], $changes));
    }
}
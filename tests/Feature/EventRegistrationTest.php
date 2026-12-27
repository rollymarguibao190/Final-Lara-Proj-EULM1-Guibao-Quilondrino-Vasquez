<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_student_can_register_cancel_and_register_again(): void
    {
        $url = "/events/{$this->event('Demo Event 1')->id}/registration";
        $this->actingAs($this->user('student'));

        $this->post($url);
        $this->patch($url);
        $this->post($url)->assertSessionHasNoErrors();

        $this->assertSame(1, Registration::count());
        $this->assertSame('registered', Registration::first()->status);
    }

    public function test_full_event_is_refused(): void
    {
        $event = $this->event('Demo Event 1');
        $event->forceFill(['capacity' => 1])->save();
        Registration::create(['user_id' => $this->user('staff2')->id, 'event_id' => $event->id]);

        $this->actingAs($this->user('student'))
            ->post("/events/{$event->id}/registration")
            ->assertSessionHasErrors('registration');
    }

    public function test_pending_events_and_non_students_are_refused(): void
    {
        $this->actingAs($this->user('student'))
            ->post("/events/{$this->event('Demo Event 15')->id}/registration")
            ->assertNotFound();

        $this->actingAs($this->user('staff1'))
            ->post("/events/{$this->event('Demo Event 1')->id}/registration")
            ->assertForbidden();
    }

    private function event(string $title): Event
    {
        return Event::where('title', $title)->firstOrFail();
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
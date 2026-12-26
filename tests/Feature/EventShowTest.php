<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_open_a_pending_event(): void
    {
        $this->assertStatusFor('student', 'Demo Event 1', 200);
        $this->assertStatusFor('student', 'Demo Event 15', 404);
    }

    public function test_only_the_owner_staff_can_open_a_pending_event(): void
    {
        $this->assertStatusFor('staff5', 'Demo Event 15', 200);
        $this->assertStatusFor('staff1', 'Demo Event 15', 404);
    }

    private function assertStatusFor(string $account, string $title, int $status): void
    {
        $this->seed(DemoSeeder::class);

        $event = Event::where('title', $title)->firstOrFail();
        $user = User::where('email', "{$account}@demo.test")->firstOrFail();

        $this->actingAs($user)->get("/events/{$event->id}")->assertStatus($status);
    }
}
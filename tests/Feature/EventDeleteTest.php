<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_delete_an_event(): void
    {
        $this->seed(DemoSeeder::class);
        $event = Event::where('title', 'Demo Event 1')->firstOrFail();

        foreach (['student', 'staff1'] as $account) {
            $this->actingAs($this->user($account))
                ->delete("/events/{$event->id}")
                ->assertForbidden();
        }

        $this->assertModelExists($event);

        $this->actingAs($this->user('admin'))
            ->delete("/events/{$event->id}")
            ->assertRedirect('/events');

        $this->assertModelMissing($event);
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
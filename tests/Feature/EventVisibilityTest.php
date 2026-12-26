<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_log_in(): void
    {
        $this->get('/events')->assertRedirect('/login');
    }

    public function test_admin_sees_all_events(): void
    {
        $this->assertEventCount('admin', 20);
    }

    public function test_student_sees_only_approved_events(): void
    {
        $this->assertEventCount('student', 14);
        $this->assertEventCount('student', 0, 'Demo Event 15');
    }

    public function test_staff_can_find_their_own_pending_event(): void
    {
        $this->assertEventCount('staff5', 1, 'Demo Event 15');
    }

    public function test_staff_cannot_find_another_pending_event(): void
    {
        $this->assertEventCount('staff1', 0, 'Demo Event 15');
    }

    private function assertEventCount(string $account, int $count, string $search = ''): void
    {
        $this->seed(DemoSeeder::class);

        $user = User::where('email', "{$account}@demo.test")->firstOrFail();

        $this->actingAs($user)
            ->get('/events?search=' . urlencode($search))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->total() === $count);
    }
}
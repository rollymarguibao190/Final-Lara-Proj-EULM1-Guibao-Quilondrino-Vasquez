<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_admin_can_approve_a_pending_event(): void
    {
        $this->review('admin', $this->event()->reviewVersion());

        $this->assertSame('approved', $this->event()->status);
        $this->assertNotNull($this->event()->reviewed_by);
    }

    public function test_staff_cannot_approve_their_own_event(): void
    {
        $this->review('staff5', $this->event()->reviewVersion())->assertForbidden();

        $this->assertSame('pending', $this->event()->status);
    }

    public function test_changed_event_is_not_approved(): void
    {
        $oldVersion = $this->event()->reviewVersion();
        $this->event()->forceFill(['venue' => 'Changed'])->save();

        $this->review('admin', $oldVersion)->assertSessionHasErrors('decision');

        $this->assertSame('pending', $this->event()->status);
    }

    private function event(): Event
    {
        return Event::where('title', 'Demo Event 15')->firstOrFail();
    }

    private function review(string $account, string $version)
    {
        return $this->actingAs(User::where('email', "{$account}@demo.test")->firstOrFail())
            ->post("/events/{$this->event()->id}/review", ['decision' => 'approved', 'version' => $version]);
    }
}
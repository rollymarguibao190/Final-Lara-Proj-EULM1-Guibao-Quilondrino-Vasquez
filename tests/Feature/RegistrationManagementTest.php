<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationManagementTest extends TestCase
{
    use RefreshDatabase;

    private Registration $registration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);

        $this->registration = Registration::create([
            'user_id' => $this->user('student')->id,
            'event_id' => Event::where('title', 'Demo Event 1')->firstOrFail()->id,
        ]);
    }

    public function test_other_staff_see_nothing_and_cannot_update(): void
    {
        $this->actingAs($this->user('staff2'))
            ->get('/registrations')
            ->assertViewHas('registrations', fn ($list) => $list->total() === 0);

        $this->patch("/registrations/{$this->registration->id}", ['status' => 'cancelled'])->assertForbidden();
    }

    public function test_owner_staff_can_update_but_only_admin_deletes(): void
    {
        $url = "/registrations/{$this->registration->id}";

        $this->actingAs($this->user('staff1'))->patch($url, ['status' => 'cancelled']);
        $this->assertSame('cancelled', $this->registration->refresh()->status);
        $this->delete($url)->assertForbidden();

        $this->actingAs($this->user('admin'))->delete($url);
        $this->assertModelMissing($this->registration);
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
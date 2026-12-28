<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public function test_admin_can_add_once_only(): void
    {
        $this->actingAs($this->user('admin'));

        $this->post('/registrations', $this->data())->assertSessionHasNoErrors();
        $this->post('/registrations', $this->data())->assertSessionHasErrors('registration');

        $this->assertSame(1, Registration::count());
    }

    public function test_other_staff_and_students_cannot_add(): void
    {
        $this->actingAs($this->user('staff2'))
            ->post('/registrations', $this->data())
            ->assertSessionHasErrors('event_id');

        $this->actingAs($this->user('student'))
            ->post('/registrations', $this->data())
            ->assertForbidden();
    }

    private function data(): array
    {
        return [
            'user_id' => $this->user('student')->id,
            'event_id' => Event::where('title', 'Demo Event 1')->firstOrFail()->id,
        ];
    }

    private function user(string $account): User
    {
        return User::where('email', "{$account}@demo.test")->firstOrFail();
    }
}
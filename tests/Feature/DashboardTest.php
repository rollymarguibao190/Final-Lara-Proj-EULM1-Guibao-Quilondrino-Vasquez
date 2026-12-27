<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_respect_the_role(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (['admin' => 20, 'student' => 14] as $account => $count) {
            $this->actingAs(User::where('email', "{$account}@demo.test")->firstOrFail())
                ->get('/dashboard')
                ->assertOk()
                ->assertViewHas('cards', fn ($cards) => $cards['Events'] === $count);
        }
    }
}
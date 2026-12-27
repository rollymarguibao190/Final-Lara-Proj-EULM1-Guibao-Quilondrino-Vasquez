<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->user('admin@demo.test', 'Demo Admin', 'admin');
        $this->user('student@demo.test', 'Demo Student', 'student');
        $this->user('staff11@demo.test', 'Demo Staff 11', 'staff');

        $organizations = [];

        for ($i = 1; $i <= 10; $i++) {
            $staff = $this->user("staff{$i}@demo.test", "Demo Staff {$i}", 'staff');

            $organizations[] = Organization::firstOrCreate(
                ['organizer_id' => $staff->id],
                ['name' => "Demo Organization {$i}", 'category' => 'Academic'],
            );
        }

        for ($i = 1; $i <= 20; $i++) {
            $status = $i <= 14 ? 'approved' : ($i <= 17 ? 'pending' : 'rejected');
            $reviewed = $status !== 'pending';
            $start = now()->addDays($i)->setTime(9, 0);

            Event::firstOrCreate(['title' => "Demo Event {$i}"], [
                'organization_id' => $organizations[($i - 1) % 10]->id,
                'description' => 'Sample event for testing.',
                'category' => 'Academic',
                'start_at' => $start,
                'end_at' => $start->copy()->addHours(3),
                'venue' => 'Main Auditorium',
                'capacity' => 50,
                'status' => $status,
                'reviewed_by' => $reviewed ? $admin->id : null,
                'reviewed_at' => $reviewed ? now() : null,
            ]);
        }
    }

    private function user(string $email, string $name, string $role): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'role' => $role, 'password' => 'password'],
        );
    }
}
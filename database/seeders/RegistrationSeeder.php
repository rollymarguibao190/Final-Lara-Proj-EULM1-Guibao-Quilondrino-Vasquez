<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class RegistrationSeeder extends Seeder
{
    public function run(): void
    {
        $events = Event::where('status', 'approved')->orderBy('id')->take(3)->get();

        foreach (range(2, 5) as $i) {
            $student = User::firstOrCreate(
                ['email' => "student{$i}@demo.test"],
                ['name' => "Demo Student {$i}", 'role' => 'student', 'password' => 'password'],
            );

            foreach ($events as $event) {
                Registration::firstOrCreate(['user_id' => $student->id, 'event_id' => $event->id]);
            }
        }
    }
}
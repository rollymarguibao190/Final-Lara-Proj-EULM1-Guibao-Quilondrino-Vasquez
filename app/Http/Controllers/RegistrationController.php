<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);

        DB::transaction(function () use ($request, $event) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            abort_unless($event->status === 'approved', 404);

            // Reuses a cancelled row, because only one is allowed per student
            $registration = $event->registrations()->firstOrNew(['user_id' => $request->user()->id]);

            $error = match (true) {
                $event->start_at->isPast() => 'Registration is closed.',
                $registration->status === 'registered' => 'You are already registered.',
                $event->registrations()->where('status', 'registered')->count() >= $event->capacity => 'This event is full.',
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(['registration' => $error]);
            }

            $registration->status = 'registered';
            $registration->registered_at = now();
            $registration->save();
        });

        return back()->with('success', 'You are registered.');
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        abort_if($event->start_at->isPast(), 403);

        $registration = $event->registrations()
            ->where('user_id', $request->user()->id)
            ->where('status', 'registered')
            ->firstOrFail();

        $registration->status = 'cancelled';
        $registration->save();

        return back()->with('success', 'Registration cancelled.');
    }
}
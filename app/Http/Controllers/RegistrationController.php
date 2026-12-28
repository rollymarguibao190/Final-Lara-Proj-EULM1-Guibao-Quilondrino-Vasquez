<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
    public function index()
    {
        $this->checkStudent();

        $registrations = Registration::with('event')
            ->where('user_id', auth()->id())
            ->latest('registered_at')
            ->get();

        return view('registrations.index', compact('registrations'));
    }

    public function create()
    {
        $this->checkStudent();

        $events = Event::withCount([
            'registrations as registered_count' => function ($query) {
                $query->where('status', 'registered');
            }
        ])
            ->where('status', 'approved')
            ->where('start_at', '>', now())
            ->get()
            ->filter(fn ($event) => $event->registered_count < $event->capacity);

        return view('registrations.create', compact('events'));
    }

    public function store(Request $request, Event $event)
    {
        $this->checkStudent();

        $result = DB::transaction(function () use ($event) {

            $lockedEvent = Event::whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEvent->status !== 'approved') {
                return 'unavailable';
            }

            if ($lockedEvent->start_at <= now()) {
                return 'started';
            }

            $alreadyRegistered = Registration::where('user_id', auth()->id())
                ->where('event_id', $lockedEvent->id)
                ->exists();

            if ($alreadyRegistered) {
                return 'duplicate';
            }

            $taken = Registration::where('event_id', $lockedEvent->id)
                ->where('status', 'registered')
                ->count();

            if ($taken >= $lockedEvent->capacity) {
                return 'full';
            }

            Registration::create([
                'user_id' => auth()->id(),
                'event_id' => $lockedEvent->id,
            ]);

            return 'success';
        });

        if ($result !== 'success') {
            return back()->withErrors([
                'registration' => match ($result) {
                    'unavailable' => 'This event is not available for registration.',
                    'started' => 'This event has already started.',
                    'duplicate' => 'You are already registered for this event.',
                    'full' => 'This event is already full.',
                }
            ]);
        }

        return redirect()->route('registrations.index')
            ->with('success', 'You have successfully registered for this event!');
    }

    public function storeFromForm(Request $request)
    {
        $this->checkStudent();

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
        ]);

        $event = Event::findOrFail($validated['event_id']);

        return $this->store($request, $event);
    }

    public function edit(Registration $registration)
    {
        $this->checkStudent();
        $this->checkOwnership($registration);

        $events = Event::withCount([
            'registrations as registered_count' => function ($query) {
                $query->where('status', 'registered');
            }
        ])
            ->where('status', 'approved')
            ->where('start_at', '>', now())
            ->get()
            ->filter(fn ($event) => $event->registered_count < $event->capacity
                || $event->id === $registration->event_id);

        return view('registrations.edit', compact('registration', 'events'));
    }

    public function update(Request $request, Registration $registration)
    {
        $this->checkStudent();
        $this->checkOwnership($registration);

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
        ]);

        if ((int) $registration->event_id === (int) $validated['event_id']) {
            return redirect()->route('registrations.index')
                ->with('success', 'Your registration has not changed.');
        }

        $result = DB::transaction(function () use ($registration, $validated) {

            $lockedEvent = Event::whereKey($validated['event_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEvent->status !== 'approved') {
                return 'unavailable';
            }

            if ($lockedEvent->start_at <= now()) {
                return 'started';
            }

            $duplicate = Registration::where('user_id', auth()->id())
                ->where('event_id', $lockedEvent->id)
                ->where('id', '!=', $registration->id)
                ->exists();

            if ($duplicate) {
                return 'duplicate';
            }

            $taken = Registration::where('event_id', $lockedEvent->id)
                ->where('status', 'registered')
                ->count();

            if ($taken >= $lockedEvent->capacity) {
                return 'full';
            }

            $registration->event_id = $lockedEvent->id;
            $registration->save();

            return 'success';
        });

        if ($result !== 'success') {
            return back()->withErrors([
                'registration' => match ($result) {
                    'unavailable' => 'This event is not available for registration.',
                    'started' => 'This event has already started.',
                    'duplicate' => 'You are already registered for this event.',
                    'full' => 'This event is already full.',
                }
            ]);
        }

        return redirect()->route('registrations.index')
            ->with('success', 'Registration updated successfully!');
    }

    public function destroy(Registration $registration)
    {
        $this->checkStudent();
        $this->checkOwnership($registration);

        $registration->delete();

        return redirect()->route('registrations.index')
            ->with('success', 'Registration deleted successfully.');
    }

    private function checkStudent(): void
    {
        if (auth()->user()->role !== 'student') {
            abort(403, 'Only students can manage registrations.');
        }
    }

    private function checkOwnership(Registration $registration): void
    {
        if ($registration->user_id !== auth()->id()) {
            abort(403, 'You cannot manage another student\'s registration.');
        }
    }
}

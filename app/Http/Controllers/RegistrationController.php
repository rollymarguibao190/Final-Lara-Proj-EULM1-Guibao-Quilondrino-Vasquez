<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $request->input('search');
        $user = $request->user();

        $registrations = Registration::with(['user', 'event'])
            ->when($user->role !== 'admin', function ($query) use ($user) {
                $user->role === 'staff'
                    ? $query->whereHas('event.organization', fn ($o) => $o->where('organizer_id', $user->id))
                    : $query->where('user_id', $user->id);
            })
            ->when($search !== null, fn ($query) => $query->where(function ($q) use ($search) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('event', fn ($e) => $e->where('title', 'like', "%{$search}%"));
            }))
            ->latest('registered_at')->paginate(10)->withQueryString();

        return view('registrations.index', compact('registrations', 'search'));
    }

    // Student's Register button
    public function store(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);

        DB::transaction(function () use ($request, $event) {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            abort_unless($event->status === 'approved', 404);
            $this->place($event, $request->user()->id);
        });

        return back()->with('success', 'You are registered.');
    }

    public function create(Request $request): View
    {
        $this->staffOnly($request);

        return view('registrations.create', [
            'students' => User::where('role', 'student')->orderBy('name')->get(),
            'events' => $this->openEvents($request->user())->orderBy('start_at')->get(),
        ]);
    }

    // Admin or staff adds a student using the form
    public function add(Request $request): RedirectResponse
    {
        $this->staffOnly($request);
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'student')],
            'event_id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $event = $this->openEvents($request->user())->lockForUpdate()->find($data['event_id']);

            if (! $event) {
                throw ValidationException::withMessages(['event_id' => 'Choose an open event.']);
            }
            $this->place($event, $data['user_id']);
        });

        return redirect()->route('registrations.index')->with('success', 'Registration added.');
    }

    public function edit(Request $request, Registration $registration): View
    {
        $this->canManage($request, $registration);

        return view('registrations.edit', compact('registration'));
    }

    public function update(Request $request, Registration $registration): RedirectResponse
    {
        $this->canManage($request, $registration);
        $data = $request->validate(['status' => ['required', 'in:registered,cancelled']]);

        DB::transaction(function () use ($registration, $data) {
            $event = Event::lockForUpdate()->findOrFail($registration->event_id);
            $registration->refresh();

            if ($data['status'] === 'registered' && $registration->status !== 'registered'
                && $event->registrations()->where('status', 'registered')->count() >= $event->capacity) {
                throw ValidationException::withMessages(['status' => 'This event is full.']);
            }

            $registration->status = $data['status'];
            $registration->save();
        });

        return redirect()->route('registrations.index')->with('success', 'Registration updated.');
    }

    public function cancel(Request $request, Event $event): RedirectResponse
    {
        abort_if($event->start_at->isPast(), 403);

        $registration = $event->registrations()
            ->where('user_id', $request->user()->id)->where('status', 'registered')->firstOrFail();
        $registration->status = 'cancelled';
        $registration->save();

        return back()->with('success', 'Registration cancelled.');
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        $registration->delete();

        return back()->with('success', 'Registration deleted.');
    }

    // The event must already be locked
    private function place(Event $event, int $userId): void
    {
        $registration = $event->registrations()->firstOrNew(['user_id' => $userId]);

        $error = match (true) {
            $event->start_at->isPast() => 'Registration is closed.',
            $registration->status === 'registered' => 'This student is already registered.',
            $event->registrations()->where('status', 'registered')->count() >= $event->capacity => 'This event is full.',
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['registration' => $error]);
        }

        $registration->status = 'registered';
        $registration->registered_at = now();
        $registration->save();
    }

    private function openEvents(User $user)
    {
        return Event::where('status', 'approved')->where('start_at', '>', now())
            ->when($user->role === 'staff', fn ($q) => $q->whereHas('organization', fn ($o) => $o->where('organizer_id', $user->id)));
    }

    private function staffOnly(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['admin', 'staff']), 403);
    }

    private function canManage(Request $request, Registration $registration): void
    {
        $user = $request->user();
        abort_unless($user->role === 'admin'
            || ($user->role === 'staff' && $registration->event->organization->organizer_id == $user->id), 403);
    }
}
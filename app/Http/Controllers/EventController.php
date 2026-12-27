<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $request->input('search');

        $events = Event::with('organization')
            ->visibleTo($request->user())
            ->when($search !== null, fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")->orWhere('venue', 'like', "%{$search}%");
            }))
            ->orderBy('start_at')
            ->paginate(10)
            ->withQueryString();

        return view('events.index', compact('events', 'search'));
    }

    public function show(Request $request, int $id): View
    {
        $event = Event::with('organization')->visibleTo($request->user())->findOrFail($id);

        return view('events.show', compact('event'));
    }

    public function create(Request $request): View
    {
        $this->organizationFor($request);

        return view('events.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $organization = $this->organizationFor($request);
        $data = $this->validateEvent($request);

        DB::transaction(function () use ($organization, $data) {
            $this->rejectDuplicate($organization, $data);
            $organization->events()->create($data);
        });

        return redirect()->route('events.index')->with('success', 'Event submitted for approval.');
    }

    public function edit(Request $request, int $id): View
    {
        $event = $this->editableEvent($this->organizationFor($request), $id);

        return view('events.create', compact('event'));
    }

       public function update(Request $request, int $id): RedirectResponse
    {
        $organization = $this->organizationFor($request);
        $event = $this->editableEvent($organization, $id);
        $data = $this->validateEvent($request);

        DB::transaction(function () use ($organization, $event, $data) {
            // 1. Lock the event first
            $event = Event::lockForUpdate()->findOrFail($event->id);

            // 2. Then check for duplicates
            $this->rejectDuplicate($organization, $data, $event->id);

            // 3. Capacity cannot be lower than the number registered
            $taken = $event->registrations()->where('status', 'registered')->count();

            if ($data['capacity'] < $taken) {
                throw ValidationException::withMessages([
                    'capacity' => "{$taken} students are already registered.",
                ]);
            }

            $event->fill($data);

            // Any real change needs a new approval
            if ($event->isDirty()) {
                $event->status = 'pending';
                $event->featured = false;
                $event->reviewed_by = null;
                $event->reviewed_at = null;
            }

            $event->save();
        });

        return redirect()->route('events.show', $event->id)->with('success', 'Event saved.');
    }

        public function review(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'version' => ['required', 'string'],
        ]);

        DB::transaction(function () use ($request, $event, $data) {
            $event = Event::lockForUpdate()->findOrFail($event->id);

            $error = match (true) {
                $event->status !== 'pending' => 'This event was already reviewed.',
                $event->reviewVersion() !== $data['version'] => 'The event changed. Read it again.',
                $data['decision'] === 'approved' && $event->start_at->isPast() => 'This event already started.',
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(['decision' => $error]);
            }

            $event->status = $data['decision'];
            $event->reviewed_by = $request->user()->id;
            $event->reviewed_at = now();
            $event->save();
        });

        return redirect()->route('events.show', $event->id)->with('success', 'Review saved.');
    }
        public function destroy(Event $event): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($event) {
            $event = Event::lockForUpdate()->findOrFail($event->id);

            return $event->registrations()->exists() ? false : $event->delete();
        });

        if (! $deleted) {
            return back()->withErrors(['delete' => 'This event has registrations, so it cannot be deleted.']);
        }

        return redirect()->route('events.index')->with('success', 'Event deleted.');
    }

    private function organizationFor(Request $request): Organization
    {
        $user = $request->user();
        abort_unless($user->role === 'staff' && $user->organization, 403);

        return $user->organization;
    }

    private function editableEvent(Organization $organization, int $id): Event
    {
        // Another organization's event is simply "not found"
        $event = $organization->events()->findOrFail($id);
        abort_if($event->start_at->isPast(), 403, 'Started events cannot be edited.');

        return $event;
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:20'],
            'venue' => ['required', 'string', 'max:150'],
            'start_at' => ['required', 'date', 'after:now'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
    }

    private function rejectDuplicate(Organization $organization, array $data, ?int $ignoreId = null): void
    {
        // Lock the organization so simultaneous submits wait their turn
        Organization::whereKey($organization->id)->lockForUpdate()->first();

        $duplicate = $organization->events()
            ->where('title', $data['title'])
            ->where('start_at', Carbon::parse($data['start_at']))
            ->where('status', '!=', 'rejected')
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(['title' => 'This event was already submitted.']);
        }
    }
}
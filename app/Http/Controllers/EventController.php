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
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('venue', 'like', "%{$search}%");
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

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:20'],
            'venue' => ['required', 'string', 'max:150'],
            'start_at' => ['required', 'date', 'after:now'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        DB::transaction(function () use ($organization, $data) {
            // Lock the organization so simultaneous submits wait their turn
            Organization::whereKey($organization->id)->lockForUpdate()->first();

            $duplicate = $organization->events()
                ->where('title', $data['title'])
                ->where('start_at', Carbon::parse($data['start_at']))
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages(['title' => 'This event was already submitted.']);
            }

            // organization_id comes from the logged-in user, never from the form
            $organization->events()->create($data);
        });

        return redirect()->route('events.index')->with('success', 'Event submitted for approval.');
    }

    private function organizationFor(Request $request): Organization
    {
        $user = $request->user();
        abort_unless($user->role === 'staff' && $user->organization, 403);

        return $user->organization;
    }
}
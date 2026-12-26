<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
        public function create(Request $request): View
    {
        $this->organizationFor($request);

        return view('events.create');
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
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

                \Illuminate\Support\Facades\DB::transaction(function () use ($organization, $data) {
            // Lock the organization so simultaneous submits wait their turn
            \App\Models\Organization::whereKey($organization->id)->lockForUpdate()->first();

            $duplicate = $organization->events()
                ->where('title', $data['title'])
                ->where('start_at', \Illuminate\Support\Carbon::parse($data['start_at']))
                ->where('status', '!=', 'rejected')
                ->exists();

            if ($duplicate) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'title' => 'This event was already submitted.',
                ]);
            }

            // organization_id comes from the logged-in user, never from the form
            $organization->events()->create($data);
        });

        return redirect()->route('events.index')->with('success', 'Event submitted for approval.');
    }

    private function organizationFor(Request $request): \App\Models\Organization
    {
        $user = $request->user();
        abort_unless($user->role === 'staff' && $user->organization, 403);

        return $user->organization;
    }
    public function index(Request $request): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $user = $request->user();
        $search = $request->input('search');

        $events = Event::with('organization')
            // Admin sees all. Others see approved; staff also see their own.
            ->when($user->role !== 'admin', fn ($query) => $query->where(function ($q) use ($user) {
                $q->where('status', 'approved');

                if ($user->role === 'staff') {
                    $q->orWhereHas('organization', fn ($o) => $o->where('organizer_id', $user->id));
                }
            }))
            ->when($search !== null, fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('venue', 'like', "%{$search}%");
            }))
            ->orderBy('start_at')
            ->paginate(10)
            ->withQueryString();

        return view('events.index', compact('events', 'search'));
    }
}
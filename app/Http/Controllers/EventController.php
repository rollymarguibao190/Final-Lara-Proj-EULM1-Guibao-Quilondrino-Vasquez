<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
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
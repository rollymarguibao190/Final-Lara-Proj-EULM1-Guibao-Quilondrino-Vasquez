<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $events = Event::query()->visibleTo($user);

        // Same access rule as the Registrations page
        $registrations = Registration::where('status', 'registered')
            ->when($user->role === 'staff', fn ($q) => $q->whereHas('event.organization', fn ($o) => $o->where('organizer_id', $user->id)))
            ->when(! in_array($user->role, ['admin', 'staff']), fn ($q) => $q->where('user_id', $user->id));

        $cards = [
            'Events' => (clone $events)->count(),
            'Upcoming events' => (clone $events)->where('status', 'approved')->where('start_at', '>', now())->count(),
            'Organizations' => Organization::count(),
            'Active registrations' => $registrations->count(),
        ];

        $byStatus = (clone $events)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('dashboard', compact('cards', 'byStatus'));
    }
}
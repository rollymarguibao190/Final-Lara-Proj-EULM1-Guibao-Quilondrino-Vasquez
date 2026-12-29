<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Registration;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    private function checkAccess(): void
    {
        abort_unless(
            in_array(auth()->user()->role, ['admin', 'staff']),
            403,
            'Only administrators and staff can manage attendance.'
        );
    }

    private function manageableRegistrations()
    {
        $query = Registration::query();

        if (auth()->user()->role === 'staff') {
            $query->whereHas('event.organization', function ($q) {
                $q->where('organizer_id', auth()->id());
            });
        }

        return $query;
    }

    private function manageableAttendance()
    {
        return Attendance::whereHas('registration.event', function ($q) {
            if (auth()->user()->role === 'staff') {
                $q->where('organization_id',
                    auth()->user()->organization?->id);
            }
        });
    }

    public function index(Request $request)
    {
        $this->checkAccess();

        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        $search = $request->input('search');
        $eventId = $request->input('event_id');

        $attendances = $this->manageableAttendance()
            ->with(['registration.user', 'registration.event'])
            ->when($search, function ($query) use ($search) {
                $query->whereHas('registration', function ($q) use ($search) {
                    $q->whereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%");
                    })->orWhereHas('event', function ($e) use ($search) {
                        $e->where('title', 'like', "%{$search}%");
                    });
                });
            })
            ->when($eventId, function ($query) use ($eventId) {
                $query->whereHas('registration', function ($q) use ($eventId) {
                    $q->where('event_id', $eventId);
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $events = \App\Models\Event::query()
            ->when(auth()->user()->role === 'staff', function ($q) {
                $q->where('organization_id',
                    auth()->user()->organization?->id);
            })
            ->orderBy('title')
            ->get();

        return view('attendances.index', compact(
            'attendances', 'events', 'search', 'eventId'
        ));
    }

    public function create()
    {
        $this->checkAccess();

        $registrations = $this->manageableRegistrations()
            ->with(['user', 'event'])
            ->whereDoesntHave('attendance')
            ->get();

        return view('attendances.create', compact('registrations'));
    }

    public function store(Request $request)
    {
        $this->checkAccess();

        $data = $request->validate([
            'registration_id' => [
                'required',
                'integer',
                'exists:registrations,id',
                'unique:attendances,registration_id',
            ],
            'checked_in_at' => ['nullable', 'date'],
        ]);

        $registration = $this->manageableRegistrations()
            ->findOrFail($data['registration_id']);

        Attendance::create([
            'registration_id' => $registration->id,
            'checked_in_at' => $data['checked_in_at'] ?? now(),
        ]);

        return redirect()->route('attendances.index')
            ->with('success', 'Attendance recorded successfully.');
    }

    public function edit(Attendance $attendance)
    {
        $this->checkAccess();

        $attendance = $this->manageableAttendance()
            ->with(['registration.user', 'registration.event'])
            ->findOrFail($attendance->id);

        return view('attendances.edit', compact('attendance'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $this->checkAccess();

        $attendance = $this->manageableAttendance()
            ->findOrFail($attendance->id);

        $data = $request->validate([
            'checked_in_at' => ['nullable', 'date'],
        ]);

        $attendance->update([
            'checked_in_at' => $data['checked_in_at'] ?? null,
        ]);

        return redirect()->route('attendances.index')
            ->with('success', 'Attendance updated successfully.');
    }

    public function destroy(Attendance $attendance)
    {
        $this->checkAccess();

        $attendance = $this->manageableAttendance()
            ->findOrFail($attendance->id);

        $attendance->delete();

        return redirect()->route('attendances.index')
            ->with('success', 'Attendance deleted successfully.');
    }
}

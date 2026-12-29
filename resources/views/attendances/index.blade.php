
@extends('layouts.app')

@section('title', 'Attendance Records')

@section('content')
<div class="container">
    <h1>Attendance Records</h1>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <a href="{{ route('attendances.create') }}" class="btn btn-primary">
        Record Attendance
    </a>

    <form method="GET" action="{{ route('attendances.index') }}" style="margin: 20px 0;">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Search student or event..."
        >

        <select name="event_id">
            <option value="">All Events</option>

            @foreach ($events as $event)
                <option value="{{ $event->id }}"
                    {{ (string) $eventId === (string) $event->id ? 'selected' : '' }}>
                    {{ $event->title }}
                </option>
            @endforeach
        </select>

        <button type="submit">Search</button>
        <a href="{{ route('attendances.index') }}">Clear</a>
    </form>

    @if ($attendances->isEmpty())
        <p>No attendance records found.</p>
    @else
        <table border="1" cellpadding="10" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Event</th>
                    <th>Check-in Time</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($attendances as $attendance)
                    <tr>
                        <td>{{ $attendance->registration->user->name }}</td>
                        <td>{{ $attendance->registration->event->title }}</td>
                        <td>
                            {{ $attendance->checked_in_at
                                ? $attendance->checked_in_at->format('M d, Y h:i A')
                                : 'Not checked in' }}
                        </td>
                        <td>
                            <a href="{{ route('attendances.edit', $attendance->id) }}">
                                Edit
                            </a>

                            <form
                                action="{{ route('attendances.destroy', $attendance->id) }}"
                                method="POST"
                                style="display:inline;"
                                onsubmit="return confirm('Delete this attendance record?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $attendances->links() }}
    @endif
</div>
@endsection


@extends('layouts.app')

@section('title', 'Record Attendance')

@section('content')
<div class="container">
    <h1>Record Attendance</h1>

    <a href="{{ route('attendances.index') }}">Back to Attendance Records</a>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('attendances.store') }}" method="POST">
        @csrf

        <div style="margin: 15px 0;">
            <label for="registration_id">Student and Event:</label>

            <select name="registration_id" id="registration_id" required>
                <option value="">Select student and event</option>

                @foreach ($registrations as $registration)
                    <option value="{{ $registration->id }}"
                        {{ old('registration_id') == $registration->id ? 'selected' : '' }}>
                        {{ $registration->user->name }}
                        - {{ $registration->event->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div style="margin: 15px 0;">
            <label for="checked_in_at">Check-in Date and Time:</label>

            <input
                type="datetime-local"
                name="checked_in_at"
                id="checked_in_at"
                value="{{ old('checked_in_at') }}"
            >
        </div>

        <button type="submit">Save Attendance</button>
    </form>
</div>
@endsection

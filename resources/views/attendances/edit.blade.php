
@extends('layouts.app')

@section('title', 'Edit Attendance')

@section('content')
<div class="container">
    <h1>Edit Attendance Record</h1>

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

    <p>
        <strong>Student:</strong>
        {{ $attendance->registration->user->name }}
    </p>

    <p>
        <strong>Event:</strong>
        {{ $attendance->registration->event->title }}
    </p>

    <form
        action="{{ route('attendances.update', $attendance->id) }}"
        method="POST"
    >
        @csrf
        @method('PUT')

        <div style="margin: 15px 0;">
            <label for="checked_in_at">Check-in Date and Time:</label>

            <input
                type="datetime-local"
                name="checked_in_at"
                id="checked_in_at"
                value="{{ old('checked_in_at', $attendance->checked_in_at?->format('Y-m-d\TH:i')) }}"
            >
        </div>

        <button type="submit">Update Attendance</button>
    </form>
</div>
@endsection

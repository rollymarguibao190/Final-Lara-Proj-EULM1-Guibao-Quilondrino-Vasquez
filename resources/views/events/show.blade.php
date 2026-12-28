<x-app-layout>
    <div class="max-w-3xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <a href="{{ route('events.index') }}" class="underline">Back to events</a>

        @if (session('success'))
            <p class="mt-2 text-green-600">{{ session('success') }}</p>
        @endif
        <x-input-error :messages="$errors->all()" />

        <h1 class="text-2xl font-semibold my-4">{{ $event->title }} ({{ $event->status }})</h1>
        <p>{{ $event->organization->name }} · {{ $event->category }}</p>
        <p>{{ $event->venue }} · Capacity {{ $event->capacity }}</p>
        <p>{{ $event->start_at->format('M j, Y g:i A') }} to {{ $event->end_at->format('M j, Y g:i A') }}</p>
        <p class="mt-4 whitespace-pre-line">{{ $event->description }}</p>

        <div class="mt-6 space-y-3">
            @if (auth()->user()->role === 'student' && $event->status === 'approved' && $event->start_at->isFuture())
                @if ($event->registrations()->where('user_id', auth()->id())->where('status', 'registered')->exists())
                    <form method="POST" action="{{ route('registrations.cancel', $event->id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="underline text-red-600">Cancel registration</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('registrations.store', $event->id) }}">
                        @csrf
                        <x-primary-button>Register</x-primary-button>
                    </form>
                @endif
            @endif

            @can('review-events')
                @if ($event->status === 'pending')
                    <form method="POST" action="{{ route('events.review', $event->id) }}" class="flex gap-4">
                        @csrf
                        <input type="hidden" name="version" value="{{ $event->reviewVersion() }}">
                        <button name="decision" value="approved" class="text-green-600 underline">Approve</button>
                        <button name="decision" value="rejected" class="text-red-600 underline">Reject</button>
                    </form>
                @endif
            @endcan

            @if (auth()->user()->role === 'staff' && auth()->id() == $event->organization->organizer_id && $event->start_at->isFuture())
                <a href="{{ route('events.edit', $event->id) }}" class="block underline">Edit event</a>
            @endif

            @can('delete-records')
                <x-delete-button :action="route('events.destroy', $event->id)" />
            @endcan
        </div>
    </div>
</x-app-layout>
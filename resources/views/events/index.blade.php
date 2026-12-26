<x-app-layout>
    <div class="max-w-5xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Events</h1>
        @if (session('success'))
    <p class="mb-4 text-green-600">{{ session('success') }}</p>
@endif
@if (auth()->user()->role === 'staff' && auth()->user()->organization)
    <a href="{{ route('events.create') }}" class="inline-block mb-4 underline">Add Event</a>
@endif

        <form method="GET" action="{{ route('events.index') }}" class="flex gap-2 mb-4">
            <x-text-input name="search" :value="$search" placeholder="Search title or venue" class="flex-1" />
            <x-primary-button>Search</x-primary-button>
        </form>

        @forelse ($events as $event)
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4 mb-2">
            <a href="{{ route('events.show', $event->id) }}" class="font-semibold underline">{{ $event->title }} ({{ $event->status }})</a>                <p>{{ $event->organization->name }} · {{ $event->venue }}</p>
                <p>{{ $event->start_at->format('M j, Y g:i A') }}</p>
            </div>
        @empty
            <p>No events found.</p>
        @endforelse

        {{ $events->links() }}
    </div>
</x-app-layout>
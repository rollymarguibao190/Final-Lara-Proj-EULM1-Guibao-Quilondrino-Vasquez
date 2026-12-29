
<x-app-layout>
    <div class="max-w-5xl mx-auto p-6 text-gray-800 dark:text-gray-200">

        <h1 class="text-2xl font-semibold mb-6">Events</h1>

        @if (session('success'))
            <p class="mb-4 text-green-600">
                {{ session('success') }}
            </p>
        @endif

        @if (auth()->user()->role === 'staff')
            <a href="{{ route('events.create') }}"
               class="px-4 py-2 bg-blue-600 text-white rounded">
                Add Event
            </a>
        @endif

        <form method="GET" action="{{ route('events.index') }}"
              class="my-6 flex gap-2">

            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search events..."
                class="rounded border text-gray-900"
            >

            <button type="submit"
                    class="px-4 py-2 bg-gray-700 text-white rounded">
                Search
            </button>

            <a href="{{ route('events.index') }}"
               class="px-4 py-2 border rounded">
                Clear
            </a>
        </form>

        @if ($events->isEmpty())
            <p class="mt-6">No events found.</p>
        @else
            <div class="mt-6 space-y-4">

                @foreach ($events as $event)
                    <div class="p-4 border rounded-lg">

                        <h2 class="text-lg font-semibold">
                            {{ $event->title }}
                        </h2>

                        <p>
                            Organization:
                            {{ $event->organization->name }}
                        </p>

                        <p>Venue: {{ $event->venue }}</p>

                        <p>
                            Date:
                            {{ $event->start_at->format('M j, Y g:i A') }}
                        </p>

                        <p>
                            Capacity: {{ $event->capacity }}
                        </p>

                        <p>
                            Status: {{ ucfirst($event->status) }}
                        </p>

                        <a href="{{ route('events.show', $event->id) }}"
                           class="inline-block mt-3 text-blue-600 underline">
                            View Details
                        </a>

                    </div>
                @endforeach

            </div>

            <div class="mt-6">
                {{ $events->links() }}
            </div>
        @endif

    </div>
</x-app-layout>
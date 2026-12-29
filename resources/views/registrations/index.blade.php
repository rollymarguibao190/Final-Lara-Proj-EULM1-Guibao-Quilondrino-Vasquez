
<x-app-layout>
    <div class="max-w-5xl mx-auto p-6 text-gray-800 dark:text-gray-200">

        <h1 class="text-2xl font-semibold mb-6">
            My Event Registrations
        </h1>

        <a href="{{ route('events.index') }}" class="underline">
            Back to Events
        </a>

        @if (session('success'))
            <p class="mt-4 text-green-600">
                {{ session('success') }}
            </p>
        @endif

        @if ($registrations->isEmpty())
            <p class="mt-6">
                You haven't registered for any events yet.
            </p>
        @else
            <div class="mt-6 space-y-4">
                @foreach ($registrations as $registration)
                    <div class="p-4 border rounded-lg">

                        <h2 class="text-lg font-semibold">
                            {{ $registration->event->title }}
                        </h2>

                        <p>
                            Venue: {{ $registration->event->venue }}
                        </p>

                        <p>
                            Event Date:
                            {{ $registration->event->start_at->format('M j, Y g:i A') }}
                        </p>

                        <p>
                            Registered:
                            {{ $registration->registered_at->format('M j, Y g:i A') }}
                        </p>

                        <p>
                            Status: {{ ucfirst($registration->status) }}
                        </p>

                        <div class="mt-4 flex gap-3">

                            <a href="{{ route('registrations.edit', $registration->id) }}"
                               class="px-4 py-2 bg-blue-600 text-white rounded">
                                Edit
                            </a>

                            <form method="POST"
                                  action="{{ route('registrations.destroy', $registration->id) }}"
                                  onsubmit="return confirm('Are you sure you want to cancel this registration?');">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="px-4 py-2 bg-red-600 text-white rounded">
                                    Cancel Registration
                                </button>

                            </form>

                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-app-layout>
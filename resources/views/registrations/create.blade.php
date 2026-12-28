
<x-app-layout>
    <div class="max-w-3xl mx-auto p-6 text-gray-800 dark:text-gray-200">

        <h1 class="text-2xl font-semibold mb-6">
            Create Event Registration
        </h1>

        <a href="{{ route('registrations.index') }}" class="underline">
            Back to My Registrations
        </a>

        @if ($errors->any())
            <div class="mt-4 text-red-600">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST"
              action="{{ route('registrations.storeFromForm') }}"
              class="mt-6 space-y-4">

            @csrf

            <div>
                <label for="event_id" class="block font-medium mb-2">
                    Select Event
                </label>

                <select name="event_id" id="event_id"
                        class="w-full rounded border-gray-300 text-gray-900"
                        required>

                    <option value="">-- Choose an Event --</option>

                    @foreach ($events as $event)
                        <option value="{{ $event->id }}"
                            {{ old('event_id') == $event->id ? 'selected' : '' }}>
                            {{ $event->title }}
                            - {{ $event->start_at->format('M j, Y g:i A') }}
                        </option>
                    @endforeach

                </select>
            </div>

            @if ($events->isEmpty())
                <p class="text-yellow-600">
                    No available events for registration at this time.
                </p>
            @endif

            <button type="submit"
                    @disabled($events->isEmpty())
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50">
                Register
            </button>

        </form>

    </div>
</x-app-layout>

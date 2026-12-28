<div>
    <!-- It is not the man who has too little, but the man who craves more, that is poor. - Seneca -->
</div>
<x-app-layout>
    <div class="max-w-5xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Registrations</h1>
        @if (auth()->user()->role !== 'student')
    <a href="{{ route('registrations.create') }}" class="inline-block mb-2 underline">Add Registration</a>
@endif
        @if (session('success'))
            <p class="mb-2 text-green-600">{{ session('success') }}</p>
        @endif
        <x-input-error :messages="$errors->all()" />

        <form method="GET" class="flex gap-2 mb-4">
            <x-text-input name="search" :value="$search" placeholder="Search student or event" class="flex-1" />
            <x-primary-button>Search</x-primary-button>
        </form>

        @forelse ($registrations as $registration)
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4 mb-2">
                <p class="font-semibold">{{ $registration->user->name }} · {{ $registration->event->title }}</p>
                <p>{{ $registration->status }} · {{ $registration->registered_at->format('M j, Y g:i A') }}</p>
                @if (auth()->user()->role !== 'student')
            <a href="{{ route('registrations.edit', $registration) }}" class="underline">Edit</a>
        @endif
                @if (auth()->user()->role !== 'student')
                    <form method="POST" action="{{ route('registrations.update', $registration) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $registration->status === 'registered' ? 'cancelled' : 'registered' }}">
                        <button class="underline">{{ $registration->status === 'registered' ? 'Cancel' : 'Restore' }}</button>
                    </form>
                @endif
                @can('delete-records')
                    <form method="POST" action="{{ route('registrations.destroy', $registration) }}" onsubmit="return confirm('Delete this registration?')">
                        @csrf
                        @method('DELETE')
                        <button class="underline text-red-600">Delete</button>
                    </form>
                @endcan
            </div>
        @empty
            <p>No registrations found.</p>
        @endforelse

        {{ $registrations->links() }}
    </div>
</x-app-layout>
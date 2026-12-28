<div>
    <!-- Order your soul. Reduce your wants. - Augustine -->
</div>
<x-app-layout>
    <div class="max-w-xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Edit Registration</h1>
        <p class="mb-4">{{ $registration->user->name }} · {{ $registration->event->title }}</p>
        <form method="POST" action="{{ route('registrations.update', $registration) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <select name="status" class="block w-full rounded-md text-gray-900">
                @foreach (['registered', 'cancelled'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $registration->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->all()" />
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
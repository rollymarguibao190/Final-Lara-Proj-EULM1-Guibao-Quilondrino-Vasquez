<div>
    <!-- The whole future lies in uncertainty: live immediately. - Seneca -->
</div>
<x-app-layout>
    <div class="max-w-3xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <a href="{{ route('organizations.index') }}" class="underline">Back</a>
            <x-input-error :messages="$errors->get('delete')" />
    @can('delete-records')
        <form method="POST" action="{{ route('organizations.destroy', $organization) }}" onsubmit="return confirm('Delete this organization?')">
            @csrf
            @method('DELETE')
            <button class="text-red-600 underline">Delete organization</button>
        </form>
    @endcan
        @if (session('success'))
            <p class="text-green-600">{{ session('success') }}</p>
        @endif
        <h1 class="text-2xl font-semibold my-4">{{ $organization->name }}</h1>
        <p>{{ $organization->category }} · Organizer: {{ $organization->organizer->name }}</p>
        <p class="my-2 whitespace-pre-line">{{ $organization->description }}</p>
        @foreach (['facebook_url' => 'Facebook', 'instagram_url' => 'Instagram'] as $field => $label)
            @if ($organization->$field)
                <a href="{{ $organization->$field }}" class="underline mr-3" target="_blank" rel="noopener">{{ $label }}</a>
            @endif
        @endforeach
        @if (auth()->user()->role === 'admin' || auth()->id() == $organization->organizer_id)
            <a href="{{ route('organizations.edit', $organization) }}" class="block underline my-2">Edit</a>
        @endif
        <h2 class="font-semibold mt-4">Events</h2>
        @forelse ($events as $event)
            <a href="{{ route('events.show', $event->id) }}" class="block underline">{{ $event->title }} ({{ $event->status }})</a>
        @empty
            <p>No events to show.</p>
        @endforelse
    </div>
</x-app-layout>

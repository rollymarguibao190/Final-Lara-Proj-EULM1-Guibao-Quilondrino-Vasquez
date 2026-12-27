<x-app-layout>
    <div class="max-w-5xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Organizations</h1>

        @if (session('success'))
            <p class="mb-4 text-green-600">{{ session('success') }}</p>
        @endif

        @if (auth()->user()->role === 'admin')
            <a href="{{ route('organizations.create') }}" class="inline-block mb-4 underline">Add Organization</a>
        @endif

        <form method="GET" action="{{ route('organizations.index') }}" class="flex gap-2 mb-4">
            <x-text-input name="search" :value="$search" placeholder="Search name or category" class="flex-1" />
            <x-primary-button>Search</x-primary-button>
        </form>

        @forelse ($organizations as $organization)
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4 mb-2">
                <a href="{{ route('organizations.show', $organization) }}" class="font-semibold underline">{{ $organization->name }}</a>
                <p>{{ $organization->category }} · Organizer: {{ $organization->organizer->name }}</p>
            </div>
        @empty
            <p>No organizations found.</p>
        @endforelse

        {{ $organizations->links() }}
    </div>
</x-app-layout>
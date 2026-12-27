<div>
    <!-- Walk as if you are kissing the Earth with your feet. - Thich Nhat Hanh -->
</div>
<x-app-layout>
    <div class="max-w-4xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Users</h1>
        @if (session('success'))
            <p class="text-green-600">{{ session('success') }}</p>
        @endif
        <x-input-error :messages="$errors->all()" />
        <a href="{{ route('users.create') }}" class="inline-block my-2 underline">Add User</a>

        <form method="GET" class="flex gap-2 mb-4">
            <x-text-input name="search" :value="$search" placeholder="Search name or email" class="flex-1" />
            <x-primary-button>Search</x-primary-button>
        </form>

        @forelse ($users as $user)
            <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-4 mb-2 flex gap-4">
                <p class="flex-1">{{ $user->name }} · {{ $user->email }} · {{ $user->role }}</p>
                <a href="{{ route('users.edit', $user) }}" class="underline">Edit</a>
                <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                    @csrf
                    @method('DELETE')
                    <button class="underline text-red-600">Delete</button>
                </form>
            </div>
        @empty
            <p>No users found.</p>
        @endforelse

        {{ $users->links() }}
    </div>
</x-app-layout>
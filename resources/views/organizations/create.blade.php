<div>
    <!-- Breathing in, I calm body and mind. Breathing out, I smile. - Thich Nhat Hanh -->
</div>
<x-app-layout>
    <div class="max-w-xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Add Organization</h1>

        <form method="POST" action="{{ route('organizations.store') }}" class="space-y-4">
            @csrf
            <x-text-input name="name" :value="old('name')" placeholder="Name" class="block w-full" required />
            <x-text-input name="category" :value="old('category')" placeholder="Category" class="block w-full" required />
            <textarea name="description" placeholder="Description (optional)" class="block w-full rounded-md text-gray-900">{{ old('description') }}</textarea>

            <select name="organizer_id" class="block w-full rounded-md text-gray-900" required>
                <option value="">Choose an organizer</option>
                @foreach ($staff as $user)
                    <option value="{{ $user->id }}" @selected(old('organizer_id') == $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>

            <x-input-error :messages="$errors->all()" />
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
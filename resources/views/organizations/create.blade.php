<x-app-layout>
    <div class="max-w-xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">{{ isset($organization) ? 'Edit' : 'Add' }} Organization</h1>

        <form method="POST" class="space-y-4" action="{{ isset($organization) ? route('organizations.update', $organization) : route('organizations.store') }}">
            @csrf
            @isset($organization) @method('PUT') @endisset

            @foreach (['name' => 'Name', 'category' => 'Category', 'facebook_url' => 'Facebook link (optional)', 'instagram_url' => 'Instagram link (optional)'] as $field => $label)
                <x-text-input :name="$field" :value="old($field, $organization->$field ?? '')" :placeholder="$label" class="block w-full" />
            @endforeach

            <textarea name="description" placeholder="Description (optional)" class="block w-full rounded-md text-gray-900">{{ old('description', $organization->description ?? '') }}</textarea>

            @if (auth()->user()->role === 'admin')
                <select name="organizer_id" class="block w-full rounded-md text-gray-900" required>
                    <option value="">Choose an organizer</option>
                    @foreach ($staff as $user)
                        <option value="{{ $user->id }}" @selected(old('organizer_id', $organization->organizer_id ?? '') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            @endif

            <x-input-error :messages="$errors->all()" />
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
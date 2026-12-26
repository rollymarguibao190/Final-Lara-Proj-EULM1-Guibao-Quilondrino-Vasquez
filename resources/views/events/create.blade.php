<x-app-layout>
    <div class="max-w-xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Add Event</h1>

<h1 class="text-2xl font-semibold mb-4">{{ isset($event) ? 'Edit Event' : 'Add Event' }}</h1>

            <form method="POST" action="{{ isset($event) ? route('events.update', $event->id) : route('events.store') }}" class="space-y-4">
                @csrf
                @isset($event) @method('PUT') @endisset
            @foreach (['title' => 'text', 'category' => 'text', 'venue' => 'text', 'start_at' => 'datetime-local', 'end_at' => 'datetime-local', 'capacity' => 'number'] as $name => $type)
                <div>
                    <x-input-label :for="$name" :value="ucfirst(str_replace('_at', ' time', $name))" />
<x-text-input :id="$name" :name="$name" :type="$type" class="block w-full" required
    :value="old($name, isset($event) ? ($type === 'datetime-local' ? $event->$name->format('Y-m-d\TH:i') : $event->$name) : '')" />                    <x-input-error :messages="$errors->get($name)" />
                </div>
            @endforeach

            <div>
                <x-input-label for="description" value="Description" />
                <textarea id="description" name="description" class="block w-full rounded-md text-gray-900" required>{{ old('description', $event->description ?? '') }}</textarea>
                <x-input-error :messages="$errors->get('description')" />
            </div>

            <x-primary-button>Submit for approval</x-primary-button>
        </form>
    </div>
</x-app-layout>
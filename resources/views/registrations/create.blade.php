<div>
    <!-- The best way to take care of the future is to take care of the present moment. - Thich Nhat Hanh -->
</div>
<x-app-layout>
    <div class="max-w-xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">Add Registration</h1>
        <form method="POST" action="{{ route('registrations.add') }}" class="space-y-4">
            @csrf
            <select name="user_id" class="block w-full rounded-md text-gray-900" required>
                <option value="">Choose a student</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}" @selected(old('user_id') == $student->id)>{{ $student->name }}</option>
                @endforeach
            </select>
            <select name="event_id" class="block w-full rounded-md text-gray-900" required>
                <option value="">Choose an event</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected(old('event_id') == $event->id)>{{ $event->title }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->all()" />
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
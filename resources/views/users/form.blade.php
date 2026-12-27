<div>
    <!-- If you do not have a consistent goal in life, you can not live it in a consistent way. - Marcus Aurelius -->
</div>
<x-app-layout>
    <div class="max-w-xl mx-auto p-4 text-gray-800 dark:text-gray-200">
        <h1 class="text-2xl font-semibold mb-4">{{ isset($user) ? 'Edit' : 'Add' }} User</h1>

        <form method="POST" action="{{ isset($user) ? route('users.update', $user) : route('users.store') }}" class="space-y-4">
            @csrf
            @isset($user) @method('PUT') @endisset
            <x-text-input name="name" :value="old('name', $user->name ?? '')" placeholder="Name" class="block w-full" required />
            <x-text-input name="email" type="email" :value="old('email', $user->email ?? '')" placeholder="Email" class="block w-full" required />
            <select name="role" class="block w-full rounded-md text-gray-900">
                @foreach (['student', 'staff', 'admin'] as $role)
                    <option value="{{ $role }}" @selected(old('role', $user->role ?? 'student') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
            <x-text-input name="password" type="password" placeholder="Password (leave blank to keep)" class="block w-full" />
            <x-text-input name="password_confirmation" type="password" placeholder="Confirm password" class="block w-full" />
            <x-input-error :messages="$errors->all()" />
            <x-primary-button>Save</x-primary-button>
        </form>
    </div>
</x-app-layout>
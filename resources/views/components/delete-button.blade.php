@props(['action'])

<div x-data="{ open: false }">
    <button type="button" class="underline text-red-600" x-on:click="open = true">Delete</button>

    <div x-show="open" style="display: none" x-on:keydown.escape.window="open = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="bg-white text-gray-800 rounded-lg shadow-xl p-6 w-full max-w-sm" x-on:click.outside="open = false">
            <p class="font-semibold mb-4">Delete this record? This cannot be undone.</p>
            <form method="POST" action="{{ $action }}" class="flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-secondary-button x-on:click="open = false">Cancel</x-secondary-button>
                <x-danger-button>Delete</x-danger-button>
            </form>
        </div>
    </div>
</div>
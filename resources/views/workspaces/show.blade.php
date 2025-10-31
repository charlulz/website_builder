<x-layouts.app :title="$workspace->name">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $workspace->name }}</h1>
                @if($workspace->description)
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $workspace->description }}</p>
                @endif
            </div>
            <a href="{{ route('dashboard') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                ← Back to Dashboard
            </a>
        </div>

        <livewire:sites.index :workspace-id="$workspace->id" />
    </div>
</x-layouts.app>


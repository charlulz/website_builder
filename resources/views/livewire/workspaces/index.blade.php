<?php

use App\Data\WorkspaceDTO;
use App\Services\WorkspaceService;
use Livewire\Volt\Component;
use Livewire\Attributes\Validate;

new class extends Component
{
    public array $workspaces = [];
    public bool $showCreateModal = false;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:1000')]
    public string $description = '';

    public function mount(WorkspaceService $workspaceService): void
    {
        $this->loadWorkspaces($workspaceService);
    }

    public function loadWorkspaces(WorkspaceService $workspaceService): void
    {
        $this->workspaces = $workspaceService->getUserWorkspaces(auth()->user())
            ->map(fn (WorkspaceDTO $dto) => $dto->toArray())
            ->toArray();
    }

    public function openCreateModal(): void
    {
        $this->showCreateModal = true;
        $this->reset(['name', 'description']);
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->reset(['name', 'description']);
        $this->resetValidation();
    }

    public function createWorkspace(WorkspaceService $workspaceService): void
    {
        $this->validate();

        $workspaceDTO = $workspaceService->create(
            auth()->user(),
            [
                'name' => $this->name,
                'description' => $this->description,
            ]
        );

        $this->loadWorkspaces($workspaceService);
        $this->closeCreateModal();

        session()->flash('message', 'Workspace created successfully!');
    }
}; ?>

<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Workspaces</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Manage your workspaces to organize your websites
            </p>
        </div>
        <button
            wire:click="openCreateModal"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        >
            <span class="flex items-center gap-2">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Workspace
            </span>
        </button>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 rounded-lg bg-green-50 p-4 text-green-800 dark:bg-green-900/20 dark:text-green-400">
            {{ session('message') }}
        </div>
    @endif

    @if (empty($workspaces))
        <div class="rounded-xl border border-neutral-200 bg-white p-12 text-center dark:border-neutral-700 dark:bg-neutral-800">
            <svg class="mx-auto size-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
            </svg>
            <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">No workspaces yet</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                Get started by creating your first workspace to organize your websites.
            </p>
            <button
                wire:click="openCreateModal"
                class="mt-6 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
            >
                Create Workspace
            </button>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($workspaces as $workspace)
                <div class="group rounded-xl border border-neutral-200 bg-white p-6 transition-shadow hover:shadow-lg dark:border-neutral-700 dark:bg-neutral-800">
                    <div class="flex items-start justify-between">
                        <div class="flex size-12 items-center justify-center rounded-lg bg-blue-100 dark:bg-blue-900/20">
                            <svg class="size-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        @if(isset($workspace['role']) && $workspace['role'] === 'owner')
                            <span class="rounded-full bg-blue-100 px-2 py-1 text-xs font-medium text-blue-700 dark:bg-blue-900/20 dark:text-blue-400">
                                Owner
                            </span>
                        @endif
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $workspace['name'] }}
                    </h3>
                    @if(!empty($workspace['description']))
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 line-clamp-2">
                            {{ $workspace['description'] }}
                        </p>
                    @endif
                    <div class="mt-4 flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                        <span class="flex items-center gap-1">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            {{ $workspace['created_by_name'] ?? 'Unknown' }}
                        </span>
                    </div>
                    <div class="mt-4">
                        <a
                            href="{{ route('workspaces.show', $workspace['slug']) }}"
                            class="text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300"
                        >
                            Open workspace →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-data="{ show: @entangle('showCreateModal') }" x-show="show" x-transition>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="fixed inset-0 bg-gray-900/50 transition-opacity" wire:click="closeCreateModal"></div>
                
                <div class="relative w-full max-w-md transform overflow-hidden rounded-xl bg-white shadow-xl transition-all dark:bg-neutral-800">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Create New Workspace</h3>
                    </div>
                    
                    <form wire:submit="createWorkspace" class="px-6 py-4">
                        <div class="space-y-4">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Workspace Name
                                </label>
                                <input
                                    type="text"
                                    id="name"
                                    wire:model="name"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="My Workspace"
                                />
                                @error('name')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Description (Optional)
                                </label>
                                <textarea
                                    id="description"
                                    wire:model="description"
                                    rows="3"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="A brief description of your workspace"
                                ></textarea>
                                @error('description')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="mt-6 flex justify-end gap-3">
                            <button
                                type="button"
                                wire:click="closeCreateModal"
                                class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-gray-300 dark:hover:bg-neutral-700"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
                            >
                                Create Workspace
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>


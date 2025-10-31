<?php

use App\Data\SiteDTO;
use App\Services\SiteService;
use Livewire\Volt\Component;
use Livewire\Attributes\Validate;

new class extends Component
{
    public int $workspaceId;
    public array $sites = [];
    public bool $showCreateModal = false;
    public bool $showEditModal = false;
    public ?int $editingSiteId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:255')]
    public string $domainName = '';

    #[Validate('nullable|url|max:255')]
    public string $previewUrl = '';

    #[Validate('nullable|string|max:1000')]
    public string $description = '';

    #[Validate('required|string|in:draft,published,archived')]
    public string $status = 'draft';

    public function mount(int $workspaceId): void
    {
        $this->workspaceId = $workspaceId;
        $this->loadSites();
    }

    public function loadSites(): void
    {
        $workspace = \App\Models\Workspace::find($this->workspaceId);
        $this->sites = app(SiteService::class)->getWorkspaceSites($workspace)
            ->map(fn (SiteDTO $dto) => $dto->toArray())
            ->toArray();
    }

    public function openCreateModal(): void
    {
        $this->showCreateModal = true;
        $this->reset(['name', 'domainName', 'previewUrl', 'description', 'status']);
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->reset(['name', 'domainName', 'previewUrl', 'description', 'status']);
        $this->resetValidation();
    }

    public function openEditModal(int $siteId): void
    {
        $site = collect($this->sites)->firstWhere('id', $siteId);
        
        if ($site) {
            $this->editingSiteId = $siteId;
            $this->name = $site['name'];
            $this->domainName = $site['domain_name'] ?? '';
            $this->previewUrl = $site['preview_url'] ?? '';
            $this->description = $site['description'] ?? '';
            $this->status = $site['status'];
            $this->showEditModal = true;
        }
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingSiteId = null;
        $this->reset(['name', 'domainName', 'previewUrl', 'description', 'status']);
        $this->resetValidation();
    }

    public function createSite(SiteService $siteService): void
    {
        $this->validate();

        $workspace = \App\Models\Workspace::find($this->workspaceId);
        $siteService->create(
            $workspace,
            auth()->user(),
            [
                'name' => $this->name,
                'domain_name' => $this->domainName,
                'preview_url' => $this->previewUrl,
                'description' => $this->description,
                'status' => $this->status,
            ]
        );

        $this->loadSites();
        $this->closeCreateModal();

        session()->flash('message', 'Site created successfully!');
    }

    public function updateSite(SiteService $siteService): void
    {
        $this->validate();

        $siteService->update(
            $this->editingSiteId,
            [
                'name' => $this->name,
                'domain_name' => $this->domainName,
                'preview_url' => $this->previewUrl,
                'description' => $this->description,
                'status' => $this->status,
            ]
        );

        $this->loadSites();
        $this->closeEditModal();

        session()->flash('message', 'Site updated successfully!');
    }

    public function deleteSite(SiteService $siteService, int $siteId): void
    {
        $siteService->delete($siteId);
        $this->loadSites();
        session()->flash('message', 'Site deleted successfully!');
    }
}; ?>

<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Sites</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Manage your websites in this workspace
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
                Create Site
            </span>
        </button>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 rounded-lg bg-green-50 p-4 text-green-800 dark:bg-green-900/20 dark:text-green-400">
            {{ session('message') }}
        </div>
    @endif

    @if (empty($sites))
        <div class="rounded-xl border border-neutral-200 bg-white p-12 text-center dark:border-neutral-700 dark:bg-neutral-800">
            <svg class="mx-auto size-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
            </svg>
            <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">No sites yet</h3>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                Get started by creating your first website in this workspace.
            </p>
            <button
                wire:click="openCreateModal"
                class="mt-6 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
            >
                Create Site
            </button>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($sites as $site)
                <div class="group rounded-xl border border-neutral-200 bg-white p-6 transition-shadow hover:shadow-lg dark:border-neutral-700 dark:bg-neutral-800">
                    <div class="flex items-start justify-between">
                        <div class="flex size-12 items-center justify-center rounded-lg bg-purple-100 dark:bg-purple-900/20">
                            <svg class="size-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                            </svg>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($site['status'] === 'published')
                                <span class="rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700 dark:bg-green-900/20 dark:text-green-400">
                                    Published
                                </span>
                            @elseif($site['status'] === 'draft')
                                <span class="rounded-full bg-yellow-100 px-2 py-1 text-xs font-medium text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-400">
                                    Draft
                                </span>
                            @else
                                <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700 dark:bg-gray-900/20 dark:text-gray-400">
                                    Archived
                                </span>
                            @endif
                            <div class="relative" x-data="{ open: false }">
                                <button @click="open = !open" class="rounded-lg p-1 hover:bg-gray-100 dark:hover:bg-gray-700">
                                    <svg class="size-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z" />
                                    </svg>
                                </button>
                                <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 mt-2 w-48 rounded-lg border border-neutral-200 bg-white shadow-lg dark:border-neutral-700 dark:bg-neutral-800">
                                    <div class="py-1">
                                        <button wire:click="openEditModal({{ $site['id'] }})" class="block w-full px-4 py-2 text-left text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                                            Edit
                                        </button>
                                        <button wire:click="deleteSite({{ $site['id'] }})" onclick="return confirm('Are you sure you want to delete this site?')" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-gray-100 dark:text-red-400 dark:hover:bg-gray-700">
                                            Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $site['name'] }}
                    </h3>
                    @if(!empty($site['description']))
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 line-clamp-2">
                            {{ $site['description'] }}
                        </p>
                    @endif
                    <div class="mt-4 space-y-2 text-xs text-gray-500 dark:text-gray-400">
                        @if(!empty($site['domain_name']))
                            <div class="flex items-center gap-2">
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="truncate">{{ $site['domain_name'] }}</span>
                            </div>
                        @endif
                        @if(!empty($site['preview_url']))
                            <div class="flex items-center gap-2">
                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <a href="{{ $site['preview_url'] }}" target="_blank" class="truncate text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                    Preview
                                </a>
                            </div>
                        @endif
                    </div>
                    <div class="mt-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('sites.public-preview', $site['id']) }}" target="_blank" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                                <span class="flex items-center gap-1">
                                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    Preview
                                </span>
                            </a>
                            <a href="{{ route('sites.configure', $site['id']) }}" class="text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                Edit Site →
                            </a>
                        </div>
                        <span class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $site['created_by_name'] ?? 'Unknown' }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Create Modal -->
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-data="{ show: @entangle('showCreateModal') }" x-show="show" x-transition>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="fixed inset-0 bg-gray-900/50 transition-opacity" wire:click="closeCreateModal"></div>
                
                <div class="relative w-full max-w-md transform overflow-hidden rounded-xl bg-white shadow-xl transition-all dark:bg-neutral-800">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Create New Site</h3>
                    </div>
                    
                    <form wire:submit="createSite" class="px-6 py-4">
                        <div class="space-y-4">
                            <div>
                                <label for="create-name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Site Name
                                </label>
                                <input
                                    type="text"
                                    id="create-name"
                                    wire:model="name"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="My Website"
                                />
                                @error('name')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="create-domain" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Domain Name (Optional)
                                </label>
                                <input
                                    type="text"
                                    id="create-domain"
                                    wire:model="domainName"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="example.com"
                                />
                                @error('domainName')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="create-preview" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Preview URL (Optional)
                                </label>
                                <input
                                    type="url"
                                    id="create-preview"
                                    wire:model="previewUrl"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="https://preview.example.com"
                                />
                                @error('previewUrl')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="create-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Status
                                </label>
                                <select
                                    id="create-status"
                                    wire:model="status"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                >
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="archived">Archived</option>
                                </select>
                                @error('status')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="create-description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Description (Optional)
                                </label>
                                <textarea
                                    id="create-description"
                                    wire:model="description"
                                    rows="3"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="A brief description of your website"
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
                                Create Site
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Edit Modal -->
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-data="{ show: @entangle('showEditModal') }" x-show="show" x-transition>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="fixed inset-0 bg-gray-900/50 transition-opacity" wire:click="closeEditModal"></div>
                
                <div class="relative w-full max-w-md transform overflow-hidden rounded-xl bg-white shadow-xl transition-all dark:bg-neutral-800">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Site</h3>
                    </div>
                    
                    <form wire:submit="updateSite" class="px-6 py-4">
                        <div class="space-y-4">
                            <div>
                                <label for="edit-name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Site Name
                                </label>
                                <input
                                    type="text"
                                    id="edit-name"
                                    wire:model="name"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                />
                                @error('name')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="edit-domain" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Domain Name (Optional)
                                </label>
                                <input
                                    type="text"
                                    id="edit-domain"
                                    wire:model="domainName"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                />
                                @error('domainName')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="edit-preview" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Preview URL (Optional)
                                </label>
                                <input
                                    type="url"
                                    id="edit-preview"
                                    wire:model="previewUrl"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                />
                                @error('previewUrl')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="edit-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Status
                                </label>
                                <select
                                    id="edit-status"
                                    wire:model="status"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                >
                                    <option value="draft">Draft</option>
                                    <option value="published">Published</option>
                                    <option value="archived">Archived</option>
                                </select>
                                @error('status')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                            
                            <div>
                                <label for="edit-description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Description (Optional)
                                </label>
                                <textarea
                                    id="edit-description"
                                    wire:model="description"
                                    rows="3"
                                    class="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                ></textarea>
                                @error('description')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="mt-6 flex justify-end gap-3">
                            <button
                                type="button"
                                wire:click="closeEditModal"
                                class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-gray-300 dark:hover:bg-neutral-700"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
                            >
                                Update Site
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>


<?php

use App\Models\Page;
use App\Models\Site;
use App\Services\OpenAIService;
use App\Services\ComponentService;
use Livewire\Volt\Component;
use Livewire\Attributes\Validate;

new class extends Component
{
    public Site $site;
    public string $currentPage = 'home';
    public array $pages = [];
    public string $prompt = '';
    public string $generatedContent = '';
    public bool $isGenerating = false;
    public array $suggestedPrompts = [];
    public string $error = '';
    
    // Component management
    public array $components = [];
    public array $globalComponents = [];
    public bool $showComponentModal = false;
    public string $componentName = '';
    public string $componentType = 'custom';
    public string $componentPrompt = '';
    public string $componentContent = '';
    public bool $componentIsGlobal = false;
    
    // Section editing
    public bool $showSectionEditor = false;
    public ?int $editingComponentId = null;
    public string $editingSectionType = '';
    public string $editingSectionContent = '';
    public string $sectionEditPrompt = '';

    public function mount(Site $site)
    {
        $this->site = $site;
        
        // Check if site is configured
        if (!$site->settings || empty($site->settings['company_name'])) {
            session()->flash('message', 'Please configure your site settings first.');
            return redirect()->route('sites.configure', $site->id);
        }
        
        $this->loadPages();
        $this->loadComponents();
        $this->loadSuggestedPrompts();
    }

    public function loadPages(): void
    {
        $this->pages = $this->site->pages()
            ->orderBy('order')
            ->get()
            ->map(fn (Page $page) => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'page_type' => $page->page_type,
                'content' => $page->content,
                'is_published' => $page->is_published,
            ])
            ->toArray();
    }

    public function loadComponents(): void
    {
        $this->components = app(ComponentService::class)->getSiteComponents($this->site)
            ->map(fn ($dto) => $dto->toArray())
            ->toArray();
        
        $this->globalComponents = app(ComponentService::class)->getGlobalComponents($this->site)
            ->map(fn ($dto) => $dto->toArray())
            ->toArray();
    }

    public function loadSuggestedPrompts(): void
    {
        try {
            $this->suggestedPrompts = app(OpenAIService::class)->generateSuggestedPrompts($this->site->name);
        } catch (\Exception $e) {
            $this->suggestedPrompts = [];
        }
    }

    public function selectPage(string $pageType): void
    {
        $this->currentPage = $pageType;
        $page = collect($this->pages)->firstWhere('page_type', $pageType);
        
        if ($page && $page['content']) {
            $this->generatedContent = $page['content'];
        } else {
            $this->generatedContent = '';
        }
    }

    public function getPreviewUrl(): string
    {
        return route('sites.preview', $this->site->id) . '?' . http_build_query([
            'content' => $this->generatedContent,
            'components' => json_encode($this->globalComponents),
        ]);
    }

    public function generateContent(): void
    {
        if (empty($this->prompt)) {
            $this->error = 'Please enter a prompt';
            return;
        }

        $this->isGenerating = true;
        $this->error = '';
        $this->generatedContent = '';

        try {
            $openAIService = app(OpenAIService::class);
            
            $context = [
                'site_name' => $this->site->name,
                'page_type' => $this->currentPage,
                'description' => $this->site->description,
                'site_settings' => $this->site->settings ?? [],
            ];

            $this->generatedContent = $openAIService->generateWebsiteContent($this->prompt, $context);
            
            // Auto-save to the current page
            $this->savePage();
            
        } catch (\Exception $e) {
            $this->error = 'Failed to generate content: ' . $e->getMessage();
        } finally {
            $this->isGenerating = false;
        }
    }

    public function useSuggestedPrompt(string $prompt): void
    {
        $this->prompt = $prompt;
        $this->generateContent();
    }

    public function savePage(): void
    {
        if (empty($this->generatedContent)) {
            return;
        }

        $page = $this->site->pages()->where('page_type', $this->currentPage)->first();

        if ($page) {
            $page->update([
                'content' => $this->generatedContent,
            ]);
        } else {
            $page = $this->site->pages()->create([
                'title' => ucfirst($this->currentPage) . ' Page',
                'slug' => $this->currentPage === 'home' ? '' : $this->currentPage,
                'page_type' => $this->currentPage,
                'content' => $this->generatedContent,
                'is_published' => false,
                'created_by_id' => auth()->id(),
            ]);
        }

        $this->loadPages();
        session()->flash('message', 'Page saved successfully!');
    }

    public function publishPage(): void
    {
        $page = $this->site->pages()->where('page_type', $this->currentPage)->first();
        
        if ($page) {
            $page->update(['is_published' => true]);
            $this->loadPages();
            session()->flash('message', 'Page published successfully!');
        }
    }

    public function openComponentModal(): void
    {
        $this->showComponentModal = true;
        $this->reset(['componentName', 'componentPrompt', 'componentContent', 'componentIsGlobal']);
        $this->componentType = 'hero'; // Default to hero section
    }

    public function closeComponentModal(): void
    {
        $this->showComponentModal = false;
        $this->reset(['componentName', 'componentType', 'componentPrompt', 'componentContent', 'componentIsGlobal']);
    }

    public function generateComponent(): void
    {
        if (empty($this->componentPrompt)) {
            $this->error = 'Please enter a prompt for the component';
            return;
        }

        $this->isGenerating = true;
        $this->error = '';

        try {
            $openAIService = app(OpenAIService::class);
            
            $context = [
                'site_name' => $this->site->name,
                'component_type' => $this->componentType,
                'description' => $this->site->description,
                'site_settings' => $this->site->settings ?? [],
            ];

            $this->componentContent = $openAIService->generateWebsiteContent($this->componentPrompt, $context);
            
        } catch (\Exception $e) {
            $this->error = 'Failed to generate component: ' . $e->getMessage();
        } finally {
            $this->isGenerating = false;
        }
    }

    public function saveComponent(): void
    {
        if (empty($this->componentName) || empty($this->componentContent)) {
            $this->error = 'Please enter a name and generate content for the component';
            return;
        }

        app(ComponentService::class)->create(
            $this->site,
            auth()->user(),
            [
                'name' => $this->componentName,
                'type' => $this->componentType,
                'content' => $this->componentContent,
                'is_global' => $this->componentIsGlobal,
            ]
        );

        $this->loadComponents();
        $this->closeComponentModal();
        session()->flash('message', 'Component created successfully!');
    }

    public function editSection(string $id, string $type): void
    {
        $this->editingComponentId = is_numeric($id) ? (int)$id : null;
        $this->editingSectionType = $type;
        
        if ($type === 'page-content') {
            $this->editingSectionContent = $this->generatedContent;
        } else {
            $component = collect($this->globalComponents)->firstWhere('id', $this->editingComponentId);
            $this->editingSectionContent = $component['content'] ?? '';
        }
        
        $this->showSectionEditor = true;
    }

    public function closeSectionEditor(): void
    {
        $this->showSectionEditor = false;
        $this->editingComponentId = null;
        $this->editingSectionType = '';
        $this->editingSectionContent = '';
        $this->sectionEditPrompt = '';
        $this->error = '';
    }

    public function regenerateSection(): void
    {
        if (empty($this->sectionEditPrompt)) {
            $this->error = 'Please enter a prompt';
            return;
        }

        $this->isGenerating = true;
        $this->error = '';

        try {
            $openAIService = app(OpenAIService::class);
            
            $context = [
                'site_name' => $this->site->name,
                'component_type' => $this->editingSectionType,
                'description' => $this->site->description,
                'site_settings' => $this->site->settings ?? [],
            ];

            $this->editingSectionContent = $openAIService->generateWebsiteContent($this->sectionEditPrompt, $context);
            
        } catch (\Exception $e) {
            $this->error = 'Failed to generate content: ' . $e->getMessage();
        } finally {
            $this->isGenerating = false;
        }
    }

    public function saveSection(): void
    {
        if ($this->editingSectionType === 'page-content') {
            // Save to current page
            $page = $this->site->pages()->where('page_type', $this->currentPage)->first();
            
            if ($page) {
                $page->update(['content' => $this->editingSectionContent]);
            } else {
                $this->site->pages()->create([
                    'title' => ucfirst($this->currentPage) . ' Page',
                    'slug' => $this->currentPage === 'home' ? '' : $this->currentPage,
                    'page_type' => $this->currentPage,
                    'content' => $this->editingSectionContent,
                    'is_published' => false,
                    'created_by_id' => auth()->id(),
                ]);
            }
            
            $this->generatedContent = $this->editingSectionContent;
            $this->loadPages();
        } else {
            // Update component
            app(ComponentService::class)->update(
                $this->editingComponentId,
                ['content' => $this->editingSectionContent]
            );
            $this->loadComponents();
        }

        $this->closeSectionEditor();
        session()->flash('message', 'Section updated successfully!');
        
        // Refresh iframe
        $this->dispatch('refresh-preview');
    }

    public function deleteComponent(int $id): void
    {
        app(ComponentService::class)->delete($id);
        $this->loadComponents();
        session()->flash('message', 'Component deleted successfully!');
        
        // Refresh iframe
        $this->dispatch('refresh-preview');
    }
}; ?>

<div class="flex h-full flex-col">
    <!-- Breadcrumb -->
    <div class="mb-4 flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
        <a href="{{ route('workspaces.show', $site->workspace->slug) }}" class="hover:text-gray-900 dark:hover:text-gray-100">
            {{ $site->workspace->name }}
        </a>
        <span>/</span>
        <a href="{{ route('sites.configure', $site->id) }}" class="hover:text-gray-900 dark:hover:text-gray-100">
            {{ $site->name }}
        </a>
    </div>

    <!-- Progress Steps -->
    <div class="mb-6 flex items-center gap-4">
        <div class="flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-full bg-gray-300 dark:bg-gray-600 text-gray-600 dark:text-gray-400">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <span class="text-gray-600 dark:text-gray-400">1. Configure</span>
        </div>
        <div class="h-0.5 flex-1 bg-blue-600"></div>
        <div class="flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-full bg-blue-600 text-white">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <span class="font-medium text-gray-900 dark:text-white">2. Build</span>
        </div>
    </div>

    <!-- Header -->
    <div class="mb-6 flex items-center justify-between border-b border-neutral-200 pb-4 dark:border-neutral-700">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $site->name }}</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">AI Website Builder</p>
        </div>
        <div class="flex items-center gap-3">
            <a 
                href="{{ route('sites.public-preview', $site->id) }}" 
                target="_blank"
                class="flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-neutral-600 dark:bg-neutral-800 dark:text-gray-300 dark:hover:bg-neutral-700"
            >
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                Preview Site
            </a>
            <a href="{{ route('sites.configure', $site->id) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                Edit Configuration →
            </a>
        </div>
    </div>

    @if (session()->has('message'))
        <div class="mb-4 rounded-lg bg-green-50 p-4 text-green-800 dark:bg-green-900/20 dark:text-green-400">
            {{ session('message') }}
        </div>
    @endif

    <div class="flex flex-1 gap-6 overflow-hidden">
        <!-- Sidebar -->
        <div class="w-64 shrink-0 space-y-4">
            <!-- Page Navigation -->
            <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
                <h3 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Pages</h3>
                <div class="space-y-2">
                    <button
                        wire:click="selectPage('home')"
                        class="w-full rounded-lg px-3 py-2 text-left text-sm transition-colors {{ $currentPage === 'home' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    >
                        🏠 Home
                    </button>
                    <button
                        wire:click="selectPage('about')"
                        class="w-full rounded-lg px-3 py-2 text-left text-sm transition-colors {{ $currentPage === 'about' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    >
                        ℹ️ About
                    </button>
                    <button
                        wire:click="selectPage('contact')"
                        class="w-full rounded-lg px-3 py-2 text-left text-sm transition-colors {{ $currentPage === 'contact' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    >
                        📧 Contact
                    </button>
                    <button
                        wire:click="selectPage('custom')"
                        class="w-full rounded-lg px-3 py-2 text-left text-sm transition-colors {{ $currentPage === 'custom' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700' }}"
                    >
                        ✨ Custom
                    </button>
                </div>
            </div>

            <!-- Components -->
            <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Components</h3>
                    <button
                        wire:click="openComponentModal"
                        class="rounded-lg bg-blue-600 px-2 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                    >
                        + New
                    </button>
                </div>
                <div class="space-y-2 max-h-60 overflow-y-auto">
                    @if (empty($components))
                        <p class="text-xs text-gray-500 dark:text-gray-400">No components yet</p>
                    @else
                                    @foreach ($components as $component)
                            <div class="flex items-center justify-between rounded-lg px-2 py-1.5 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs">
                                        @php
                                            $types = app(\App\Services\OpenAIService::class)->getComponentTypes();
                                            $icon = $types[$component['type']]['icon'] ?? '🧩';
                                        @endphp
                                        {{ $icon }}
                                    </span>
                                    <span class="text-xs text-gray-700 dark:text-gray-300">{{ $component['name'] }}</span>
                                    @if($component['is_global'])
                                        <span class="text-xs text-blue-600 dark:text-blue-400">🌐</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Suggested Prompts -->
            @if (!empty($suggestedPrompts))
                <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
                    <h3 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">💡 Suggestions</h3>
                    <div class="space-y-2">
                        @foreach ($suggestedPrompts as $suggestedPrompt)
                            <button
                                wire:click="useSuggestedPrompt('{{ $suggestedPrompt }}')"
                                class="w-full text-left text-xs text-gray-600 hover:text-blue-600 dark:text-gray-400 dark:hover:text-blue-400"
                            >
                                {{ Str::limit($suggestedPrompt, 60) }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Main Content Area -->
        <div class="flex flex-1 flex-col gap-4 overflow-hidden">
            <!-- Prompt Input -->
            <div class="rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-neutral-800">
                <div class="flex items-start gap-4">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-purple-500 to-blue-500">
                        <svg class="size-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                        </svg>
                    </div>
                    <div class="flex-1">
                        <label for="prompt" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Describe what you want to build
                        </label>
                        <div class="flex gap-2">
                            <textarea
                                id="prompt"
                                wire:model="prompt"
                                rows="3"
                                class="flex-1 rounded-lg border border-neutral-300 px-4 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                placeholder="e.g., Create a modern landing page with a hero section, features, and pricing table..."
                            ></textarea>
                            <button
                                wire:click="generateContent"
                                wire:loading.attr="disabled"
                                class="shrink-0 rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-2 font-semibold text-white shadow-sm hover:from-purple-700 hover:to-blue-700 disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="generateContent">Generate</span>
                                <span wire:loading wire:target="generateContent" class="flex items-center gap-2">
                                    <svg class="size-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    Generating...
                                </span>
                            </button>
                        </div>
                        @if ($error)
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $error }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Preview Area -->
            <div class="flex flex-1 flex-col overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-800">
                <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4 dark:border-neutral-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Preview</h3>
                    <div class="flex gap-2">
                        <button
                            wire:click="savePage"
                            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-gray-300 dark:hover:bg-neutral-700"
                        >
                            Save
                        </button>
                        <button
                            wire:click="publishPage"
                            class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-700"
                        >
                            Publish
                        </button>
                    </div>
                </div>
                <div class="flex-1 overflow-hidden bg-gray-100 dark:bg-gray-900">
                    @if ($isGenerating)
                        <div class="flex h-full items-center justify-center">
                            <div class="text-center">
                                <svg class="mx-auto size-12 animate-spin text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <p class="mt-4 text-gray-600 dark:text-gray-400">AI is generating your content...</p>
                            </div>
                        </div>
                    @elseif ($generatedContent || !empty($globalComponents))
                        <iframe 
                            id="preview-iframe"
                            src="{{ $this->getPreviewUrl() }}" 
                            class="w-full h-full border-0"
                            sandbox="allow-same-origin allow-scripts allow-forms allow-modals"
                            loading="lazy"
                        ></iframe>
                    @else
                        <div class="flex h-full items-center justify-center">
                            <div class="text-center">
                                <svg class="mx-auto size-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                                </svg>
                                <h3 class="mt-4 text-lg font-semibold text-gray-900 dark:text-white">Start Building</h3>
                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                                    Enter a prompt above to generate your website content with AI
                                </p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Component Creation Modal -->
    @if ($showComponentModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-data="{ show: @entangle('showComponentModal') }" x-show="show" x-transition>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="fixed inset-0 bg-gray-900/50 transition-opacity" wire:click="closeComponentModal"></div>
                
                <div class="relative w-full max-w-2xl transform overflow-hidden rounded-xl bg-white shadow-xl transition-all dark:bg-neutral-800">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Create New Component</h3>
                    </div>
                    
                    <div class="px-6 py-4 max-h-[70vh] overflow-y-auto">
                        <div class="space-y-4">
                            <div>
                                <label for="componentName" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Component Name *
                                </label>
                                <input
                                    type="text"
                                    id="componentName"
                                    wire:model="componentName"
                                    class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="e.g., Main Header"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                    Section Type *
                                </label>
                                <div class="grid grid-cols-2 gap-3">
                                    @php
                                        $componentTypes = app(\App\Services\OpenAIService::class)->getComponentTypes();
                                    @endphp
                                    @foreach ($componentTypes as $type => $details)
                                        <div 
                                            wire:click="$set('componentType', '{{ $type }}')"
                                            class="relative flex cursor-pointer rounded-lg border-2 p-4 transition-all {{ $componentType === $type ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-neutral-200 hover:border-blue-300 dark:border-neutral-600 dark:hover:border-blue-700' }}"
                                        >
                                            <input
                                                type="radio"
                                                name="componentType"
                                                wire:model="componentType"
                                                value="{{ $type }}"
                                                class="sr-only"
                                            />
                                            <div class="flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-2xl">{{ $details['icon'] }}</span>
                                                    <div>
                                                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $details['name'] }}</p>
                                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $details['description'] }}</p>
                                                    </div>
                                                </div>
                                            </div>
                                            @if ($componentType === $type)
                                                <svg class="absolute top-2 right-2 size-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                </svg>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    id="componentIsGlobal"
                                    wire:model="componentIsGlobal"
                                    class="rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                                />
                                <label for="componentIsGlobal" class="text-sm text-gray-700 dark:text-gray-300">
                                    Make this a global component (appears on all pages)
                                </label>
                            </div>

                            <div>
                                <label for="componentPrompt" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Describe the component
                                </label>
                                <textarea
                                    id="componentPrompt"
                                    wire:model="componentPrompt"
                                    rows="3"
                                    class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="@if($componentType === 'hero')e.g., Create a hero section with a compelling headline about our product, a brief description, and a sign-up button...@elseif($componentType === 'features')e.g., Create a features section showcasing 3 key features with icons and descriptions...@elseif($componentType === 'testimonials')e.g., Create a testimonials section with 3 customer reviews and star ratings...@elseif($componentType === 'pricing')e.g., Create a pricing table with 3 plans showing features and pricing...@elseif($componentType === 'about')e.g., Create an about section telling our company story with an image...@elseif($componentType === 'cta')e.g., Create a call-to-action section encouraging visitors to sign up...@elseif($componentType === 'faq')e.g., Create an FAQ section with 5 common questions and answers...@elseif($componentType === 'contact')e.g., Create a contact form with name, email, and message fields...@elseif($componentType === 'header')e.g., Create a modern navigation header with logo and menu items...@elseif($componentType === 'footer')e.g., Create a footer with links, social media, and copyright...@else e.g., Describe what you want this section to include...@endif"
                                ></textarea>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    Be specific about colors, content, and layout you want
                                </p>
                            </div>

                            @if ($componentContent)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Generated Content Preview
                                    </label>
                                    <div class="rounded-lg border border-neutral-300 p-4 dark:border-neutral-600">
                                        <div class="prose prose-sm max-w-none dark:prose-invert">
                                            {!! $componentContent !!}
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($error)
                                <div class="rounded-lg bg-red-50 p-3 text-red-800 dark:bg-red-900/20 dark:text-red-400">
                                    {{ $error }}
                                </div>
                            @endif
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 border-t border-neutral-200 dark:border-neutral-700 flex justify-end gap-3">
                        <button
                            type="button"
                            wire:click="closeComponentModal"
                            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-gray-300 dark:hover:bg-neutral-700"
                        >
                            Cancel
                        </button>
                        @if (!$componentContent)
                            <button
                                type="button"
                                wire:click="generateComponent"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:from-purple-700 hover:to-blue-700 disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="generateComponent">Generate</span>
                                <span wire:loading wire:target="generateComponent">Generating...</span>
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="saveComponent"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
                            >
                                Save Component
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Section Editor Modal -->
    @if ($showSectionEditor)
        <div class="fixed inset-0 z-50 overflow-y-auto" x-data="{ show: @entangle('showSectionEditor') }" x-show="show" x-transition>
            <div class="flex min-h-screen items-center justify-center p-4">
                <div class="fixed inset-0 bg-gray-900/50 transition-opacity" wire:click="closeSectionEditor"></div>
                
                <div class="relative w-full max-w-4xl transform overflow-hidden rounded-xl bg-white shadow-xl transition-all dark:bg-neutral-800">
                    <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Section</h3>
                    </div>
                    
                    <div class="px-6 py-4 max-h-[70vh] overflow-y-auto">
                        <div class="space-y-4">
                            <div>
                                <label for="sectionEditPrompt" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Describe how you want to change this section
                                </label>
                                <textarea
                                    id="sectionEditPrompt"
                                    wire:model="sectionEditPrompt"
                                    rows="3"
                                    class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                                    placeholder="e.g., Make the background blue and add a call-to-action button..."
                                ></textarea>
                            </div>

                            @if ($editingSectionContent)
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                        Content Preview
                                    </label>
                                    <div class="rounded-lg border border-neutral-300 p-4 dark:border-neutral-600 max-h-96 overflow-y-auto">
                                        <div class="prose prose-sm max-w-none dark:prose-invert">
                                            {!! $editingSectionContent !!}
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($error)
                                <div class="rounded-lg bg-red-50 p-3 text-red-800 dark:bg-red-900/20 dark:text-red-400">
                                    {{ $error }}
                                </div>
                            @endif
                        </div>
                    </div>
                    
                    <div class="px-6 py-4 border-t border-neutral-200 dark:border-neutral-700 flex justify-end gap-3">
                        <button
                            type="button"
                            wire:click="closeSectionEditor"
                            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-gray-300 dark:hover:bg-neutral-700"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            wire:click="regenerateSection"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:from-purple-700 hover:to-blue-700 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="regenerateSection">Regenerate</span>
                            <span wire:loading wire:target="regenerateSection">Generating...</span>
                        </button>
                        <button
                            type="button"
                            wire:click="saveSection"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
                        >
                            Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    // Listen for messages from the iframe
    window.addEventListener('message', function(event) {
        console.log('Received message:', event.data);
        
        if (event.data && event.data.type === 'edit-section') {
            console.log('Editing section:', event.data.id, event.data.sectionType);
            @this.call('editSection', event.data.id, event.data.sectionType);
        }
        if (event.data && event.data.type === 'delete-section') {
            console.log('Deleting component:', event.data.id);
            @this.call('deleteComponent', event.data.id);
        }
    });

    // Listen for refresh-preview event
    Livewire.on('refresh-preview', () => {
        const iframe = document.getElementById('preview-iframe');
        if (iframe) {
            iframe.src = iframe.src;
        }
    });
</script>


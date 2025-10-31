<?php

use App\Data\SiteSettingsDTO;
use App\Models\Site;
use Livewire\Volt\Component;
use Livewire\Attributes\Validate;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;
    public Site $site;
    public array $settings = [];
    public bool $settingsConfigured = false;

    #[Validate('required|string|max:255')]
    public string $companyName = '';

    #[Validate('nullable|string|max:500')]
    public string $tagline = '';

    #[Validate('nullable|email|max:255')]
    public string $contactEmail = '';

    #[Validate('nullable|string|max:50')]
    public string $contactPhone = '';

    public $logoFile;
    public ?string $logoPath = null;

    #[Validate('required|string|max:7')]
    public string $primaryColor = '#3B82F6';

    #[Validate('required|string|max:7')]
    public string $secondaryColor = '#8B5CF6';

    #[Validate('required|string|max:7')]
    public string $accentColor = '#10B981';

    #[Validate('required|string|max:7')]
    public string $textColor = '#1F2937';

    #[Validate('required|string|max:7')]
    public string $backgroundColor = '#FFFFFF';

    #[Validate('nullable|url|max:255')]
    public string $facebookUrl = '';

    #[Validate('nullable|url|max:255')]
    public string $twitterUrl = '';

    #[Validate('nullable|url|max:255')]
    public string $instagramUrl = '';

    #[Validate('nullable|url|max:255')]
    public string $linkedinUrl = '';

    #[Validate('required|string|max:50')]
    public string $fontFamily = 'Inter';

    #[Validate('required|string|in:light,dark,auto')]
    public string $theme = 'light';

    public function mount(Site $site): void
    {
        $this->site = $site;
        $this->loadSettings();
    }

    public function loadSettings(): void
    {
        if ($this->site->settings) {
            $settingsDto = SiteSettingsDTO::fromArray($this->site->settings);
            $this->companyName = $settingsDto->companyName;
            $this->tagline = $settingsDto->tagline ?? '';
            $this->contactEmail = $settingsDto->contactEmail ?? '';
            $this->contactPhone = $settingsDto->contactPhone ?? '';
            $this->logoPath = $settingsDto->logoUrl ?? null;
            $this->primaryColor = $settingsDto->primaryColor;
            $this->secondaryColor = $settingsDto->secondaryColor;
            $this->accentColor = $settingsDto->accentColor;
            $this->textColor = $settingsDto->textColor;
            $this->backgroundColor = $settingsDto->backgroundColor;
            $this->facebookUrl = $settingsDto->facebookUrl ?? '';
            $this->twitterUrl = $settingsDto->twitterUrl ?? '';
            $this->instagramUrl = $settingsDto->instagramUrl ?? '';
            $this->linkedinUrl = $settingsDto->linkedinUrl ?? '';
            $this->fontFamily = $settingsDto->fontFamily;
            $this->theme = $settingsDto->theme;
            $this->settingsConfigured = true;
        }
    }

    public function updatedLogoFile(): void
    {
        $this->validate([
            'logoFile' => 'image|max:2048', // 2MB max
        ]);

        if ($this->logoFile) {
            // Store the file
            $path = $this->logoFile->store('logos', 'public');
            $this->logoPath = '/storage/' . $path;
        }
    }

    public function saveConfiguration(): void
    {
        $this->validate([
            'companyName' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:500',
            'contactEmail' => 'nullable|email|max:255',
            'contactPhone' => 'nullable|string|max:50',
            'primaryColor' => 'required|string|max:7',
            'secondaryColor' => 'required|string|max:7',
            'accentColor' => 'required|string|max:7',
            'textColor' => 'required|string|max:7',
            'backgroundColor' => 'required|string|max:7',
            'facebookUrl' => 'nullable|url|max:255',
            'twitterUrl' => 'nullable|url|max:255',
            'instagramUrl' => 'nullable|url|max:255',
            'linkedinUrl' => 'nullable|url|max:255',
            'fontFamily' => 'required|string|max:50',
            'theme' => 'required|string|in:light,dark,auto',
        ]);

        $settings = [
            'company_name' => $this->companyName,
            'tagline' => $this->tagline ?: null,
            'contact_email' => $this->contactEmail ?: null,
            'contact_phone' => $this->contactPhone ?: null,
            'logo_url' => $this->logoPath,
            'primary_color' => $this->primaryColor,
            'secondary_color' => $this->secondaryColor,
            'accent_color' => $this->accentColor,
            'text_color' => $this->textColor,
            'background_color' => $this->backgroundColor,
            'facebook_url' => $this->facebookUrl ?: null,
            'twitter_url' => $this->twitterUrl ?: null,
            'instagram_url' => $this->instagramUrl ?: null,
            'linkedin_url' => $this->linkedinUrl ?: null,
            'font_family' => $this->fontFamily,
            'theme' => $this->theme,
        ];

        $this->site->update(['settings' => $settings]);
        $this->settingsConfigured = true;

        session()->flash('message', 'Configuration saved successfully!');
    }

    public function continueToBuilder()
    {
        return redirect()->route('sites.builder', $this->site->id);
    }
}; ?>

<div class="max-w-4xl mx-auto">
    <!-- Breadcrumb -->
    <div class="mb-6 flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
        <a href="{{ route('workspaces.show', $site->workspace->slug) }}" class="hover:text-gray-900 dark:hover:text-gray-100">
            {{ $site->workspace->name }}
        </a>
        <span>/</span>
        <span class="text-gray-900 dark:text-white">{{ $site->name }}</span>
    </div>

    <!-- Progress Steps -->
    <div class="mb-8 flex items-center gap-4">
        <div class="flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-full bg-blue-600 text-white">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
            <span class="font-medium text-gray-900 dark:text-white">1. Configure</span>
        </div>
        <div class="h-0.5 flex-1 bg-gray-300 dark:bg-gray-600"></div>
        <div class="flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-full {{ $settingsConfigured ? 'bg-gray-300 dark:bg-gray-600' : 'bg-gray-200 dark:bg-gray-700' }} text-gray-600 dark:text-gray-400">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <span class="text-gray-600 dark:text-gray-400">2. Build</span>
        </div>
    </div>

    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Configure Your Website</h1>
        <p class="mt-2 text-gray-600 dark:text-gray-400">
            Set up your brand identity and preferences before building your site
        </p>
    </div>

    @if (session()->has('message'))
        <div class="mb-6 rounded-lg bg-green-50 p-4 text-green-800 dark:bg-green-900/20 dark:text-green-400">
            {{ session('message') }}
        </div>
    @endif

    <form wire:submit="saveConfiguration" class="space-y-8">
        <!-- Company Information -->
        <div class="rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-neutral-800">
            <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">Company Information</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="companyName" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Company Name *
                    </label>
                    <input
                        type="text"
                        id="companyName"
                        wire:model="companyName"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="Acme Inc."
                    />
                    @error('companyName')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tagline" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Tagline
                    </label>
                    <input
                        type="text"
                        id="tagline"
                        wire:model="tagline"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="Making your life easier"
                    />
                    @error('tagline')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="contactEmail" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Contact Email
                    </label>
                    <input
                        type="email"
                        id="contactEmail"
                        wire:model="contactEmail"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="contact@example.com"
                    />
                    @error('contactEmail')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="contactPhone" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Contact Phone
                    </label>
                    <input
                        type="tel"
                        id="contactPhone"
                        wire:model="contactPhone"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="+1 (555) 123-4567"
                    />
                    @error('contactPhone')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="logoFile" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Logo
                    </label>
                    <div class="flex items-center gap-4">
                        @if ($logoPath)
                            <div class="relative">
                                <img src="{{ $logoPath }}" alt="Logo preview" class="h-20 w-auto rounded-lg border border-neutral-300 dark:border-neutral-600" />
                            </div>
                        @endif
                        <div class="flex-1">
                            <input
                                type="file"
                                id="logoFile"
                                wire:model="logoFile"
                                accept="image/*"
                                class="block w-full text-sm text-gray-500 dark:text-gray-400
                                    file:mr-4 file:py-2 file:px-4
                                    file:rounded-lg file:border-0
                                    file:text-sm file:font-semibold
                                    file:bg-blue-50 file:text-blue-700
                                    hover:file:bg-blue-100
                                    dark:file:bg-blue-900/20 dark:file:text-blue-400"
                            />
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                PNG, JPG or SVG up to 2MB
                            </p>
                        </div>
                    </div>
                    @error('logoFile')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Brand Colors -->
        <div class="rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-neutral-800">
            <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">Brand Colors</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label for="primaryColor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Primary Color *
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="color"
                            id="primaryColor"
                            wire:model="primaryColor"
                            class="h-10 w-20 rounded-lg border border-neutral-300 cursor-pointer"
                        />
                        <input
                            type="text"
                            wire:model="primaryColor"
                            class="flex-1 rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                            placeholder="#3B82F6"
                        />
                    </div>
                    @error('primaryColor')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="secondaryColor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Secondary Color *
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="color"
                            id="secondaryColor"
                            wire:model="secondaryColor"
                            class="h-10 w-20 rounded-lg border border-neutral-300 cursor-pointer"
                        />
                        <input
                            type="text"
                            wire:model="secondaryColor"
                            class="flex-1 rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                            placeholder="#8B5CF6"
                        />
                    </div>
                    @error('secondaryColor')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="accentColor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Accent Color *
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="color"
                            id="accentColor"
                            wire:model="accentColor"
                            class="h-10 w-20 rounded-lg border border-neutral-300 cursor-pointer"
                        />
                        <input
                            type="text"
                            wire:model="accentColor"
                            class="flex-1 rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                            placeholder="#10B981"
                        />
                    </div>
                    @error('accentColor')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="textColor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Text Color *
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="color"
                            id="textColor"
                            wire:model="textColor"
                            class="h-10 w-20 rounded-lg border border-neutral-300 cursor-pointer"
                        />
                        <input
                            type="text"
                            wire:model="textColor"
                            class="flex-1 rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                            placeholder="#1F2937"
                        />
                    </div>
                    @error('textColor')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="backgroundColor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Background Color *
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="color"
                            id="backgroundColor"
                            wire:model="backgroundColor"
                            class="h-10 w-20 rounded-lg border border-neutral-300 cursor-pointer"
                        />
                        <input
                            type="text"
                            wire:model="backgroundColor"
                            class="flex-1 rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                            placeholder="#FFFFFF"
                        />
                    </div>
                    @error('backgroundColor')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Social Media -->
        <div class="rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-neutral-800">
            <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">Social Media</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="facebookUrl" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Facebook URL
                    </label>
                    <input
                        type="url"
                        id="facebookUrl"
                        wire:model="facebookUrl"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="https://facebook.com/yourpage"
                    />
                    @error('facebookUrl')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="twitterUrl" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Twitter URL
                    </label>
                    <input
                        type="url"
                        id="twitterUrl"
                        wire:model="twitterUrl"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="https://twitter.com/yourhandle"
                    />
                    @error('twitterUrl')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="instagramUrl" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Instagram URL
                    </label>
                    <input
                        type="url"
                        id="instagramUrl"
                        wire:model="instagramUrl"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="https://instagram.com/yourhandle"
                    />
                    @error('instagramUrl')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="linkedinUrl" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        LinkedIn URL
                    </label>
                    <input
                        type="url"
                        id="linkedinUrl"
                        wire:model="linkedinUrl"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                        placeholder="https://linkedin.com/company/yourcompany"
                    />
                    @error('linkedinUrl')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Typography & Theme -->
        <div class="rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-700 dark:bg-neutral-800">
            <h2 class="mb-4 text-xl font-semibold text-gray-900 dark:text-white">Typography & Theme</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="fontFamily" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Font Family *
                    </label>
                    <select
                        id="fontFamily"
                        wire:model="fontFamily"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                    >
                        <option value="Inter">Inter</option>
                        <option value="Roboto">Roboto</option>
                        <option value="Open Sans">Open Sans</option>
                        <option value="Lato">Lato</option>
                        <option value="Montserrat">Montserrat</option>
                        <option value="Poppins">Poppins</option>
                        <option value="Playfair Display">Playfair Display</option>
                        <option value="Merriweather">Merriweather</option>
                    </select>
                    @error('fontFamily')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="theme" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Theme *
                    </label>
                    <select
                        id="theme"
                        wire:model="theme"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-blue-500 dark:border-neutral-600 dark:bg-neutral-700 dark:text-white"
                    >
                        <option value="light">Light</option>
                        <option value="dark">Dark</option>
                        <option value="auto">Auto</option>
                    </select>
                    @error('theme')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-3">
            <a
                href="{{ route('workspaces.show', $site->workspace->slug) }}"
                class="rounded-lg border border-neutral-300 px-6 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-neutral-600 dark:text-gray-300 dark:hover:bg-neutral-700"
            >
                Cancel
            </a>
            <button
                type="submit"
                class="rounded-lg bg-blue-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"
            >
                Save Configuration
            </button>
            @if ($settingsConfigured)
                <button
                    type="button"
                    wire:click="continueToBuilder"
                    class="rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-2 text-sm font-semibold text-white shadow-sm hover:from-purple-700 hover:to-blue-700"
                >
                    Continue to Builder →
                </button>
            @endif
        </div>
    </form>
</div>


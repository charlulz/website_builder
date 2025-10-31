<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('workspaces/{workspace:slug}', function (App\Models\Workspace $workspace) {
        return view('workspaces.show', ['workspace' => $workspace]);
    })->name('workspaces.show');

    Route::get('sites/{site}/configure', function (App\Models\Site $site) {
        return view('sites.configure', ['site' => $site]);
    })->name('sites.configure');

    Route::get('sites/{site}/builder', function (App\Models\Site $site) {
        return view('sites.builder', ['site' => $site]);
    })->name('sites.builder');

    Route::get('sites/{site}/preview', function (App\Models\Site $site) {
        $pageContent = request()->query('content', '');
        $componentsJson = request()->query('components', '[]');
        $globalComponents = json_decode($componentsJson, true) ?? [];
        
        return view('sites.preview', [
            'site' => $site,
            'pageContent' => $pageContent,
            'globalComponents' => $globalComponents,
        ]);
    })->name('sites.preview');
});

// Public preview route (shareable)
Route::get('preview/{site}', function (App\Models\Site $site) {
    // Get the home page content
    $homePage = $site->pages()->where('page_type', 'home')->first();
    $pageContent = $homePage ? $homePage->content : '';
    
    // Get global components
    $globalComponents = app(\App\Services\ComponentService::class)
        ->getGlobalComponents($site)
        ->map(fn ($dto) => $dto->toArray())
        ->toArray();
    
    return view('sites.public-preview', [
        'site' => $site,
        'pageContent' => $pageContent,
        'globalComponents' => $globalComponents,
    ]);
})->name('sites.public-preview');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('profile.edit');
    Volt::route('settings/password', 'settings.password')->name('user-password.edit');
    Volt::route('settings/appearance', 'settings.appearance')->name('appearance.edit');

    Volt::route('settings/two-factor', 'settings.two-factor')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('two-factor.show');
});

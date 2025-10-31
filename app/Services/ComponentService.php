<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ComponentDTO;
use App\Models\Component;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class ComponentService
{
    /**
     * Get all components for a site
     */
    public function getSiteComponents(Site $site): SupportCollection
    {
        return $site->components()
            ->with('createdBy')
            ->orderBy('order')
            ->get()
            ->map(fn (Component $component) => ComponentDTO::fromModel($component));
    }

    /**
     * Get global components for a site
     */
    public function getGlobalComponents(Site $site): SupportCollection
    {
        return $site->components()
            ->where('is_global', true)
            ->with('createdBy')
            ->orderBy('order')
            ->get()
            ->map(fn (Component $component) => ComponentDTO::fromModel($component));
    }

    /**
     * Get components by type
     */
    public function getComponentsByType(Site $site, string $type): SupportCollection
    {
        return $site->components()
            ->where('type', $type)
            ->with('createdBy')
            ->get()
            ->map(fn (Component $component) => ComponentDTO::fromModel($component));
    }

    /**
     * Get a component by ID
     */
    public function getById(int $id): ?ComponentDTO
    {
        $component = Component::with('createdBy')->find($id);

        if (!$component) {
            return null;
        }

        return ComponentDTO::fromModel($component);
    }

    /**
     * Create a new component
     */
    public function create(Site $site, User $user, array $data): ComponentDTO
    {
        return DB::transaction(function () use ($site, $user, $data) {
            $component = Component::create([
                'site_id' => $site->id,
                'name' => $data['name'],
                'type' => $data['type'],
                'content' => $data['content'] ?? null,
                'is_global' => $data['is_global'] ?? false,
                'order' => $data['order'] ?? Component::getDefaultOrder($data['type']),
                'settings' => $data['settings'] ?? null,
                'created_by_id' => $user->id,
            ]);

            return ComponentDTO::fromModel($component);
        });
    }

    /**
     * Update a component
     */
    public function update(int $id, array $data): ?ComponentDTO
    {
        $component = Component::find($id);

        if (!$component) {
            return null;
        }

        $component->update([
            'name' => $data['name'] ?? $component->name,
            'type' => $data['type'] ?? $component->type,
            'content' => $data['content'] ?? $component->content,
            'is_global' => $data['is_global'] ?? $component->is_global,
            'settings' => $data['settings'] ?? $component->settings,
        ]);

        return ComponentDTO::fromModel($component);
    }

    /**
     * Delete a component
     */
    public function delete(int $id): bool
    {
        $component = Component::find($id);

        if (!$component) {
            return false;
        }

        return $component->delete();
    }
}


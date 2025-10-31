<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\SiteDTO;
use App\Models\Site;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class SiteService
{
    /**
     * Get all sites for a workspace
     */
    public function getWorkspaceSites(Workspace $workspace): SupportCollection
    {
        return $workspace->sites()
            ->with('createdBy')
            ->get()
            ->map(fn (Site $site) => SiteDTO::fromModel($site));
    }

    /**
     * Get a site by ID
     */
    public function getById(int $id): ?SiteDTO
    {
        $site = Site::with('createdBy')->find($id);

        if (!$site) {
            return null;
        }

        return SiteDTO::fromModel($site);
    }

    /**
     * Create a new site
     */
    public function create(Workspace $workspace, User $user, array $data): SiteDTO
    {
        return DB::transaction(function () use ($workspace, $user, $data) {
            $site = Site::create([
                'workspace_id' => $workspace->id,
                'name' => $data['name'],
                'domain_name' => $data['domain_name'] ?? null,
                'preview_url' => $data['preview_url'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'description' => $data['description'] ?? null,
                'settings' => $data['settings'] ?? null,
                'created_by_id' => $user->id,
            ]);

            return SiteDTO::fromModel($site);
        });
    }

    /**
     * Update a site
     */
    public function update(int $id, array $data): ?SiteDTO
    {
        $site = Site::find($id);

        if (!$site) {
            return null;
        }

        $site->update([
            'name' => $data['name'] ?? $site->name,
            'domain_name' => $data['domain_name'] ?? $site->domain_name,
            'preview_url' => $data['preview_url'] ?? $site->preview_url,
            'status' => $data['status'] ?? $site->status,
            'description' => $data['description'] ?? $site->description,
            'settings' => $data['settings'] ?? $site->settings,
        ]);

        return SiteDTO::fromModel($site);
    }

    /**
     * Delete a site
     */
    public function delete(int $id): bool
    {
        $site = Site::find($id);

        if (!$site) {
            return false;
        }

        return $site->delete();
    }

    /**
     * Check if user can access site
     */
    public function canAccess(User $user, int $siteId): bool
    {
        $site = Site::find($siteId);

        if (!$site) {
            return false;
        }

        return $user->workspaces()->where('workspaces.id', $site->workspace_id)->exists();
    }
}


<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\WorkspaceDTO;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class WorkspaceService
{
    /**
     * Get all workspaces for a user
     */
    public function getUserWorkspaces(User $user): SupportCollection
    {
        return $user->workspaces()
            ->with('createdBy')
            ->withPivot('role')
            ->get()
            ->map(function ($workspace) {
                return WorkspaceDTO::fromModel($workspace, $workspace->pivot->role);
            });
    }

    /**
     * Get a workspace by ID
     */
    public function getById(int $id): ?WorkspaceDTO
    {
        $workspace = Workspace::with('createdBy')->find($id);

        if (!$workspace) {
            return null;
        }

        return WorkspaceDTO::fromModel($workspace);
    }

    /**
     * Create a new workspace
     */
    public function create(User $user, array $data): WorkspaceDTO
    {
        return DB::transaction(function () use ($user, $data) {
            $workspace = Workspace::create([
                'name' => $data['name'],
                'slug' => Workspace::generateSlug($data['name']),
                'description' => $data['description'] ?? null,
                'created_by_id' => $user->id,
            ]);

            // Attach the user as the owner
            $workspace->users()->attach($user->id, ['role' => 'owner']);

            return WorkspaceDTO::fromModel($workspace, 'owner');
        });
    }

    /**
     * Update a workspace
     */
    public function update(int $id, array $data): ?WorkspaceDTO
    {
        $workspace = Workspace::find($id);

        if (!$workspace) {
            return null;
        }

        $workspace->update([
            'name' => $data['name'] ?? $workspace->name,
            'slug' => isset($data['name']) ? Workspace::generateSlug($data['name']) : $workspace->slug,
            'description' => $data['description'] ?? $workspace->description,
        ]);

        return WorkspaceDTO::fromModel($workspace);
    }

    /**
     * Delete a workspace
     */
    public function delete(int $id): bool
    {
        $workspace = Workspace::find($id);

        if (!$workspace) {
            return false;
        }

        return $workspace->delete();
    }

    /**
     * Check if user can access workspace
     */
    public function canAccess(User $user, int $workspaceId): bool
    {
        return $user->workspaces()->where('workspaces.id', $workspaceId)->exists();
    }

    /**
     * Get user's role in workspace
     */
    public function getUserRole(User $user, int $workspaceId): ?string
    {
        $workspace = $user->workspaces()->where('workspaces.id', $workspaceId)->first();

        return $workspace?->pivot->role;
    }
}


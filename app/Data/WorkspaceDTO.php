<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Workspace;

readonly class WorkspaceDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $description,
        public int $createdById,
        public ?string $createdByName = null,
        public ?string $role = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {
    }

    /**
     * Create a DTO from a Workspace model
     */
    public static function fromModel(Workspace $workspace, ?string $role = null): self
    {
        return new self(
            id: $workspace->id,
            name: $workspace->name,
            slug: $workspace->slug,
            description: $workspace->description,
            createdById: $workspace->created_by_id,
            createdByName: $workspace->createdBy?->name,
            role: $role,
            createdAt: $workspace->created_at?->toIso8601String(),
            updatedAt: $workspace->updated_at?->toIso8601String(),
        );
    }

    /**
     * Create a DTO from an array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            slug: $data['slug'],
            description: $data['description'] ?? null,
            createdById: $data['created_by_id'],
            createdByName: $data['created_by_name'] ?? null,
            role: $data['role'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'created_by_id' => $this->createdById,
            'created_by_name' => $this->createdByName,
            'role' => $this->role,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}


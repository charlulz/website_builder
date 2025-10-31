<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Site;

readonly class SiteDTO
{
    public function __construct(
        public int $id,
        public int $workspaceId,
        public string $name,
        public ?string $domainName,
        public ?string $previewUrl,
        public string $status,
        public ?string $description,
        public ?array $settings,
        public int $createdById,
        public ?string $createdByName = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {
    }

    /**
     * Create a DTO from a Site model
     */
    public static function fromModel(Site $site): self
    {
        return new self(
            id: $site->id,
            workspaceId: $site->workspace_id,
            name: $site->name,
            domainName: $site->domain_name,
            previewUrl: $site->preview_url,
            status: $site->status,
            description: $site->description,
            settings: $site->settings,
            createdById: $site->created_by_id,
            createdByName: $site->createdBy?->name,
            createdAt: $site->created_at?->toIso8601String(),
            updatedAt: $site->updated_at?->toIso8601String(),
        );
    }

    /**
     * Create a DTO from an array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            workspaceId: $data['workspace_id'],
            name: $data['name'],
            domainName: $data['domain_name'] ?? null,
            previewUrl: $data['preview_url'] ?? null,
            status: $data['status'],
            description: $data['description'] ?? null,
            settings: $data['settings'] ?? null,
            createdById: $data['created_by_id'],
            createdByName: $data['created_by_name'] ?? null,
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
            'workspace_id' => $this->workspaceId,
            'name' => $this->name,
            'domain_name' => $this->domainName,
            'preview_url' => $this->previewUrl,
            'status' => $this->status,
            'description' => $this->description,
            'settings' => $this->settings,
            'created_by_id' => $this->createdById,
            'created_by_name' => $this->createdByName,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}


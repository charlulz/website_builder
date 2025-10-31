<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\Component;

readonly class ComponentDTO
{
    public function __construct(
        public int $id,
        public int $siteId,
        public string $name,
        public string $type,
        public ?string $content,
        public bool $isGlobal,
        public int $order,
        public ?array $settings,
        public int $createdById,
        public ?string $createdByName = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {
    }

    /**
     * Create a DTO from a Component model
     */
    public static function fromModel(Component $component): self
    {
        return new self(
            id: $component->id,
            siteId: $component->site_id,
            name: $component->name,
            type: $component->type,
            content: $component->content,
            isGlobal: $component->is_global,
            order: $component->order,
            settings: $component->settings,
            createdById: $component->created_by_id,
            createdByName: $component->createdBy?->name,
            createdAt: $component->created_at?->toIso8601String(),
            updatedAt: $component->updated_at?->toIso8601String(),
        );
    }

    /**
     * Create a DTO from an array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            siteId: $data['site_id'],
            name: $data['name'],
            type: $data['type'],
            content: $data['content'] ?? null,
            isGlobal: $data['is_global'] ?? false,
            order: $data['order'] ?? 0,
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
            'site_id' => $this->siteId,
            'name' => $this->name,
            'type' => $this->type,
            'content' => $this->content,
            'is_global' => $this->isGlobal,
            'order' => $this->order,
            'settings' => $this->settings,
            'created_by_id' => $this->createdById,
            'created_by_name' => $this->createdByName,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}


<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Component extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_id',
        'name',
        'type',
        'content',
        'is_global',
        'order',
        'settings',
        'created_by_id',
    ];

    protected function casts(): array
    {
        return [
            'is_global' => 'boolean',
            'order' => 'integer',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the default order based on component type
     */
    public static function getDefaultOrder(string $type): int
    {
        return match($type) {
            'header' => 0,
            'hero' => 10,
            'features' => 20,
            'about' => 30,
            'testimonials' => 40,
            'pricing' => 50,
            'cta' => 60,
            'faq' => 70,
            'contact' => 80,
            'section' => 90,
            'custom' => 100,
            'footer' => 999,
            default => 50,
        };
    }

    /**
     * Get the site that owns this component
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Get the user who created this component
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}

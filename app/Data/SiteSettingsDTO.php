<?php

declare(strict_types=1);

namespace App\Data;

readonly class SiteSettingsDTO
{
    public function __construct(
        public string $primaryColor = '#3B82F6',
        public string $secondaryColor = '#8B5CF6',
        public string $accentColor = '#10B981',
        public string $textColor = '#1F2937',
        public string $backgroundColor = '#FFFFFF',
        public ?string $logoUrl = null,
        public string $companyName = '',
        public ?string $tagline = null,
        public ?string $contactEmail = null,
        public ?string $contactPhone = null,
        public ?string $facebookUrl = null,
        public ?string $twitterUrl = null,
        public ?string $instagramUrl = null,
        public ?string $linkedinUrl = null,
        public string $fontFamily = 'Inter',
        public string $theme = 'light',
    ) {
    }

    /**
     * Create from array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            primaryColor: $data['primary_color'] ?? '#3B82F6',
            secondaryColor: $data['secondary_color'] ?? '#8B5CF6',
            accentColor: $data['accent_color'] ?? '#10B981',
            textColor: $data['text_color'] ?? '#1F2937',
            backgroundColor: $data['background_color'] ?? '#FFFFFF',
            logoUrl: $data['logo_url'] ?? null,
            companyName: $data['company_name'] ?? '',
            tagline: $data['tagline'] ?? null,
            contactEmail: $data['contact_email'] ?? null,
            contactPhone: $data['contact_phone'] ?? null,
            facebookUrl: $data['facebook_url'] ?? null,
            twitterUrl: $data['twitter_url'] ?? null,
            instagramUrl: $data['instagram_url'] ?? null,
            linkedinUrl: $data['linkedin_url'] ?? null,
            fontFamily: $data['font_family'] ?? 'Inter',
            theme: $data['theme'] ?? 'light',
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'primary_color' => $this->primaryColor,
            'secondary_color' => $this->secondaryColor,
            'accent_color' => $this->accentColor,
            'text_color' => $this->textColor,
            'background_color' => $this->backgroundColor,
            'logo_url' => $this->logoUrl,
            'company_name' => $this->companyName,
            'tagline' => $this->tagline,
            'contact_email' => $this->contactEmail,
            'contact_phone' => $this->contactPhone,
            'facebook_url' => $this->facebookUrl,
            'twitter_url' => $this->twitterUrl,
            'instagram_url' => $this->instagramUrl,
            'linkedin_url' => $this->linkedinUrl,
            'font_family' => $this->fontFamily,
            'theme' => $this->theme,
        ];
    }

    /**
     * Check if settings are configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->companyName);
    }
}


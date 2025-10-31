<?php

declare(strict_types=1);

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;

class OpenAIService
{
    /**
     * Get component types with descriptions
     */
    public function getComponentTypes(): array
    {
        return [
            'header' => [
                'name' => 'Header',
                'description' => 'Navigation bar that appears at the top of your site',
                'icon' => '📄',
                'is_global' => true,
            ],
            'hero' => [
                'name' => 'Hero Section',
                'description' => 'Eye-catching section with headline and call-to-action',
                'icon' => '🎯',
                'is_global' => false,
            ],
            'features' => [
                'name' => 'Features Section',
                'description' => 'Showcase your product or service features',
                'icon' => '✨',
                'is_global' => false,
            ],
            'about' => [
                'name' => 'About Section',
                'description' => 'Tell your story and build trust',
                'icon' => '👥',
                'is_global' => false,
            ],
            'testimonials' => [
                'name' => 'Testimonials',
                'description' => 'Display customer reviews and testimonials',
                'icon' => '💬',
                'is_global' => false,
            ],
            'pricing' => [
                'name' => 'Pricing Table',
                'description' => 'Show your pricing plans and packages',
                'icon' => '💰',
                'is_global' => false,
            ],
            'cta' => [
                'name' => 'Call to Action',
                'description' => 'Encourage visitors to take action',
                'icon' => '🚀',
                'is_global' => false,
            ],
            'faq' => [
                'name' => 'FAQ Section',
                'description' => 'Answer common questions',
                'icon' => '❓',
                'is_global' => false,
            ],
            'contact' => [
                'name' => 'Contact Form',
                'description' => 'Let visitors get in touch',
                'icon' => '📧',
                'is_global' => false,
            ],
            'footer' => [
                'name' => 'Footer',
                'description' => 'Site links and information at the bottom',
                'icon' => '📑',
                'is_global' => true,
            ],
            'custom' => [
                'name' => 'Custom Section',
                'description' => 'Create your own unique section',
                'icon' => '🧩',
                'is_global' => false,
            ],
        ];
    }

    /**
     * Get preprompt for a specific component type
     */
    private function getComponentPreprompt(string $type): string
    {
        return match($type) {
            'header' => "Headers should be modern, beautifully designed navigation bars with a clean and professional look. " .
                       "Include responsive menu functionality, proper spacing, and excellent typography. " .
                       "Headers should be sticky or static depending on the design, with clear call-to-action buttons where appropriate. " .
                       "Use subtle shadows and transitions for a polished feel. ",
            
            'hero' => "Hero sections should be captivating and compelling with a clear value proposition. " .
                     "Include a strong headline, subheadline, and prominent call-to-action button. " .
                     "Use engaging imagery or gradients as background. " .
                     "Make it conversion-focused with excellent spacing and typography hierarchy. " .
                     "Ensure it's the most prominent section on the page. ",
            
            'features' => "Features sections should showcase your key benefits in an easy-to-scan format. " .
                         "Use an icon or image for each feature with a clear title and brief description. " .
                         "Consider a grid layout with 2-4 columns depending on the design. " .
                         "Use consistent styling and proper spacing between items. " .
                         "Make it visually appealing with subtle hover effects. ",
            
            'about' => "About sections should tell your story in an engaging and authentic way. " .
                      "Include compelling copy about your mission, values, or team. " .
                      "Use high-quality imagery to complement the text. " .
                      "Consider a two-column layout with text on one side and image on the other. " .
                      "Make it warm, personal, and trustworthy. ",
            
            'testimonials' => "Testimonials sections should showcase social proof effectively. " .
                            "Include customer quotes with names, photos, and company names if applicable. " .
                            "Use a carousel or grid layout with proper spacing. " .
                            "Add visual elements like stars or quotation marks. " .
                            "Make it easy to read and visually appealing. ",
            
            'pricing' => "Pricing tables should be clear and easy to compare. " .
                        "Highlight the most popular plan with visual emphasis. " .
                        "Include feature lists, pricing amounts, and call-to-action buttons. " .
                        "Use a grid layout with proper spacing and visual hierarchy. " .
                        "Make it easy to understand pricing at a glance. ",
            
            'cta' => "Call-to-action sections should be bold and compelling. " .
                    "Use contrasting colors to make it stand out. " .
                    "Include a strong headline, brief description, and prominent button. " .
                    "Use gradient backgrounds or subtle animations to draw attention. " .
                    "Keep it focused on a single action you want visitors to take. ",
            
            'faq' => "FAQ sections should be organized and easy to navigate. " .
                    "Use an accordion or expandable format for questions and answers. " .
                    "Group related questions together with clear headings. " .
                    "Use proper spacing and make answers easy to read. " .
                    "Consider adding a search feature if there are many questions. ",
            
            'contact' => "Contact sections should make it easy for visitors to reach out. " .
                        "Include a contact form with proper input fields. " .
                        "Add business hours, location, and contact information. " .
                        "Use a clean, simple layout that's not overwhelming. " .
                        "Ensure the form is user-friendly and accessible. ",
            
            'footer' => "Footers should be comprehensive yet clean, including company information, social links, and navigation. " .
                       "Use a grid layout with proper spacing and hierarchy. " .
                       "Include copyright information and be responsive across all devices. " .
                       "Footers should feel cohesive with the overall design and provide valuable site links. ",
            
            'section' => "Sections should be well-structured content blocks with proper spacing and visual hierarchy. " .
                        "Use engaging layouts with appropriate images, text, and call-to-action elements. " .
                        "Ensure sections are responsive and visually appealing with modern design patterns. " .
                        "Include proper padding and margins for breathing room. ",
            
            'custom' => "Custom components should be creative and unique while maintaining design consistency. " .
                       "Use modern design principles with proper spacing, typography, and visual elements. " .
                       "Ensure components are responsive and accessible. ",
            
            'home' => "Home pages should have a compelling hero section with a clear value proposition and strong call-to-action. " .
                     "Include engaging sections like features, testimonials, and benefits. " .
                     "Use high-quality imagery and excellent typography hierarchy. " .
                     "Make it conversion-focused with clear CTAs throughout. ",
            
            'about' => "About pages should tell a compelling story about the company or individual. " .
                      "Include engaging sections about history, mission, values, and team. " .
                      "Use a warm, personal tone with excellent imagery and testimonials. " .
                      "Make it authentic and trustworthy. ",
            
            'contact' => "Contact pages should be simple and focused on making it easy for visitors to reach out. " .
                        "Include a contact form, location information, business hours, and multiple contact methods. " .
                        "Use clear CTAs and ensure the form is user-friendly. " .
                        "Consider adding a map or location details if relevant. ",
            
            default => "Generate clean, modern, beautifully designed content with excellent typography and spacing. " .
                       "Ensure the design is responsive and visually appealing. ",
        };
    }

    /**
     * Generate website content based on a prompt
     */
    public function generateWebsiteContent(string $prompt, array $context = []): string
    {
        $systemPrompt = "You are an expert website builder AI assistant. Generate clean, modern HTML content for websites based on user prompts. ";
        $systemPrompt .= "Include proper HTML structure with semantic elements. Use Tailwind CSS classes for styling. ";
        $systemPrompt .= "Make the content responsive and visually appealing. ";
        
        // Add component-specific preprompt
        if (!empty($context['component_type'])) {
            $systemPrompt .= $this->getComponentPreprompt($context['component_type']);
        }
        
        // Add page-type-specific preprompt if generating page content
        if (!empty($context['page_type']) && empty($context['component_type'])) {
            $systemPrompt .= $this->getComponentPreprompt($context['page_type']);
        }
        
        // Add site configuration context
        if (!empty($context['site_settings'])) {
            $settings = $context['site_settings'];
            $systemPrompt .= "Brand Colors - Primary: {$settings['primary_color']}, Secondary: {$settings['secondary_color']}, Accent: {$settings['accent_color']}. ";
            $systemPrompt .= "Use these colors consistently throughout the design. ";
            
            if (!empty($settings['company_name'])) {
                $systemPrompt .= "Company Name: {$settings['company_name']}. ";
            }
            if (!empty($settings['tagline'])) {
                $systemPrompt .= "Tagline: {$settings['tagline']}. ";
            }
            if (!empty($settings['logo_url'])) {
                $systemPrompt .= "Logo URL: {$settings['logo_url']}. ";
            }
            if (!empty($settings['font_family'])) {
                $systemPrompt .= "Font Family: {$settings['font_family']}. Use this font family in the design. ";
            }
        }
        
        if (!empty($context)) {
            $systemPrompt .= "Additional Context: " . json_encode($context) . " ";
        }
        
        $systemPrompt .= "Return only the HTML content without explanations or markdown code blocks.";

        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.7,
                'max_tokens' => 2000,
            ]);

            return $response->choices[0]->message->content;
        } catch (\Exception $e) {
            throw new \Exception('Failed to generate content: ' . $e->getMessage());
        }
    }

    /**
     * Generate page content structure
     */
    public function generatePageStructure(string $pageType, string $description): array
    {
        $prompt = "Generate a {$pageType} page structure for a website. ";
        $prompt .= "Description: {$description}. ";
        $prompt .= "Return a JSON object with sections including: hero, features, about, contact, etc.";
        $prompt .= "Each section should have: title, content, and suggested layout (grid, single-column, etc.).";

        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a web design expert. Return only valid JSON without markdown or code blocks.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.7,
                'max_tokens' => 1500,
            ]);

            $content = $response->choices[0]->message->content;
            
            // Clean up any markdown formatting
            $content = preg_replace('/```json\n?/', '', $content);
            $content = preg_replace('/```\n?/', '', $content);
            $content = trim($content);

            return json_decode($content, true) ?? [];
        } catch (\Exception $e) {
            throw new \Exception('Failed to generate page structure: ' . $e->getMessage());
        }
    }

    /**
     * Generate suggested prompts based on site name
     */
    public function generateSuggestedPrompts(string $siteName): array
    {
        $prompt = "Based on the website name '{$siteName}', suggest 5 creative prompts for generating website content. ";
        $prompt .= "Each prompt should be specific and actionable for building a website.";
        $prompt .= "Return as a JSON array of strings.";

        try {
            $response = OpenAI::chat()->create([
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a creative web designer. Return only a valid JSON array without markdown or code blocks.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.8,
                'max_tokens' => 500,
            ]);

            $content = $response->choices[0]->message->content;
            
            // Clean up any markdown formatting
            $content = preg_replace('/```json\n?/', '', $content);
            $content = preg_replace('/```\n?/', '', $content);
            $content = trim($content);

            return json_decode($content, true) ?? [];
        } catch (\Exception $e) {
            return [];
        }
    }
}


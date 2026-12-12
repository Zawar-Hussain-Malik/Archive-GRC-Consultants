<?php

namespace App\Http\Requests;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    private const SECTION_TYPES = [
        'hero',
        'richText',
        'featureGrid',
        'cardGrid',
        'metricStrip',
        'processTimeline',
        'insightList',
        'standardsInfographic',
        'differenceWheel',
        'testimonialSlider',
        'faq',
        'cta',
        'contactForm',
        'securityEcosystem',
        'trustStrip',
        'featureShowcase',
        'frameworkConstellation',
        'resultStory',
        'serviceOrbit',
        'serviceDecision',
        'governanceLifecycle',
        'frameworkSelector',
        'coverageExplorer',
        'maturityModel',
        'industryTransformation',
        'certificationPathway',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pageId = $this->route('page')?->id;

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('pages', 'slug')->ignore($pageId)],
            'template' => ['required', Rule::in(['standard', 'landing', 'article', 'case-study'])],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'seo_meta_title' => ['nullable', 'string', 'max:255'],
            'seo_meta_description' => ['nullable', 'string', 'max:500'],
            'sections' => ['nullable', 'array'],
            'sections.*._delete' => ['nullable', 'boolean'],
            'sections.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'sections.*.id' => ['nullable', 'string', 'max:255'],
            'sections.*.type' => ['required', Rule::in(self::SECTION_TYPES)],
            'sections.*.isVisible' => ['nullable', 'boolean'],
            'sections.*.background_color' => ['nullable', Rule::in(['white', 'light', 'dark', 'primary'])],
            'sections.*.eyebrow' => ['nullable', 'string', 'max:255'],
            'sections.*.title' => ['nullable', 'string', 'max:255'],
            'sections.*.subtitle' => ['nullable', 'string', 'max:1000'],
            'sections.*.intro' => ['nullable', 'string', 'max:1000'],
            'sections.*.body' => ['nullable', 'string', 'max:5000'],
            'sections.*.html' => ['nullable', 'string', 'max:20000'],
            'sections.*.image' => ['nullable', 'string', 'max:255'],
            'sections.*.imageAlt' => ['nullable', 'string', 'max:255'],
            'sections.*.submitLabel' => ['nullable', 'string', 'max:80'],
            'sections.*.note' => ['nullable', 'string', 'max:1000'],
            'sections.*.quote' => ['nullable', 'string', 'max:2000'],
            'sections.*.linkLabel' => ['nullable', 'string', 'max:100'],
            'sections.*.href' => ['nullable', 'string', 'max:255'],
            'sections.*.columns' => ['nullable', 'integer', 'min:2', 'max:4'],
            'sections.*.variant' => ['nullable', 'string', 'max:80'],
            'sections.*.buttons' => ['nullable', 'array'],
            'sections.*.buttons.*.label' => ['nullable', 'string', 'max:100'],
            'sections.*.buttons.*.href' => ['nullable', 'string', 'max:255'],
            'sections.*.buttons.*.style' => ['nullable', Rule::in(['primary', 'secondary', 'ghost'])],
            'sections.*.stats' => ['nullable', 'array'],
            'sections.*.features' => ['nullable', 'array'],
            'sections.*.cards' => ['nullable', 'array'],
            'sections.*.cards.*.linkLabel' => ['nullable', 'string', 'max:100'],
            'sections.*.metrics' => ['nullable', 'array'],
            'sections.*.steps' => ['nullable', 'array'],
            'sections.*.insights' => ['nullable', 'array'],
            'sections.*.insights.*.linkLabel' => ['nullable', 'string', 'max:100'],
            'sections.*.items' => ['nullable', 'array'],
            'sections.*.items.*.*' => ['nullable', 'string', 'max:5000'],
            'sections.*.relatedItems' => ['nullable', 'array'],
            'sections.*.relatedItems.*.*' => ['nullable', 'string', 'max:5000'],
            'sections.*.labels' => ['nullable', 'array'],
            'sections.*.labels.*' => ['nullable', 'string', 'max:255'],
            'sections.*.testimonials' => ['nullable', 'array'],
            'sections.*.faqs' => ['nullable', 'array'],
            'sections.*.formLabels' => ['nullable', 'array'],
            'sections.*.formLabels.*' => ['nullable', 'string', 'max:120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $this->merge([
                'slug' => Page::normalizeSlug($this->string('slug')->toString()),
            ]);
        }
    }
}

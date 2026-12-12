<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveModuleActivationRequest extends FormRequest
{
    public const FIELDS = [
        'scope_statement' => 'ISMS scope statement',
        'boundaries' => 'Organisational and technical boundaries',
        'services' => 'In-scope services and processes',
        'sites' => 'In-scope sites and remote work',
        'information_types' => 'Information handled',
        'dependencies' => 'External and internal dependencies',
        'interested_parties' => 'Interested parties and their needs',
        'obligations' => 'Legal, contractual and other obligations',
        'internal_issues' => 'Relevant internal issues',
        'external_issues' => 'Relevant external issues',
        'objectives' => 'Initial information security objectives',
        'management_name' => 'Responsible management person',
        'management_title' => 'Management designation',
        'security_responsibility' => 'Information security responsibility',
        'climate_rationale' => 'Climate relevance rationale',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['version' => ['required', 'integer', 'min:0'], 'climate_relevance' => ['nullable', Rule::in(['relevant', 'not_relevant', 'undetermined'])]];
        foreach (self::FIELDS as $key => $label) {
            $rules[$key] = ['nullable', 'string', 'max:5000'];
        }

        return $rules;
    }

    public static function completionRules(): array
    {
        $rules = ['climate_relevance' => ['required', Rule::in(['relevant', 'not_relevant', 'undetermined'])]];
        foreach (self::FIELDS as $key => $label) {
            $rules[$key] = ['required', 'string', 'max:5000'];
        }

        return $rules;
    }
}

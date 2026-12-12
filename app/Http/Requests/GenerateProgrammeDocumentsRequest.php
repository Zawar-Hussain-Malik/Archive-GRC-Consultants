<?php

namespace App\Http\Requests;

use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Documents\OriginalTemplates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateProgrammeDocumentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $access = app(ComplianceAccess::class);
        $module = $this->route('clientModule');
        abort_unless($access->canRead($module, $this->user('client')), 404);

        return $access->canEdit($module, $this->user('client'));
    }

    public function rules(): array
    {
        $rules = ['request_key' => ['required', 'uuid'], 'company_revision_id' => ['required', 'integer', 'min:1'], 'activation_id' => ['required', 'integer', 'min:1'], 'documents' => ['required', 'array', 'min:1', 'max:8'], 'documents.*' => ['required', 'distinct', Rule::in(array_keys(OriginalTemplates::TITLES))], 'expected_versions' => ['required', 'array'], 'expected_versions.*' => ['required', 'integer', 'min:0'], 'owner' => ['required', 'string', 'max:255'], 'review_months' => ['required', 'integer', 'min:1', 'max:36'], 'change_summary' => ['required', 'string', 'max:2000'], 'confirm_replace' => ['sometimes', 'accepted']];
        $selected = $this->input('documents', []);
        foreach (['risk_methodology' => ['risk_low_max', 'risk_medium_max', 'risk_acceptance_authority', 'risk_review_months'], 'access_policy' => ['access_review_months'], 'supplier_policy' => ['supplier_review_months'], 'incident_response' => ['incident_contact'], 'backup_recovery' => ['backup_schedule', 'backup_retention', 'recovery_objectives']] as $code => $fields) {
            foreach ($fields as $field) {
                $rules[$field] = [is_array($selected) && in_array($code, $selected, true) ? 'required' : 'nullable'];
                if (str_ends_with($field, 'months')) {
                    $rules[$field] = [...$rules[$field], 'integer', 'min:1', 'max:36'];
                } elseif (in_array($field, ['risk_low_max', 'risk_medium_max'], true)) {
                    $rules[$field] = [...$rules[$field], 'integer', 'min:1', 'max:24'];
                } else {
                    $rules[$field] = [...$rules[$field], 'string', 'max:2000'];
                }
            }
        }
        if (is_array($selected) && in_array('risk_methodology', $selected, true)) {
            $rules['risk_medium_max'][] = 'gt:risk_low_max';
        }

        return $rules;
    }
}

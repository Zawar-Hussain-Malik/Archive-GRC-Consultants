<?php

namespace App\Services\Compliance\Registers;

use Illuminate\Validation\Rule;

class RegisterFields
{
    public const ASSETS = ['asset_type' => ['Asset type', ['information', 'hardware', 'software', 'service', 'location', 'people']], 'custodian' => ['Custodian', null], 'location' => ['Location', null], 'process' => ['Service / process', null], 'classification' => ['Classification', ['public', 'internal', 'confidential', 'restricted']], 'criticality' => ['Criticality', ['low', 'medium', 'high']], 'lifecycle' => ['Lifecycle', ['planned', 'active', 'retired']], 'dependencies' => ['Suppliers / system dependencies', null]];

    public const RISKS = ['scenario' => ['Risk scenario', null], 'threat' => ['Threat', null], 'vulnerability' => ['Vulnerability', null], 'existing_controls' => ['Current controls and their limits', null], 'assessment_basis' => ['Assessment basis and evidence', null]];

    public const PLANS = ['option' => ['Treatment option', ['avoid', 'modify', 'share', 'retain']], 'actions' => ['Actions and necessary controls', null], 'resources' => ['Resources and accountable delivery', null], 'due_date' => ['Due date', 'date']];

    public const OBSERVATIONS = ['evidence_reference' => ['Evidence reference / locator', null], 'observed_at' => ['Observed on', 'date'], 'assessment_basis' => ['Post-treatment assessment and verified results', null]];

    public static function fields(string $kind): array
    {
        return match ($kind) {
            'assets' => self::ASSETS,'risks' => self::RISKS,'treatments' => self::PLANS,'observations' => self::OBSERVATIONS,default => []
        };
    }

    public static function ratings(string $kind): array
    {
        return match ($kind) {
            'risks' => ['inherent_', 'current_'],'treatments' => ['target_'],'observations' => [''],default => []
        };
    }

    public static function rules(string $kind, bool $update): array
    {
        $r = ['title' => ['required', 'string', 'max:255'], 'owner_user_id' => ['required', 'integer', 'min:1'], 'change_reason' => ['required', 'string', 'max:2000'], 'company_revision_id' => ['required', 'integer'], 'activation_id' => ['required', 'integer']];
        $r[$update ? 'version' : 'request_key'] = $update ? ['required', 'integer', 'min:1'] : ['required', 'uuid'];
        foreach (self::fields($kind) as $key => [$label,$type]) {
            $r[$key] = in_array($key, ['custodian', 'dependencies'], true) ? ['nullable', 'string', 'max:5000'] : ['required'];
            if (is_array($type)) {
                $r[$key][] = Rule::in($type);
            } elseif ($type === 'date') {
                $r[$key][] = 'date_format:Y-m-d';
                if ($key === 'observed_at') {
                    $r[$key][] = 'before_or_equal:today';
                }
            } elseif (! in_array($key, ['custodian', 'dependencies'], true)) {
                $r[$key] = [...$r[$key], 'string', 'max:5000'];
            }
        }
        foreach (self::ratings($kind) as $prefix) {
            foreach (['likelihood', 'c', 'i', 'a'] as $key) {
                $r[$prefix.$key] = ['required', 'integer', 'min:1', 'max:5'];
            }
        }
        if ($kind !== 'assets') {
            $r['method_id'] = ['required', 'integer'];
            $r['dependency_revisions'] = ['required', 'array', 'max:500'];
            $r['dependency_revisions.*'] = ['integer', 'min:1'];
        }
        if ($kind === 'risks') {
            $r['asset_ids'] = ['required', 'array', 'min:1', 'max:100'];
            $r['asset_ids.*'] = ['integer', 'distinct', 'min:1'];
        }
        if (in_array($kind, ['treatments', 'observations'], true)) {
            $r['parent_id'] = ['required', 'integer'];
        }
        if ($kind === 'treatments') {
            $r['control_keys'] = ['nullable', 'array', 'max:200'];
            $r['control_keys.*'] = ['string', 'distinct', 'max:50'];
        }
        if ($kind === 'observations') {
            $r['related_record_id'] = ['required', 'integer'];
        }

        return $r;
    }
}

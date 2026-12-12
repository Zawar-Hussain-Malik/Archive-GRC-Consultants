<?php

namespace App\Services\Compliance\Imports;

use App\Http\Requests\SaveModuleActivationRequest;

class LabelledFacts
{
    public const COMPANY = ['legal_name' => 'Legal company name', 'trading_name' => 'Trading name', 'registration_number' => 'Registration number', 'industry' => 'Industry', 'website' => 'Website', 'country' => 'Country', 'company_size' => 'Company size', 'services' => 'Services', 'sites' => 'Sites', 'departments' => 'Departments', 'processes' => 'Processes', 'systems' => 'Systems', 'suppliers' => 'Suppliers', 'business_objectives' => 'Business objectives'];

    public function extract(array $units): array
    {
        $labels = [];
        foreach (self::COMPANY as $field => $label) {
            $labels[$this->normalise($label)] = ['company', $field];
            $labels[$this->normalise($field)] = ['company', $field];
        }
        $labels['legal name'] = ['company', 'legal_name'];
        $labels['company name'] = ['company', 'legal_name'];
        foreach (SaveModuleActivationRequest::FIELDS as $field => $label) {
            $labels[$this->normalise($label)] = ['context', $field];
            if (! isset(self::COMPANY[$field])) {
                $labels[$this->normalise($field)] = ['context', $field];
            }
        }
        foreach (['scope' => 'scope_statement', 'isms scope' => 'scope_statement', 'top management name' => 'management_name', 'management name' => 'management_name', 'top management title' => 'management_title', 'management title' => 'management_title', 'climate relevance' => 'climate_relevance'] as $label => $field) {
            $labels[$label] = ['context', $field];
        }
        $results = [];
        $seen = [];
        $pending = null;
        foreach ($units as $unit) {
            foreach (preg_split('/\R/u', $unit['text']) as $line) {
                $label = rtrim(trim($line), ':');
                if (isset($labels[$this->normalise($label)]) && ! str_contains($label, ':')) {
                    $pending = ['label' => $label, 'locator' => $unit['locator']];

                    continue;
                }
                if ($pending && trim($line) !== '') {
                    if ($this->related($pending['locator'], $unit['locator']) && ! preg_match('/^\s*([^:]{2,100})\s*:/u', $line)) {
                        $unit['locator'] = $pending['locator'].'; '.$unit['locator'];
                        $line = $pending['label'].': '.trim($line);
                    }
                    $pending = null;
                }
                if (! preg_match('/^\s*([^:]{2,100})\s*:\s*(.+)$/u', $line, $m)) {
                    continue;
                }
                $target = $labels[$this->normalise($m[1])] ?? null;
                if (in_array($this->normalise($m[1]), ['ceo', 'chief executive officer', 'managing director'], true) && $this->person(trim($m[2]))) {
                    foreach (['management_name' => trim($m[2]), 'management_title' => trim($m[1])] as $field => $value) {
                        $key = 'context:'.$field.':'.$value;
                        if (! isset($seen[$key])) {
                            $results[] = ['target' => 'context', 'field' => $field, 'value' => $value, 'locator' => $unit['locator'], 'excerpt' => trim($line)];
                            $seen[$key] = true;
                        }
                    }
                }
                if (! $target) {
                    continue;
                }
                $value = trim($m[2]);
                if ($target[1] === 'management_name' && ! $this->person($value)) {
                    continue;
                }
                if (mb_strlen($value) > 5000 || $value === '') {
                    continue;
                }
                if ($target[1] === 'climate_relevance') {
                    $value = str_replace(' ', '_', strtolower($value));
                    if (! in_array($value, ['relevant', 'not_relevant', 'undetermined'], true)) {
                        continue;
                    }
                }
                $key = implode(':', $target).':'.$value;
                if (isset($seen[$key])) {
                    continue;
                } $seen[$key] = true;
                $results[] = ['target' => $target[0], 'field' => $target[1], 'value' => $value, 'locator' => $unit['locator'], 'excerpt' => mb_substr(trim($line), 0, 6000)];
            }
        }

        return $results;
    }

    private function person(string $value): bool
    {
        return mb_strlen($value) <= 255 && (bool) preg_match("/^[\\p{L}][\\p{L}'’.-]*(?:\\s+[\\p{L}][\\p{L}'’.-]*){1,5}$/u", $value)
            && ! preg_match('/\b(vacant|unknown|undetermined|tbd|none|not|the|responsible|annual|review|reviews|director|management|appointed)\b/i', $value);
    }

    private function related(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        return preg_match('/^(line|paragraph) (\d+)$/', $a, $first) && preg_match('/^(line|paragraph) (\d+)$/', $b, $next) && $first[1] === $next[1] && (int) $next[2] === (int) $first[2] + 1;
    }

    private function normalise(string $label): string
    {
        return trim(preg_replace('/\s+/', ' ', strtolower(str_replace('_', ' ', $label))));
    }
}

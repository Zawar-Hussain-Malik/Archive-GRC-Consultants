<?php

namespace App\Services\Compliance\AccessReviews;

use App\Models\ClientModule;
use App\Models\EvidenceRevision;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AccessAssessment
{
    public const TEXT = ['scope_reviewed', 'evidence_reference', 'limitations', 'conclusion', 'zero_population_basis', 'coverage_action'];

    public const ROW_TEXT = ['identity' => 255, 'account_reference' => 255, 'entitlement' => 1000, 'business_need' => 2000, 'rationale' => 2000, 'followup_action' => 2000];

    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    public function draft(array $input): array
    {
        $rules = ['population_total' => ['nullable', 'integer', 'min:0', 'max:1000000'], 'coverage' => ['nullable', 'in:complete,sample,incomplete'], 'rows' => ['nullable', 'array', 'list', 'max:50'], 'rows.*' => ['array'], 'rows.*.account_type' => ['nullable', 'in:human,service,shared,privileged,emergency'], 'rows.*.decision' => ['nullable', 'in:retain,remove,change,investigate'], 'evidence_revision_id' => ['nullable', 'integer', 'min:1'], 'coverage_owner_user_id' => ['nullable', 'integer', 'min:1']];
        foreach (self::TEXT as $key) {
            $rules[$key] = ['nullable', 'string', 'max:5000'];
        }
        foreach (['reviewed_on', 'population_as_of', 'coverage_due_date'] as $key) {
            $rules[$key] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'];
        }
        foreach (self::ROW_TEXT as $key => $max) {
            $rules['rows.*.'.$key] = ['nullable', 'string', 'max:'.$max];
        }
        $rules['rows.*.followup_owner_user_id'] = ['nullable', 'integer', 'min:1'];
        $rules['rows.*.followup_due_date'] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'];
        $data = Validator::make($input, $rules)->validate();
        $rows = [];
        foreach ($data['rows'] ?? [] as $row) {
            $rows[] = Arr::only($row, [...array_keys(self::ROW_TEXT), 'account_type', 'decision', 'followup_owner_user_id', 'followup_due_date']);
        }
        $data['rows'] = $rows;

        if (strlen(json_encode($data, JSON_THROW_ON_ERROR)) > 262144) {
            throw ValidationException::withMessages(['rows' => 'This draft exceeds the 256 KiB review limit. Shorten narratives, reference supporting evidence or split the scope.']);
        }

        return $data;
    }

    public function complete(ClientModule $module, array $profile, array $input): array
    {
        $data = $this->draft($input);
        $data['rows'] = array_values(array_filter($data['rows'], fn ($row) => array_filter($row, fn ($value) => $value !== null && $value !== '') !== []));
        $rules = ['reviewed_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now($profile['timezone'])->toDateString()], 'population_as_of' => ['required', 'date_format:Y-m-d', 'before_or_equal:reviewed_on'], 'coverage' => ['required', 'in:complete,sample,incomplete'], 'rows.*.identity' => ['required', 'string'], 'rows.*.account_reference' => ['required', 'string'], 'rows.*.account_type' => ['required'], 'rows.*.entitlement' => ['required', 'string'], 'rows.*.business_need' => ['required', 'string'], 'rows.*.decision' => ['required'], 'rows.*.rationale' => ['required', 'string']];
        foreach (['scope_reviewed', 'evidence_reference', 'limitations', 'conclusion'] as $key) {
            $rules[$key] = ['required', 'string'];
        }
        Validator::make($data, $rules)->validate();
        $count = count($data['rows']);
        $total = isset($data['population_total']) ? (int) $data['population_total'] : null;
        if (($data['coverage'] === 'complete' && ($total === null || $total !== $count)) || ($total !== null && $count > $total) || ($total === null && $data['coverage'] !== 'incomplete')) {
            throw ValidationException::withMessages(['population_total' => 'Count account-entitlement assignments. Complete coverage requires the known total to equal the reviewed rows; unknown populations must be incomplete.']);
        }
        if ($count === 0 && $data['coverage'] === 'complete') {
            Validator::make($data, ['zero_population_basis' => ['required', 'string']])->validate();
        }
        if ($count === 0 && $data['coverage'] === 'sample') {
            throw ValidationException::withMessages(['rows' => 'A sample requires at least one actual assignment; otherwise record incomplete coverage.']);
        }
        $seen = [];
        $counts = array_fill_keys(['retain', 'remove', 'change', 'investigate'], 0);
        foreach ($data['rows'] as $index => &$row) {
            $key = mb_strtolower(trim($row['account_reference']))."\0".mb_strtolower(trim($row['entitlement']));
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['rows.'.$index.'.account_reference' => 'This account-entitlement assignment is duplicated.']);
            }
            $seen[$key] = true;
            $counts[$row['decision']]++;
            if ($row['decision'] !== 'retain') {
                try {
                    $this->action($module, $row, 'followup_', $data['reviewed_on'], $profile['timezone']);
                } catch (ValidationException $error) {
                    $errors = [];
                    foreach ($error->errors() as $field => $messages) {
                        $errors['rows.'.$index.'.'.$field] = $messages;
                    } throw ValidationException::withMessages($errors);
                }
            } else {
                $row = Arr::except($row, ['followup_owner_user_id', 'followup_due_date', 'followup_action']);
            }
        }
        unset($row);
        if ($data['coverage'] !== 'complete') {
            $this->action($module, $data, 'coverage_', $data['reviewed_on'], $profile['timezone']);
        } else {
            $data = Arr::except($data, ['coverage_owner_user_id', 'coverage_due_date', 'coverage_action']);
        }
        if (! empty($data['evidence_revision_id'])) {
            $this->proof($module, (int) $data['evidence_revision_id']);
        }

        $result = [...$data, 'population_total' => $total, 'reviewed_count' => $count, 'decision_counts' => $counts, 'resource_name' => $profile['resource_name'], 'scope_hash' => $this->guard->hash($profile)];
        if (strlen(json_encode($result, JSON_THROW_ON_ERROR)) > 262144) {
            throw ValidationException::withMessages(['rows' => 'The completed review exceeds 256 KiB. Shorten narratives or split its scope.']);
        }

        return $result;
    }

    private function action(ClientModule $module, array &$data, string $prefix, string $reviewed, string $timezone): void
    {
        $rules = [$prefix.'owner_user_id' => ['required', 'integer', 'min:1'], $prefix.'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$reviewed, 'before_or_equal:9998-12-31'], $prefix.'action' => ['required', 'string', 'max:5000']];
        Validator::make($data, $rules)->validate();
        $owner = $this->guard->user($module, (int) $data[$prefix.'owner_user_id']);
        $this->calendar->cutoff($data[$prefix.'due_date'], $timezone);
        $data[$prefix.'owner_user_id'] = $owner->id;
        $data[$prefix.'owner_name'] = $owner->name;
    }

    public function proof(ClientModule $module, int $id): void
    {
        $revision = EvidenceRevision::whereKey($id)->with('item', 'artifact')->first();
        abort_unless($revision && $revision->item->client_id === $module->client_id && $revision->item->client_module_id === $module->id && $revision->item->approved_revision_id === $revision->id && app(EvidenceWorkflow::class)->current($module, $revision), 409, 'Select a current approved available evidence release in this programme.');
    }
}

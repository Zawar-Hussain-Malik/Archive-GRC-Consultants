<?php

namespace App\Services\Compliance\Operations;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\EvidenceRevision;
use App\Models\OperationalCase;
use App\Models\OperationalRevision;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class OperationFields
{
    public const KINDS = ['incidents' => 'Incidents and events', 'changes' => 'Operational changes', 'exceptions' => 'Time-limited exceptions'];

    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar, private ComplianceAccess $access) {}

    /** Labels, types, options and requiredness also drive the escaped manual forms. */
    public static function schema(string $kind, string $phase): array
    {
        if ($phase === 'result') {
            $fields = [
                'performed_on' => ['Actual completion / observation date', 'date'],
                'outcome' => ['Actual outcome', 'select', match ($kind) {
                    'incidents' => ['resolved', 'false_alarm'], 'changes' => ['successful', 'failed', 'rolled_back', 'partial'], 'exceptions' => ['remediated', 'ended']
                }],
                'observations' => ['Actual operating observations', 'textarea'],
                ...match ($kind) {
                    'incidents' => ['response_result' => ['Actual response and recovery result', 'textarea'], 'cause_analysis' => ['Cause analysis and its basis', 'textarea'], 'closure_basis' => ['Incident closure basis and remaining limitations', 'textarea']],
                    'changes' => ['test_result' => ['Actual test results', 'textarea'], 'implementation_result' => ['Actual implementation results', 'textarea'], 'rollback_result' => ['Actual rollback results / why rollback was not needed', 'textarea']],
                    'exceptions' => ['compensating_review' => ['Actual review of compensating measures', 'textarea'], 'end_basis' => ['Basis for ending the exception', 'textarea']],
                },
                'evidence_reference' => ['Operating evidence references', 'textarea'], 'evidence_revision_id' => ['Optional exact approved Evidence library revision #ID', 'number', [], false],
                'limitations' => ['Limitations of the actual observations', 'textarea'],
                'source_change_basis' => ['Review of changed company/scope/risk sources since request approval', 'textarea', [], false],
                'followup_action' => ['Required follow-up / improvement action', 'textarea', [], false],
                'followup_owner_user_id' => ['Follow-up owner', 'person', [], false],
                'followup_due_date' => ['Follow-up due date', 'date', [], false],
                'no_followup_basis' => ['Explicit basis when no follow-up is required', 'textarea', [], false],
            ];
        } else {
            $fields = [
                'title' => ['Record title', 'text'], 'owner_user_id' => ['Accountable operating owner', 'person'], 'authority_user_id' => [$kind === 'exceptions' ? 'Named risk authority' : 'Named business review authority', 'authority'],
                'authority_role' => ['Authority business responsibility', 'text'], 'authority_basis' => ['Basis for the authority mandate', 'textarea'],
                'timezone' => ['Timezone (IANA identifier)', 'timezone'], 'due_date' => ['Closure / actual result review due date', 'date'],
                'risk_id' => ['Optional exact current approved risk record #ID', 'number', [], false],
                ...match ($kind) {
                    'incidents' => ['discovered_at' => ['Discovery date and time in the record timezone', 'datetime-local'], 'occurred_at' => ['Known occurrence date and time in the record timezone', 'datetime-local', [], false], 'occurrence_basis' => ['Basis when occurrence time is unknown', 'textarea', [], false], 'classification' => ['Triage classification', 'select', ['event', 'incident', 'false_alarm']], 'severity' => ['Client-assessed severity', 'select', ['low', 'moderate', 'high', 'critical']], 'impact' => ['Observed impact and severity basis', 'textarea'], 'affected_assets' => ['Affected assets, information and services / source references', 'textarea'], 'triage' => ['Triage assessment and decisions', 'textarea'], 'response_taken' => ['Actual response taken so far', 'textarea'], 'communication_decisions' => ['Internal / external communication decisions and basis', 'textarea'], 'evidence_reference' => ['Event evidence and timeline references', 'textarea']],
                    'changes' => ['proposed_change' => ['Proposed operational change', 'textarea'], 'affected_scope' => ['Affected scope, assets and dependencies', 'textarea'], 'impact_risk' => ['Impact and risk assessment', 'textarea'], 'test_plan' => ['Test plan and acceptance criteria', 'textarea'], 'implementation_plan' => ['Implementation plan', 'textarea'], 'rollback_plan' => ['Rollback plan and triggers', 'textarea'], 'planned_on' => ['Planned change date / actual date for retrospective review', 'date'], 'change_mode' => ['Change review mode', 'select', ['planned', 'retrospective']], 'emergency_basis' => ['Emergency / retrospective review basis', 'textarea', [], false]],
                    'exceptions' => ['rule_reference' => ['Control / rule and exact reference being excepted', 'textarea'], 'rationale' => ['Reason and business need for the exception', 'textarea'], 'compensating_measures' => ['Required compensating measures', 'textarea'], 'residual_risk' => ['Residual risk and authority judgement', 'textarea'], 'monitoring_plan' => ['Monitoring and end / remediation plan', 'textarea'], 'starts_on' => ['Exception start date', 'date'], 'expires_on' => ['Exception expiry date (end of local day)', 'date']],
                },
            ];
        }

        return array_map(fn ($f) => ['label' => $f[0], 'type' => $f[1], 'options' => $f[2] ?? [], 'required' => $f[3] ?? true], $fields);
    }

    public function authority(ClientModule $module, int $id): ClientUser
    {
        $user = $this->guard->user($module, $id);
        if (! $this->access->canApprove($module, $user)) {
            throw ValidationException::withMessages(['authority_user_id' => 'Select an active client approver with the recorded business mandate.']);
        }

        return $user;
    }

    public function assignment(ClientModule $module, array $input): array
    {
        $data = Validator::make($input, ['owner_user_id' => ['required', 'integer', 'min:1'], 'authority_user_id' => ['required', 'integer', 'min:1'], 'authority_role' => ['required', 'string', 'max:255'], 'authority_basis' => ['required', 'string', 'max:8000']])->validate();
        $owner = $this->guard->user($module, (int) $data['owner_user_id']);
        $authority = $this->authority($module, (int) $data['authority_user_id']);

        return ['owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'authority_user_id' => $authority->id, 'authority_name' => $authority->name, 'authority_role' => $data['authority_role'], 'authority_basis' => $data['authority_basis']];
    }

    public function validate(ClientModule $module, ?OperationalCase $case, string $kind, string $phase, array $input, bool $complete): array
    {
        $rules = [];
        foreach (self::schema($kind, $phase) as $key => $field) {
            $required = $complete && $field['required'];
            if ($phase === 'request' && in_array($key, ['title', 'owner_user_id', 'authority_user_id', 'authority_role', 'authority_basis', 'timezone', 'due_date'], true)) {
                $required = true;
            }
            $rules[$key] = [$required ? 'required' : 'nullable', ...match ($field['type']) {
                'person', 'authority', 'number' => ['integer', 'min:1'],
                'date' => ['date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'],
                'datetime-local' => ['date_format:Y-m-d\TH:i', 'after_or_equal:2000-01-01', 'before:9999-01-01'],
                'timezone' => ['string', Rule::in(\DateTimeZone::listIdentifiers())],
                'select' => ['string', Rule::in($field['options'])],
                default => ['string', 'max:'.(in_array($key, ['title', 'authority_role'], true) ? 255 : 8000)],
            }];
        }
        $data = Validator::make($input, $rules)->validate();
        foreach (['owner_user_id', 'authority_user_id', 'risk_id', 'evidence_revision_id', 'followup_owner_user_id'] as $key) {
            if (! empty($data[$key])) {
                $data[$key] = (int) $data[$key];
            }
        }
        $timezone = $case && $phase === 'result' ? $case->timezone : $data['timezone'];
        $today = now($timezone)->toDateString();
        if ($phase === 'request') {
            $this->assignment($module, $data);
            $this->calendar->cutoff($data['due_date'], $timezone);
        }
        if ($phase === 'result' && filled($data['followup_action'] ?? null)) {
            unset($data['no_followup_basis']);
        }
        if (! $complete) {
            self::limit($data);

            return $data;
        }
        if ($phase === 'request') {
            if ($kind === 'incidents') {
                if (empty($data['occurred_at'])) {
                    Validator::make($data, ['occurrence_basis' => ['required', 'string']])->validate();
                }
                foreach (['discovered_at', 'occurred_at'] as $key) {
                    if (empty($data[$key])) {
                        continue;
                    }
                    $time = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data[$key], $timezone);
                    if ($time->format('Y-m-d\TH:i') !== $data[$key] || $time->gt(now($timezone))) {
                        throw ValidationException::withMessages([$key => 'Record an actual existing local time that is not in the future.']);
                    }
                }
                if (! empty($data['occurred_at']) && $data['discovered_at'] < $data['occurred_at']) {
                    throw ValidationException::withMessages(['discovered_at' => 'Discovery cannot precede the known occurrence.']);
                }
            } elseif ($kind === 'changes') {
                if ($data['change_mode'] === 'retrospective') {
                    Validator::make($data, ['emergency_basis' => ['required', 'string']])->validate();
                    Validator::make($data, ['planned_on' => ['before_or_equal:'.$today]])->validate();
                } elseif ($data['planned_on'] < $today) {
                    throw ValidationException::withMessages(['planned_on' => 'Planned approval cannot authorise an earlier change. Use explicit retrospective review for already performed work.']);
                }
                $this->calendar->cutoff($data['planned_on'], $timezone);
            } else {
                Validator::make($data, ['starts_on' => ['after_or_equal:'.$today], 'expires_on' => ['after_or_equal:'.$data['starts_on']]])->validate();
                $expiry = $this->calendar->cutoff($data['expires_on'], $timezone);
                if ($expiry->lte(now()->utc())) {
                    throw ValidationException::withMessages(['expires_on' => 'Exception expiry must still be in the future.']);
                }
            }
        } else {
            abort_unless($case?->approvedRequest, 409, 'Approve a request before submitting actual results.');
            Validator::make($data, ['performed_on' => ['before_or_equal:'.$today]])->validate();
            $request = $case->approvedRequest->data['fields'];
            if ($kind === 'exceptions' || ($kind === 'changes' && $request['change_mode'] === 'planned')) {
                $approved = $case->decisions()->where('revision_id', $case->approved_request_id)->where('action', 'approve')->orderBy('id')->firstOrFail();
                $day = $approved->created_at->copy()->timezone($timezone)->toDateString();
                Validator::make($data, ['performed_on' => ['after_or_equal:'.$day]])->validate();
            }
            if ($kind === 'incidents') {
                Validator::make($data, ['performed_on' => ['after_or_equal:'.substr($request['discovered_at'], 0, 10)]])->validate();
            }
            if ($kind === 'changes' && $request['change_mode'] === 'retrospective') {
                Validator::make($data, ['performed_on' => ['after_or_equal:'.$request['planned_on']]])->validate();
            }
            if (! $this->sourceMatches($module, $case->approvedRequest)) {
                Validator::make($data, ['source_change_basis' => ['required', 'string']])->validate();
            }
            $needsAction = $kind === 'changes' && in_array($data['outcome'], ['failed', 'partial'], true);
            if ($needsAction || filled($data['followup_action'] ?? null) || ! empty($data['followup_owner_user_id']) || ! empty($data['followup_due_date'])) {
                Validator::make($data, ['followup_action' => ['required', 'string'], 'followup_owner_user_id' => ['required', 'integer'], 'followup_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$data['performed_on'], 'before_or_equal:9998-12-31']])->validate();
                $owner = $this->guard->user($module, $data['followup_owner_user_id']);
                $data['followup_owner_name'] = $owner->name;
                $this->calendar->cutoff($data['followup_due_date'], $timezone);
                unset($data['no_followup_basis']);
            } else {
                Validator::make($data, ['no_followup_basis' => ['required', 'string']])->validate();
            }
            if (! empty($data['evidence_revision_id'])) {
                $this->proof($module, $data['evidence_revision_id']);
            }
        }
        self::limit($data);

        return $data;
    }

    public function proof(ClientModule $module, int $id): void
    {
        $r = EvidenceRevision::whereKey($id)->with('item', 'artifact')->first();
        abort_unless($r && $r->item->client_id === $module->client_id && $r->item->client_module_id === $module->id && $r->item->approved_revision_id === $r->id && app(EvidenceWorkflow::class)->current($module, $r), 409, 'Select current approved available evidence from this programme.');
    }

    public function sourceMatches(ClientModule $module, OperationalRevision $revision): bool
    {
        try {
            if (! hash_equals($revision->content_hash, $this->guard->hash($revision->data))) {
                return false;
            }
            if (! $revision->newQuery()->whereKey($revision->id)->currentSource()->exists()) {
                return false;
            }
            if ($revision->data['sources'] !== $this->guard->sources($module)) {
                return false;
            }
            if ($revision->risk_id) {
                $risk = $this->guard->approved($module, $revision->risk_id, 'risks');

                return $risk->approved_revision_id === $revision->risk_revision_id && hash_equals($risk->approvedRevision->content_hash, $revision->risk_hash);
            }

            return true;
        } catch (\Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpExceptionInterface) {
                return false;
            }
            throw $e;
        }
    }

    public static function limit(array $data): void
    {
        if (strlen(json_encode($data, JSON_THROW_ON_ERROR)) > 65536) {
            throw ValidationException::withMessages(['content' => 'This record exceeds 64 KiB; shorten narratives and reference supporting evidence.']);
        }
    }
}
